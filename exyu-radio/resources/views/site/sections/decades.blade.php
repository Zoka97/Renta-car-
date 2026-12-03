@php $decs = module_enabled('retro_features') ? \App\Http\Controllers\Site\EncyclopediaController::decadesWithData() : []; @endphp
@if ($decs)
<section class="container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Putovanje kroz vreme')" :title="$section->t('title') ?: __('Decenije')" />
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($decs as $d)
            <a href="{{ lroute('decade', ['decade' => $d]) }}" wire:navigate class="card card-hover group relative block overflow-hidden p-6">
                <span class="absolute -right-2 -top-4 font-display text-[6rem] leading-none text-cream/[.05]">{{ substr($d, 2) }}</span>
                <p class="font-display text-5xl text-accent">{{ $d }}<span class="text-cream">-e</span></p>
                <p class="mt-2 text-xs uppercase tracking-widest text-muted group-hover:text-cream">{{ __('Istraži') }} →</p>
            </a>
        @endforeach
    </div>
</section>
@endif
