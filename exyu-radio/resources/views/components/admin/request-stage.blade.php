@props(['request'])
@php $stage = $request->stage(); $detail = $request->stageDetail(); @endphp
<span {{ $attributes->merge(['class' => 'badge '.(\App\Models\MusicRequest::STAGE_COLORS[$stage] ?? 'badge-gray')]) }} data-stage="{{ $stage }}" @if ($detail) title="{{ $detail }}" @endif>{{ __(\App\Models\MusicRequest::STAGES[$stage]) }}</span>
