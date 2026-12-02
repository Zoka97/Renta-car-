<x-admin.layout :title="$article->exists ? 'Uredi članak' : 'Novi članak'">
    <x-slot:actions><a href="{{ route('admin.articles.index') }}" class="a-btn a-btn-ghost">← Svi članci</a></x-slot:actions>
    @if ($autosave)
        <div class="mb-4 rounded-xl border border-amber-600/40 bg-amber-900/20 p-3 text-sm text-amber-100">
            Postoji automatski sačuvan nacrt od {{ $autosave->created_at->format('d.m.Y H:i') }}, noviji od poslednjeg čuvanja.
            <a class="text-accent underline" target="_blank" href="{{ route('admin.articles.preview', [$article, locales()[0], 'revision' => $autosave->id]) }}">Pregledaj</a> ·
            <form method="POST" action="{{ route('admin.articles.restore', [$article, $autosave]) }}" class="inline">@csrf<button class="text-accent underline">Vrati taj nacrt</button></form>
        </div>
    @endif
    @cannot('articles.publish')
        <div class="mb-4 rounded-xl border border-line bg-white/5 p-3 text-sm text-muted">Vaša uloga nema pravo objavljivanja – članak ostaje nacrt dok ga urednik ne objavi.</div>
    @endcannot
    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
          x-data="Object.assign(autosave(@js($article->exists ? route('admin.articles.autosave', $article) : null), {{ (int) setting('cms.autosave_seconds', 30) }}), { status: @js(old('status', $article->status)) })"
          class="grid gap-6 xl:grid-cols-[1fr_360px]">
        @csrf @if ($article->exists) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <div class="a-card grid gap-4 p-5">
                <x-admin.field :f="['name' => 'title', 'label' => 'Naslov', 'translatable' => true, 'required' => true, 'slugSource' => 'slug']" :value="$article->title" />
                <x-admin.field :f="['name' => 'slug', 'label' => 'URL (slug) – prazno = iz naslova', 'translatable' => true, 'isSlug' => true]" :value="$article->slug" />
                <x-admin.field :f="['name' => 'excerpt', 'label' => 'Uvod / kratak opis (prikazuje se u listama)', 'type' => 'textarea', 'rows' => 3, 'translatable' => true]" :value="$article->excerpt" />
                <x-admin.field :f="['name' => 'body', 'label' => 'Tekst članka', 'type' => 'richtext', 'translatable' => true]" :value="$article->body" />
            </div>
            @include('admin.content.custom-fields', ['fields' => $customFields, 'values' => $article->custom_fields ?? []])
        </div>
        <aside class="space-y-6">
            @include('admin.content.publish-box', ['item' => $article, 'route' => 'articles'])
            <p class="-mt-4 px-1 text-xs text-muted" x-text="saveMsg"></p>
            <div class="a-card space-y-4 p-5">
                <div>
                    <p class="a-label">Kategorije</p>
                    <div class="max-h-60 space-y-1 overflow-y-auto rounded-lg border border-line p-2">
                        @foreach ($categories->whereNull('parent_id') as $c)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $selectedCategories))> {{ $c->t('name') }}</label>
                            @foreach ($categories->where('parent_id', $c->id) as $sub)
                                <label class="ml-5 flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="categories[]" value="{{ $sub->id }}" @checked(in_array($sub->id, $selectedCategories))> {{ $sub->t('name') }}</label>
                            @endforeach
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="a-label">Tagovi (odvojeni zarezom)</label>
                    <input name="tags" value="{{ $tagsValue }}" list="tag-suggestions" class="a-input" placeholder="npr. Bijelo dugme, 1984, Sarajevo">
                    <datalist id="tag-suggestions">@foreach ($tagSuggestions as $t)<option value="{{ $t }}">@endforeach</datalist>
                </div>
                <x-admin.field :f="['name' => 'cover_media_id', 'label' => 'Naslovna fotografija', 'type' => 'media']" :value="$article->cover_media_id" />
                <x-admin.field :f="['name' => 'gallery_id', 'label' => 'Galerija na dnu članka', 'type' => 'select', 'options' => $galleries]" :value="$article->gallery_id" />
                @if ($authors)<x-admin.field :f="['name' => 'author_id', 'label' => 'Autor', 'type' => 'select', 'options' => $authors]" :value="$article->author_id" />@endif
                <x-admin.field :f="['name' => 'is_featured', 'label' => 'Izdvojen članak (prvi na početnoj i u magazinu)', 'type' => 'checkbox']" :value="$article->is_featured" />
                <x-admin.translation-status :value="$article->translation_status ?? []" />
            </div>
            @include('admin.content.seo-panel', ['titleField' => 'title', 'bodyField' => 'body'])
        </aside>
    </form>
</x-admin.layout>
