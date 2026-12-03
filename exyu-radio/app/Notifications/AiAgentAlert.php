<?php

namespace App\Notifications;

use App\Models\AiAgent;
use App\Services\NotificationCenter;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/** Escalations, errors and budget warnings from the AI agents (database + optional email). */
class AiAgentAlert extends Notification
{
    public function __construct(public string $agent, public string $event, public string $title, public string $text, public string $url) {}

    /** @param  string  $event  escalation|errors|budget|drafts */
    public static function send(AiAgent $agent, string $event, string $title, string $text, string $url, string $permission = 'ai.manage'): void
    {
        if (! $agent->notify($event)) {
            return;
        }
        $central = self::centralEvent($event);
        if (! NotificationCenter::enabled($central)) {
            return;
        }
        try {
            NotificationFacade::send(NotificationCenter::recipients($central, $permission), new static($agent->key, $event, $title, $text, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Agent event → Notification Center event. */
    public static function centralEvent(string $event): string
    {
        return match ($event) { 'escalation' => 'ai_flagged', 'drafts' => 'ai_task_done', default => 'ai_alert' };
    }

    public function via(object $notifiable): array
    {
        $ch = NotificationCenter::channels(self::centralEvent($this->event));

        // Email for AI alerts additionally requires the AI "notify by email" switch.
        return setting('ai.notify_email', false) ? $ch : array_values(array_diff($ch, ['mail']));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title.' – '.setting('site.name', 'EXYU RADIO'))
            ->greeting('Zdravo '.$notifiable->name.',')->line($this->text)->action('Otvori', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        $central = self::centralEvent($this->event);

        return ['event' => $central, 'priority' => NotificationCenter::rule($central)['priority'], 'kind' => 'ai_'.$this->event, 'agent' => $this->agent, 'title' => $this->title, 'text' => $this->text, 'url' => $this->url, 'flagged' => $this->event !== 'drafts'];
    }
}
