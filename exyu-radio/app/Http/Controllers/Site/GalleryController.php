<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Services\SeoManager;

class GalleryController extends Controller
{
    public function show(string $slug, SeoManager $seo)
    {
        $gallery = Gallery::where('slug', $slug)->where('is_published', true)->with('media')->firstOrFail();
        $seo->title($gallery->t('title'))->description($gallery->t('description'))
            ->breadcrumb(__('Početna'), lroute('home'))->breadcrumb($gallery->t('title'))
            ->alternates(collect(locales())->mapWithKeys(fn ($l) => [$l => lroute('gallery', ['slug' => $slug], $l)])->all());
        if ($first = $gallery->media->first()) {
            $seo->image($first->url());
        }

        return view('site.gallery', compact('gallery'));
    }
}
