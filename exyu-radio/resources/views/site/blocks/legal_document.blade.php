{{-- 2.7.7: legal document generated from Admin → Podešavanja → Pravni podaci i footer and from the modules in use. --}}
@php
    $doc = $data['document'] ?? 'privacy';
    $loc = app()->getLocale() === 'en' ? 'en' : 'sr';
    $view = "legal.$loc.$doc";
@endphp
@if (array_key_exists($doc, \App\Services\Legal\LegalPages::DOCS) && view()->exists($view))
    @php
        $L = app(\App\Services\Legal\LegalProfile::class);
        $html = view($view, ['L' => $L])->render();
        preg_match_all('~<h2 id="([a-z0-9-]+)">(.*?)</h2>~s', $html, $m, PREG_SET_ORDER);
        $eff = setting('legal.effective_date');
        $date = $eff ? \Illuminate\Support\Carbon::parse($eff) : (isset($page) ? $page->updated_at : null);
    @endphp
    <div class="{{ $wide ? 'container-x max-w-4xl' : '' }} legal-doc my-4" data-legal-document="{{ $doc }}">
        <div class="legal-meta">
            @if ($date)<span>{{ __('Važi od') }} <time datetime="{{ $date->toDateString() }}">{{ $date->format('d.m.Y') }}</time></span>@endif
            <button type="button" class="legal-print" onclick="window.print()">{{ __('Štampaj') }}</button>
        </div>
        @if (count($m) > 2)
            <nav class="legal-toc" aria-label="{{ __('Sadržaj') }}">
                <p class="panel-label">{{ __('Sadržaj') }}</p>
                <ol>@foreach ($m as $h)<li><a href="#{{ $h[1] }}">{{ strip_tags($h[2]) }}</a></li>@endforeach</ol>
            </nav>
        @endif
        <div class="prose-exyu legal-body">{!! $html !!}</div>
    </div>
@endif
