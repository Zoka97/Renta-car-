<x-admin.layout :title="__('Brze akcije')" :subtitle="__('Najčešći zadaci na jednom mestu. Prikazane su samo akcije koje vaša uloga sme da izvrši.')">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($actions as $a)
            @include('admin.partials.quick-action', ['a' => $a, 'class' => 'a-card flex w-full items-center gap-3 p-4 text-left hover:border-accent'])
        @empty
            <p class="empty-state a-card sm:col-span-2 xl:col-span-3">{{ __('Vaša uloga trenutno nema brze akcije.') }}</p>
        @endforelse
    </div>
</x-admin.layout>
