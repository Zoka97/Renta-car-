<x-admin.layout :title="__('Moduli')" :subtitle="__('Svaki modul se uključuje i isključuje nezavisno. Isključen modul nestaje iz menija, pretrage, kontrolne table i sa sajta, a njegovi podaci ostaju sačuvani. Sistem ne dozvoljava isključivanje modula od kog zavisi drugi uključen modul.')">
    @foreach ($groups as $g => $gl)
        @php $list = $modules->where('group', $g); @endphp
        @continue($list->isEmpty())
        <h2 class="eyebrow mb-2 mt-6 first:mt-0">{{ __($gl) }}</h2>
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($list as $key => $m)
                @php $on = module_enabled($key); $issues = $health[$key] ?? []; @endphp
                <div class="a-card a-card-pad flex flex-col gap-3">
                    <div class="flex flex-wrap items-start gap-2">
                        <h3 class="flex-1 font-semibold text-cream">{{ __($m['name']) }}</h3>
                        @if ($m['status'] === 'coming_soon')<x-admin.status state="coming_soon" /><span class="badge">{{ __('faza :phase', ['phase' => $m['phase']]) }}</span>
                        @else<x-admin.status :state="! ($on || $m['core']) ? 'disabled' : ($issues ? 'error' : 'active')" />@if ($m['core'])<span class="badge">{{ __('Osnovni – uvek uključen') }}</span>@endif
                        @endif
                    </div>
                    <p class="text-sm text-muted">{{ __((string) ($m['description'])) }}</p>
                    @if ($m['requires'])<p class="text-xs text-muted">{{ __('Zavisi od:') }} {{ collect($m['requires'])->map(fn ($r) => __($modules[$r]['name'] ?? $r))->implode(', ') }}</p>@endif
                    @foreach ($issues as $i)<p class="text-xs text-danger">⚠ {{ $i }}</p>@endforeach
                    @if ($m['status'] === 'ready' && ! $m['core'])
                        <form method="POST" action="{{ route('admin.modules.toggle', $key) }}" @if ($on) data-confirm="{{ __('Isključiti modul „:name“? Podaci ostaju sačuvani.', ['name' => __($m['name'])]) }}" @endif>@csrf
                            <input type="hidden" name="enabled" value="{{ $on ? 0 : 1 }}">
                            <button class="a-btn {{ $on ? 'a-btn-ghost' : 'a-btn-primary' }} a-btn-sm">{{ $on ? __('Isključi') : __('Uključi') }}</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
</x-admin.layout>
