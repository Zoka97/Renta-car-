@props(['title' => 'Administracija', 'actions' => null])
@php
    $user = auth()->user();
    $nav = [
        'Pregled' => [
            ['admin.dashboard', 'Kontrolna tabla', 'dashboard.view', 'M3 12l9-9 9 9M5 10v10h14V10'],
        ],
        'Sadržaj' => [
            ['admin.homepage.index', 'Početna stranica', 'homepage.manage', 'M4 5h16v4H4zM4 11h10v8H4zM16 11h4v8h-4z'],
            ['admin.pages.index', 'Stranice', 'pages.manage', 'M6 2h9l5 5v15H6zM14 2v6h6'],
            ['admin.articles.index', 'Članci (magazin)', ['articles.manage', 'articles.manage_own'], 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5'],
            ['admin.categories.index', 'Kategorije', 'categories.manage', 'M4 6h7v5H4zM13 6h7v5h-7zM4 13h7v5H4zM13 13h7v5h-7z'],
            ['admin.tags.index', 'Tagovi', 'categories.manage', 'M3 12V3h9l9 9-9 9z'],
            ['admin.facts.index', 'Zanimljivosti', 'facts.manage', 'M12 2a7 7 0 0 0-4 12.7V18h8v-3.3A7 7 0 0 0 12 2zM9 21h6'],
            ['admin.media.index', 'Media Library', 'media.view', 'M3 5h18v14H3zM3 15l5-5 4 4 3-3 6 6'],
            ['admin.galleries.index', 'Galerije', 'galleries.manage', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
            ['admin.custom-fields.index', 'Prilagođena polja', 'custom_fields.manage', 'M4 7h16M4 12h10M4 17h7'],
        ],
        'Slušaoci' => [
            ['admin.moderation.index', 'Poruke slušalaca', 'messages.moderate', 'M4 4h16v12H7l-3 3z', ['type' => 'messages']],
            ['admin.moderation.index', 'Muzičke želje', 'requests.moderate', 'M9 18V5l11-2v13M9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM20 16a3 3 0 1 1-6 0 3 3 0 0 1 6 0z', ['type' => 'requests']],
            ['admin.contact.index', 'Kontakt poruke', 'contact.view', 'M3 6h18v12H3zM3 6l9 7 9-7'],
            ['admin.subscribers.index', 'Newsletter', 'subscribers.manage', 'M4 4h16v16H4zM4 8l8 5 8-5'],
            ['admin.moderation.log', 'Evidencija moderacije', ['messages.moderate', 'requests.moderate'], 'M5 3h14v18H5zM9 7h6M9 11h6M9 15h4'],
        ],
        'Radio' => [
            ['admin.stream.edit', 'Streaming', 'stream.manage', 'M2 12h3l3-8 4 16 4-12 2 4h4'],
            ['admin.playlists.index', 'Plejliste / automation', 'playlists.manage', 'M4 6h12M4 12h12M4 18h8M18 14v6l4-3z'],
            ['admin.history.index', 'Istorija emitovanja', 'music.manage', 'M12 7v5l3 3M21 12a9 9 0 1 1-9-9'],
            ['admin.artists.index', 'Izvođači', 'music.manage', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
            ['admin.albums.index', 'Albumi', 'music.manage', 'M12 12m-9 0a9 9 0 1 0 18 0 9 9 0 1 0-18 0M12 12m-2 0a2 2 0 1 0 4 0 2 2 0 1 0-4 0'],
            ['admin.tracks.index', 'Pesme', 'music.manage', 'M9 18V5l11-2v13'],
            ['admin.genres.index', 'Žanrovi', 'music.manage', 'M4 6h16M4 12h16M4 18h16'],
            ['admin.chart.index', 'Top lista', 'charts.manage', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        ],
        'Oglašavanje' => [
            ['admin.advertisements.index', 'Kampanje i reklame', 'ads.manage', 'M3 11l15-6v14L3 13zM7 13v5'],
            ['admin.advertisers.index', 'Oglašivači', 'ads.manage', 'M3 21h18M5 21V7l7-4 7 4v14'],
            ['admin.placements.index', 'Reklamne pozicije', 'ads.manage', 'M3 3h18v18H3zM3 9h18M9 21V9'],
            ['admin.ad-reports.index', 'Izveštaji (CTR)', 'ads.reports', 'M4 20V10M10 20V4M16 20v-7'],
        ],
        'SEO' => [
            ['admin.seo.index', 'SEO pregled', 'seo.manage', 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4-4'],
            ['admin.redirects.index', 'Redirect Manager', 'redirects.manage', 'M5 12h14M13 6l6 6-6 6'],
            ['admin.not-found.index', '404 nadzor', 'redirects.manage', 'M12 9v4M12 17h.01M10.3 3.9 2 18a2 2 0 0 0 1.7 3h16.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z'],
        ],
        'Izgled' => [
            ['admin.themes.index', 'Izgled i teme', 'themes.manage', 'M12 3a9 9 0 1 0 0 18c1 0 1.5-.8 1.5-1.6 0-.5-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.7-1.6 1.6-1.6H16a5 5 0 0 0 5-5c0-4.1-4-7.6-9-7.6zM7.5 12a1 1 0 1 1 0-2 1 1 0 0 1 0 2zM10 8a1 1 0 1 1 0-2 1 1 0 0 1 0 2zM14 8a1 1 0 1 1 0-2 1 1 0 0 1 0 2z'],
        ],
        'AI agenti' => [
            ['admin.ai.index', 'Kontrolna tabla agenata', 'ai.view', 'M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3v-6a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4zM9 13h.01M15 13h.01'],
            ['admin.ai.drafts.index', 'AI nacrti sadržaja', 'ai.review', 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h5'],
            ['admin.ai.topics.index', 'Registar tema', 'ai.review', 'M4 6h16M4 12h16M4 18h10'],
            ['admin.ai.decisions.index', 'Odluke moderacije', ['ai.moderation', 'ai.manage'], 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
            ['admin.ai.queue.index', 'Red muzičkih želja', ['ai.moderation', 'requests.moderate'], 'M4 6h12M4 12h12M4 18h8M18 14v6l4-3z'],
            ['admin.ai.runs.index', 'Aktivnost i greške', 'ai.view', 'M5 3h14v18H5zM9 7h6M9 11h6M9 15h4'],
        ],
        'Podešavanja' => [
            ['admin.settings.edit', 'Globalna podešavanja', 'settings.manage', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1A2 2 0 1 1 4.3 17l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.8l-.1-.1A2 2 0 1 1 7 4.3l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1A2 2 0 1 1 19.7 7l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z'],
            ['admin.menus.index', 'Navigacija i footer', 'menus.manage', 'M4 6h16M4 12h16M4 18h16'],
            ['admin.translations.index', 'Prevodi interfejsa', 'translations.manage', 'M4 5h8M8 3v2M6 5c0 4 3 7 6 8M10 5c0 4-3 7-6 8M13 21l4-10 4 10M14.5 17h5'],
            ['admin.modules.index', 'Moduli', 'modules.manage', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
            ['admin.privacy.index', 'Privatnost (GDPR)', 'settings.manage', 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
        ],
        'Sistem' => [
            ['admin.users.index', 'Korisnici', 'users.manage', 'M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
            ['admin.roles.index', 'Uloge i dozvole', 'roles.manage', 'M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
            ['admin.security.index', 'Bezbednost', 'security.view', 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4'],
            ['admin.audit.index', 'Audit log', 'audit.view', 'M5 3h14v18H5zM9 7h6M9 11h6M9 15h4'],
            ['admin.backups.index', 'Backup i restore', 'backups.manage', 'M4 4h16v6H4zM4 14h16v6H4zM8 7h.01M8 17h.01'],
            ['admin.api-tokens.index', 'API tokeni', 'api.tokens', 'M15 7a4 4 0 1 1-3.9 5H3v3h3v3h3v-3h2.1A4 4 0 0 1 15 7z'],
            ['admin.system.index', 'Sistem i ažuriranja', 'system.update', 'M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5'],
        ],
    ];
    $can = fn ($p) => collect((array) $p)->contains(fn ($x) => $user->hasPermission($x));
    $pending = [
        'messages' => $user->hasPermission('messages.moderate') ? \App\Models\ListenerMessage::pending()->count() : 0,
        'requests' => $user->hasPermission('requests.moderate') ? \App\Models\MusicRequest::pending()->count() : 0,
    ];
    $unread = $user->unreadNotifications()->latest()->take(8)->get();
    $unreadCount = $user->unreadNotifications()->count();
@endphp
<!DOCTYPE html>
<html lang="sr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ setting('site.name', 'EXYU RADIO') }} Admin</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <script>window.EXYU_ADMIN = { mediaPicker: @js(route('admin.media.picker')), mediaStore: @js(route('admin.media.store')) };</script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @livewireStyles
</head>
<body class="h-full" x-data="{ side: false }">
<div class="flex min-h-full">
    <aside :class="side ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" class="fixed inset-y-0 left-0 z-40 w-64 overflow-y-auto border-r border-line bg-[#111112] pb-10 transition-transform lg:static lg:shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-5 py-5">
            <img src="{{ asset('brand/logo-horizontal-dark.svg') }}" alt="EXYU RADIO" class="h-9">
        </a>
        <a href="{{ lroute('home', [], 'sr') }}" target="_blank" class="mx-4 mb-2 flex items-center justify-center gap-2 rounded-lg border border-line py-2 text-xs text-muted hover:text-white">Otvori sajt ↗</a>
        <nav class="px-2">
            @foreach ($nav as $group => $items)
                @php $visible = collect($items)->filter(fn ($i) => $can($i[2])); @endphp
                @if ($visible->isNotEmpty())
                    <p class="nav-group">{{ $group }}</p>
                    @foreach ($visible as $i)
                        @php $params = $i[4] ?? []; $url = route($i[0], $params); $active = request()->url() === $url || (! $params && $i[0] !== 'admin.dashboard' && str_starts_with(request()->url(), preg_replace('~/(index)?$~', '', $url))); @endphp
                        <a href="{{ $url }}" class="nav-link {{ $active ? 'active' : '' }}">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $i[3] }}"/></svg>
                            <span class="flex-1">{{ $i[1] }}</span>
                            @if (($params['type'] ?? null) && ($pending[$params['type']] ?? 0) > 0)<span class="badge badge-orange !py-0">{{ $pending[$params['type']] }}</span>@endif
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
    </aside>
    <div x-cloak x-show="side" @click="side=false" class="fixed inset-0 z-30 bg-black/60 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-[#0F0F10]/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="a-btn a-btn-ghost a-btn-sm lg:hidden" @click="side = !side" aria-label="Meni">☰</button>
            <h1 class="truncate font-display text-2xl tracking-wide text-cream">{{ $title }}</h1>
            <div class="ml-auto flex items-center gap-2">
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="a-btn a-btn-ghost a-btn-sm relative" aria-label="Obaveštenja">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                        @if ($unreadCount)<span class="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-accent px-1 text-[10px] font-bold text-black">{{ $unreadCount }}</span>@endif
                    </button>
                    <div x-cloak x-show="open" @click.outside="open=false" class="a-card absolute right-0 mt-2 w-80 p-2 shadow-2xl">
                        <div class="flex items-center justify-between px-2 py-1"><span class="text-xs font-semibold text-muted">Obaveštenja</span>
                            @if ($unreadCount)<form method="POST" action="{{ route('admin.notifications.read') }}">@csrf<button class="text-xs text-teal">Označi sve kao pročitano</button></form>@endif</div>
                        @forelse ($unread as $n)
                            <a href="{{ route('admin.notifications.open', $n->id) }}" class="block rounded-lg px-2 py-2 hover:bg-white/5">
                                <p class="text-xs font-semibold {{ ($n->data['flagged'] ?? false) ? 'text-red-300' : 'text-cream' }}">{{ $n->data['title'] ?? 'Obaveštenje' }}</p>
                                <p class="truncate text-xs text-muted">{{ $n->data['text'] ?? '' }}</p>
                                <p class="text-[10px] text-muted">{{ $n->created_at->diffForHumans() }}</p>
                            </a>
                        @empty
                            <p class="px-2 py-4 text-center text-xs text-muted">Nema novih obaveštenja.</p>
                        @endforelse
                    </div>
                </div>
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-white/5">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent font-bold text-black">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="hidden text-left sm:block"><span class="block text-xs font-semibold">{{ $user->name }}</span><span class="block text-[10px] text-muted">{{ $user->roles->pluck('label')->implode(', ') }}</span></span>
                    </button>
                    <div x-cloak x-show="open" @click.outside="open=false" class="a-card absolute right-0 mt-2 w-52 p-1 shadow-2xl">
                        <a href="{{ route('admin.profile') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-white/5">Moj profil</a>
                        <a href="{{ route('admin.profile.2fa') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-white/5">Dvofaktorska zaštita</a>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-sm text-red-300 hover:bg-white/5">Odjava</button></form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            @foreach (['success' => 'badge-green', 'warning' => 'badge-orange', 'error' => 'badge-red'] as $k => $cls)
                @if (session($k))<div class="mb-4 rounded-xl border px-4 py-3 text-sm {{ $k === 'success' ? 'border-teal/40 bg-teal/10 text-teal-200' : ($k === 'warning' ? 'border-accent/40 bg-accent/10 text-orange-200' : 'border-red-400/40 bg-red-500/10 text-red-200') }}" role="status">{!! nl2br(e(session($k))) !!}</div>@endif
            @endforeach
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-3 text-sm text-red-200"><p class="font-semibold">Proverite unete podatke:</p><ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @if ($actions)<div class="mb-5 flex flex-wrap items-center justify-end gap-2">{{ $actions }}</div>@endif
            {{ $slot }}
        </main>
        <footer class="border-t border-line px-6 py-4 text-[11px] text-muted">ExYu Radio CMS v{{ config('exyu.version') }} · Laravel {{ app()->version() }}</footer>
    </div>
</div>

@include('admin.partials.media-modal')
<div x-data="toasts" class="fixed bottom-4 right-4 z-[90] space-y-2">
    <template x-for="t in list" :key="t.id"><div class="a-card px-4 py-3 text-sm shadow-xl" x-text="t.text"></div></template>
</div>
@livewireScriptConfig
</body>
</html>
