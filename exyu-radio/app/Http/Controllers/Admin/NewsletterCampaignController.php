<?php

namespace App\Http\Controllers\Admin;

use App\Mail\NewsletterCampaignMail;
use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use App\Services\Community\NewsletterSender;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class NewsletterCampaignController extends CrudController
{
    protected string $model = NewsletterCampaign::class;

    protected string $route = 'newsletter';

    protected string $title = 'Newsletter kampanje';

    protected string $singular = 'kampanja';

    protected array $searchable = ['subject'];

    protected function fields(?Model $item): array
    {
        abort_if($item?->exists && ! $item->isEditable(), 403, __('Kampanja koja se šalje ili je poslata ne može se menjati.'));
        $locales = ['' => 'Svi potvrđeni pretplatnici'] + collect(config('exyu.locales'))->mapWithKeys(fn ($l, $k) => [$k => 'Samo jezik: '.$l['native']])->all();

        return [
            ['type' => 'view', 'view' => 'admin.community.newsletter-status'],
            ['name' => 'subject', 'label' => 'Naslov (subject)', 'required' => true, 'rules' => 'required|string|max:200'],
            ['name' => 'preheader', 'label' => 'Kratak uvod (prikazuje se u listi emailova)', 'rules' => 'nullable|string|max:200'],
            ['name' => 'locale', 'label' => 'Primaoci', 'type' => 'select', 'options' => $locales, 'required' => true, 'rules' => 'nullable|in:'.implode(',', array_keys(config('exyu.locales'))), 'span' => ''],
            ['name' => 'body', 'label' => 'Sadržaj', 'type' => 'richtext', 'required' => true, 'rules' => 'required|string|max:200000'],
        ];
    }

    protected function fillData(Model $item, array $data, Request $request): void
    {
        parent::fillData($item, $data, $request);
        $item->locale = $data['locale'] ?: null;
        $item->body = app(\App\Services\HtmlSanitizer::class)->clean($data['body']);
        $item->created_by ??= $request->user()->id;
    }

    protected function columns(): array
    {
        return ['subject' => 'Naslov', 'status' => 'Status', 'audience' => 'Primaoci', 'progress' => 'Poslato', 'when' => 'Vreme'];
    }

    protected function column(Model $item, string $key): mixed
    {
        return match ($key) {
            'subject' => '<a class="text-accent" href="'.route('admin.newsletter.show', $item).'">'.e($item->subject).'</a>',
            'status' => '<span class="badge '.match ($item->status) { 'sent' => 'badge-green', 'sending' => 'badge-blue', 'scheduled' => 'badge-gold', 'failed' => 'badge-red', default => 'badge-gray' }.'">'.e(NewsletterCampaign::STATUSES[$item->status] ?? $item->status).'</span>',
            'audience' => $item->locale ? strtoupper($item->locale) : 'svi',
            'progress' => $item->status === 'draft' ? '—' : $item->sent_count.' / '.$item->recipients.($item->failed_count ? ' <span class="text-red-400">('.$item->failed_count.' neuspešno)</span>' : ''),
            'when' => e(($item->sent_at ?? $item->scheduled_at ?? $item->updated_at)?->format('d.m.Y H:i')),
            default => parent::column($item, $key),
        };
    }

    protected function beforeDelete(Model $item): ?string
    {
        return $item->status === 'sending' ? 'Kampanja se upravo šalje. Prvo je zaustavite.' : null;
    }

    public function show(NewsletterCampaign $newsletter)
    {
        return view('admin.community.newsletter-show', ['c' => $newsletter, 'audience' => $newsletter->audience()->count(), 'mailOk' => NewsletterSender::mailConfigured()]);
    }

    public function test(Request $request, NewsletterCampaign $newsletter)
    {
        $to = $request->validate(['email' => 'required|email'])['email'];
        try {
            Mail::to($to)->send(new NewsletterCampaignMail($newsletter, null, true));
        } catch (\Throwable $e) {
            return back()->with('error', __('Test nije poslat: :e', ['e' => mb_substr($e->getMessage(), 0, 200)]));
        }

        return back()->with('success', __('Test email je poslat na :to.:value', ['to' => $to, 'value' => (NewsletterSender::mailConfigured() ? '' : __(' Pažnja: email nije podešen (mailer „:value“) – poruka je samo upisana u log.', ['value' => config('mail.default')]))]));
    }

    public function send(Request $request, NewsletterCampaign $newsletter, NewsletterSender $sender)
    {
        abort_unless($newsletter->isEditable(), 422);
        $data = $request->validate(['when' => 'required|in:now,later', 'scheduled_at' => 'required_if:when,later|nullable|date|after:now']);
        if (! NewsletterSender::mailConfigured()) {
            return back()->with('error', __('Email nije podešen (Podešavanja › Email/SMTP). Kampanja nije pokrenuta.'));
        }
        if ($newsletter->audience()->count() === 0) {
            return back()->with('error', __('Nema potvrđenih pretplatnika za izabrane primaoce.'));
        }
        if ($data['when'] === 'later') {
            $newsletter->forceFill(['status' => 'scheduled', 'scheduled_at' => $data['scheduled_at']])->save();
            Audit::log('newsletter.scheduled', $newsletter, $newsletter->subject);

            return back()->with('success', __('Kampanja je zakazana za :newsletter.', ['newsletter' => $newsletter->scheduled_at->format('d.m.Y H:i')]));
        }
        $sender->start($newsletter);
        Audit::log('newsletter.started', $newsletter, $newsletter->subject.' → '.$newsletter->recipients);

        return back()->with('success', __('Slanje je pokrenuto: :recipients primalaca, u serijama od :value u minuti (potreban je cron).', ['recipients' => $newsletter->recipients, 'value' => (int) setting('newsletter.batch_size', 50)]));
    }

    public function stop(NewsletterCampaign $newsletter)
    {
        if (in_array($newsletter->status, ['sending', 'scheduled', 'failed'], true)) {
            $newsletter->forceFill(['status' => $newsletter->sent_count ? 'failed' : 'draft', 'last_error' => $newsletter->sent_count ? 'Zaustavljeno ručno.' : null])->save();
            Audit::log('newsletter.stopped', $newsletter, $newsletter->subject);
        }

        return back()->with('success', __('Slanje je zaustavljeno.'));
    }

    public function resume(NewsletterCampaign $newsletter)
    {
        abort_unless($newsletter->status === 'failed', 422);
        $newsletter->forceFill(['status' => 'sending', 'last_error' => null])->save();

        return back()->with('success', __('Slanje se nastavlja od mesta gde je stalo (bez dupliranja).'));
    }

    public function duplicate(NewsletterCampaign $newsletter)
    {
        $copy = NewsletterCampaign::create(['subject' => $newsletter->subject.' (kopija)', 'preheader' => $newsletter->preheader, 'body' => $newsletter->body, 'locale' => $newsletter->locale, 'status' => 'draft', 'created_by' => auth()->id()]);

        return redirect()->route('admin.newsletter.edit', $copy)->with('success', __('Napravljena je kopija kao nacrt.'));
    }
}
