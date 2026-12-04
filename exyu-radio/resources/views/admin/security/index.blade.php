<x-admin.layout :title="__('Bezbednost')">
    <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
        @foreach ($checks as $label => $ok)
            <div class="a-card p-3 text-sm"><span class="{{ $ok ? 'text-emerald-400' : 'text-amber-400' }}">{{ $ok ? '●' : '○' }}</span> {{ __((string) ($label)) }}</div>
        @endforeach
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">{{ __('Sumnjive IP adrese (7 dana)') }}</h2>
            <table class="a-table"><tbody>
                @forelse ($suspicious as $s)
                    <tr><td class="font-mono text-xs">{{ $s->ip }}</td><td>{{ $s->c }} {{ __('neuspeha') }}</td><td class="text-xs text-muted">{{ $s->email }}<br>{{ \Illuminate\Support\Carbon::parse($s->last)->diffForHumans() }}</td>
                        <td class="text-right">@can('security.manage')<form method="POST" action="{{ route('admin.security.block') }}">@csrf<input type="hidden" name="ip" value="{{ $s->ip }}"><input type="hidden" name="reason" value="Sumnjiva aktivnost ({{ $s->c }} neuspeha)"><input type="hidden" name="hours" value="168"><button class="a-btn a-btn-danger a-btn-sm">{{ __('Blokiraj 7 dana') }}</button></form>@endcan</td></tr>
                @empty
                    <tr><td class="py-6 text-center text-muted">{{ __('Nema sumnjivih pokušaja.') }}</td></tr>
                @endforelse
            </tbody></table>
        </div>
        <div class="a-card">
            <h2 class="border-b border-line p-4 font-display text-xl text-cream">{{ __('Blokirane IP adrese') }}</h2>
            @can('security.manage')
            <form method="POST" action="{{ route('admin.security.block') }}" class="flex flex-wrap gap-2 border-b border-line p-3">
                @csrf
                <input name="ip" placeholder="{{ __('IP adresa') }}" required class="a-input max-w-40"><input name="reason" placeholder="{{ __('Razlog') }}" class="a-input max-w-52"><input type="number" name="hours" placeholder="{{ __('Sati (prazno = trajno)') }}" class="a-input max-w-48"><button class="a-btn a-btn-primary a-btn-sm">{{ __('Blokiraj') }}</button>
            </form>
            @endcan
            <table class="a-table"><tbody>
                @forelse ($blocked as $b)
                    <tr><td class="font-mono text-xs">{{ $b->ip }}</td><td class="text-xs">{{ $b->reason }}</td><td class="text-xs text-muted">{{ $b->expires_at ? __('do ').$b->expires_at->format('d.m.Y H:i') : 'trajno' }}</td>
                        <td class="text-right">@can('security.manage')<form method="POST" action="{{ route('admin.security.unblock', $b) }}">@csrf @method('DELETE')<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Ukloni') }}</button></form>@endcan</td></tr>
                @empty
                    <tr><td class="py-6 text-center text-muted">{{ __('Nema blokiranih adresa.') }}</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </div>
    <div class="a-card mt-6">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <h2 class="mr-auto font-display text-xl text-cream">{{ __('Bezbednosni log') }}</h2>
            <select name="event" class="a-input max-w-56" onchange="this.form.submit()"><option value="">{{ __('Svi događaji') }}</option>@foreach ($events as $k => $l)<option value="{{ $k }}" @selected(request('event') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
            <select name="level" class="a-input max-w-40" onchange="this.form.submit()"><option value="">{{ __('Svi nivoi') }}</option>@foreach (['info', 'warning', 'critical'] as $l)<option @selected(request('level') === $l)>{{ __((string) ($l)) }}</option>@endforeach</select>
            <input name="ip" value="{{ request('ip') }}" placeholder="{{ __('IP') }}" class="a-input max-w-40">
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Događaj') }}</th><th>{{ __('Nalog') }}</th><th>{{ __('IP') }}</th><th>{{ __('Pregledač') }}</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $l->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td><span class="badge {{ ['critical' => 'badge-red', 'warning' => 'badge-orange'][$l->level] ?? 'badge-gray' }}">{{ __($events[$l->event] ?? $l->event) }}</span></td>
                    <td class="text-xs">{{ $l->user?->name ?? $l->email ?? '—' }}</td>
                    <td class="font-mono text-xs"><a href="{{ route('admin.security.index', ['ip' => $l->ip]) }}" class="hover:text-accent">{{ $l->ip }}</a></td>
                    <td class="max-w-xs truncate text-xs text-muted" title="{{ $l->user_agent }}">{{ $l->user_agent }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nema zapisa.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $logs->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
