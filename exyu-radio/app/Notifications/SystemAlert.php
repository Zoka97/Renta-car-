<?php

namespace App\Notifications;

use App\Services\NotificationCenter;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Generic Control Center notification (stream problems, system errors, backups, workflow, AI tasks…). */
class SystemAlert extends Notification
{
    public function __construct(public string $event, public string $title, public string $text, public string $url, public string $priority = 'normal') {}

    public function via(object $notifiable): array
    {
        return NotificationCenter::channels($this->event);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(($this->priority === 'critical' ? '[KRITIČNO] ' : '').$this->title.' – '.setting('site.name', 'EXYU RADIO'))
            ->greeting('Zdravo '.$notifiable->name.',')
            ->line($this->text)
            ->action('Otvori u administraciji', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'kind' => $this->event, 'priority' => $this->priority, 'title' => $this->title, 'text' => $this->text, 'url' => $this->url,
            'flagged' => in_array($this->priority, ['high', 'critical'], true)];
    }
}
