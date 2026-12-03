<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListenerResetPassword extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loc = array_key_exists($notifiable->locale, config('exyu.locales')) ? $notifiable->locale : config('exyu.default_locale');
        $url = route($loc.'.account.reset', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)->locale($notifiable->locale)
            ->subject(__('Nova lozinka').' – '.setting('site.name', 'EXYU RADIO'))
            ->greeting(__('Zdravo').' '.$notifiable->name.',')
            ->line(__('Primili smo zahtev za promenu lozinke vašeg naloga.'))
            ->action(__('Postavi novu lozinku'), $url)
            ->line(__('Link važi 60 minuta. Ako niste tražili promenu, zanemarite ovu poruku.'));
    }
}
