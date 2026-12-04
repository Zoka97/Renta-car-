<x-admin.layout :title="$page->exists ? __('Uredi stranicu') : __('Nova stranica')">
    <x-slot:actions>
        <a href="{{ route('admin.pages.index') }}" class="a-btn a-btn-ghost">{{ __('← Sve stranice') }}</a>
    </x-slot:actions>
    @if ($autosave)
        <div class="mb-4 rounded-xl border border-amber-600/40 bg-amber-900/20 p-3 text-sm text-amber-100">
            {{ __('Postoji automatski sačuvan nacrt od :autosave novijeg od poslednjeg čuvanja.', ['autosave' => $autosave->created_at->format('d.m.Y H:i')]) }}
            <a class="text-accent underline" target="_blank" href="{{ route('admin.pages.preview', [$page, locales()[0], 'revision' => $autosave->id]) }}">{{ __('Pregledaj') }}</a> ·
            <form method="POST" action="{{ route('admin.pages.restore', [$page, $autosave]) }}" class="inline">@csrf<button class="text-accent underline">{{ __('Vrati taj nacrt') }}</button></form>
        </div>
    @endif
    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
          x-data="Object.assign(autosave(@js($page->exists ? route('admin.pages.autosave', $page) : null), {{ (int) setting('cms.autosave_seconds', 30) }}), { status: @js(old('status', $page->status)) })"
          class="grid gap-6 xl:grid-cols-[1fr_360px]">
        @csrf @if ($page->exists) @method('PUT') @endif
        <div class="space-y-6 min-w-0">
            <div class="a-card grid gap-4 p-5">
                <x-admin.field :f="['name' => 'title', 'label' => __('Naslov'), 'translatable' => true, 'required' => true, 'slugSource' => 'slug']" :value="$page->title" />
                <x-admin.field :f="['name' => 'slug', 'label' => 'URL (slug) – prazno = iz naslova', 'translatable' => true, 'isSlug' => true]" :value="$page->slug" />
            </div>
            @include('admin.content.page-builder')
            @include('admin.content.custom-fields', ['fields' => $customFields, 'values' => $page->custom_fields ?? []])
        </div>
        <aside class="space-y-6">
            @include('admin.content.publish-box', ['item' => $page, 'route' => 'pages'])
            <p class="-mt-4 px-1 text-xs text-muted" x-text="saveMsg"></p>
            <div class="a-card space-y-4 p-5">
                <x-admin.field :f="['name' => 'template', 'label' => __('Šablon'), 'type' => 'select', 'required' => true, 'options' => \App\Http\Controllers\Admin\PageController::TEMPLATES]" :value="$page->template" />
                <x-admin.field :f="['name' => 'parent_id', 'label' => __('Nadređena stranica'), 'type' => 'select', 'options' => $parents->all()]" :value="$page->parent_id" />
                <x-admin.field :f="['name' => 'show_in_sitemap', 'label' => __('Uključi u XML sitemap'), 'type' => 'checkbox']" :value="$page->show_in_sitemap" />
                <x-admin.translation-status :value="$page->translation_status ?? []" />
            </div>
            @include('admin.content.seo-panel', ['titleField' => 'title', 'bodyField' => null])
        </aside>
    </form>
</x-admin.layout>
