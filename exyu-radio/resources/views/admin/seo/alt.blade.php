<x-admin.layout title="ALT tekstovi slika" subtitle="ALT opis pomaže pretrazi slika i slepim i slabovidim posetiocima. Upišite ga ručno ili zatražite AI predlog – AI predlog se uvek odobrava pre upisa.">
    @if ($canRunAi)
        <x-slot:actions><form method="POST" action="{{ route('admin.seo.assistant.run') }}">@csrf<input type="hidden" name="task" value="alt"><button class="a-btn a-btn-ghost" @disabled($images->isEmpty())>AI predlozi za slike bez ALT-a</button></form></x-slot:actions>
    @endif

    @if ($pending->isNotEmpty())
        <h2 class="mb-3 font-display text-xl text-cream">AI predlozi na odobrenju ({{ $pending->count() }})</h2>
        <div class="mb-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($pending as $s)
                <form method="POST" action="{{ route('admin.seo.assistant.decide', $s) }}" class="a-card flex flex-col p-4">@csrf
                    <img src="{{ $s->subject->url('small') }}" alt="" class="mb-3 h-40 w-full rounded object-cover" loading="lazy">
                    @if ($s->payload['unsure'] ?? false)<p class="mb-2"><span class="badge badge-orange">AI nije siguran – proverite</span></p>@endif
                    @foreach (locales() as $loc)
                        <label class="a-label" for="alt{{ $s->id }}{{ $loc }}">ALT ({{ strtoupper($loc) }})</label>
                        <input id="alt{{ $s->id }}{{ $loc }}" name="alt[{{ $loc }}]" value="{{ $s->payload['alt'][$loc] ?? '' }}" maxlength="250" class="a-input mb-2">
                    @endforeach
                    <div class="mt-auto flex gap-2 pt-2"><button name="action" value="apply" class="a-btn a-btn-primary a-btn-sm">Upiši ALT</button><button name="action" value="dismiss" class="a-btn a-btn-ghost a-btn-sm">Odbaci</button></div>
                </form>
            @endforeach
        </div>
    @endif

    <h2 class="mb-3 font-display text-xl text-cream">Slike bez ALT teksta{{ $images->count() >= 60 ? ' (prvih 60)' : '' }}</h2>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($images as $img)
            <form method="POST" action="{{ route('admin.seo.alt.save', $img) }}" class="a-card flex flex-col p-4">@csrf
                <img src="{{ $img->url('small') }}" alt="" class="mb-3 h-40 w-full rounded object-cover" loading="lazy">
                <p class="mb-2 truncate text-xs text-muted" title="{{ $img->original_name }}">{{ $img->original_name }}</p>
                @foreach (locales() as $loc)
                    <label class="a-label" for="m{{ $img->id }}{{ $loc }}">ALT ({{ strtoupper($loc) }})</label>
                    <input id="m{{ $img->id }}{{ $loc }}" name="alt[{{ $loc }}]" value="{{ $img->t('alt', $loc, false) }}" maxlength="250" class="a-input mb-2">
                @endforeach
                <button class="a-btn a-btn-ghost a-btn-sm mt-auto self-start">Sačuvaj</button>
            </form>
        @empty
            <p class="a-card p-6 text-sm text-muted md:col-span-3">Sve slike imaju ALT tekst. 👍</p>
        @endforelse
    </div>
</x-admin.layout>
