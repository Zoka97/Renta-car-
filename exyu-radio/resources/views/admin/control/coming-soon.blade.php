<x-admin.layout :title="__($m['name'])">
    <div class="max-w-3xl">
        <div class="a-card a-card-pad">
            <div class="flex flex-wrap items-center gap-2"><span class="badge badge-gold">{{ __('Coming Soon') }}</span><span class="badge">{{ __('Faza :phase plana arhitekture 2.0', ['phase' => $m['phase']]) }}</span></div>
            <h2 class="mt-3 font-display text-2xl text-cream">{{ __($m['name']) }}</h2>
            <p class="mt-2 text-sm">{{ __((string) ($m['description'])) }}</p>
            <p class="mt-3 text-sm text-muted">{{ __('Ovaj modul još nije implementiran. Zato ovde nema dugmadi ni podataka: ništa nije simulirano. Modul će se pojaviti na ovom mestu kada bude završen i testiran, a uključivaće se u') }} <em>{{ __('Opšta podešavanja › Moduli') }}</em>.</p>
            @if (! empty($m['requires']))<p class="mt-2 text-xs text-muted">{{ __('Zavisi od modula:') }} {{ collect($m['requires'])->map(fn ($r) => __(config("modules.$r.name", $r)))->implode(', ') }}</p>@endif
        </div>
        @php $avail = collect($available)->filter(fn ($a) => \Illuminate\Support\Facades\Route::has($a[0])); @endphp
        @if ($avail->isNotEmpty())
            <div class="a-card a-card-pad mt-4">
                <h3 class="stat-label">{{ __('Šta već radi u ovoj oblasti') }}</h3>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($avail as [$r, $l])<li><a href="{{ route($r) }}" class="text-accent hover:underline">{{ __((string) ($l)) }} →</a></li>@endforeach
                </ul>
            </div>
        @endif
        <p class="mt-4 text-xs text-muted">{{ __('Plan:') }} <a href="{{ route('admin.help', 'ARCHITECTURE-2.0') }}" class="text-accent">{{ __('Arhitektura EXYU RADIO CMS 2.0') }}</a></p>
    </div>
</x-admin.layout>
