<x-admin.layout :title="__('Globalna podešavanja')">
    <div class="mb-5 flex flex-wrap gap-1">
        @foreach ($schema as $g => $def)
            @continue(! auth()->user()->hasPermission('settings.manage') && $g !== 'seo')
            <a href="{{ route('admin.settings.edit', $g) }}" class="tab" aria-selected="{{ $g === $group ? 'true' : 'false' }}">{{ __((string) ($def['label'])) }}</a>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.settings.update', $group) }}" class="a-card grid max-w-5xl gap-5 p-5 sm:grid-cols-2">
        @csrf @method('PUT')
        @foreach ($fields as $key => $f)
            @php
                $name = str_replace('.', '__', $key);
                $value = setting($key, $f['default'] ?? null);
                $type = match ($f['type']) { 'bool' => 'checkbox', 'translatable' => 'text', 'translatable_textarea' => 'textarea', default => $f['type'] };
                $wide = in_array($f['type'], ['textarea', 'translatable', 'translatable_textarea', 'media'], true);
                $def = ['name' => $name, 'label' => $f['label'], 'type' => $type, 'options' => $f['options'] ?? [], 'help' => $f['help'] ?? null,
                        'translatable' => in_array($f['type'], ['translatable', 'translatable_textarea'], true), 'span' => $wide ? 'sm:col-span-2' : '', 'mono' => $key === 'theme.custom_css' || str_contains($key, 'robots') || str_contains($key, 'head_code'),
                        'rows' => $key === 'theme.custom_css' ? 10 : 3, 'required' => $f['type'] === 'select'];
            @endphp
            @if ($f['type'] === 'password')
                <div>
                    <label class="a-label">{{ __((string) ($f['label'])) }}</label>
                    <input type="password" name="{{ $name }}" autocomplete="new-password" class="a-input" placeholder="{{ setting($key) ? __('•••••••• (sačuvano – ostavite prazno da se ne menja)') : __('nije podešeno') }}">
                    @if (setting($key))<label class="mt-1 flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="{{ $name }}_clear" value="1"> {{ __('Obriši sačuvanu vrednost') }}</label>@endif
                    <p class="a-help">{{ __('Čuva se šifrovano.') }}</p>
                </div>
            @else
                <x-admin.field :f="$def" :value="$value" />
            @endif
        @endforeach
        <div class="sm:col-span-2"><button class="a-btn a-btn-primary">{{ __('Sačuvaj podešavanja') }}</button></div>
    </form>

    @if ($group === 'mail')
        <form method="POST" action="{{ route('admin.settings.mail-test') }}" class="a-card mt-5 flex max-w-5xl flex-wrap items-end gap-3 p-5">
            @csrf
            <div class="flex-1"><label class="a-label">{{ __('Pošalji probni email na') }}</label><input type="email" name="to" value="{{ auth()->user()->email }}" class="a-input" required></div>
            <button class="a-btn a-btn-ghost">{{ __('Pošalji probu') }}</button>
        </form>
    @endif
    @if ($group === 'backup')
        <p class="mt-4 text-sm text-muted">{{ __('Automatski backup zahteva cron zadatak na serveru (vidi dokumentaciju:') }} <code>php artisan schedule:run</code> {{ __('svakog minuta). Ručni backup i vraćanje:') }} <a href="{{ route('admin.backups.index') }}" class="text-accent">{{ __('Backup i restore') }}</a>.</p>
    @endif
</x-admin.layout>
