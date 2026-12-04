<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x py-10">
        <p class="section-kicker mb-3">{{ __('Proverite znanje') }}</p>
        <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ __('ExYu muzički kvizovi') }}</h1>
        @if ($quizzes->isEmpty())
            <x-empty-state class="mt-8" :text="__('Kvizovi uskoro.')" />
        @else
            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($quizzes as $q)
                    <a href="{{ $q->url() }}" wire:navigate class="card card-hover block p-6">
                        @if ($q->decade)<p class="font-display text-4xl text-accent">{{ $q->decade }}-e</p>@endif
                        <h2 class="mt-1 text-xl font-semibold text-cream">{{ $q->t('title') }}</h2>
                        @if ($q->t('description'))<p class="mt-2 text-sm text-silver">{{ $q->t('description') }}</p>@endif
                        <p class="mt-4 text-xs text-muted">{{ trans_choice(':count pitanje|:count pitanja|:count pitanja', $q->questions_count) }} · {{ trans_choice('odigran :count put|odigran :count puta|odigran :count puta', $q->attempts_count) }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.site>
