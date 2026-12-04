<x-admin.layout :title="__('Istorija izmena: ').$label">
    <x-slot:actions><a href="{{ route("admin.$route.edit", $item) }}" class="a-btn a-btn-ghost">{{ __('← Nazad na uređivanje') }}</a></x-slot:actions>
    <div class="a-card">
        <p class="border-b border-line p-4 text-sm text-muted">{{ __('Svako čuvanje pravi novu verziju. Vraćanjem stare verzije trenutna se ne gubi – i ona ostaje u istoriji. Čuva se poslednjih :value verzija.', ['value' => setting('cms.revisions_keep', 50)]) }}</p>
        <table class="a-table">
            <thead><tr><th>{{ __('Verzija') }}</th><th>{{ __('Vreme') }}</th><th>{{ __('Autor') }}</th><th>{{ __('Napomena') }}</th><th class="text-right">{{ __('Akcije') }}</th></tr></thead>
            <tbody>
            @forelse ($revisions as $r)
                <tr>
                    <td>{{ __('v:version', ['version' => $r->version]) }} @if ($r->is_autosave)<span class="badge badge-orange">{{ __('autosave') }}</span>@endif @if ($loop->first && ! $r->is_autosave)<span class="badge badge-green">{{ __('trenutna') }}</span>@endif</td>
                    <td class="whitespace-nowrap">{{ $r->created_at->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $r->user?->name ?? '—' }}</td>
                    <td class="text-muted">{{ $r->note }}</td>
                    <td class="whitespace-nowrap text-right">
                        @foreach (locales() as $loc)<a target="_blank" href="{{ route("admin.$route.preview", [$item, $loc, 'revision' => $r->id]) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled') }} {{ strtoupper($loc) }}</a>@endforeach
                        <form method="POST" action="{{ route("admin.$route.restore", [$item, $r]) }}" class="inline" onsubmit="return window.confirm(@js(__('Vratiti sadržaj na ovu verziju?')))">@csrf<button class="a-btn a-btn-primary a-btn-sm">{{ __('Vrati') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nema sačuvanih verzija.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin.layout>
