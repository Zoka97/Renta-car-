<x-layouts.site>
    @include('site.partials.history-nav')
    <section class="container-x max-w-3xl py-10">
        <p class="section-kicker mb-3">{{ __('Kviz') }}@if($quiz->decade) · {{ $quiz->decade }}-e @endif</p>
        <h1 class="section-title !text-[clamp(2.4rem,5vw,4rem)]">{{ $quiz->t('title') }}</h1>
        @if ($quiz->t('description'))<p class="mt-3 text-silver">{{ $quiz->t('description') }}</p>@endif

        @if ($result)
            <div class="card mt-8 p-6 text-center" role="status">
                <p class="text-xs uppercase tracking-widest text-muted">{{ __('Vaš rezultat') }}</p>
                <p class="mt-2 font-display text-6xl text-accent">{{ $result['score'] }}/{{ $result['total'] }}</p>
                @if ($result['avg'] !== null)<p class="mt-2 text-sm text-muted">{{ __('Prosečan rezultat svih igrača: :avg% (:n igranja)', ['avg' => $result['avg'], 'n' => $result['plays']]) }}</p>@endif
                <a href="{{ $quiz->url() }}" wire:navigate class="btn btn-ghost mt-4 px-5 py-2 text-sm">{{ __('Igraj ponovo') }}</a>
            </div>
        @endif

        <form method="POST" action="{{ lroute('quiz.submit', ['slug' => $quiz->slug]) }}" class="mt-8 space-y-5">
            @csrf
            @foreach ($quiz->questions as $i => $q)
                @php $row = $result['rows'][$q->id] ?? null; @endphp
                <fieldset class="card p-5">
                    <legend class="sr-only">{{ __('Pitanje') }} {{ $i + 1 }}</legend>
                    <p class="font-semibold text-cream"><span class="mr-2 font-mono text-xs text-muted">{{ $i + 1 }}.</span>{{ $q->t('question') }}</p>
                    <div class="mt-3 grid gap-2">
                        @foreach ($q->answers() as $n => $answer)
                            @php $val = $n + 1; $isCorrect = $row && $val === (int) $q->correct; $isWrongPick = $row && $row['given'] === $val && ! $row['ok']; @endphp
                            <label @class(['flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-2.5 text-sm transition', 'border-line hover:border-accent' => ! $row, 'border-green-500/60 bg-green-500/10' => $isCorrect, 'border-red-500/60 bg-red-500/10' => $isWrongPick, 'border-line opacity-70' => $row && ! $isCorrect && ! $isWrongPick])>
                                <input type="radio" name="answers[{{ $q->id }}]" value="{{ $val }}" @checked($row && $row['given'] === $val) @disabled($row) class="accent-[var(--c-accent)]">
                                <span class="text-silver">{{ $answer }}</span>
                                @if ($isCorrect)<span class="ml-auto text-xs text-green-400">{{ __('Tačno') }}</span>@elseif ($isWrongPick)<span class="ml-auto text-xs text-red-400">{{ __('Netačno') }}</span>@endif
                            </label>
                        @endforeach
                    </div>
                    @if ($row && $q->t('explanation'))<p class="mt-3 text-sm text-muted">{{ $q->t('explanation') }}</p>@endif
                </fieldset>
            @endforeach
            @unless ($result)<button class="btn btn-primary w-full py-3">{{ __('Proveri odgovore') }}</button>@endunless
        </form>
    </section>
</x-layouts.site>
