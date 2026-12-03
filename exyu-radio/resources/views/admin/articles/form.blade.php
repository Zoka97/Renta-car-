<x-admin.layout :title="$article->exists ? __('Uredi članak') : __('Novi članak')">
    <x-slot:actions><a href="{{ route('admin.articles.index') }}" class="a-btn a-btn-ghost">{{ __('← Svi članci') }}</a></x-slot:actions>
    @if ($autosave)
        <div class="mb-4 rounded-xl border border-amber-600/40 bg-amber-900/20 p-3 text-sm text-amber-100">
            {{ __('Postoji automatski sačuvan nacrt od :autosave, noviji od poslednjeg čuvanja.', ['autosave' => $autosave->created_at->format('d.m.Y H:i')]) }}
            <a class="text-accent underline" target="_blank" href="{{ route('admin.articles.preview', [$article, locales()[0], 'revision' => $autosave->id]) }}">{{ __('Pregledaj') }}</a> ·
            <form method="POST" action="{{ route('admin.articles.restore', [$article, $autosave]) }}" class="inline">@csrf<button class="text-accent underline">{{ __('Vrati taj nacrt') }}</button></form>
        </div>
    @endif
    @if (\App\Services\Workflow\ArticleWorkflow::enabled() && $article->exists)
        <div class="a-card mb-4 flex flex-wrap items-center gap-3 p-4">
            <div class="min-w-0 flex-1">
                <p class="stat-label">{{ __('Radni tok') }}</p>
                <p class="mt-1 text-sm text-cream">{{ __((string) (\App\Services\Workflow\ArticleWorkflow::stateLabel($article->review_status))) }}</p>
                @if ($workflowHistory->isNotEmpty())
                    <details class="mt-1 text-xs text-muted"><summary class="cursor-pointer">{{ __('Istorija koraka') }}</summary>
                        <ul class="mt-1 space-y-0.5">@foreach ($workflowHistory as $t)<li>{{ $t->created_at?->format('d.m. H:i') }} · {{ $t->user?->name ?? __('Sistem') }}: {{ __((string) (\App\Services\Workflow\ArticleWorkflow::stateLabel($t->from_step))) }} → {{ __((string) (\App\Services\Workflow\ArticleWorkflow::stateLabel($t->to_step))) }}@if ($t->note) – „{{ $t->note }}“@endif</li>@endforeach</ul>
                    </details>
                @endif
            </div>
            @foreach ($workflowActions as $action => $label)
                <form method="POST" action="{{ route('admin.articles.workflow', $article) }}" class="flex items-center gap-2" @if ($action === 'request_changes') x-data="{ n: '' }" @endif>@csrf
                    <input type="hidden" name="action" value="{{ $action }}">
                    @if ($action === 'request_changes')<input name="note" maxlength="500" class="a-input !w-48 !py-1.5 text-xs" placeholder="{{ __('Šta treba doraditi?') }}">@endif
                    <button class="a-btn {{ in_array($action, ['approve', 'submit', 'review']) ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($label)) }}</button>
                </form>
            @endforeach
        </div>
    @endif
    @unless ($canPublish)
        <div class="mb-4 rounded-xl border border-line bg-panel p-3 text-sm text-muted">
            @if (! auth()->user()->hasPermission('articles.publish'))
                {{ __('Vaša uloga nema pravo objavljivanja – članak ostaje nacrt dok ga urednik ne objavi.') }}
            @else
                {{ __('Uključen je urednički radni tok: članak se može objaviti tek kada bude odobren.') }}
            @endif
        </div>
    @endunless
    <form method="POST" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
          x-data="Object.assign(autosave(@js($article->exists ? route('admin.articles.autosave', $article) : null), {{ (int) setting('cms.autosave_seconds', 30) }}), { status: @js(old('status', $article->status)) })"
          class="grid gap-6 xl:grid-cols-[1fr_360px]">
        @csrf @if ($article->exists) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <div class="a-card grid gap-4 p-5">
                <x-admin.field :f="['name' => 'title', 'label' => __('Naslov'), 'translatable' => true, 'required' => true, 'slugSource' => 'slug']" :value="$article->title" />
                <x-admin.field :f="['name' => 'slug', 'label' => 'URL (slug) – prazno = iz naslova', 'translatable' => true, 'isSlug' => true]" :value="$article->slug" />
                <x-admin.field :f="['name' => 'excerpt', 'label' => __('Uvod / kratak opis (prikazuje se u listama)'), 'type' => 'textarea', 'rows' => 3, 'translatable' => true]" :value="$article->excerpt" />
                <x-admin.field :f="['name' => 'body', 'label' => __('Tekst članka'), 'type' => 'richtext', 'translatable' => true]" :value="$article->body" />
            </div>
            @include('admin.content.custom-fields', ['fields' => $customFields, 'values' => $article->custom_fields ?? []])
        </div>
        <aside class="space-y-6">
            @include('admin.content.publish-box', ['item' => $article, 'route' => 'articles'])
            <p class="-mt-4 px-1 text-xs text-muted" x-text="saveMsg"></p>
            <div class="a-card space-y-4 p-5">
                <div>
                    <p class="a-label">{{ __('Kategorije') }}</p>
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
                    <label class="a-label">{{ __('Tagovi (odvojeni zarezom)') }}</label>
                    <input name="tags" value="{{ $tagsValue }}" list="tag-suggestions" class="a-input" placeholder="{{ __('npr. Bijelo dugme, 1984, Sarajevo') }}">
                    <datalist id="tag-suggestions">@foreach ($tagSuggestions as $t)<option value="{{ $t }}">@endforeach</datalist>
                </div>
                <x-admin.field :f="['name' => 'cover_media_id', 'label' => __('Naslovna fotografija'), 'type' => 'media']" :value="$article->cover_media_id" />
                <x-admin.field :f="['name' => 'gallery_id', 'label' => __('Galerija na dnu članka'), 'type' => 'select', 'options' => $galleries]" :value="$article->gallery_id" />
                @if ($authors)<x-admin.field :f="['name' => 'author_id', 'label' => __('Autor'), 'type' => 'select', 'options' => $authors]" :value="$article->author_id" />@endif
                <x-admin.field :f="['name' => 'is_featured', 'label' => __('Izdvojen članak (prvi na početnoj i u magazinu)'), 'type' => 'checkbox']" :value="$article->is_featured" />
                @if (module_enabled('community'))<x-admin.field :f="['name' => 'comments_open', 'label' => __('Dozvoli komentare slušalaca'), 'type' => 'checkbox']" :value="$article->exists ? $article->comments_open : true" />@endif
                <x-admin.translation-status :value="$article->translation_status ?? []" />
            </div>
            @include('admin.content.seo-panel', ['titleField' => 'title', 'bodyField' => 'body'])
        </aside>
    </form>
</x-admin.layout>
