{{-- Moderated listener comments on an article. Only approved comments are shown; replies are one level deep. --}}
@if (module_enabled('community') && setting('community.comments_enabled', true))
    @php
        $all = $article->comments()->approved()->with('listener')->oldest()->get();
        $top = $all->whereNull('parent_id'); $replies = $all->whereNotNull('parent_id')->groupBy('parent_id');
        $me = auth('listener')->user();
    @endphp
    <section id="comments" class="mt-12 border-t border-line pt-8" x-data="{ replyTo: null, replyName: '' }">
        <h2 class="panel-label">{{ __('Komentari') }} ({{ $all->count() }})</h2>
        <div class="mt-5 space-y-5">
            @forelse ($top as $c)
                <article class="card p-5">
                    <p class="text-sm font-semibold text-cream">@if ($c->listener?->is_public)<a class="hover:text-accent" href="{{ lroute('listener.profile', ['id' => $c->listener_id]) }}">{{ $c->listener->name }}</a>@else{{ $c->listener?->name ?? __('Slušalac') }}@endif
                        <span class="ml-2 text-xs font-normal text-muted">{{ $c->created_at->format('d.m.Y H:i') }}</span></p>
                    <p class="mt-2 whitespace-pre-line text-sm text-silver">{{ $c->body }}</p>
                    <div class="mt-2 flex items-center gap-4">
                        @if ($article->comments_open && $me)<button type="button" class="text-xs text-accent" @click="replyTo = {{ $c->id }}; replyName = @js($c->listener?->name); $nextTick(() => $refs.body.focus())">{{ __('Odgovori') }}</button>@endif
                        <x-report-button type="comment" :id="$c->id" class="ml-auto" />
                    </div>
                    @foreach ($replies[$c->id] ?? [] as $r)
                        <div class="mt-4 border-l-2 border-line pl-4">
                            <p class="text-sm font-semibold text-cream">{{ $r->listener?->name ?? __('Slušalac') }} <span class="ml-2 text-xs font-normal text-muted">{{ $r->created_at->format('d.m.Y H:i') }}</span></p>
                            <p class="mt-1 whitespace-pre-line text-sm text-silver">{{ $r->body }}</p>
                            <div class="mt-1 flex"><x-report-button type="comment" :id="$r->id" class="ml-auto" /></div>
                        </div>
                    @endforeach
                </article>
            @empty
                <p class="text-sm text-muted">{{ __('Još nema komentara.') }}</p>
            @endforelse
        </div>

        @if (! $article->comments_open)
            <p class="mt-6 text-sm text-muted">{{ __('Komentari za ovaj članak su zatvoreni.') }}</p>
        @elseif (! $me)
            <p class="mt-6 text-sm text-silver"><a class="text-accent" href="{{ lroute('account.login') }}">{{ __('Prijavite se') }}</a> {{ __('ili') }} <a class="text-accent" href="{{ lroute('account.register') }}">{{ __('napravite nalog') }}</a> {{ __('da biste komentarisali.') }}</p>
        @elseif (! $me->hasVerifiedEmail())
            <p class="mt-6 text-sm text-silver">{{ __('Potvrdite email adresu da biste komentarisali.') }} <a class="text-accent" href="{{ lroute('account') }}">{{ __('Moj nalog') }}</a></p>
        @else
            <form method="POST" action="{{ lroute('comment.store', ['article' => $article->id]) }}" class="card mt-6 space-y-3 p-5">
                @csrf
                <input type="hidden" name="parent_id" :value="replyTo">
                <p x-show="replyTo" x-cloak class="text-xs text-muted">{{ __('Odgovor za') }} <span x-text="replyName"></span> · <button type="button" class="text-accent" @click="replyTo = null">{{ __('otkaži') }}</button></p>
                <label class="form-label" for="comment-body">{{ __('Vaš komentar') }} ({{ $me->name }})</label>
                <textarea id="comment-body" x-ref="body" name="body" rows="4" maxlength="{{ (int) setting('community.comment_max_length', 1500) }}" class="form-input" required>{{ old('body') }}</textarea>
                @error('body')<p class="form-error">{{ $message }}</p>@enderror
                <div class="flex flex-wrap items-center gap-3"><button class="btn btn-primary px-5 py-2.5">{{ __('Pošalji komentar') }}</button>
                    @if (setting('community.comments_premoderate', true))<span class="text-xs text-muted">{{ __('Komentari se objavljuju posle pregleda moderatora.') }}</span>@endif
                    @if (setting('legal.consent_links', true) && ($u = \App\Services\Legal\LegalPages::url('rules')))<span class="text-xs text-muted">{{ __('Slanjem prihvatate') }} <a class="text-accent" href="{{ $u }}" target="_blank" rel="noopener">{{ __('Pravila korišćenja') }}</a>.</span>@endif</div>
            </form>
        @endif
    </section>
@endif
