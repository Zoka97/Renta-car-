@php $u = auth()->user(); @endphp
<nav class="mb-6 flex flex-wrap gap-1 border-b border-white/10 pb-2 text-sm" aria-label="AI agenti">
    @foreach ([
        ['admin.ai.index', 'Kontrolna tabla', 'ai.view'],
        ['admin.ai.drafts.index', 'Nacrti', 'ai.view'],
        ['admin.ai.topics.index', 'Registar tema', 'ai.view'],
        ['admin.ai.decisions.index', 'Odluke moderacije', 'ai.view'],
        ['admin.ai.queue.index', 'Red želja', 'ai.view'],
        ['admin.ai.runs.index', 'Aktivnost i greške', 'ai.view'],
    ] as [$r, $l, $p])
        @if ($u->hasPermission($p))
            <a href="{{ route($r) }}" class="rounded px-3 py-1.5 {{ request()->routeIs(str_replace('.index', '', $r).'*') && ($r !== 'admin.ai.index' || request()->routeIs('admin.ai.index', 'admin.ai.agents.*')) ? 'bg-accent text-black' : 'text-muted hover:text-cream' }}">{{ $l }}</a>
        @endif
    @endforeach
</nav>
