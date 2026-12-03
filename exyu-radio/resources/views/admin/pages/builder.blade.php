<x-admin.layout :title="__('Graditelj stranica')" :subtitle="__('Vizuelni drag & drop editor stranica: blokovi se dodaju, prevlače i uređuju posebno za svaki jezik, uz autosave, revizije i pregled pre objave.')">
    <div class="grid gap-4 lg:grid-cols-3">
        <section class="a-card a-card-pad lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="stat-label flex-1">{{ __('Nedavno uređivane stranice') }}</h2>
                <a href="{{ route('admin.pages.create') }}" class="a-btn a-btn-primary a-btn-sm">{{ __('+ Nova stranica u builder-u') }}</a>
            </div>
            <ul class="mt-3 divide-y divide-[var(--a-line)]">
                @forelse ($recent as $p)
                    <li class="flex flex-wrap items-center gap-3 py-2 text-sm">
                        <span class="min-w-0 flex-1"><span class="block truncate text-cream">{{ $p->t('title') ?: __('(bez naslova)') }}</span><span class="text-[11px] text-muted">{{ count($p->blocks[config('exyu.default_locale')] ?? []) }} {{ __('blokova · izmenjeno') }} {{ $p->updated_at?->diffForHumans() }}</span></span>
                        <span class="badge {{ $p->status === 'published' ? 'badge-green' : '' }}">{{ config('exyu.content_statuses')[$p->status] ?? $p->status }}</span>
                        <a href="{{ route('admin.pages.edit', $p) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Otvori u builder-u') }}</a>
                    </li>
                @empty
                    <li class="empty-state">{{ __('Još nema stranica. Napravite prvu.') }}</li>
                @endforelse
            </ul>
        </section>
        <section class="a-card a-card-pad">
            <h2 class="stat-label">{{ __('Dostupni blokovi') }}</h2>
            <ul class="mt-3 grid gap-1 text-sm">@foreach ($blockTypes as $t => $l)<li class="flex items-center gap-2"><span class="dot text-accent"></span>{{ __((string) ($l)) }}</li>@endforeach</ul>
            @if ($canHome)<p class="mt-4 text-xs text-muted">{{ __('Sekcije početne strane uređujete u') }} <a href="{{ route('admin.homepage.index') }}" class="text-accent">{{ __('Homepage Layout') }}</a> {{ __('(prevlačenje redosleda, uključivanje, podešavanje).') }}</p>@endif
        </section>
    </div>
</x-admin.layout>
