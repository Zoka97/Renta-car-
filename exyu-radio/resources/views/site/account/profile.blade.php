<x-layouts.site>
    <section class="container-x max-w-3xl py-10">
        <div class="flex items-center gap-4">
            <span class="grid h-16 w-16 place-items-center rounded-full bg-accent font-display text-2xl text-on-accent" aria-hidden="true">{{ $l->initials() }}</span>
            <div><h1 class="section-title !text-[clamp(2rem,4vw,3rem)]">{{ $l->name }}</h1>
                <p class="text-sm text-muted">{{ $l->city ? $l->city.' · ' : '' }}{{ __('član od') }} {{ $l->created_at->format('m.Y') }} · {{ trans_choice('{0} bez komentara|{1} :count komentar|[2,4] :count komentara|[5,*] :count komentara', $comments, ['count' => $comments]) }}</p></div>
        </div>
        @if ($l->bio)<p class="mt-6 whitespace-pre-line text-silver">{{ $l->bio }}</p>@endif
        <h2 class="mt-10 text-xs font-bold uppercase tracking-widest text-muted">{{ __('Omiljene pesme') }}</h2>
        <div class="card mt-3 p-2">
            @forelse ($favorites as $t)
                <div class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-0"><x-favorite-button :track="$t" /><span class="min-w-0 flex-1 truncate text-cream"><x-song-link :track="$t" /> <span class="text-muted">– {{ $t->artist?->name }}</span></span><span class="text-xs text-muted">{{ $t->release_year }}</span></div>
            @empty
                <p class="p-5 text-sm text-muted">{{ __('Još nema omiljenih pesama.') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.site>
