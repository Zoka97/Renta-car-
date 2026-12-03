{{-- "Supported by" line for a sponsored section (Advertising Manager › Sponsorships). Counts an impression. --}}
@if (! empty($sponsor))
    @php $sponsor->increment('impressions_count'); $logo = $sponsor->logo ? media_url($sponsor->logo->id) : null; @endphp
    <p class="mt-4 flex items-center gap-3 text-xs text-muted">
        <span class="uppercase tracking-widest">{{ $sponsor->t('label') ?: __('Rubriku podržava') }}</span>
        @php $inner = $logo ? '<img src="'.e($logo).'" alt="'.e($sponsor->advertiser->name).'" class="h-6 w-auto" loading="lazy">' : e($sponsor->advertiser->name); @endphp
        @if ($sponsor->target_url)
            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('sponsor.click', ['sponsorship' => $sponsor->id]) }}" target="_blank" rel="sponsored noopener" class="flex items-center gap-2 text-silver hover:text-accent">{!! $inner !!}</a>
        @else
            <span class="flex items-center gap-2 text-silver">{!! $inner !!}</span>
        @endif
    </p>
@endif
