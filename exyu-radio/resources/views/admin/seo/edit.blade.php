<x-admin.layout :title="'SEO: '.$title">
    <x-slot:actions><a href="{{ route('admin.seo.index') }}" class="a-btn a-btn-ghost">← SEO pregled</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.seo.update', [$type, $item->id]) }}" class="max-w-2xl space-y-4">
        @csrf @method('PUT')
        @foreach (locales() as $loc)<input type="hidden" name="title[{{ $loc }}]" value="{{ $type === 'category' ? $item->t('name', $loc, false) : $item->t('title', $loc, false) }}"><input type="hidden" name="slug[{{ $loc }}]" value="{{ $item->t('slug', $loc, false) }}">@endforeach
        @include('admin.content.seo-panel', ['titleField' => 'title', 'bodyField' => null])
        <button class="a-btn a-btn-primary">Sačuvaj SEO</button>
    </form>
</x-admin.layout>
