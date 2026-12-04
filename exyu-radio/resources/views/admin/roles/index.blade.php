<x-admin.layout :title="__('Uloge i dozvole')">
    <x-slot:actions><a href="{{ route('admin.roles.create') }}" class="a-btn a-btn-primary">{{ __('+ Nova uloga') }}</a></x-slot:actions>
    <div class="a-card">
        <table class="a-table">
            <thead><tr><th>{{ __('Uloga') }}</th><th>{{ __('Dozvole') }}</th><th>{{ __('Korisnika') }}</th><th>{{ __('2FA') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($roles as $r)
                <tr>
                    <td><span class="font-semibold text-cream">{{ __((string) ($r->label)) }}</span> @if ($r->is_system)<span class="badge badge-gray">{{ __('sistemska') }}</span>@endif<br><span class="text-xs text-muted">{{ stored_text($r->description) }}</span></td>
                    <td>{{ $r->name === 'super_admin' ? __('sve') : $r->permissions_count.' / '.$total }}</td>
                    <td>{{ $r->users_count }}</td>
                    <td>{!! $r->requires_2fa ? '<span class="badge badge-orange">'.e(__('obavezna')).'</span>' : '—' !!}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('admin.roles.edit', $r) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi') }}</a>
                        @unless ($r->is_system)<form method="POST" action="{{ route('admin.roles.destroy', $r) }}" class="inline" onsubmit="return window.confirm(@js(__('Obrisati ulogu?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši') }}</button></form>@endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-admin.layout>
