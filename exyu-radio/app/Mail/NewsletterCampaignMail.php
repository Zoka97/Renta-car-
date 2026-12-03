<?php

namespace App\Mail;

use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class NewsletterCampaignMail extends Mailable
{
    public function __construct(public NewsletterCampaign $campaign, public ?Subscriber $subscriber = null, public bool $test = false) {}

    public function envelope(): Envelope
    {
        $from = setting('newsletter.from_name') ?: null;

        return new Envelope(
            subject: ($this->test ? '[TEST] ' : '').$this->campaign->subject,
            from: $from ? new Address(config('mail.from.address'), $from) : null,
        );
    }

    public function headers(): Headers
    {
        return $this->subscriber ? new Headers(text: [
            'List-Unsubscribe' => '<'.route('newsletter.unsubscribe', $this->subscriber->token).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]) : new Headers;
    }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter-campaign', with: [
            'c' => $this->campaign,
            'unsubscribe' => $this->subscriber ? route('newsletter.unsubscribe', $this->subscriber->token) : null,
            'en' => ($this->subscriber?->locale ?? $this->campaign->locale) === 'en',
        ]);
    }
}
