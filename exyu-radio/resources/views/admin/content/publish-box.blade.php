{{-- $item (Page|Article), $route ('pages'|'articles') --}}
<div class="a-card space-y-4 p-5">
    <div>
        <label class="a-label">{{ __('Status') }}</label>
        <select name="status" class="a-input" x-model="status">
            @foreach (config('exyu.content_statuses') as $k => $l)<option value="{{ $k }}" @selected(old('status', $item->status) === $k)>{{ __((string) ($l)) }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="a-label">{{ __('Datum objave') }} <span class="normal-case text-muted" x-show="status === 'scheduled'">{{ __('(obavezno)') }}</span></label>
        <input type="datetime-local" name="published_at" value="{{ old('published_at', $item->published_at?->format('Y-m-d\TH:i')) }}" class="a-input">
        <p class="a-help">{{ __('Budući datum = zakazana objava (sadržaj se automatski pojavljuje u zadato vreme).') }}</p>
    </div>
    @if ($item->exists)
        <p class="text-xs text-muted">
            {{ __('Trenutno:') }} <span class="badge {{ $item->isLive() ? 'badge-green' : 'badge-gray' }}">{{ $item->isLive() ? 'JAVNO VIDLJIVO' : __('NIJE JAVNO') }}</span><br>
            {{ __('Verzija :version · izmenjeno :item', ['version' => $item->version, 'item' => $item->updated_at?->format('d.m.Y H:i')]) }}
        </p>
    @endif
    <div><label class="a-label">{{ __('Napomena za ovu izmenu (opciono)') }}</label><input name="revision_note" maxlength="255" class="a-input" placeholder="{{ __('npr. ispravljen datum koncerta') }}"></div>
    <div class="flex flex-wrap gap-2">
        <button class="a-btn a-btn-primary flex-1">{{ __('Sačuvaj') }}</button>
    </div>
    @if ($item->exists)
        <div class="flex flex-wrap gap-2 border-t border-line pt-4 text-xs">
            @foreach (locales() as $loc)<a target="_blank" href="{{ route("admin.$route.preview", [$item, $loc]) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregled :loc ↗', ['loc' => strtoupper($loc)]) }}</a>@endforeach
            <a href="{{ route("admin.$route.revisions", $item) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Istorija izmena') }}</a>
            @if ($item->isLive())@foreach (locales() as $loc)@if ($item->isVisibleIn($loc))<a target="_blank" href="{{ $item->url($loc) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Na sajtu :loc ↗', ['loc' => strtoupper($loc)]) }}</a>@endif @endforeach @endif
        </div>
    @endif
</div>
