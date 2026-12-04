<x-admin.layout :title="__('Pomoć i dokumentacija')">
    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
        <nav class="a-card h-max p-2 lg:sticky lg:top-24" aria-label="{{ __('Dokumenti') }}">
            @foreach ($titles as $key => $t)
                <a href="{{ route('admin.help', $key) }}" class="nav-link {{ $key === $doc ? 'active' : '' }}"><span class="truncate">{{ $t ?: $key }}</span></a>
            @endforeach
        </nav>
        <article class="a-card a-card-pad prose-admin max-w-none overflow-hidden">{!! $html !!}</article>
    </div>
</x-admin.layout>
