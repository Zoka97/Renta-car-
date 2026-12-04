<x-admin.layout :title="__('Navigacija i footer')">
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($menus as $m)
            <a href="{{ route('admin.menus.edit', $m) }}" class="a-card block p-5 hover:border-accent">
                <p class="a-label">{{ $locations[$m->location] ?? $m->location }}</p>
                <p class="font-display text-2xl text-cream">{{ $m->name }}</p>
                <p class="mt-1 text-xs text-muted">{{ $m->items_count }} {{ __('stavki · uredi →') }}</p>
            </a>
        @endforeach
    </div>
    <p class="mt-5 text-sm text-muted">{{ __('Kontakt podaci i linkovi društvenih mreža u footeru menjaju se u') }} <a href="{{ route('admin.settings.edit', 'contact') }}" class="text-accent">{{ __('Podešavanja → Kontakt') }}</a>{{ __('; tekst „O nama“ u footeru u') }} <a href="{{ route('admin.settings.edit', 'general') }}" class="text-accent">{{ __('Podešavanja → Opšte') }}</a>.</p>
</x-admin.layout>
