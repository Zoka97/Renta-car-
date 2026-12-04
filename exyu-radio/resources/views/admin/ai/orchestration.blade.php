<x-admin.layout :title="__('AI orkestracija i bezbednost')" :subtitle="__('Zajednička pravila za sve AI agente: kill switch, ograničenje brzine, automatska pauza posle grešaka, budžet i pregled grešaka.')">
    @php $canManage = auth()->user()->hasPermission('ai.manage'); @endphp

    <section class="a-card p-5" data-killed-all="{{ $killedAll ? 1 : 0 }}">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-xl text-cream">{{ __('Globalni kill switch') }}</h2>
            @if ($killedAll)<x-admin.status state="error" /><span class="text-sm text-red-300">{{ __('Svi agenti su zaustavljeni od :t.', ['t' => \Illuminate\Support\Carbon::parse(setting('ai.killed_all_at'))->format('d.m.Y H:i')]) }}</span>
            @elseif (! $configured || ! setting('ai.enabled'))<x-admin.status state="not_connected" /><span class="text-sm text-muted">{{ ! $configured ? __('AI API ključ nije podešen.') : __('AI je globalno isključen.') }}</span>
            @else<x-admin.status state="active" />@endif
        </div>
        <p class="mt-1 text-xs text-muted">{{ __('Odmah zaustavlja sve agente; zadaci koji su u toku prekidaju se pre sledećeg AI poziva. Ručna moderacija i red želja rade i dalje.') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.ai.orchestration.kill-all') }}" data-confirm="{{ __('Zaustaviti SVE AI agente odmah?') }}">@csrf<button class="a-btn a-btn-danger">{{ __('Zaustavi sve agente') }}</button></form>
            @if ($killedAll && $canManage)
                <form method="POST" action="{{ route('admin.ai.orchestration.resume-all') }}" data-confirm="{{ __('Ponovo pokrenuti agente koje je zaustavio globalni kill switch?') }}">@csrf<button class="a-btn a-btn-ghost">{{ __('Otpusti globalni kill switch') }}</button></form>
            @endif
        </div>
    </section>

    <section class="a-card mt-6 overflow-x-auto">
        <table class="a-table w-full text-sm">
            <thead><tr><th>{{ __('Agent') }}</th><th>{{ __('Stanje') }}</th><th>{{ __('Režim') }}</th><th>{{ __('Danas / limit') }}</th><th>{{ __('Mesec / budžet') }}</th><th>{{ __('Uzastopne greške') }}</th><th>{{ __('Zašto ne radi') }}</th><th class="text-right">{{ __('Akcije') }}</th></tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    @php $a = $r['agent']; @endphp
                    <tr data-agent="{{ $a->key }}">
                        <td><a class="text-cream hover:text-accent" href="{{ $canManage ? route('admin.ai.agents.edit', $a) : '#' }}">{{ stored_text($a->name) }}</a></td>
                        <td><x-admin.status :state="$r['state']" />@if ($r['auto'])<p class="mt-1 text-[11px] text-gold">{{ __('automatski pauziran (greške)') }}</p>@elseif ($a->killed_at)<p class="mt-1 text-[11px] text-muted">{{ __('kill switch :t', ['t' => $a->killed_at->format('d.m. H:i')]) }}</p>@endif</td>
                        <td>{{ __(\App\Models\AiAgent::MODES[$a->mode] ?? $a->mode) }}</td>
                        <td>{{ $r['today'] }} / {{ $a->daily_request_limit }}</td>
                        <td>${{ number_format($r['month'], 2) }} / ${{ number_format((float) $a->monthly_budget_usd, 2) }}</td>
                        <td class="{{ $maxErrors && $r['consecutive'] >= $maxErrors - 1 && $r['consecutive'] ? 'text-gold' : '' }}">{{ $r['consecutive'] }}@if ($maxErrors) / {{ $maxErrors }}@endif</td>
                        <td class="text-xs text-muted">{{ $r['blocked'] ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            @unless ($a->killed_at)<form method="POST" action="{{ route('admin.ai.agents.kill', $a) }}" class="inline" data-confirm="{{ __('Odmah zaustaviti agenta?') }}">@csrf<button class="a-btn a-btn-danger a-btn-sm">{{ __('Zaustavi') }}</button></form>@endunless
                            @if (($a->killed_at || ! $a->is_enabled) && $canManage)<form method="POST" action="{{ route('admin.ai.agents.toggle', $a) }}" class="inline">@csrf<input type="hidden" name="enabled" value="1"><button class="a-btn a-btn-ghost a-btn-sm">{{ __('Uključi') }}</button></form>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="a-card p-5">
            <h2 class="font-display text-xl text-cream">{{ __('Ograničenja za sve agente') }}</h2>
            <p class="mt-1 text-xs text-muted">{{ __('Poslednji minut: :n AI zadataka. Mesečna potrošnja: $:m', ['n' => $lastMinute, 'm' => number_format($month, 2)]) }}{{ $budget > 0 ? ' / $'.number_format($budget, 2) : '' }}</p>
            <form method="POST" action="{{ $canManage ? route('admin.ai.orchestration.save') : '#' }}" class="mt-4 grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
                <div><label class="a-label" for="rate_per_minute">{{ __('Najviše AI zadataka u minuti (svi agenti)') }}</label><input id="rate_per_minute" type="number" min="0" max="600" name="rate_per_minute" value="{{ old('rate_per_minute', $rate) }}" class="a-input" @disabled(! $canManage)><p class="a-help">{{ __('0 = bez ograničenja.') }}</p></div>
                <div><label class="a-label" for="max_consecutive_errors">{{ __('Automatska pauza posle uzastopnih grešaka') }}</label><input id="max_consecutive_errors" type="number" min="0" max="50" name="max_consecutive_errors" value="{{ old('max_consecutive_errors', $maxErrors) }}" class="a-input" @disabled(! $canManage)><p class="a-help">{{ __('Agent se zaustavlja i šalje se obaveštenje. 0 = isključeno.') }}</p></div>
                <p class="sm:col-span-2 text-xs text-muted">{{ __('Dnevni limit zahteva, mesečni budžet, režim rada i dozvole podešavaju se po agentu; globalni budžet i API ključ na stranici Pregled AI agenata.') }}
                    <a class="text-accent" href="{{ route('admin.ai.index') }}">{{ __('Pregled AI agenata') }}</a> · <a class="text-accent" href="{{ route('admin.ai.rules') }}">{{ __('Pravila i dozvole') }}</a> · <a class="text-accent" href="{{ route('admin.ai.costs') }}">{{ __('Troškovi') }}</a></p>
                @if ($canManage)<div class="sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button></div>@endif
            </form>
        </section>

        <section class="a-card p-5">
            <h2 class="font-display text-xl text-cream">{{ __('Greške (7 dana)') }}</h2>
            <p class="mt-1 text-sm">{{ __('Zadataka: :t · neuspešnih: :f · blokiranih pravilima: :b', ['t' => $errors['total'], 'f' => $errors['failed'], 'b' => $errors['blocked']]) }}</p>
            @if ($errors['groups']->isEmpty())
                <p class="mt-3 text-sm text-muted">{{ __('Nema grešaka u poslednjih 7 dana.') }}</p>
            @else
                <table class="a-table mt-3 w-full text-xs">
                    <thead><tr><th>{{ __('Agent') }}</th><th>{{ __('Greška') }}</th><th>{{ __('Puta') }}</th><th>{{ __('Poslednji put') }}</th></tr></thead>
                    <tbody>@foreach ($errors['groups'] as $g)<tr><td>{{ $g->agent }}</td><td>{{ \Illuminate\Support\Str::limit((string) $g->error, 120) }}</td><td>{{ $g->n }}</td><td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($g->last_at)->format('d.m. H:i') }}</td></tr>@endforeach</tbody>
                </table>
                <a class="mt-2 inline-block text-xs text-accent" href="{{ route('admin.ai.runs.index', ['status' => 'failed']) }}">{{ __('Svi neuspešni zadaci u dnevniku →') }}</a>
            @endif
        </section>
    </div>
</x-admin.layout>
