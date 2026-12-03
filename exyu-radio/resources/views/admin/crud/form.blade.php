<x-admin.layout :title="($item ? __('Uredi: ') : __('Novi unos: ')).$title">
    <x-slot:actions><a href="{{ route("admin.$route.index") }}" class="a-btn a-btn-ghost">{{ __('← Nazad na listu') }}</a></x-slot:actions>
    <form method="POST" action="{{ $item ? route("admin.$route.update", $item) : route("admin.$route.store") }}" class="grid gap-6 xl:grid-cols-[1fr_320px]">
        @csrf @if ($item) @method('PUT') @endif
        <div class="a-card grid gap-5 p-5 sm:grid-cols-2">
            @foreach ($fields as $f)
                @if (($f['type'] ?? '') === 'translation_status')
                    <x-admin.translation-status :value="$item?->translation_status ?? []" />
                @elseif (($f['type'] ?? '') === 'heading')
                    <h2 class="font-display text-xl text-cream sm:col-span-2 mt-2 border-t border-line pt-4">{{ __($f['label']) }}</h2>
                @elseif (($f['type'] ?? '') === 'view')
                    @include($f['view'], ['item' => $item] + ($f['data'] ?? []))
                @else
                    <x-admin.field :f="$f" :value="$f['value'] ?? ($item ? data_get($item, $f['name']) : ($f['default'] ?? null))" />
                @endif
            @endforeach
        </div>
        <aside class="space-y-4">
            <div class="a-card p-5">
                <button class="a-btn a-btn-primary w-full">{{ __('Sačuvaj') }}</button>
                @if ($item)<p class="mt-3 text-xs text-muted">{{ __('Kreirano:') }} {{ $item->created_at?->format('d.m.Y H:i') }}<br>{{ __('Izmenjeno:') }} {{ $item->updated_at?->format('d.m.Y H:i') }}</p>@endif
            </div>
            @isset($sidebar)@include($sidebar)@endisset
        </aside>
    </form>
    @stack('outside')
</x-admin.layout>
