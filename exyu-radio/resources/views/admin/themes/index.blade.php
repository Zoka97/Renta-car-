<x-admin.layout :title="__('Izgled i teme')">
    <p class="mb-5 max-w-3xl text-sm text-muted">
        {{ __('Tema određuje samo izgled javnog sajta (boje, fontove, logo, pozadine, izgled plejera i prikaz sekcija). Sadržaj – stranice, članci, sekcije početne strane, meniji i podešavanja – čuva se u bazi i ostaje netaknut pri promeni, ažuriranju ili uklanjanju teme. Redosled i uključivanje sekcija početne strane uređujete u') }} <a href="{{ route('admin.homepage.index') }}" class="text-accent">{{ __('Početna stranica') }}</a>.
    </p>

    <div class="mb-6 flex flex-wrap gap-2">
        @if ($previous)
            <form method="POST" action="{{ route('admin.themes.revert') }}" onsubmit="return window.confirm(@js(__('Vratiti prethodnu temu „:name“?', ['name' => $previous->name])))">@csrf
                <button class="a-btn a-btn-ghost">{{ __('↺ Vrati prethodnu temu (:name)', ['name' => $previous->name]) }}</button>
            </form>
        @endif
        @if ($previewing)
            <form method="POST" action="{{ route('admin.themes.preview.stop') }}">@csrf<button class="a-btn a-btn-ghost">{{ __('Završi pregled teme „:previewing“', ['previewing' => $previewing]) }}</button></form>
        @endif
    </div>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($themes as $t)
            <div class="a-card flex flex-col overflow-hidden {{ $t->is_active ? 'ring-2 ring-accent' : '' }}">
                <div class="aspect-[16/9] bg-black/40">
                    @if ($img = $t->previewImageUrl())
                        <img src="{{ $img }}" alt="{{ $t->name }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center gap-1 p-6">
                            @foreach (collect($t->schema())->filter(fn ($d) => ($d['type'] ?? '') === 'color')->keys()->map(fn ($k) => $t->value($k)) as $c)
                                <span class="h-14 flex-1 rounded" style="background: {{ $c }}"></span>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="flex flex-1 flex-col gap-3 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-2xl text-cream">{{ $t->name }}</h2>
                            <p class="text-xs text-muted">{{ __('v:version', ['version' => $t->version]) }} @if($t->author)· {{ $t->author }}@endif @if($t->is_builtin){{ __('· ugrađena') }} @endif</p>
                        </div>
                        @if ($t->is_active)<span class="badge badge-green">{{ __('Aktivna') }}</span>
                        @elseif (! $t->filesPresent())<span class="badge badge-red">{{ __('Fajlovi nedostaju') }}</span>
                        @else<span class="badge badge-gray">{{ __('Neaktivna') }}</span>@endif
                    </div>
                    <p class="text-sm text-muted">{{ stored_text($t->description) }}</p>
                    <p class="text-xs text-muted">{{ __('Izgled plejera:') }} {{ implode(', ', array_map(fn ($o) => stored_text($o), (array) data_get($t->manifest, 'settings.player_style.options', ['cassette' => 'Kasetofon']))) }}</p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-2">
                        @if ($t->filesPresent())
                            <a href="{{ route('admin.themes.preview', $t) }}" class="a-btn a-btn-ghost a-btn-sm" target="_blank" rel="noopener">{{ __('Pregled') }}</a>
                            <a href="{{ route('admin.themes.settings', $t) }}" class="a-btn a-btn-ghost a-btn-sm">{{ $t->presets() ? __('Palete boja i podešavanja') : __('Podešavanja') }}</a>
                            @if ($t->is_active)
                                @unless ($t->slug === \App\Services\Themes\ThemeManager::DEFAULT)
                                    <form method="POST" action="{{ route('admin.themes.deactivate', $t) }}">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Deaktiviraj') }}</button></form>
                                @endunless
                            @else
                                <form method="POST" action="{{ route('admin.themes.activate', $t) }}">@csrf<button class="a-btn a-btn-primary a-btn-sm">{{ __('Aktiviraj') }}</button></form>
                            @endif
                        @endif
                        @if (! $t->is_builtin && ! $t->is_active && auth()->user()->hasPermission('themes.install'))
                            <form method="POST" action="{{ route('admin.themes.destroy', $t) }}" class="flex gap-1" onsubmit="return window.confirm(@js(__('Ukloniti temu? Sadržaj sajta ostaje, a fajlovi teme se arhiviraju.')))">
                                @csrf @method('DELETE')
                                <input type="password" name="password" required placeholder="{{ __('Lozinka') }}" class="a-input !w-28 !py-1 text-xs" autocomplete="current-password">
                                <button class="a-btn a-btn-danger a-btn-sm">{{ __('Ukloni') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        @if (auth()->user()->hasPermission('themes.install'))
            <form method="POST" action="{{ route('admin.themes.install') }}" enctype="multipart/form-data" class="a-card space-y-3 p-5">
                @csrf
                <h2 class="font-display text-xl text-cream">{{ __('Instaliraj ili ažuriraj temu (ZIP)') }}</h2>
                <p class="text-xs text-muted">{{ __('Paket mora da sadrži') }} <code>theme.json</code>{{ __('; dozvoljeni su CSS, fontovi, slike i Blade prikazi za javni sajt (bez PHP koda, bez izmena administracije). Maks. 30 MB (PHP limit: :maxupload). Instalirajte samo teme iz pouzdanog izvora. Pre ažuriranja pravi se rezervna kopija postojeće teme. Format paketa je opisan u', ['maxupload' => $maxUpload]) }} <code>docs/THEMES.md</code>.</p>
                <input type="file" name="file" accept=".zip" required class="a-input">
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="password" name="password" required placeholder="{{ __('Vaša lozinka (potvrda)') }}" class="a-input" autocomplete="current-password">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="update" value="1"> {{ __('Ažuriraj postojeću temu') }}</label>
                </div>
                <button class="a-btn a-btn-primary">{{ __('Instaliraj temu') }}</button>
            </form>
        @endif
        <div class="a-card p-5">
            <h2 class="mb-3 font-display text-xl text-cream">{{ __('Istorija promena') }}</h2>
            <table class="a-table">
                <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Tema') }}</th><th>{{ __('Radnja') }}</th><th>{{ __('Korisnik') }}</th></tr></thead>
                <tbody>
                @forelse ($events as $e)
                    <tr>
                        <td class="text-xs">{{ $e->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-xs">{{ $e->theme_slug }}</td>
                        <td class="text-xs">{{ ['installed' => 'instalirana', 'updated' => __('ažurirana'), 'activated' => __('aktivirana'), 'deactivated' => 'deaktivirana', 'reverted' => __('vraćena'), 'removed' => 'uklonjena', 'settings' => __('podešavanja')][$e->action] ?? $e->action }}@if($e->from_slug) <span class="text-muted">{{ __('(umesto :from_slug)', ['from_slug' => $e->from_slug]) }}</span>@endif</td>
                        <td class="text-xs">{{ $e->user?->name ?? 'sistem' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-xs text-muted">{{ __('Još nema promena.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin.layout>
