<x-admin.layout :title="__('Korisnici')">
    <x-slot:actions><a href="{{ route('admin.users.create') }}" class="a-btn a-btn-primary">{{ __('+ Novi korisnik') }}</a></x-slot:actions>
    <x-admin.saved-filters :page="request()->route()->getName()" />
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Ime ili email…') }}" class="a-input max-w-xs">
            <select name="role" class="a-input max-w-52" onchange="this.form.submit()"><option value="">{{ __('Sve uloge') }}</option>@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected(request('role') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Ime') }}</th><th>{{ __('Uloge') }}</th><th>{{ __('2FA') }}</th><th>{{ __('Status') }}</th><th>{{ __('Poslednja prijava') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><span class="font-semibold text-cream">{{ $u->name }}</span><br><span class="text-xs text-muted">{{ $u->email }}</span></td>
                    <td>@if ($u->is_owner)<span class="badge badge-gold mr-1" title="{{ __('Vlasnik sistema') }}">{{ __('Vlasnik') }}</span>@endif @foreach ($u->roles as $r)<span class="badge badge-blue mr-1">{{ __((string) ($r->label)) }}</span>@endforeach</td>
                    <td>@if ($u->hasTwoFactorEnabled())<span class="badge badge-green">{{ __('uključen') }}</span>@elseif ($u->requiresTwoFactor())<span class="badge badge-red">{{ __('obavezan – nije podešen') }}</span>@else<span class="badge badge-gray">{{ __('isključen') }}</span>@endif</td>
                    <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? __('aktivan') : 'deaktiviran' }}</span></td>
                    <td class="text-xs text-muted">{{ $u->last_login_at?->format('d.m.Y H:i') ?? __('nikad') }}</td>
                    <td class="text-right">@if (! $u->is_owner || $u->id === auth()->id())<a href="{{ route('admin.users.edit', $u) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi') }}</a>@else<span class="text-xs text-muted">{{ __('zaštićen') }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="p-3">{{ $users->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
