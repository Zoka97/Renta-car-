{{-- 2.8.0: „Muzičke želje i pozdravi“ – the latest approved messages and requests next to ONE form (request or greeting). --}}
@php $req = module_enabled('requests'); $feed = module_enabled('live_feed'); @endphp
@if ($req || $feed)
<section class="container-x py-14" id="zelje" aria-labelledby="cm-{{ $section->id }}" data-community>
    <x-section-header :kicker="$section->t('subtitle') ?: __('Uživo od slušalaca')" :title="$section->t('title') ?: __('Muzičke želje i pozdravi')" id="cm-{{ $section->id }}" />
    <div class="grid gap-8 {{ $feed ? 'md:grid-cols-[1.25fr_1fr] md:gap-6 lg:gap-8' : '' }}">
        @if ($feed)
            <div class="min-w-0"><livewire:live-feed :limit="(int) $section->setting('count', 3)" :more-url="lroute('messages')" /></div>
        @endif
        <div class="card h-fit p-6" x-data="{ tab: @js($req ? 'request' : 'greeting') }" @exyu-open-form.window="tab = $event.detail.tab || $event.detail; $el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
            <h3 class="font-display text-3xl text-cream">{{ __('Pošaljite želju ili pozdrav') }}</h3>
            <p class="mb-5 mt-1 text-sm text-muted">{{ __('Objavljuje se nakon odobrenja moderatora.') }}</p>
            @if ($req && $feed)
                <div class="mb-5 flex flex-wrap gap-2" role="tablist">
                    <button type="button" role="tab" class="tab-pill" :class="tab === 'request' && 'is-on'" :aria-selected="(tab === 'request').toString()" @click="tab = 'request'">♪ {{ __('Muzička želja') }}</button>
                    <button type="button" role="tab" class="tab-pill" :class="tab === 'greeting' && 'is-on'" :aria-selected="(tab === 'greeting').toString()" @click="tab = 'greeting'">✉ {{ __('Pozdrav ili posveta') }}</button>
                </div>
            @endif
            @if ($req)<div x-show="tab === 'request'" role="tabpanel"><livewire:request-form :compact="false" :progressive="true" /></div>@endif
            @if ($feed)<div x-show="tab === 'greeting'" x-cloak role="tabpanel"><livewire:message-form /></div>@endif
        </div>
    </div>
</section>
@endif
