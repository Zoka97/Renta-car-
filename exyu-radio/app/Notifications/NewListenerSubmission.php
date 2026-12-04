<?php

namespace App\Notifications;

use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Services\NotificationCenter;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;

/** Notifies moderators (database + email) about a new listener message or song request. */
class NewListenerSubmission extends Notification
{
    public function __construct(public ListenerMessage|MusicRequest $item) {}

    public static function dispatchToModerators(ListenerMessage|MusicRequest $item): void
    {
        try {
            $event = $item instanceof MusicRequest ? 'request_new' : 'message_new';
            if (! NotificationCenter::enabled($event)) {
                return;
            }
            NotificationFacade::send(NotificationCenter::recipients($event), new static($item));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function via(object $notifiable): array
    {
        // Email only for items still waiting for moderation and when moderation emails are switched on.
        $mail = setting('moderation.notify_email', true) && $this->item->status === 'pending';

        return NotificationCenter::channels($this->item instanceof MusicRequest ? 'request_new' : 'message_new', $mail);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isReq = $this->item instanceof MusicRequest;

        return (new MailMessage)
            ->subject(($isReq ? 'Nova muzička želja' : 'Nova poruka slušaoca').' – '.setting('site.name', 'EXYU RADIO'))
            ->greeting('Zdravo '.$notifiable->name.',')
            ->line($isReq ? "{$this->item->name} želi: {$this->item->artist_name} – {$this->item->track_title}" : "{$this->item->name}: ".Str::limit($this->item->message, 200))
            ->when($this->item->is_flagged, fn ($m) => $m->line('⚠ Označeno: '.$this->item->flag_reason))
            ->action('Otvori moderaciju', route('admin.moderation.index', $isReq ? 'requests' : 'messages'));
    }

    public function toArray(object $notifiable): array
    {
        $isReq = $this->item instanceof MusicRequest;

        return [
            'kind' => $isReq ? 'request' : 'message',
            'event' => $isReq ? 'request_new' : 'message_new',
            'priority' => $this->item->is_flagged ? 'high' : NotificationCenter::rule($isReq ? 'request_new' : 'message_new')['priority'],
            'id' => $this->item->id,
            'title' => $isReq ? 'Nova muzička želja' : 'Nova poruka slušaoca',
            'text' => $isReq ? "{$this->item->name}: {$this->item->artist_name} – {$this->item->track_title}" : "{$this->item->name}: ".Str::limit($this->item->message, 120),
            'flagged' => (bool) $this->item->is_flagged,
            'url' => route('admin.moderation.index', $isReq ? 'requests' : 'messages'),
        ];
    }
}
