<?php

namespace App\Notifications;

use App\Models\AiAgent;
use App\Models\User;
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
        try {
            $users = User::where('is_active', true)->with('roles.permissions')->get()->filter(fn ($u) => $u->hasPermission($permission));
            NotificationFacade::send($users, new static($agent->key, $event, $title, $text, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function via(object $notifiable): array
    {
        return setting('ai.notify_email', false) && config('mail.default') !== 'log' ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title.' – '.setting('site.name', 'EXYU RADIO'))
            ->greeting('Zdravo '.$notifiable->name.',')->line($this->text)->action('Otvori', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'ai_'.$this->event, 'agent' => $this->agent, 'title' => $this->title, 'text' => $this->text, 'url' => $this->url, 'flagged' => $this->event !== 'drafts'];
    }
}
