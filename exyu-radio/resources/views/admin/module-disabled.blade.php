<x-admin.layout :title="$module['name'] ?? 'Modul je isključen'">
    <div class="a-card a-card-pad max-w-2xl">
        <span class="badge badge-gold">Modul je isključen</span>
        <p class="mt-3 text-sm">Modul <strong class="text-cream">{{ $module['name'] ?? $key }}</strong> je isključen, pa njegove stranice nisu dostupne. Podaci modula su sačuvani i biće ponovo dostupni kada se modul uključi.</p>
        @if (auth()->user()->hasPermission('modules.manage'))<a href="{{ route('admin.modules.index') }}" class="a-btn a-btn-primary mt-4">Otvori Modules</a>@endif
    </div>
</x-admin.layout>
