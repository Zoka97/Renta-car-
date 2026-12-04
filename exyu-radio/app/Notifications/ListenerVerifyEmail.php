<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ListenerVerifyEmail extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function url(object $listener): string
    {
        $loc = array_key_exists($listener->locale, config('exyu.locales')) ? $listener->locale : config('exyu.default_locale');

        return URL::temporarySignedRoute($loc.'.account.verify', now()->addHours(48), ['id' => $listener->id, 'hash' => sha1($listener->getEmailForVerification())]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $site = setting('site.name', 'EXYU RADIO');

        return (new MailMessage)->locale($notifiable->locale)
            ->subject(__('Potvrdite email adresu').' – '.$site)
            ->greeting(__('Zdravo').' '.$notifiable->name.',')
            ->line(__('Hvala na registraciji. Kliknite na dugme da potvrdite email adresu i aktivirate nalog.'))
            ->action(__('Potvrdi email adresu'), self::url($notifiable))
            ->line(__('Link važi 48 sati. Ako niste napravili nalog, zanemarite ovu poruku.'));
    }
}
