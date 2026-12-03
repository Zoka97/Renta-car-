<x-admin.layout :title="'Podešavanja teme: '.$theme->name">
    <a href="{{ route('admin.themes.index') }}" class="mb-4 inline-block text-sm text-accent">← Sve teme</a>
    <form method="POST" action="{{ route('admin.themes.settings.update', $theme) }}" class="a-card grid max-w-5xl gap-5 p-5 sm:grid-cols-2">
        @csrf @method('PUT')
        <p class="text-sm text-muted sm:col-span-2">Podešavanja se čuvaju posebno za svaku temu. Promena ne utiče na posetioce dok tema nije aktivna — dugme „Sačuvaj i pogledaj“ otvara pregled samo za vas.</p>
        @foreach ($schema as $key => $def)
            @php
                $type = match ($def['type']) { 'bool' => 'checkbox', default => $def['type'] };
                $f = ['name' => "settings[$key]", 'label' => $def['label'] ?? $key, 'type' => $type, 'options' => $def['options'] ?? [],
                      'span' => $def['type'] === 'media' ? 'sm:col-span-2' : '', 'required' => $def['type'] === 'select'];
            @endphp
            <x-admin.field :f="$f" :value="$theme->value($key)" />
        @endforeach
        <div class="flex flex-wrap gap-2 sm:col-span-2">
            <button class="a-btn a-btn-primary">Sačuvaj</button>
            <button name="preview" value="1" class="a-btn a-btn-ghost" formtarget="_blank">Sačuvaj i pogledaj</button>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.themes.settings.reset', $theme) }}" class="mt-4" onsubmit="return confirm('Vratiti podrazumevane vrednosti ove teme?')">@csrf
        <button class="a-btn a-btn-ghost a-btn-sm">Vrati podrazumevane vrednosti</button>
    </form>
</x-admin.layout>
