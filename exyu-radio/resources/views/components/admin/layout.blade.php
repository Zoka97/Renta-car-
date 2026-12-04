@props(['title' => 'Administracija', 'actions' => null, 'subtitle' => null])
@php
    $user = auth()->user();
    $navigation = \App\Admin\Navigation::for($user);
    $groups = $navigation->groups();
    $activeItem = $navigation->active();
    $activeGroup = collect($groups)->search(fn ($items) => in_array($activeItem, $items, true));
    $tabs = $navigation->tabs();
    $badges = $navigation->badges();
    $unread = $user->unreadNotifications()->latest()->take(6)->get();
    $prefs = ['theme' => $user->adminPref('theme', 'dark'), 'density' => $user->adminPref('density', 'comfortable'), 'scale' => (float) $user->adminPref('scale', 1)];
    request()->attributes->set('admin_title', $title);
    $mobileBar = collect([
        ['admin.dashboard', [], __('Pregled'), 'dashboard.view', 'M3 12l9-9 9 9M5 10v10h14V10', null],
        ['admin.moderation.queue', [], __('Moderacija'), ['messages.moderate', 'requests.moderate'], 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z', $badges['messages'] + $badges['requests']],
        ['admin.articles.index', [], __('Članci'), ['articles.manage', 'articles.manage_own'], 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5', null],
        ['admin.radio', [], __('Radio'), ['stream.manage', 'playlists.manage', 'requests.moderate'], 'M4 9h16v11H4zM8 9l9-5M8 15h.01', null],
    ])->filter(fn ($b) => $navigation->can($b[3]))->take(4);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full {{ $prefs['theme'] === 'light' ? 'a-light' : '' }} {{ $prefs['density'] === 'compact' ? 'a-compact' : '' }}" style="--a-scale: {{ max(.85, min(1.25, $prefs['scale'])) }}" data-theme-pref="{{ $prefs['theme'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ setting('site.name', 'EXYU RADIO') }} {{ __('Kontrolni centar') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <script>
        (function () { var h = document.documentElement; if (h.dataset.themePref === 'system' && window.matchMedia('(prefers-color-scheme: light)').matches) h.classList.add('a-light'); })();
        window.EXYU_ADMIN = { mediaPicker: @js(route('admin.media.picker')), mediaStore: @js(route('admin.media.store')), search: @js(route('admin.search')), prefs: @js(route('admin.preferences')) };
    </script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @livewireStyles
    <script>window.exyuAdminT = @js(collect(['Dužina SEO naslova: :n (preporuka 30–65)', 'Dužina meta opisa: :n (preporuka 70–160)', 'Ključna reč u naslovu', 'Ključna reč u meta opisu', 'Ključna reč u URL-u', 'Ključna reč na početku teksta', 'Fokus ključna reč nije zadata', 'Dužina teksta: :n reči (preporuka 300+)', 'Opis nije zadat – biće korišćen početak teksta.'])->mapWithKeys(fn ($k) => [$k => __($k)]));</script>
</head>
<body class="h-full" x-data="{ side: false }" @keydown.window.prevent.ctrl.k="$dispatch('open-search')" @keydown.window.prevent.meta.k="$dispatch('open-search')">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[100] focus:rounded focus:bg-accent focus:px-3 focus:py-2 focus:text-on-accent">{{ __('Preskoči na sadržaj') }}</a>
@include('partials.staging-bar')
<div class="flex min-h-full">
    {{-- Sidebar --}}
    <aside :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="fixed inset-y-0 left-0 z-40 flex w-[17rem] flex-col border-r border-line bg-[var(--a-sidebar)] transition-transform lg:sticky lg:top-0 lg:h-screen lg:shrink-0" aria-label="{{ __('Glavna navigacija') }}">
        <div class="flex items-center gap-3 px-5 pb-3 pt-5">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-2">
                <img src="{{ asset('brand/logo-horizontal-dark.svg') }}" alt="{{ __('EXYU RADIO') }}" class="h-8 [html.a-light_&]:hidden">
                <img src="{{ asset('brand/logo-horizontal-light.svg') }}" alt="{{ __('EXYU RADIO') }}" class="hidden h-8 [html.a-light_&]:block">
            </a>
            <button type="button" class="a-icon-btn lg:hidden" @click="side = false" aria-label="{{ __('Zatvori meni') }}">✕</button>
        </div>
        <div class="px-5"><div class="retro-rule"></div><p class="eyebrow mt-2">{{ __('Kontrolni centar') }}</p></div>
        <nav class="mt-1 flex-1 overflow-y-auto px-2 pb-6" x-data="{ closed: JSON.parse(localStorage.getItem('exyu.nav.closed') || '[]'), toggle(g) { this.closed = this.closed.includes(g) ? this.closed.filter(x => x !== g) : [...this.closed, g]; localStorage.setItem('exyu.nav.closed', JSON.stringify(this.closed)); } }">
            @foreach ($groups as $group => $items)
                <button type="button" class="nav-group flex w-[calc(100%-1.4rem)] items-center justify-between text-left" @click="toggle(@js($group))" :aria-expanded="!closed.includes(@js($group)) || {{ $activeGroup === $group ? 'true' : 'false' }}">
                    <span>{{ $group }}</span><span class="text-[.6rem]" x-text="closed.includes(@js($group)) && !{{ $activeGroup === $group ? 'true' : 'false' }} ? '+' : '–'"></span>
                </button>
                <div x-show="!closed.includes(@js($group)) || {{ $activeGroup === $group ? 'true' : 'false' }}">
                    @foreach ($items as $item)
                        @php $isActive = $activeItem === $item; $count = isset($item['badge']) ? ($badges[$item['badge']] ?? 0) : 0; @endphp
                        <a href="{{ $navigation->url($item) }}" class="nav-link {{ $isActive ? 'active' : '' }}" @if ($isActive) aria-current="page" @endif>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                            <span class="flex-1 truncate">{{ __((string) ($item['label'])) }}</span>
                            @if (! empty($item['coming']))<span class="badge badge-gold !px-1.5 !py-0 !text-[.6rem]">{{ __('Soon') }}</span>@endif
                            @if ($count > 0)<span class="badge badge-orange !py-0">{{ $count > 99 ? '99+' : $count }}</span>@endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="border-t border-line p-3">
            <a href="{{ lroute('home', [], 'sr') }}" target="_blank" rel="noopener" class="a-btn a-btn-ghost a-btn-sm w-full">{{ __('Otvori sajt ↗') }}</a>
        </div>
    </aside>
    <div x-cloak x-show="side" @click="side=false" class="fixed inset-0 z-30 bg-[var(--a-overlay)] lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 border-b border-line bg-[color-mix(in_srgb,var(--a-bg)_88%,transparent)] backdrop-blur">
            <div class="flex h-16 items-center gap-2 px-3 sm:px-6">
                <button type="button" class="a-icon-btn lg:hidden" @click="side = !side" aria-label="{{ __('Otvori meni') }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0 flex-1">
                    @if ($activeGroup)<p class="hidden text-[11px] text-muted sm:block">{{ $activeGroup }} @if ($activeItem) › {{ __((string) ($activeItem['label'])) }} @endif</p>@endif
                    <h1 class="truncate font-display text-lg text-cream sm:text-xl">{{ $title }}</h1>
                </div>
                <button type="button" @click="$dispatch('open-search')" class="hidden h-9 min-w-56 items-center gap-2 rounded-lg border border-line bg-panel px-3 text-sm text-muted hover:border-accent md:flex" aria-label="{{ __('Globalna pretraga') }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4"/></svg>
                    <span class="flex-1 text-left">{{ __('Pretraga…') }}</span><kbd class="rounded border border-line px-1.5 text-[10px]">Ctrl K</kbd>
                </button>
                <button type="button" @click="$dispatch('open-search')" class="a-icon-btn md:hidden" aria-label="{{ __('Pretraga') }}"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4"/></svg></button>

                @include('admin.partials.quick-actions-menu')

                <button type="button" class="a-icon-btn" x-data @click="$store.adminPrefs.toggleTheme()" :aria-label="document.documentElement.classList.contains('a-light') ? @js(__('Tamni režim')) : @js(__('Svetli režim'))" title="{{ __('Svetli / tamni režim') }}">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                </button>

                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="a-icon-btn relative" aria-label="{{ __('Obaveštenja (:notifications nepročitanih)', ['notifications' => $badges['notifications']]) }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                        @if ($badges['notifications'])<span class="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-accent px-1 text-[10px] font-bold text-on-accent">{{ $badges['notifications'] > 99 ? '99+' : $badges['notifications'] }}</span>@endif
                    </button>
                    <div x-cloak x-show="open" @click.outside="open=false" class="a-card fixed inset-x-3 top-16 p-2 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-96">
                        <div class="flex items-center justify-between px-2 py-1"><span class="text-xs font-semibold text-muted">{{ __('Obaveštenja') }}</span>
                            @if ($badges['notifications'])<form method="POST" action="{{ route('admin.notifications.read') }}">@csrf<button class="text-xs text-teal">{{ __('Označi sve kao pročitano') }}</button></form>@endif</div>
                        @forelse ($unread as $n)
                            @include('admin.notifications._item', ['n' => $n, 'compact' => true])
                        @empty
                            <p class="empty-state !py-6">{{ __('Nema novih obaveštenja.') }}</p>
                        @endforelse
                        <a href="{{ route('admin.notifications.index') }}" class="mt-1 block rounded-lg px-2 py-2 text-center text-xs font-semibold text-accent hover:bg-panel-2">{{ __('Notification Center →') }}</a>
                    </div>
                </div>

                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-panel-2" aria-label="{{ __('Korisnički meni') }}">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-sm font-bold text-on-accent">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="hidden text-left xl:block"><span class="block text-xs font-semibold text-cream">{{ $user->name }}</span><span class="block text-[10px] text-muted">{{ $user->roles->pluck('label')->implode(', ') }}</span></span>
                    </button>
                    <div x-cloak x-show="open" @click.outside="open=false" class="a-card absolute right-0 mt-2 w-64 p-2" x-data>
                        <a href="{{ route('admin.profile') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-panel-2">{{ __('Moj profil') }}</a>
                        <a href="{{ route('admin.profile.2fa') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-panel-2">{{ __('Dvofaktorska zaštita') }}</a>
                        <div class="my-2 border-t border-line"></div>
                        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Prikaz') }}</p>
                        <div class="grid grid-cols-3 gap-1 px-2 pb-2 text-xs">
                            @foreach (['dark' => __('Tamni'), 'light' => __('Svetli'), 'system' => __('Sistem')] as $k => $l)
                                <button type="button" class="rounded-md border border-line px-2 py-1.5" :class="$store.adminPrefs.theme === '{{ $k }}' ? 'border-accent text-accent' : ''" @click="$store.adminPrefs.set({ theme: '{{ $k }}' })">{{ __((string) ($l)) }}</button>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-2 gap-1 px-2 pb-2 text-xs">
                            @foreach (['comfortable' => __('Udobno'), 'compact' => __('Kompaktno')] as $k => $l)
                                <button type="button" class="rounded-md border border-line px-2 py-1.5" :class="$store.adminPrefs.density === '{{ $k }}' ? 'border-accent text-accent' : ''" @click="$store.adminPrefs.set({ density: '{{ $k }}' })">{{ __((string) ($l)) }}</button>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-2 px-3 pb-2 text-xs">
                            <span class="text-muted">{{ __('Tekst') }}</span>
                            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="$store.adminPrefs.set({ scale: Math.max(.85, +($store.adminPrefs.scale - .05).toFixed(2)) })" aria-label="{{ __('Manji tekst') }}">{{ __('A−') }}</button>
                            <span class="w-10 text-center" x-text="Math.round($store.adminPrefs.scale * 100) + '%'"></span>
                            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="$store.adminPrefs.set({ scale: Math.min(1.25, +($store.adminPrefs.scale + .05).toFixed(2)) })" aria-label="{{ __('Veći tekst') }}">{{ __('A+') }}</button>
                        </div>
                        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Jezik administracije') }}</p>
                        @include('admin.partials.language-switch', ['class' => 'grid grid-cols-2 gap-1 px-2 pb-2'])
                        <div class="my-1 border-t border-line"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-sm text-danger hover:bg-panel-2">{{ __('Odjava') }}</button></form>
                    </div>
                </div>
            </div>
            @if ($tabs)
                <nav class="flex gap-1 overflow-x-auto px-3 pb-2 sm:px-6" aria-label="{{ __('Odeljak') }}">
                    @foreach ($tabs as $t)<a href="{{ $t['url'] }}" class="tab {{ $t['active'] ? 'active' : '' }}" @if ($t['active']) aria-current="page" @endif>{{ __((string) ($t['label'])) }}</a>@endforeach
                </nav>
            @endif
        </header>

        <main id="main" class="flex-1 p-3 pb-24 sm:p-6 lg:pb-6">
            @if ($subtitle)<p class="-mt-1 mb-4 text-sm text-muted">{{ $subtitle }}</p>@endif
            @foreach (['success' => 'success', 'warning' => 'gold', 'error' => 'danger'] as $k => $tone)
                @if (session($k))
                    <div class="mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm" style="border-color: color-mix(in srgb, var(--a-{{ $tone }}) 45%, transparent); background: color-mix(in srgb, var(--a-{{ $tone }}) 10%, transparent); color: var(--a-heading)" role="{{ $k === 'error' ? 'alert' : 'status' }}">
                        <span class="mt-1 dot" style="color: var(--a-{{ $tone }})"></span><span class="flex-1">{!! nl2br(e(session($k))) !!}</span>
                    </div>
                @endif
            @endforeach
            @if ($errors->any())
                <div class="mb-4 rounded-xl border px-4 py-3 text-sm" style="border-color: color-mix(in srgb, var(--a-danger) 45%, transparent); background: color-mix(in srgb, var(--a-danger) 10%, transparent)" role="alert"><p class="font-semibold text-danger">{{ __('Proverite unete podatke:') }}</p><ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @if ($actions)<div class="mb-5 flex flex-wrap items-center justify-end gap-2">{{ $actions }}</div>@endif
            {{ $slot }}
        </main>
        <footer class="hidden border-t border-line px-6 py-4 text-[11px] text-muted lg:block">{{ __('ExYu Radio CMS v:value · Laravel :version ·', ['value' => config('exyu.version'), 'version' => app()->version()]) }} <a href="{{ route('admin.help') }}" class="hover:text-accent">{{ __('Pomoć i dokumentacija') }}</a></footer>
    </div>
</div>

{{-- Mobile bottom bar: the most frequent operations --}}
@if ($mobileBar->isNotEmpty())
<nav class="fixed inset-x-0 bottom-0 z-30 grid border-t border-line bg-[var(--a-sidebar)] pb-[env(safe-area-inset-bottom)] lg:hidden" style="grid-template-columns: repeat({{ $mobileBar->count() + 1 }}, minmax(0, 1fr))" aria-label="{{ __('Brze stavke') }}">
    @foreach ($mobileBar as [$r, $p, $l, $perm, $icon, $count])
        <a href="{{ route($r, $p) }}" class="relative flex flex-col items-center gap-0.5 py-2 text-[10px] {{ request()->routeIs($r) ? 'text-accent' : 'text-muted' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="{{ $icon }}"/></svg>{{ __((string) ($l)) }}
            @if ($count)<span class="absolute right-[calc(50%-1.4rem)] top-1 grid h-4 min-w-4 place-items-center rounded-full bg-accent px-1 text-[9px] font-bold text-on-accent">{{ $count > 99 ? '99+' : $count }}</span>@endif
        </a>
    @endforeach
    <button type="button" @click="side = true" class="flex flex-col items-center gap-0.5 py-2 text-[10px] text-muted"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16"/></svg>{{ __('Meni') }}</button>
</nav>
@endif

@include('admin.partials.global-search')
@include('admin.partials.media-modal')
<div x-data="toasts" class="fixed bottom-20 right-4 z-[90] space-y-2 lg:bottom-4" aria-live="polite">
    <template x-for="t in list" :key="t.id"><div class="a-card px-4 py-3 text-sm" x-text="t.text"></div></template>
</div>
<script>window.EXYU_PREFS = @js($prefs);</script>
@livewireScriptConfig
</body>
</html>
