{{-- Shown only to administrators who are previewing a theme that is not active. --}}
<div class="sticky top-0 z-[90] flex flex-wrap items-center justify-center gap-3 bg-[#F7C331] px-4 py-2 text-center text-sm font-semibold text-black">
    <span>PREGLED TEME: {{ $previewTheme->name }} {{ $previewTheme->version }} — posetioci i dalje vide aktivnu temu.</span>
    @if (auth()->user()?->hasPermission('themes.manage'))
        <form method="POST" action="{{ route('admin.themes.activate', $previewTheme) }}">@csrf<button class="rounded bg-black px-3 py-1 text-xs text-[#F7C331]">Aktiviraj ovu temu</button></form>
        <a href="{{ route('admin.themes.settings', $previewTheme) }}" class="rounded border border-black px-3 py-1 text-xs">Podesi</a>
        <form method="POST" action="{{ route('admin.themes.preview.stop') }}">@csrf<button class="rounded border border-black px-3 py-1 text-xs">Završi pregled</button></form>
    @endif
</div>
