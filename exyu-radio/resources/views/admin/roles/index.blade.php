<x-admin.layout title="Uloge i dozvole">
    <x-slot:actions><a href="{{ route('admin.roles.create') }}" class="a-btn a-btn-primary">+ Nova uloga</a></x-slot:actions>
    <div class="a-card">
        <table class="a-table">
            <thead><tr><th>Uloga</th><th>Dozvole</th><th>Korisnika</th><th>2FA</th><th></th></tr></thead>
            <tbody>
            @foreach ($roles as $r)
                <tr>
                    <td><span class="font-semibold text-cream">{{ $r->label }}</span> @if ($r->is_system)<span class="badge badge-gray">sistemska</span>@endif<br><span class="text-xs text-muted">{{ $r->description }}</span></td>
                    <td>{{ $r->name === 'super_admin' ? 'sve' : $r->permissions_count.' / '.$total }}</td>
                    <td>{{ $r->users_count }}</td>
                    <td>{!! $r->requires_2fa ? '<span class="badge badge-orange">obavezna</span>' : '—' !!}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('admin.roles.edit', $r) }}" class="a-btn a-btn-ghost a-btn-sm">Uredi</a>
                        @unless ($r->is_system)<form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="inline" onsubmit="return confirm('Obrisati ulogu?')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">Obriši</button></form>@endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-admin.layout>
