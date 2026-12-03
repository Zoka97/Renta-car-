<x-admin.layout :title="__('Izveštaji o reklamama (CTR)')">
    <x-slot:actions>
        <a href="{{ route('admin.ad-reports.export', request()->query()) }}" class="a-btn a-btn-ghost">{{ __('Izvoz CSV') }}</a>
        <a href="{{ route('admin.ad-reports.print', request()->query()) }}" target="_blank" class="a-btn a-btn-primary">{{ __('Izveštaj za oglašivača (štampa / PDF)') }}</a>
    </x-slot:actions>
    <form method="GET" class="a-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div><label class="a-label">{{ __('Od') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="a-input"></div>
        <div><label class="a-label">{{ __('Do') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="a-input"></div>
        <div><label class="a-label">{{ __('Oglašivač') }}</label><select name="advertiser" class="a-input"><option value="">{{ __('Svi') }}</option>@foreach ($advertisers as $id => $n)<option value="{{ $id }}" @selected((string) request('advertiser') === (string) $id)>{{ $n }}</option>@endforeach</select></div>
        <div><label class="a-label">{{ __('Kampanja') }}</label><select name="campaign" class="a-input"><option value="">{{ __('Sve') }}</option>@foreach ($campaigns as $c)<option @selected(request('campaign') === $c)>{{ $c }}</option>@endforeach</select></div>
        <button class="a-btn a-btn-primary">{{ __('Prikaži') }}</button>
    </form>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="stat"><p class="a-label">{{ __('Prikazi') }}</p><p class="stat-value">{{ number_format($totals['i'], 0, ',', '.') }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Klikovi') }}</p><p class="stat-value">{{ number_format($totals['c'], 0, ',', '.') }}</p></div>
        <div class="stat"><p class="a-label">{{ __('CTR') }}</p><p class="stat-value">{{ $totals['i'] ? number_format($totals['c'] / $totals['i'] * 100, 2, ',', '.') : '0,00' }}%</p></div>
    </div>
    @if ($daily->isNotEmpty())
        @php $max = max(1, $daily->max('i')); @endphp
        <div class="a-card mt-5 p-5">
            <p class="a-label">{{ __('Prikazi po danima') }}</p>
            <div class="flex h-32 items-end gap-[3px]">@foreach ($daily as $day => $v)<div class="flex-1 rounded-t bg-teal/70" style="height: {{ max(2, round($v['i'] / $max * 100)) }}%" title="{{ __(':day: :i prikaza, :c klikova', ['day' => $day, 'i' => $v['i'], 'c' => $v['c']]) }}"></div>@endforeach</div>
        </div>
    @endif
    <div class="a-card mt-5 overflow-x-auto">@include('admin.ad-reports.table')</div>
    <p class="mt-3 text-xs text-muted">{{ __('Prikazi i klikovi botova se ne broje. Klik se broji preko potpisanog preusmeravanja (/ad/click), pa se ne može lažirati promenom linka.') }}</p>
</x-admin.layout>
