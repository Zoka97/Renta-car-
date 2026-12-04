<x-admin.layout :title="__('Istorija licenci')" :subtitle="__('Sva izdavanja, aktivacije, provere, izmene i neuspeli pokušaji (uključujući pogađanje ključeva).')">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="event" class="a-input max-w-60"><option value="">{{ __('Svi događaji') }}</option>@foreach (\App\Models\LicenseEvent::LABELS as $k => $l)<option value="{{ $k }}" @selected(request('event') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
        <select name="result" class="a-input max-w-44"><option value="">{{ __('Svi ishodi') }}</option><option value="fail" @selected(request('result') === 'fail')>{{ __('Samo neuspešni') }}</option></select>
        <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
    </form>
    <div class="a-card overflow-x-auto">
        @include('admin.licensing.partials.events', ['events' => $events, 'withLicense' => true])
        <div class="p-3">{{ $events->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
