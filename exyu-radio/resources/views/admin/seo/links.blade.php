<x-admin.layout :title="__('Provera linkova')" :subtitle="__('Linkovi iz objavljenih članaka i stranica. Neispravan je tek posle dve uzastopne greške; sajtovi koji blokiraju automatsku proveru (401/403/429) nisu označeni kao neispravni.')">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.seo.links.scan') }}">@csrf<button class="a-btn a-btn-primary">{{ __('Prikupi linkove i proveri') }}</button></form>
    </x-slot:actions>
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.seo.links') }}" class="a-btn {{ ! request('result') && ! request('ignored') ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __('Svi (:sum)', ['sum' => $counts->sum()]) }}</a>
        @foreach (\App\Models\LinkCheck::RESULTS as $k => $l)<a href="{{ route('admin.seo.links', ['result' => $k]) }}" class="a-btn {{ request('result') === $k ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($l)) }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
        <a href="{{ route('admin.seo.links', ['ignored' => 1]) }}" class="a-btn {{ request('ignored') ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __('Ignorisani') }}</a>
        <form method="GET" class="ml-auto flex gap-2">
            @foreach (request()->only('result', 'ignored') as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <select name="scope" class="a-input max-w-40" onchange="this.form.submit()"><option value="">{{ __('Interni i spoljni') }}</option><option value="internal" @selected(request('scope') === 'internal')>{{ __('Samo interni') }}</option><option value="external" @selected(request('scope') === 'external')>{{ __('Samo spoljni') }}</option></select>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Adresa…') }}" class="a-input max-w-xs">
        </form>
    </div>
    <p class="mb-3 text-xs text-muted">{{ __('Poslednja provera: :lastcheck · cron svake noći u 03:45 proverava do 150 linkova (ispravni se ponovo proveravaju posle 7 dana).', ['lastcheck' => $lastCheck ? \Illuminate\Support\Carbon::parse($lastCheck)->format('d.m.Y H:i') : __('nikad')]) }}</p>
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>{{ __('Status') }}</th><th>{{ __('Adresa') }}</th><th>{{ __('Gde se nalazi') }}</th><th>{{ __('Provereno') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($links as $l)
                <tr>
                    <td class="whitespace-nowrap"><span class="badge {{ ['ok' => 'badge-green', 'broken' => 'badge-red', 'retry' => 'badge-orange', 'unverified' => 'badge-gray', 'pending' => 'badge-gray'][$l->result] }}">{{ __((string) (\App\Models\LinkCheck::RESULTS[$l->result])) }}</span>
                        @if ($l->status_code)<span class="text-xs text-muted">{{ __('HTTP') }} {{ $l->status_code }}</span>@endif</td>
                    <td class="max-w-md break-all"><a href="{{ $l->url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-accent">{{ \Illuminate\Support\Str::limit($l->url, 90) }}</a>
                        <span class="badge badge-gray ml-1">{{ $l->is_internal ? 'interni' : 'spoljni' }}</span>
                        @if ($l->error)<br><span class="text-xs text-red-300">{{ $l->error }}</span>@endif</td>
                    <td class="text-xs">@foreach (array_slice($l->sources, 0, 3) as $s)<a class="block hover:text-accent" href="{{ route('admin.seo.edit', [$s['type'], $s['id']]) }}?locale={{ $s['locale'] }}">{{ $s['title'] }} ({{ strtoupper($s['locale']) }})</a>@endforeach
                        @if (count($l->sources) > 3)<span class="text-muted">{{ __('+ još') }} {{ count($l->sources) - 3 }}</span>@endif</td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $l->checked_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <form method="POST" action="{{ route('admin.seo.links.recheck', $l) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri') }}</button></form>
                        <form method="POST" action="{{ route('admin.seo.links.ignore', $l) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ $l->is_ignored ? __('Vrati') : __('Ignoriši') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nema linkova u ovom prikazu. Kliknite „Prikupi linkove i proveri“.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $links->links() }}</div>
</x-admin.layout>
