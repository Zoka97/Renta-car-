<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the previous address when the e-mail of an admin account is changed. */
class EmailChangedNotice extends Notification
{
    public function __construct(public string $name, public string $newEmail, public string $ip) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Email administratorskog naloga je promenjen – '.setting('site.name', 'EXYU RADIO'))
            ->greeting('Zdravo '.$this->name.',')
            ->line('Email adresa vašeg administratorskog naloga promenjena je u: '.$this->newEmail.' (IP adresa: '.$this->ip.').')
            ->line('Ako ovu promenu niste napravili vi, odmah se obratite vlasniku sajta ili Super Adminu.');
    }
}
