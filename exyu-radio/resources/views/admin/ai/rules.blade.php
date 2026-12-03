<x-admin.layout :title="__('AI pravila i dozvole')">
    <section class="a-card a-card-pad">
        <h2 class="stat-label">{{ __('Pravila koja važe za sve agente (ugrađena u kod, ne mogu se isključiti)') }}</h2>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm">
            <li>{{ __('AI nema alate koji menjaju sajt: vraća samo strukturisane podatke, a kod odlučuje šta je dozvoljeno.') }}</li>
            <li>{{ __('AI ne menja podešavanja, naloge, uloge ni dozvole i ne šalje komande streaming serveru niti upravlja zvukom.') }}</li>
            <li>{{ __('U red želja ulazi samo pesma koja postoji u bazi, ima odobrena prava za emitovanje, dostupna je za želje i prava nisu istekla (provera u kodu).') }}</li>
            <li>{{ __('AI ne izmišlja činjenice: tvrdnje bez izvora idu na proveru; dugi članci se nikad ne objavljuju automatski.') }}</li>
            <li>{{ __('Kill switch odmah zaustavlja agenta; svaka AI odluka se može ručno promeniti i svaki poziv se beleži.') }}</li>
        </ul>
    </section>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @foreach ($agents as $a)
            <section class="a-card a-card-pad">
                <div class="flex items-start gap-2">
                    <h2 class="flex-1 font-semibold text-cream">{{ stored_text($a->name) }}</h2>
                    <span class="badge {{ $a->killed_at ? 'badge-red' : ($a->is_enabled ? 'badge-green' : '') }}">{{ $a->killed_at ? __('Zaustavljen') : ($a->is_enabled ? __('Uključen') : __('Isključen')) }}</span>
                </div>
                <dl class="mt-3 grid grid-cols-[10rem_1fr] gap-y-1 text-sm">
                    <dt class="text-muted">{{ __('Režim') }}</dt><dd>{{ __(\App\Models\AiAgent::MODES[$a->mode] ?? $a->mode) }}</dd>
                    <dt class="text-muted">{{ __('Model') }}</dt><dd>{{ $a->model ? config('exyu_ai.models.'.$a->model.'.label', $a->model) : 'podrazumevani' }}</dd>
                    <dt class="text-muted">{{ __('Dnevni limit') }}</dt><dd>{{ $a->daily_request_limit }} {{ __('zahteva') }}</dd>
                    <dt class="text-muted">{{ __('Mesečni budžet') }}</dt><dd>${{ number_format($a->monthly_budget_usd, 2) }}</dd>
                    @foreach ((array) $a->config as $k => $v)
                        <dt class="truncate text-muted" title="{{ $k }}">{{ $k }}</dt><dd class="break-words">{{ is_bool($v) ? ($v ? __('da') : __('ne')) : (is_array($v) ? (implode(', ', $v) ?: '—') : $v) }}</dd>
                    @endforeach
                </dl>
                @if (auth()->user()->hasPermission('ai.manage'))<a href="{{ route('admin.ai.agents.edit', $a) }}" class="a-btn a-btn-ghost a-btn-sm mt-4">{{ __('Izmeni pravila agenta') }}</a>@endif
            </section>
        @endforeach
    </div>
    <section class="a-card mt-4 overflow-x-auto">
        <div class="flex items-center p-4"><h2 class="stat-label flex-1">{{ __('Ko upravlja AI agentima') }}</h2>@if (auth()->user()->hasPermission('roles.manage'))<a href="{{ route('admin.permissions') }}" class="text-xs font-semibold text-accent">{{ __('Izmeni u Permissions →') }}</a>@endif</div>
        <table class="a-table"><thead><tr><th>{{ __('Uloga') }}</th>@foreach ($perms as $p => $l)<th class="text-center">{{ __((string) ($l)) }}<br><code class="normal-case text-[10px]">{{ $p }}</code></th>@endforeach</tr></thead><tbody>
            @foreach ($matrix as $row)<tr><td>{{ __((string) ($row['role']->label)) }}</td>@foreach ($row['has'] as $has)<td class="text-center">{!! $has ? '<span class="text-success">✓</span>' : '<span class="text-muted">—</span>' !!}</td>@endforeach</tr>@endforeach
        </tbody></table>
    </section>
</x-admin.layout>
