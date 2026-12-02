<x-admin.layout :title="$role->exists ? 'Uloga: '.$role->label : 'Nova uloga'">
    <x-slot:actions><a href="{{ route('admin.roles.index') }}" class="a-btn a-btn-ghost">← Uloge</a></x-slot:actions>
    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="max-w-5xl space-y-5">
        @csrf @if ($role->exists) @method('PUT') @endif
        <div class="a-card grid gap-4 p-5 sm:grid-cols-2">
            @if (! $role->is_system)<x-admin.field :f="['name' => 'name', 'label' => 'Sistemski naziv (npr. urednik_muzike)', 'required' => true, 'span' => '']" :value="$role->name" />@endif
            <x-admin.field :f="['name' => 'label', 'label' => 'Naziv', 'required' => true, 'span' => '']" :value="$role->label" />
            <x-admin.field :f="['name' => 'description', 'label' => 'Opis', 'type' => 'textarea', 'rows' => 2]" :value="$role->description" />
            <x-admin.field :f="['name' => 'requires_2fa', 'label' => 'Obavezna dvofaktorska autentifikacija', 'type' => 'checkbox']" :value="$role->requires_2fa" />
        </div>
        @if ($role->name === 'super_admin')
            <p class="a-card p-5 text-sm text-muted">Super Admin uvek ima sve dozvole.</p>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($groups as $group => $perms)
                    <div class="a-card p-4" x-data>
                        <div class="mb-2 flex items-center"><p class="a-label !mb-0">{{ $group }}</p><button type="button" class="ml-auto text-[11px] text-accent" @click="$el.closest('.a-card').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true)">sve</button></div>
                        @foreach ($perms as $p)
                            <label class="flex items-start gap-2 py-1 text-sm"><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked(in_array($p->id, $selected)) class="mt-1"> <span>{{ $p->label }}<br><code class="text-[10px] text-muted">{{ $p->name }}</code></span></label>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
        <button class="a-btn a-btn-primary">Sačuvaj ulogu</button>
    </form>
</x-admin.layout>
