<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;

class NewsletterController extends Controller
{
    public function confirm(string $token)
    {
        $s = Subscriber::where('token', $token)->firstOrFail();
        $s->update(['status' => 'confirmed', 'confirmed_at' => now(), 'unsubscribed_at' => null]);
        app()->setLocale($s->locale);

        return view('site.notice', ['title' => __('Prijava potvrđena'), 'text' => __('Hvala! Uspešno ste se prijavili na ExYu Radio newsletter.'), 'unsubscribe' => route('newsletter.unsubscribe', $s->token)]);
    }

    public function unsubscribe(string $token)
    {
        $s = Subscriber::where('token', $token)->firstOrFail();
        $s->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        app()->setLocale($s->locale);

        return view('site.notice', ['title' => __('Odjava'), 'text' => __('Odjavljeni ste sa newslettera.')]);
    }
}
