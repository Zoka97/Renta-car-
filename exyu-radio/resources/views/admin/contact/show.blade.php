<x-admin.layout :title="__('Poruka: ').($m->subject ?: 'bez naslova')">
    <x-slot:actions><a href="{{ route('admin.contact.index') }}" class="a-btn a-btn-ghost">{{ __('← Sve poruke') }}</a></x-slot:actions>
    <div class="grid max-w-5xl gap-5 lg:grid-cols-[1fr_300px]">
        <div class="a-card p-5">
            <p class="text-sm"><strong class="text-cream">{{ $m->name }}</strong> &lt;{{ $m->email }}&gt;</p>
            <p class="text-xs text-muted">{{ $m->created_at->format('d.m.Y H:i') }}</p>
            <div class="mt-4 whitespace-pre-line break-words rounded-lg bg-black/30 p-4">{{ $m->message }}</div>
            <a href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: '.($m->subject ?: setting('site.name', 'EXYU RADIO'))) }}" class="a-btn a-btn-primary mt-4">{{ __('Odgovori emailom') }}</a>
        </div>
        <div class="space-y-4">
            <form method="POST" action="{{ route('admin.contact.update', $m) }}" class="a-card space-y-3 p-5">
                @csrf @method('PUT')
                <label class="a-label">{{ __('Status') }}</label>
                <select name="status" class="a-input">@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected($m->status === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
                <button class="a-btn a-btn-ghost w-full">{{ __('Sačuvaj status') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.contact.destroy', $m) }}" onsubmit="return window.confirm(@js(__('Obrisati poruku?')))" class="a-card p-5">@csrf @method('DELETE')<button class="a-btn a-btn-danger w-full">{{ __('Obriši poruku') }}</button></form>
        </div>
    </div>
</x-admin.layout>
