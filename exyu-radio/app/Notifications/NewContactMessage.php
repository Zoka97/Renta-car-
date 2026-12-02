<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;

class NewContactMessage extends Notification
{
    public function __construct(public ContactMessage $message) {}

    public static function dispatchToStaff(ContactMessage $m): void
    {
        try {
            $users = User::where('is_active', true)->with('roles.permissions')->get()->filter(fn ($u) => $u->hasPermission('contact.view'));
            NotificationFacade::send($users, new static($m));
            $extra = array_filter(array_map('trim', explode(',', (string) setting('contact.notify_emails'))), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
            if ($extra && config('mail.default') !== 'log') {
                NotificationFacade::route('mail', $extra)->notify(new static($m));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? (config('mail.default') !== 'log' ? ['database', 'mail'] : ['database']) : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kontakt forma: '.($this->message->subject ?: Str::limit($this->message->message, 40)))
            ->replyTo($this->message->email, $this->message->name)
            ->line('Od: '.$this->message->name.' <'.$this->message->email.'>')
            ->line(Str::limit($this->message->message, 1500))
            ->action('Otvori u administraciji', route('admin.contact.show', $this->message));
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => 'contact', 'id' => $this->message->id, 'title' => 'Nova kontakt poruka', 'text' => $this->message->name.': '.Str::limit($this->message->message, 120), 'url' => route('admin.contact.show', $this->message)];
    }
}
