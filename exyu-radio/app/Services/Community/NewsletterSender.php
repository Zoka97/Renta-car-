<?php

namespace App\Services\Community;

use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use App\Services\NotificationCenter;
use Illuminate\Support\Facades\Mail;

/**
 * Sends newsletter campaigns in small batches from the scheduler (one batch per minute), so shared hosting limits
 * are respected and an interrupted run continues where it stopped (last_subscriber_id).
 */
class NewsletterSender
{
    public static function mailConfigured(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    public function start(NewsletterCampaign $c): void
    {
        $c->forceFill(['status' => 'sending', 'started_at' => now(), 'recipients' => $c->audience()->count(), 'sent_count' => 0, 'failed_count' => 0, 'last_subscriber_id' => 0, 'last_error' => null])->save();
    }

    /** Process due campaigns. Returns the number of emails sent. */
    public function tick(?int $batch = null): int
    {
        NewsletterCampaign::where('status', 'scheduled')->where('scheduled_at', '<=', now())->get()->each(fn ($c) => $this->start($c));
        $batch ??= max(1, min(500, (int) setting('newsletter.batch_size', 50)));
        $sent = 0;
        foreach (NewsletterCampaign::where('status', 'sending')->orderBy('started_at')->get() as $c) {
            $sent += $this->batch($c, $batch - $sent);
            if ($sent >= $batch) {
                break;
            }
        }

        return $sent;
    }

    public function batch(NewsletterCampaign $c, int $size): int
    {
        $subs = $c->audience()->where('id', '>', $c->last_subscriber_id)->orderBy('id')->limit($size)->get();
        if ($subs->isEmpty()) {
            $c->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            NotificationCenter::send('newsletter_done', sr_text('Newsletter je poslat'), sr_text('„:subject“: poslato :sent_count, neuspešno :failed_count.', ['subject' => $c->subject, 'sent_count' => $c->sent_count, 'failed_count' => $c->failed_count]), route('admin.newsletter.show', $c), 'nl-'.$c->id, 1);

            return 0;
        }
        $sent = 0;
        $errorsInRow = 0;
        foreach ($subs as $s) {
            try {
                Mail::to($s->email)->send(new NewsletterCampaignMail($c, $s));
                $c->sent_count++;
                $sent++;
                $errorsInRow = 0;
            } catch (\Throwable $e) {
                $c->failed_count++;
                $c->last_error = mb_substr($e->getMessage(), 0, 500);
                if (++$errorsInRow >= 5) {
                    // The mail server refuses everything: stop instead of burning through the list.
                    $c->last_subscriber_id = $s->id;
                    $c->status = 'failed';
                    $c->save();
                    NotificationCenter::send('newsletter_done', sr_text('Slanje newslettera je prekinuto'), '„'.$c->subject.'“: '.$c->last_error, route('admin.newsletter.show', $c), 'nl-fail-'.$c->id, 60);

                    return $sent;
                }
            }
            $c->last_subscriber_id = $s->id;
        }
        $c->save();

        return $sent;
    }
}
