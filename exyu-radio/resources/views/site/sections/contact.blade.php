@php $socials = array_filter(['facebook' => setting('social.facebook'), 'instagram' => setting('social.instagram'), 'youtube' => setting('social.youtube'), 'tiktok' => setting('social.tiktok'), 'x' => setting('social.x'), 'viber' => setting('social.viber')]); @endphp
<section class="container-x py-14">
    <div class="card grid gap-8 overflow-hidden p-8 md:grid-cols-2 md:p-12">
        <div>
            <p class="section-kicker mb-3">{{ __('Kontakt') }}</p>
            <h2 class="section-title">{{ $section->t('title') ?: __('Kontakt i mreže') }}</h2>
            <p class="mt-4 text-sm text-muted">{{ $section->t('subtitle') ?: __('Pratite ExYu Radio na društvenim mrežama i pišite nam.') }}</p>
            <a href="{{ lroute('contact') }}" wire:navigate class="btn btn-accent mt-6">{{ __('Pišite nam') }}</a>
        </div>
        <div class="grid content-center gap-3">
            @if (setting('contact.email'))<a href="mailto:{{ setting('contact.email') }}" class="flex items-center gap-3 text-cream hover:text-accent"><span class="key h-10 w-10">@</span>{{ setting('contact.email') }}</a>@endif
            @if (setting('contact.phone'))<a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact.phone')) }}" class="flex items-center gap-3 text-cream hover:text-accent"><span class="key h-10 w-10">☎</span>{{ setting('contact.phone') }}</a>@endif
            @if ($socials)
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($socials as $net => $url)<a href="{{ $url }}" target="_blank" rel="noopener me" class="btn btn-ghost px-4 py-2 text-xs"><x-social-icon :name="$net" class="h-4 w-4" /> {{ ucfirst($net) }}</a>@endforeach
                </div>
            @elseif (! setting('contact.email') && ! setting('contact.phone'))
                <p class="text-sm text-muted">{{ __('Kontakt podaci uskoro.') }}</p>
            @endif
        </div>
    </div>
</section>
