<x-layouts.site>
    @if ($preview ?? false)
        <div class="sticky top-0 z-50 flex flex-wrap items-center justify-center gap-3 bg-amber-400 px-4 py-2 text-sm font-semibold text-black" data-home-preview>
            <span>{{ __('Pregled neobjavljenih izmena početne strane – posetioci ovo još ne vide.') }}</span>
            <form method="POST" action="{{ route('admin.homepage.publish') }}">@csrf<button class="rounded-full bg-black px-3 py-1 text-xs text-amber-300">{{ __('Objavi') }}</button></form>
            <a href="{{ route('admin.homepage.preview_end') }}" class="underline">{{ __('Zatvori pregled') }}</a>
        </div>
    @endif
    {{-- 2.8.0: sections that have nothing to show are skipped, so the alternating bands stay even. --}}
    @php $shown = 0; @endphp
    @foreach ($sections as $section)
        @continue(! view()->exists('site.sections.'.$section->type))
        @php $html = trim(view('site.sections.'.$section->type, ['section' => $section])->render()); @endphp
        @continue($html === '')
        @php $shown++; @endphp
        <div class="home-sec{{ $shown % 2 === 0 ? ' home-band' : '' }}{{ $shown > 3 ? ' home-lazy' : '' }}" data-home-section="{{ $section->type }}">{!! $html !!}</div>
    @endforeach
    @if ($shown === 0)
        <section class="container-x py-16"><x-empty-state :text="__('Početna stranica još nema aktivnih sekcija.')" /></section>
    @endif
</x-layouts.site>
