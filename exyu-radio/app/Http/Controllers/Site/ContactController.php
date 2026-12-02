<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SeoManager;

class ContactController extends Controller
{
    public function show(SeoManager $seo)
    {
        $seo->title(__('Kontakt'))->description(__('Kontaktirajte ExYu Radio – pitanja, saradnja i oglašavanje.'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb(__('Kontakt'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('contact', [], $l)])->all());

        return view('site.contact');
    }
}
