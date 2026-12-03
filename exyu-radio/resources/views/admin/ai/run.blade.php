<x-admin.layout :title="__('AI aktivnost #:id', ['id' => $run->id])">
    <div class="a-card mb-5 p-5 text-sm">
        <dl class="grid gap-3 sm:grid-cols-3">
            <div><dt class="text-xs text-muted">{{ __('Agent / zadatak') }}</dt><dd class="text-cream">{{ $run->agent }} · {{ $run->task }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('Status') }}</dt><dd class="text-cream">{{ $run->status }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('Pokrenuo') }}</dt><dd class="text-cream">{{ $run->user?->name ?? 'automatski' }} · {{ $run->created_at->format('d.m.Y H:i:s') }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('Model') }}</dt><dd class="text-cream">{{ $run->model ?: '—' }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('Tokeni / pretrage') }}</dt><dd class="text-cream">{{ number_format($run->input_tokens) }} {{ __('ulaz · :run izlaz · :web_searches pretraga', ['run' => number_format($run->output_tokens), 'web_searches' => $run->web_searches]) }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('Cena / trajanje') }}</dt><dd class="text-cream">${{ number_format((float) $run->cost_usd, 5) }} · {{ $run->duration_ms ? round($run->duration_ms / 1000, 1).' s' : '—' }}</dd></div>
        </dl>
        @if ($run->summary)<p class="mt-4 text-cream">{{ $run->summary }}</p>@endif
        @if ($run->error)<p class="mt-4 rounded bg-red-900/30 p-3 text-red-200">{{ $run->error }}</p>@endif
    </div>
    @if ($drafts->isNotEmpty())
        <div class="a-card mb-5 p-5"><h2 class="mb-2 font-display text-lg text-cream">{{ __('Napravljeni nacrti') }}</h2>
            <ul class="text-sm">@foreach ($drafts as $d)<li><a class="text-accent" href="{{ route('admin.ai.drafts.show', $d) }}">#{{ $d->id }} {{ $d->title() }}</a> – {{ __((string) (\App\Models\AiDraft::STATUSES[$d->status] ?? $d->status)) }}</li>@endforeach</ul></div>
    @endif
    @if ($decisions->isNotEmpty())
        <div class="a-card mb-5 p-5"><h2 class="mb-2 font-display text-lg text-cream">{{ __('Odluke') }}</h2>
            <ul class="text-sm">@foreach ($decisions as $d)<li>{{ __((string) ($d->label())) }} – {{ $d->reason }}</li>@endforeach</ul></div>
    @endif
    <h2 class="mb-3 font-display text-xl text-cream">{{ __('Istorija razgovora sa modelom') }}</h2>
    @forelse ((array) $run->transcript as $i => $t)
        <div class="a-card mb-4 p-4 text-sm">
            <p class="mb-2 text-xs text-muted">{{ __('Korak :i · :t · :t2 · izvora:', ['i' => $i + 1, 't' => $t['at'] ?? '', 't2' => $t['model'] ?? '']) }} {{ $t['sources'] ?? 0 }}</p>
            <details><summary class="cursor-pointer text-accent">{{ __('Upit') }}</summary><pre class="mt-2 whitespace-pre-wrap text-xs text-muted">{{ $t['prompt'] ?? '' }}</pre></details>
            <details class="mt-2" open><summary class="cursor-pointer text-accent">{{ __('Odgovor') }}</summary><pre class="mt-2 whitespace-pre-wrap text-xs text-cream">{{ $t['response'] ?? '' }}</pre></details>
        </div>
    @empty
        <p class="text-sm text-muted">{{ __('Nema poziva modelu u ovoj aktivnosti (npr. odluka doneta samo pravilima ili je agent bio blokiran).') }}</p>
    @endforelse
</x-admin.layout>
