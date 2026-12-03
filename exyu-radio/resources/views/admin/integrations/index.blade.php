<x-admin.layout :title="__('Integracije i API')" :subtitle="__('Stvarno stanje svake spoljne veze. Ništa se ne prikazuje kao povezano dok nije podešeno i provereno.')">
    @php $st = ['ok' => ['badge-green', __('Povezano')], 'waiting' => ['badge-gold', __('Čeka proveru')], 'error' => ['badge-red', __('Greška')], 'off' => ['badge-gold', __('Not Connected')], 'soon' => ['', __('Coming Soon')]]; $u = auth()->user(); @endphp
    <div class="a-card divide-y divide-[var(--a-line)]">
        @foreach ($rows as $r)
            @php [$name, $state, $info, $route, $perm] = $r; $params = $r[5] ?? []; @endphp
            <div class="flex flex-wrap items-center gap-3 p-4">
                <span class="badge {{ $st[$state][0] }} w-28 justify-center">{{ $st[$state][1] }}</span>
                <div class="min-w-0 flex-1"><p class="font-semibold text-cream">{{ $name }}</p><p class="text-xs text-muted">{{ $info }}</p></div>
                @if ($route && $perm && $u->hasPermission($perm) && \Illuminate\Support\Facades\Route::has($route))<a href="{{ route($route, $params) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Podesi') }}</a>@endif
            </div>
        @endforeach
    </div>
</x-admin.layout>
