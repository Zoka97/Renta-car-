<x-admin.layout :title="__('Pravila obaveštenja')" :subtitle="__('Za svaki događaj: da li se šalje, prioritet, način dostave i ko ga prima. Bez izabranih uloga obaveštenje dobijaju svi aktivni korisnici koji imaju odgovarajuću dozvolu.')">
    @unless ($mailReady)
        <p class="mb-4 rounded-xl border border-line bg-panel p-3 text-sm text-muted"><span class="badge badge-gold">{{ __('Email: Not Connected') }}</span> {{ __('Slanje email-a nije podešeno (Podešavanja → Email). Do tada se obaveštenja isporučuju samo u administraciji.') }}</p>
    @endunless
    <form method="POST" action="{{ route('admin.notifications.rules.save') }}" class="space-y-3">
        @csrf @method('PUT')
        @foreach ($rules as $r)
            <fieldset class="a-card a-card-pad grid gap-4 lg:grid-cols-[1.3fr_.8fr_.9fr_1.4fr_1.4fr]">
                <div>
                    <label class="flex items-center gap-2 font-semibold text-cream"><input type="checkbox" name="rules[{{ $r['event'] }}][enabled]" value="1" @checked($r['enabled']) class="h-4 w-4 accent-[var(--a-accent)]"> {{ __((string) ($r['label'])) }}</label>
                    <p class="mt-1 text-[11px] text-muted">{{ __('Podrazumevano prima: dozvola') }} <code>{{ $r['perm'] }}</code></p>
                </div>
                <div><label class="a-label" for="p_{{ $r['event'] }}">{{ __('Prioritet') }}</label>
                    <select id="p_{{ $r['event'] }}" name="rules[{{ $r['event'] }}][priority]" class="a-input">@foreach (\App\Services\NotificationCenter::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($r['priority'] === $k)>{{ __((string) ($l)) }}</option>@endforeach</select></div>
                <div><span class="a-label">{{ __('Dostava') }}</span>
                    @foreach (\App\Services\NotificationCenter::CHANNELS as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="rules[{{ $r['event'] }}][channels][]" value="{{ $k }}" @checked(in_array($k, $r['channels'], true)) class="accent-[var(--a-accent)]"> {{ __((string) ($l)) }}</label>@endforeach</div>
                <div><label class="a-label" for="r_{{ $r['event'] }}">{{ __('Uloge (prazno = po dozvoli)') }}</label>
                    <select id="r_{{ $r['event'] }}" name="rules[{{ $r['event'] }}][role_ids][]" multiple size="3" class="a-input">@foreach ($roles as $id => $l)<option value="{{ $id }}" @selected(in_array($id, $r['role_ids']))>{{ __((string) ($l)) }}</option>@endforeach</select></div>
                <div><label class="a-label" for="u_{{ $r['event'] }}">{{ __('Dodatno i ovim korisnicima') }}</label>
                    <select id="u_{{ $r['event'] }}" name="rules[{{ $r['event'] }}][user_ids][]" multiple size="3" class="a-input">@foreach ($users as $id => $l)<option value="{{ $id }}" @selected(in_array($id, $r['user_ids']))>{{ __((string) ($l)) }}</option>@endforeach</select></div>
            </fieldset>
        @endforeach
        <button class="a-btn a-btn-primary">{{ __('Sačuvaj pravila') }}</button>
    </form>
</x-admin.layout>
