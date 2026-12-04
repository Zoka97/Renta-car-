@php
    $tabs = ['profile' => __('Profil'), 'favorites' => __('Omiljene pesme').' ('.$counts['favorites'].')', 'activity' => __('Moje aktivnosti'), 'security' => __('Lozinka i podaci')];
    $st = ['pending' => __('Na čekanju'), 'approved' => __('Objavljeno'), 'rejected' => __('Nije objavljeno'), 'archived' => __('Arhivirano')];
@endphp
<x-layouts.site>
    <section class="container-x max-w-4xl py-10">
        <div class="flex flex-wrap items-center gap-4">
            <span class="grid h-16 w-16 place-items-center rounded-full bg-accent font-display text-2xl text-on-accent" aria-hidden="true">{{ $l->initials() }}</span>
            <div class="min-w-0 flex-1">
                <h1 class="section-title !text-[clamp(2rem,4vw,3rem)]">{{ $l->name }}</h1>
                <p class="text-sm text-muted">{{ $l->email }} · {{ __('član od') }} {{ $l->created_at->format('d.m.Y') }}@if ($l->is_public) · <a class="text-accent" href="{{ lroute('listener.profile', ['id' => $l->id]) }}">{{ __('javni profil') }}</a>@endif</p>
            </div>
            <form method="POST" action="{{ lroute('account.logout') }}">@csrf<button class="btn btn-ghost px-4 py-2 text-sm">{{ __('Odjava') }}</button></form>
        </div>

        @unless ($l->hasVerifiedEmail())
            <div class="card mt-6 border border-gold/50 p-5 text-sm" role="alert">
                <p class="text-cream">{{ __('Email adresa još nije potvrđena. Omiljene pesme i komentari rade posle potvrde.') }}</p>
                <form method="POST" action="{{ lroute('account.resend') }}" class="mt-3">@csrf<button class="btn btn-accent px-4 py-2 text-sm">{{ __('Pošalji ponovo link za potvrdu') }}</button></form>
            </div>
        @endunless

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="{{ __('Nalog') }}">
            @foreach ($tabs as $k => $label)<a href="{{ lroute('account') }}{{ $k === 'profile' ? '' : '?tab='.$k }}" class="rounded-full border px-4 py-2 text-sm {{ $tab === $k ? 'border-accent bg-accent text-on-accent' : 'border-line text-silver hover:border-accent' }}" @if($tab === $k) aria-current="page" @endif>{{ $label }}</a>@endforeach
        </nav>

        @if ($tab === 'profile')
            <form method="POST" action="{{ lroute('account.update') }}" class="card mt-6 grid gap-4 p-6 sm:grid-cols-2">
                @csrf @method('PUT')
                <div><label class="form-label" for="name">{{ __('Ime ili nadimak') }}</label><input id="name" name="name" value="{{ old('name', $l->name) }}" class="form-input" required maxlength="80">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="city">{{ __('Grad') }}</label><input id="city" name="city" value="{{ old('city', $l->city) }}" class="form-input" maxlength="80"></div>
                <div class="sm:col-span-2"><label class="form-label" for="bio">{{ __('O meni') }}</label><textarea id="bio" name="bio" rows="3" maxlength="500" class="form-input">{{ old('bio', $l->bio) }}</textarea></div>
                <div><label class="form-label" for="locale">{{ __('Jezik emailova') }}</label><select id="locale" name="locale" class="form-input">@foreach (config('exyu.locales') as $code => $info)<option value="{{ $code }}" @selected($l->locale === $code)>{{ $info['native'] }}</option>@endforeach</select></div>
                <label class="flex items-center gap-2 pt-6 text-sm text-silver"><input type="checkbox" name="is_public" value="1" @checked($l->is_public) class="accent-[var(--c-accent)]"> {{ __('Javni profil (ime, grad, opis i omiljene pesme)') }}</label>
                <div class="sm:col-span-2"><button class="btn btn-primary px-6 py-2.5">{{ __('Sačuvaj') }}</button></div>
            </form>
        @elseif ($tab === 'favorites')
            <div class="card mt-6 p-2">
                @forelse ($favorites as $t)
                    <div class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                        <x-favorite-button :track="$t" />
                        <div class="min-w-0 flex-1"><p class="truncate text-cream"><x-song-link :track="$t" /></p><p class="truncate text-xs text-muted">@if ($t->artist)<a class="hover:text-accent" href="{{ lroute('artist', ['slug' => $t->artist->slug]) }}">{{ $t->artist->name }}</a>@endif{{ $t->album ? ' · '.$t->album->title : '' }}{{ $t->release_year ? ' · '.$t->release_year : '' }}</p></div>
                        <span class="hidden text-xs text-muted sm:inline">{{ \Illuminate\Support\Carbon::parse($t->pivot->created_at)->format('d.m.Y') }}</span>
                    </div>
                @empty
                    <p class="p-6 text-sm text-muted">{{ __('Još nemate omiljenih pesama. Kliknite srce pored pesme u muzičkoj arhivi.') }} <a class="text-accent" href="{{ lroute('archive') }}">{{ __('Muzička arhiva') }} →</a></p>
                @endforelse
            </div>
            <div class="mt-4">{{ $favorites->links() }}</div>
        @elseif ($tab === 'activity')
            <div class="mt-6 grid gap-4 lg:grid-cols-3">
                <section class="card p-5"><h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Poruke i posvete') }}</h2>
                    @forelse ($messages as $m)<div class="mt-3 border-t border-line pt-3 text-sm"><p class="line-clamp-2 text-silver">{{ $m->message }}</p><p class="mt-1 text-xs text-muted">{{ $m->created_at->format('d.m.Y H:i') }} · {{ $st[$m->status] ?? $m->status }}</p></div>
                    @empty<p class="mt-3 text-sm text-muted">{{ __('Nema poruka poslatih dok ste bili prijavljeni.') }}</p>@endforelse</section>
                <section class="card p-5"><h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Muzičke želje') }}</h2>
                    @forelse ($requests as $r)<div class="mt-3 border-t border-line pt-3 text-sm"><p class="text-silver">{{ $r->artist_name }} – {{ $r->track_title }}</p><p class="mt-1 text-xs text-muted">{{ $r->created_at->format('d.m.Y H:i') }} · {{ $st[$r->status] ?? $r->status }}@if ($r->public_token) · <a class="text-accent" href="{{ lroute('requests.status', ['token' => $r->public_token]) }}">{{ __('status') }}</a>@endif</p></div>
                    @empty<p class="mt-3 text-sm text-muted">{{ __('Nema želja poslatih dok ste bili prijavljeni.') }}</p>@endforelse</section>
                <section class="card p-5"><h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Komentari') }}</h2>
                    @forelse ($comments as $c)<div class="mt-3 border-t border-line pt-3 text-sm"><p class="line-clamp-2 text-silver">{{ $c->body }}</p><p class="mt-1 text-xs text-muted">{{ $c->created_at->format('d.m.Y') }} · {{ $st[$c->status] ?? $c->status }}@if ($c->commentable && method_exists($c->commentable, 'url')) · <a class="text-accent" href="{{ $c->commentable->url() }}#comments">{{ __('članak') }}</a>@endif</p></div>
                    @empty<p class="mt-3 text-sm text-muted">{{ __('Još niste komentarisali.') }}</p>@endforelse</section>
            </div>
            <p class="mt-3 text-xs text-muted">{{ __('Poruke i želje se povezuju sa nalogom kada ih pošaljete dok ste prijavljeni.') }}</p>
        @else
            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                <form method="POST" action="{{ lroute('account.password') }}" class="card space-y-4 p-6">
                    @csrf @method('PUT')
                    <h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Promena lozinke') }}</h2>
                    @if ($l->has_password)<div><label class="form-label" for="cp">{{ __('Trenutna lozinka') }}</label><input id="cp" type="password" name="current_password" class="form-input" required autocomplete="current-password">@error('current_password')<p class="form-error">{{ $message }}</p>@enderror</div>
                    @else<p class="text-sm text-silver" data-no-password>{{ __('Nalog je napravljen preko Google-a. Ovde možete postaviti lozinku da biste se prijavljivali i emailom.') }}</p>@endif
                    <div><label class="form-label" for="np">{{ __('Nova lozinka') }}</label><input id="np" type="password" name="password" class="form-input" required autocomplete="new-password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="np2">{{ __('Ponovite lozinku') }}</label><input id="np2" type="password" name="password_confirmation" class="form-input" required autocomplete="new-password"></div>
                    <button class="btn btn-primary px-6 py-2.5">{{ __('Promeni lozinku') }}</button>
                </form>
                <div class="space-y-4">
                    @if ($l->google_id || \App\Services\Community\GoogleLogin::enabled())
                        <section class="card p-6 text-sm" data-google-account>
                            <h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Google nalog') }}</h2>
                            @if ($l->google_id)
                                <p class="mt-2 text-silver">{{ __('Povezan – možete se prijaviti jednim klikom preko Google-a.') }}</p>
                                @if ($l->has_password)<form method="POST" action="{{ lroute('account.google.unlink') }}" class="mt-3">@csrf @method('DELETE')<button class="btn btn-ghost px-4 py-2 text-sm">{{ __('Odvoji Google nalog') }}</button></form>
                                @else<p class="mt-2 text-xs text-muted">{{ __('Da biste odvojili Google nalog, prvo postavite lozinku.') }}</p>@endif
                            @else
                                <p class="mt-2 text-silver">{{ __('Povežite Google nalog da biste se prijavljivali jednim klikom.') }}</p>
                                <a href="{{ route('google.redirect', ['lang' => app()->getLocale(), 'link' => 1]) }}" class="btn btn-ghost mt-3 px-4 py-2 text-sm" data-google-link>{{ __('Poveži Google nalog') }}</a>
                            @endif
                        </section>
                    @endif
                    <section class="card p-6 text-sm">
                        <h2 class="text-xs font-bold uppercase tracking-widest text-muted">{{ __('Moji podaci') }}</h2>
                        <p class="mt-2 text-silver">{{ __('Preuzmite sve podatke vezane za nalog (profil, omiljene pesme, komentari, poruke i želje) u JSON formatu.') }}</p>
                        <a href="{{ lroute('account.export') }}" class="btn btn-ghost mt-3 px-4 py-2 text-sm">{{ __('Preuzmi moje podatke') }}</a>
                    </section>
                    <form method="POST" action="{{ lroute('account.destroy') }}" class="card space-y-3 border border-red-500/30 p-6 text-sm" onsubmit="return window.confirm(@js(__('Trajno obrisati nalog? Ova radnja se ne može poništiti.')))">
                        @csrf @method('DELETE')
                        <h2 class="text-xs font-bold uppercase tracking-widest text-red-300">{{ __('Brisanje naloga') }}</h2>
                        <p class="text-silver">{{ __('Brišu se nalog, omiljene pesme i komentari. Već objavljene poruke i želje ostaju bez veze sa nalogom.') }}</p>
                        @if ($l->has_password)<div><label class="form-label" for="dp">{{ __('Trenutna lozinka') }}</label><input id="dp" type="password" name="current_password" class="form-input" required autocomplete="current-password"></div>@endif
                        <label class="flex items-center gap-2 text-silver"><input type="checkbox" name="confirm" value="1" required class="accent-[var(--c-accent)]"> {{ __('Razumem da je brisanje trajno.') }}</label>
                        <button class="btn px-4 py-2 text-sm !bg-red-600 !text-white">{{ __('Obriši nalog') }}</button>
                    </form>
                </div>
            </div>
        @endif
    </section>
</x-layouts.site>
