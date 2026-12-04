{{-- Shown only to administrators who are previewing a theme or a colour palette. Visitors never see it. --}}
@php
    $pp = (array) session('theme_palette_preview', []);
    $presetKey = ($pp['slug'] ?? null) === $previewTheme->slug ? ($pp['preset'] ?? null) : null;
    $preset = $presetKey ? ($previewTheme->presets()[$presetKey] ?? null) : null;
@endphp
<div class="sticky top-0 z-[90] flex flex-wrap items-center justify-center gap-3 bg-[#E7B84B] px-4 py-2 text-center text-sm font-semibold text-[#211F20]">
    <span>
        @if ($preset)
            PREGLED PALETE: {{ $preset['name'] }} ({{ $previewTheme->name }}) — ništa nije sačuvano; posetioci vide trenutni izgled.
        @else
            PREGLED TEME: {{ $previewTheme->name }} {{ $previewTheme->version }} — posetioci i dalje vide aktivnu temu.
        @endif
    </span>
    @if (auth()->user()?->hasPermission('themes.manage'))
        @if ($preset)
            <form method="POST" action="{{ route('admin.themes.presets.apply', [$previewTheme, $presetKey]) }}">@csrf<input type="hidden" name="return" value="site"><button class="rounded bg-[#211F20] px-3 py-1 text-xs text-[#E7B84B]">Primeni ovu paletu</button></form>
        @elseif (! $previewTheme->is_active)
            <form method="POST" action="{{ route('admin.themes.activate', $previewTheme) }}">@csrf<button class="rounded bg-[#211F20] px-3 py-1 text-xs text-[#E7B84B]">Aktiviraj ovu temu</button></form>
        @endif
        <a href="{{ route('admin.themes.settings', $previewTheme) }}" class="rounded border border-[#211F20] px-3 py-1 text-xs">Podesi boje</a>
        <form method="POST" action="{{ route('admin.themes.preview.stop') }}">@csrf<button class="rounded border border-[#211F20] px-3 py-1 text-xs">Završi pregled</button></form>
    @endif
</div>
