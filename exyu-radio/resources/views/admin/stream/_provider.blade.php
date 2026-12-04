@php
    $providers = \App\Services\Providers\ProviderManager::PROVIDERS;
    $prov = $s->provider ?: 'none';
    $connState = $prov === 'none' ? 'not_connected' : (['connected' => 'active', 'error' => 'error'][$s->request_driver_status] ?? 'not_connected');
@endphp
<section class="a-card max-w-6xl p-5" id="provider" data-provider="{{ $prov }}">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="font-display text-xl text-cream">{{ __('Aktivni provajder') }}</h2>
        <x-admin.status :state="$connState" />
        @if ($s->request_driver_checked_at)<span class="text-xs text-muted">{{ __('provereno :ago', ['ago' => $s->request_driver_checked_at->diffForHumans()]) }}</span>@endif
    </div>
    <p class="mt-1 text-xs text-muted">{{ __('Uvek je aktivan tačno jedan provajder. On određuje kako se pesme, plejliste i muzičke želje razmenjuju sa sistemom za emitovanje.') }}</p>
    <form method="POST" action="{{ route('admin.stream.provider') }}" class="mt-4 grid gap-3 md:grid-cols-3" data-confirm="{{ __('Promeniti aktivnog provajdera? Slanje muzičkih želja prelazi na novog provajdera, a podaci o prethodnoj sinhronizaciji se brišu.') }}">
        @csrf @method('PUT')
        @foreach ($providers as $key => $label)
            <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm {{ $prov === $key ? 'border-accent' : 'border-line' }}">
                <input type="radio" name="provider" value="{{ $key }}" @checked($prov === $key) class="mt-1">
                <span><strong class="text-cream">{{ __($label) }}</strong><br>
                    <span class="text-xs text-muted">{{ [
                        'none' => __('Samo stream i metapodaci; želje pušta urednik ručno.'),
                        'azuracast' => __('API: sinhronizacija medija i plejlista, AutoDJ informacije, slanje želja.'),
                        'shoutcast' => __('Playout preuzima red želja i sledeću stavku rasporeda (pull API, Liquidsoap).'),
                    ][$key] }}</span></span>
            </label>
        @endforeach
        <div class="md:col-span-3 flex flex-wrap items-center gap-3">
            <button class="a-btn a-btn-primary">{{ __('Postavi kao aktivnog') }}</button>
            <span class="flex items-center gap-2 text-xs text-muted">{{ __('Failover (automatski prelazak na rezervnog provajdera)') }} <x-admin.status state="coming_soon" /></span>
        </div>
    </form>
</section>
