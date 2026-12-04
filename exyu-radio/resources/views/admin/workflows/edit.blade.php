<x-admin.layout :title="__('Radni tokovi')" :subtitle="__('Ko kreira, ko proverava, ko odobrava i ko objavljuje sadržaj. Svaki korak je dozvola, pa važi i za uloge koje sami napravite.')">
    <form method="POST" action="{{ route('admin.workflows.update') }}" class="max-w-5xl space-y-4">
        @csrf @method('PUT')
        <label class="a-card a-card-pad flex items-start gap-3">
            <input type="checkbox" name="enabled" value="1" @checked($enabled) class="mt-1 h-5 w-5 accent-[var(--a-accent)]">
            <span><span class="block font-semibold text-cream">{{ __('Urednički radni tok za članke') }}</span>
                <span class="text-sm text-muted">{{ __('Kada je uključen, članak prolazi korake') }} <em>{{ __('nacrt → provera → odobrenje → objava') }}</em> {{ __('i ne može se objaviti pre odobrenja. Svaki korak se beleži (ko, kada, napomena), a sledeći u lancu dobija obaveštenje.') }}</span></span>
        </label>
        <div class="a-card overflow-x-auto">
            <table class="a-table">
                <thead><tr><th>{{ __('Uloga') }}</th>@foreach ($steps as $k => $s)<th class="text-center">{{ __((string) ($s['label'])) }}<br><span class="normal-case tracking-normal text-[10px]">{{ $s['perm'] }}</span></th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($roles as $role)
                        @php $names = $role->permissions->pluck('name'); $locked = $role->name === 'super_admin'; @endphp
                        <tr>
                            <td><span class="text-cream">{{ __((string) ($role->label)) }}</span> @if ($locked)<span class="badge ml-1">{{ __('sve dozvole') }}</span>@elseif (! $role->is_system)<span class="badge badge-teal ml-1">{{ __('prilagođena') }}</span>@endif</td>
                            @foreach ($steps as $k => $s)
                                <td class="text-center"><input type="checkbox" name="steps[{{ $k }}][]" value="{{ $role->id }}" @checked($locked || $names->contains($s['perm']) || ($k === 'create' && $names->contains('articles.manage'))) @disabled($locked) aria-label="{{ __((string) ($role->label)) }} – {{ __((string) ($s['label'])) }}" class="h-4 w-4 accent-[var(--a-accent)]"></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="grid gap-3 text-xs text-muted sm:grid-cols-2 lg:grid-cols-4">@foreach ($steps as $s)<p><strong class="text-cream">{{ __((string) ($s['label'])) }}:</strong> {{ __($s['help']) }}</p>@endforeach</div>
        <p class="text-xs text-muted">{{ __('Kolona „Kreira“ dodeljuje dozvolu za sopstvene članke; uloge sa dozvolom za sve članke (articles.manage) takođe kreiraju. Super Admin uvek ima sve korake.') }}</p>
        <button class="a-btn a-btn-primary">{{ __('Sačuvaj radni tok') }}</button>
    </form>
</x-admin.layout>
