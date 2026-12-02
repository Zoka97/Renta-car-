<x-admin.layout title="Moduli">
    <form method="POST" action="{{ route('admin.modules.update') }}" class="max-w-4xl space-y-3">
        @csrf @method('PUT')
        @foreach ($modules as $key => $label)
            <label class="a-card flex cursor-pointer items-start gap-4 p-4 hover:border-accent">
                <input type="hidden" name="modules[{{ $key }}]" value="0">
                <input type="checkbox" name="modules[{{ $key }}]" value="1" @checked(module_enabled($key)) class="mt-1 h-5 w-5 accent-[var(--color-accent)]">
                <span><span class="block font-semibold text-cream">{{ $label }}</span><span class="text-sm text-muted">{{ $info[$key] ?? '' }}</span></span>
            </label>
        @endforeach
        <button class="a-btn a-btn-primary">Sačuvaj</button>
    </form>
</x-admin.layout>
