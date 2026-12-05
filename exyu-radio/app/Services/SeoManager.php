<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Collects SEO data for the current request and renders head tags + JSON-LD. */
class SeoManager
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $canonical = null;

    public ?string $image = null;

    public string $type = 'website';

    public bool $index = true;

    public bool $follow = true;

    public ?string $focusKeyword = null;

    public array $alternates = [];

    public array $breadcrumbs = [];

    public array $schema = [];

    public ?string $publishedTime = null;

    public ?string $modifiedTime = null;

    public function title(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function description(?string $d): static
    {
        $this->description = $d ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($d))), 300, '…') : null;

        return $this;
    }

    public function image(?string $url): static
    {
        $this->image = $url;

        return $this;
    }

    public function alternates(array $byLocale): static
    {
        $this->alternates = array_filter($byLocale);

        return $this;
    }

    public function breadcrumb(string $name, ?string $url = null): static
    {
        $this->breadcrumbs[] = ['name' => $name, 'url' => $url];

        return $this;
    }

    public function noindex(): static
    {
        $this->index = false;

        return $this;
    }

    public function addSchema(array $schema): static
    {
        $this->schema[] = $schema;

        return $this;
    }

    /** Applies per-locale SEO metadata saved in the CMS. */
    public function fromModel(Model $model, ?string $fallbackTitle = null, ?string $fallbackDescription = null): static
    {
        $this->title($fallbackTitle)->description($fallbackDescription);
        if (method_exists($model, 'seoFor') && ($meta = $model->seoFor())) {
            $this->title = $meta->title ?: $this->title;
            if ($meta->description) {
                $this->description($meta->description);
            }
            $this->canonical = $meta->canonical_url ?: $this->canonical;
            $this->index = $meta->robots_index;
            $this->follow = $meta->robots_follow;
            $this->focusKeyword = $meta->focus_keyword;
            if ($meta->og_image_media_id && ($img = $meta->ogImage)) {
                $this->image = $img->url();
            }
        }

        return $this;
    }

    public function fullTitle(): string
    {
        $site = (string) setting('site.name', 'EXYU RADIO');
        if (! $this->title) {
            return $site.' – '.tsetting('site.tagline', 'Zvuk koji nikada ne prolazi.');
        }

        return Str::contains($this->title, $site) ? $this->title : $this->title.' | '.$site;
    }

    public function metaDescription(): string
    {
        return $this->description ?: (string) tsetting('seo.default_description', '');
    }

    public function imageUrl(): string
    {
        return $this->image ?: brand_asset('seo.default_og_image', 'brand/og-default.png');
    }

    /** 2.8.0: the built-in 1200×630 share image is used (its size is known, so it can be announced). */
    public function usesDefaultImage(): bool
    {
        return ! $this->image && ! setting('seo.default_og_image');
    }

    public function canonicalUrl(): string
    {
        return $this->canonical ?: url()->current();
    }

    public function robots(): string
    {
        if (! setting('seo.allow_indexing', true)) {
            return 'noindex, nofollow';
        }

        return ($this->index ? 'index' : 'noindex').', '.($this->follow ? 'follow' : 'nofollow');
    }

    public function organizationSchema(): array
    {
        $social = array_values(array_filter([
            setting('social.facebook'), setting('social.instagram'), setting('social.youtube'),
            setting('social.tiktok'), setting('social.x'),
        ]));

        return [
            '@context' => 'https://schema.org',
            '@type' => ['RadioStation', 'Organization'],
            '@id' => url('/').'#organization',
            'name' => setting('site.name', 'EXYU RADIO'),
            'slogan' => tsetting('site.tagline'),
            'url' => url('/'),
            'logo' => brand_asset('brand.logo_square', 'brand/logo-square-dark.png'),
            'image' => $this->imageUrl(),
            'description' => tsetting('seo.default_description'),
            'email' => setting('contact.email') ?: null,
            'sameAs' => $social ?: null,
            'genre' => ['Pop', 'Rock', 'Evergreen', 'ExYu'],
            'areaServed' => 'Worldwide',
            'potentialAction' => ['@type' => 'ListenAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => lroute('live')], 'expectsAcceptanceOf' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'EUR']],
        ];
    }

    public function articleSchema(Article $a): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => Str::limit((string) $a->t('title'), 110, ''),
            'description' => $this->metaDescription(),
            'image' => $a->cover ? [$a->cover->url()] : [$this->imageUrl()],
            'datePublished' => $a->published_at?->toIso8601String(),
            'dateModified' => $a->updated_at?->toIso8601String(),
            'author' => $a->author ? ['@type' => 'Person', 'name' => $a->author->name] : null,
            'publisher' => ['@id' => url('/').'#organization'],
            'mainEntityOfPage' => $a->url(),
            'inLanguage' => config('exyu.locales.'.app()->getLocale().'.hreflang'),
        ]);
    }

    public function breadcrumbSchema(): ?array
    {
        if (count($this->breadcrumbs) < 2) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($b, $i) => array_filter([
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $b['name'], 'item' => $b['url'],
            ]))->all(),
        ];
    }

    public function allSchema(): array
    {
        return array_values(array_filter(array_merge([$this->organizationSchema(), $this->breadcrumbSchema()], $this->schema)));
    }
}
