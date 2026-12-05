{{-- 2.7.7: links to the legal pages next to consent checkboxes (Admin → Pravni podaci i footer → „Saglasnost sa linkovima“). --}}
@props(['docs' => ['privacy']])
@if (setting('legal.consent_links', true))
    @php $links = collect((array) $docs)->map(fn ($d) => ($u = \App\Services\Legal\LegalPages::url($d)) ? '<a href="'.e($u).'" target="_blank" rel="noopener" class="text-accent underline underline-offset-2">'.e(__((string) \App\Services\Legal\LegalPages::DOCS[$d]['title']['sr'])).'</a>' : null)->filter(); @endphp
    @if ($links->isNotEmpty())<span class="consent-links" data-consent-links>({!! $links->implode(', ') !!})</span>@endif
@endif
