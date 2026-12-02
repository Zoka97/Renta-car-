<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewsletterConfirm extends Mailable
{
    public function __construct(public Subscriber $subscriber) {}

    public function envelope(): Envelope
    {
        $en = $this->subscriber->locale === 'en';

        return new Envelope(subject: ($en ? 'Confirm your subscription – ' : 'Potvrdite prijavu – ').setting('site.name', 'EXYU RADIO'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.newsletter-confirm', with: [
            'url' => route('newsletter.confirm', $this->subscriber->token),
            'en' => $this->subscriber->locale === 'en',
        ]);
    }
}
