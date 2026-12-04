<x-admin.layout :title="__('Medijska biblioteka')">
    <div x-data="{ sel: null, drag: false, busy: false, err: null,
            async up(files) { this.busy = true; this.err = null;
                for (const f of files) { const fd = new FormData(); fd.append('file', f); fd.append('folder', $refs.folder.value);
                    const r = await fetch(@js(route('admin.media.store')), { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
                    if (!r.ok) { const e = await r.json().catch(() => ({})); this.err = (f.name + ': ' + (e.message || 'greška')); } }
                this.busy = false; if (!this.err) location.reload(); } }">
        @can('media.upload')
        <div class="a-card mb-5 p-5" @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="drag = false; up($event.dataTransfer.files)" :class="drag && 'border-accent'">
            <div class="flex flex-wrap items-center gap-4">
                <label class="a-btn a-btn-primary cursor-pointer"><input type="file" multiple class="hidden" @change="up($event.target.files)" accept="{{ collect($extensions)->map(fn ($e) => '.'.$e)->join(',') }}"> {{ __('Otpremi fajlove') }}</label>
                <input x-ref="folder" list="folders" class="a-input max-w-52" placeholder="{{ __('Folder (opciono)') }}">
                <datalist id="folders">@foreach ($folders as $f)<option value="{{ $f }}">@endforeach</datalist>
                <p class="text-xs text-muted">{{ __('…ili prevucite fajlove ovde. Dozvoljeno: :extensions · maks. :maxkb MB. Slike se automatski optimizuju (WebP varijante).', ['extensions' => implode(', ', $extensions), 'maxkb' => round($maxKb / 1024, 1)]) }}</p>
                <span x-show="busy" class="text-sm text-accent">{{ __('Otpremanje…') }}</span>
            </div>
            <p x-show="err" x-text="err" class="mt-2 text-sm text-red-400"></p>
        </div>
        @endcan

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga po nazivu ili alt tekstu…') }}" class="a-input max-w-xs">
            <select name="type" class="a-input max-w-40" onchange="this.form.submit()"><option value="">{{ __('Svi tipovi') }}</option><option value="image" @selected(request('type') === 'image')>{{ __('Slike') }}</option><option value="document" @selected(request('type') === 'document')>{{ __('Dokumenti') }}</option></select>
            <select name="folder" class="a-input max-w-40" onchange="this.form.submit()"><option value="">{{ __('Svi folderi') }}</option>@foreach ($folders as $f)<option @selected(request('folder') === $f)>{{ $f }}</option>@endforeach</select>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
            <span class="ml-auto text-xs text-muted">{{ $total }} {{ __('fajlova · :size MB', ['size' => number_format($size / 1048576, 1, ',', '.')]) }}</span>
        </form>

        @if ($items->isEmpty())
            <div class="a-card p-10 text-center text-muted">{{ __('Media Library je prazna. Otpremite prve slike (logo, fotografije izvođača, omote albuma…).') }}</div>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-8">
                @foreach ($items as $m)
                    <button type="button" @click="sel = @js($m->toPickerArray() + ['folder' => $m->folder, 'alts' => (object) ($m->alt ?? []), 'titles' => (object) ($m->title ?? []), 'captions' => (object) ($m->caption ?? []), 'license' => $m->license, 'credit' => $m->credit, 'source_url' => $m->source_url, 'rights' => $m->rights_confirmed, 'update' => route('admin.media.update', $m), 'destroy' => route('admin.media.destroy', $m), 'created' => $m->created_at->format('d.m.Y H:i')])"
                        class="group relative aspect-square overflow-hidden rounded-xl border border-line bg-black/40 text-left hover:border-accent">
                        @if ($m->isImage())<img src="{{ $m->url(isset($m->variants['thumb']) ? 'thumb' : null) }}" alt="{{ $m->t('alt') }}" loading="lazy" class="h-full w-full object-cover">
                        @else<span class="grid h-full place-items-center p-2 text-center text-xs"><span class="block font-bold uppercase text-accent">{{ $m->extension }}</span>{{ \Illuminate\Support\Str::limit($m->original_name, 40) }}</span>@endif
                        @if ($m->isImage() && ! $m->t('alt'))<span class="absolute left-1 top-1 badge badge-orange !text-[10px]" title="{{ __('Nedostaje alt tekst (SEO, pristupačnost)') }}">{{ __('ALT') }}</span>@endif
                    </button>
                @endforeach
            </div>
            <div class="mt-4">{{ $items->links('admin.partials.pagination') }}</div>
        @endif

        <div x-cloak x-show="sel" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @keydown.escape.window="sel = null">
            <div class="a-card max-h-[90vh] w-full max-w-4xl overflow-y-auto p-5" @click.outside="sel = null">
                <template x-if="sel">
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <template x-if="sel.thumb"><img :src="sel.url" class="max-h-96 w-full rounded-lg object-contain bg-black/40" alt=""></template>
                            <dl class="mt-3 space-y-1 text-xs text-muted">
                                <div x-text="sel.name"></div>
                                <div><span x-text="sel.mime"></span> · <span x-text="(sel.size/1024).toFixed(0) + ' KB'"></span> <span x-show="sel.width" x-text="'· ' + sel.width + '×' + sel.height + ' px'"></span></div>
                                <div x-text="'Otpremljeno: ' + sel.created"></div>
                                <div class="flex gap-2 pt-1"><input :value="sel.url" readonly class="a-input !py-1 text-xs"><button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="navigator.clipboard.writeText(sel.url)">{{ __('Kopiraj URL') }}</button></div>
                            </dl>
                        </div>
                        <div>
                            @can('media.upload')
                            <form method="POST" :action="sel.update" class="space-y-3">
                                @csrf @method('PUT')
                                @foreach (locales() as $loc)
                                    <div><label class="a-label">{{ __('Alt tekst (:loc) – opis slike za SEO i čitače ekrana', ['loc' => strtoupper($loc)]) }}</label><input name="alt[{{ $loc }}]" :value="sel.alts?.{{ $loc }} || ''" class="a-input"></div>
                                    <div><label class="a-label">{{ __('Potpis (:loc)', ['loc' => strtoupper($loc)]) }}</label><input name="caption[{{ $loc }}]" :value="sel.captions?.{{ $loc }} || ''" class="a-input"></div>
                                @endforeach
                                <div><label class="a-label">{{ __('Folder') }}</label><input name="folder" :value="sel.folder || ''" list="folders" class="a-input"></div>
                                <fieldset class="rounded-lg border border-line p-3 space-y-2">
                                    <legend class="a-label px-1">{{ __('Prava korišćenja') }}</legend>
                                    <select name="license" class="a-input"><option value="">—</option>@foreach (\App\Models\Media::LICENSES as $k => $l)<option value="{{ $k }}" :selected="sel.license === @js($k)">{{ __($l) }}</option>@endforeach</select>
                                    <input name="credit" :value="sel.credit || ''" class="a-input" placeholder="{{ __('Autor / izvor fotografije') }}">
                                    <input name="source_url" type="url" :value="sel.source_url || ''" class="a-input" placeholder="{{ __('Link ka licenci ili izvoru (opciono)') }}">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="rights_confirmed" value="1" :checked="sel.rights"> {{ __('Potvrđujem da radio ima pravo da koristi ovu fotografiju') }}</label>
                                    <p class="a-help">{{ __('AI novinar sme da objavi članak samo sa fotografijom čija su prava potvrđena.') }}</p>
                                </fieldset>
                                <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
                            </form>
                            @endcan
                            @can('media.delete')
                            <form method="POST" :action="sel.destroy" class="mt-4 flex items-center gap-3 border-t border-line pt-4" onsubmit="return window.confirm(@js(__('Trajno obrisati fajl?')))">
                                @csrf @method('DELETE')
                                <label class="flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="force" value="1"> {{ __('Obriši i pored toga ako se koristi') }}</label>
                                <button class="a-btn a-btn-danger a-btn-sm ml-auto">{{ __('Obriši fajl') }}</button>
                            </form>
                            @endcan
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-admin.layout>
