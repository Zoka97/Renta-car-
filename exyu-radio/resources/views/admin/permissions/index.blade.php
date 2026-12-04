<x-admin.layout :title="__('Dozvole')" :subtitle="__('Matrica uloga i dozvola. Prilagođene uloge pravite u Users & Roles → Uloge; ovde svakoj ulozi dodeljujete dozvole. Svaka izmena se beleži u audit log.')">
    <form method="POST" action="{{ route('admin.permissions.update') }}" data-confirm="{{ __('Sačuvati izmene dozvola za sve uloge?') }}">
        @csrf @method('PUT')
        <div class="a-card max-h-[70vh] overflow-auto">
            <table class="a-table">
                <thead class="sticky top-0 z-10 bg-panel">
                    <tr><th class="min-w-64">{{ __('Dozvola') }}</th>@foreach ($roles as $r)<th class="text-center">{{ __((string) ($r->label)) }}<br><span class="normal-case tracking-normal text-[10px]">{{ $r->users_count }} {{ __('korisn.') }}</span></th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group => $perms)
                        <tr><td colspan="{{ $roles->count() + 1 }}" class="bg-sunken text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $group }}</td></tr>
                        @foreach ($perms as $p)
                            <tr>
                                <td><span class="text-cream">{{ __((string) ($p->label)) }}</span><br><code class="text-[10px] text-muted">{{ $p->name }}</code></td>
                                @foreach ($roles as $r)
                                    @php $locked = $r->name === 'super_admin'; @endphp
                                    <td class="text-center"><input type="checkbox" name="matrix[{{ $r->id }}][]" value="{{ $p->id }}" @checked($locked || $r->permissions->contains('id', $p->id)) @disabled($locked) class="h-4 w-4 accent-[var(--a-accent)]" aria-label="{{ __((string) ($r->label)) }}: {{ __((string) ($p->label)) }}"></td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-3"><button class="a-btn a-btn-primary">{{ __('Sačuvaj dozvole') }}</button><span class="text-xs text-muted">{{ __('Super Admin uvek ima sve dozvole i ne može se menjati.') }}</span></div>
    </form>
</x-admin.layout>
