<x-admin.layout :title="__('Integracije i API')" :subtitle="__('Stvarno stanje svake spoljne veze. Ništa se ne prikazuje kao povezano dok nije podešeno i provereno.')">
    @php $u = auth()->user(); @endphp
    <div class="a-card divide-y divide-[var(--a-line)]">
        @foreach ($rows as $r)
            @php [$name, $state, $info, $route, $perm] = $r; $params = $r[5] ?? []; @endphp
            <div class="flex flex-wrap items-center gap-3 p-4">
                <x-admin.status :state="$state" class="w-28" />
                <div class="min-w-0 flex-1"><p class="font-semibold text-cream">{{ $name }}</p><p class="text-xs text-muted">{{ $info }}</p></div>
                @if ($route && $perm && $u->hasPermission($perm) && \Illuminate\Support\Facades\Route::has($route))<a href="{{ route($route, $params) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Podesi') }}</a>@endif
            </div>
        @endforeach
    </div>
</x-admin.layout>
