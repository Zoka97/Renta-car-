<x-layouts.site>
    @php
        // The same seven statuses as in the administration.
        $stage = $req->stage();
        $steps = [__('Primljen'), __('Odobren'), __('U redu čekanja'), __('Emitovan')];
        $pos = ['received' => 0, 'review' => 0, 'approved' => 1, 'queued' => 2, 'played' => 3][$stage] ?? null;
        $final = in_array($stage, ['rejected', 'error'], true);
    @endphp
    <section class="container-x max-w-3xl py-14">
        <x-section-header :kicker="__('Muzičke želje')" :title="__('Status vaše želje')" />
        <div class="card p-6 sm:p-8">
            <p class="text-sm text-muted">{{ $req->created_at->format('d.m.Y H:i') }}</p>
            <p class="mt-2 font-display text-4xl text-cream">{{ $req->track?->title ?? $req->track_title }}</p>
            <p class="text-lg text-accent">{{ $req->track?->artist?->name ?? $req->artist_name }}</p>
            <p class="mt-4"><span class="chip {{ $final ? 'text-red-300' : 'text-accent' }}" data-stage="{{ $stage }}">{{ __(\App\Models\MusicRequest::STAGES[$stage]) }}</span></p>
            <p class="mt-4 rounded-xl border border-line bg-black/30 p-4 text-cream" role="status">{{ \App\Services\Requests\RequestReplies::text($req->reply_key) }}</p>
            @if ($pos !== null && ! $final)
                <ol class="mt-8 grid grid-cols-4 gap-2 text-center text-xs">
                    @foreach ($steps as $i => $label)
                        <li class="rounded-lg px-2 py-3 {{ $i <= $pos ? 'bg-accent text-black font-semibold' : 'bg-black/30 text-muted' }}">{{ $label }}</li>
                    @endforeach
                </ol>
            @endif
            <p class="mt-6 text-xs text-muted">{{ __('Stranica se osvežava sama. Redosled emitovanja zavisi od programske šeme i pravila ponavljanja pesama.') }}</p>
            @unless ($final || $stage === 'played')<script>setTimeout(() => location.reload(), 60000)</script>@endunless
        </div>
        <a href="{{ lroute('requests') }}" class="btn btn-ghost mt-6">{{ __('Nova muzička želja') }}</a>
    </section>
</x-layouts.site>
