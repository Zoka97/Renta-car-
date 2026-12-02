<x-layouts.site>
    @if ($preview)
        <div class="sticky top-[72px] z-40 bg-teal px-4 py-2 text-center text-sm font-semibold text-black">{{ __('PREGLED – ova verzija možda još nije objavljena') }}</div>
    @endif
    <article class="py-10">
        @if ($page->template !== 'landing')
            <header class="container-x {{ $page->template === 'full-width' ? '' : 'max-w-4xl' }} mb-8">
                <h1 class="section-title !text-[clamp(2.8rem,6vw,5rem)]">{{ $page->t('title') }}</h1>
            </header>
        @endif
        <div class="{{ $page->template === 'full-width' || $page->template === 'landing' ? '' : 'container-x max-w-4xl' }}">
            @foreach ($blocks as $block)
                @includeIf('site.blocks.'.($block['type'] ?? 'unknown'), ['data' => $block['data'] ?? [], 'block' => $block, 'wide' => in_array($page->template, ['full-width', 'landing'])])
            @endforeach
            @if (empty($blocks))<x-empty-state :text="__('Ova stranica još nema sadržaj.')" />@endif
        </div>
    </article>
</x-layouts.site>
