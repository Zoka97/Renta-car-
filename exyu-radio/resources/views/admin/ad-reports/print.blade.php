<!DOCTYPE html>
<html lang="sr"><head><meta charset="utf-8"><title>{{ __('Izveštaj o oglašavanju –') }} {{ setting('site.name', 'EXYU RADIO') }}</title>
<style>body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:32px;font-size:13px}h1{font-size:22px;margin:0}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{border-bottom:1px solid #ddd;padding:7px 6px;text-align:left}th{background:#f3f3f3}.text-right{text-align:right}.muted{color:#666}.head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #FF6B1A;padding-bottom:12px}@media print{.noprint{display:none}}</style>
</head><body>
<div class="head"><div><h1>{{ __('Izveštaj o oglašavanju') }}</h1><p class="muted">{{ $advertiser?->company ?: $advertiser?->name ?: __('Svi oglašivači') }}{{ request('campaign') ? ' · kampanja: '.request('campaign') : '' }} {{ __('· period :from –', ['from' => $from->format('d.m.Y')]) }} {{ $to->format('d.m.Y') }}</p></div><img src="{{ asset('brand/logo-horizontal-light.svg') }}" alt="{{ setting('site.name', 'EXYU RADIO') }}" style="height:44px"></div>
@include('admin.ad-reports.table')
<p class="muted" style="margin-top:24px">{{ __('Generisano :value · :value2 ·', ['value' => now()->format('d.m.Y H:i'), 'value2' => setting('site.name', 'EXYU RADIO')]) }} {{ url('/') }}</p>
<button class="noprint" onclick="window.print()" style="margin-top:12px;padding:8px 16px">{{ __('Štampaj / sačuvaj kao PDF') }}</button>
</body></html>
