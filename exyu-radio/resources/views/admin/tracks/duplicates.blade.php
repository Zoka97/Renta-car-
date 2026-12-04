<x-admin.layout :title="__('Duplikati u biblioteci')">
    <div class="max-w-6xl space-y-4">
        <div class="a-card p-5">
            <p class="text-sm">{{ __('Pesme sa istim izvođačem i nazivom (posle uklanjanja dijakritika, interpunkcije i oznaka u zagradama, npr. „(Live)“ ili „[Remaster]“).') }}</p>
            <p class="mt-1 text-xs text-muted">{{ __('Ništa se ne spaja automatski. Spajanjem se istorija emitovanja, plejliste, glasovi, želje i omiljene pesme premeštaju na pesmu koju zadržavate, prazna polja se popunjavaju iz duplikata, a duplikat se briše.') }}</p>
            <p class="mt-2"><span class="badge {{ $total ? 'badge-orange' : 'badge-green' }}">{{ trans_choice('{0} Nema duplikata|{1} :count grupa duplikata|[2,*] :count grupa duplikata', $total, ['count' => $total]) }}</span>
                <a href="{{ route('admin.tracks.index') }}" class="ml-2 text-xs text-accent">{{ __('← Sve pesme') }}</a></p>
        </div>
        @foreach ($groups as $group)
            @php $keep = $group->sortByDesc(fn ($t) => [$t->play_count, -$t->id])->first(); @endphp
            <div class="a-card overflow-x-auto p-4" data-duplicate-group>
                <table class="a-table w-full text-sm">
                    <thead><tr><th>{{ __('ID') }}</th><th>{{ __('Pesma') }}</th><th>{{ __('Album') }}</th><th>{{ __('God.') }}</th><th>{{ __('Emitovano') }}</th><th>{{ __('Audio') }}</th><th class="text-right">{{ __('Akcija') }}</th></tr></thead>
                    <tbody>
                        @foreach ($group as $t)
                            <tr>
                                <td><code class="text-[11px] text-muted">{{ $t->code }}</code></td>
                                <td><a class="text-cream hover:text-accent" href="{{ route('admin.tracks.edit', $t) }}">{{ $t->label() }}</a> @if ($t->is($keep))<span class="badge badge-green ml-1">{{ __('predlog: zadrži') }}</span>@endif</td>
                                <td>{{ $t->album?->title ?? '—' }}</td><td>{{ $t->release_year ?? '—' }}</td><td>{{ (int) $t->play_count }}</td>
                                <td>{{ __(\App\Models\Track::AUDIO[$t->audio_status] ?? $t->audio_status) }}</td>
                                <td class="text-right">
                                    @unless ($t->is($keep))
                                        <form method="POST" action="{{ route('admin.tracks.merge') }}" class="inline" onsubmit="return window.confirm(@js(__('Spojiti :dup u :keep? Duplikat će biti obrisan, a svi njegovi zapisi premešteni. Ovo se ne može poništiti.', ['dup' => $t->code, 'keep' => $keep->code])))">
                                            @csrf <input type="hidden" name="keep" value="{{ $keep->id }}"><input type="hidden" name="duplicate" value="{{ $t->id }}"><input type="hidden" name="confirm" value="1">
                                            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Spoji u :code', ['code' => $keep->code]) }}</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-2 text-[11px] text-muted">{{ __('Predlog za zadržavanje: pesma koja je najviše emitovana (pri jednakom broju – starija). Da zadržite drugu, otvorite je i obrišite ili spojite ručno ovu.') }}</p>
            </div>
        @endforeach
    </div>
</x-admin.layout>
