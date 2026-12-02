@php $list = \App\Models\Article::visibleIn()->with('cover', 'categories')->when($data['category_id'] ?? null, fn ($q, $c) => $q->whereHas('categories', fn ($w) => $w->whereKey($c)))->latest('published_at')->take((int) ($data['count'] ?? 3))->get(); @endphp
<div class="{{ $wide ? 'container-x' : '' }} my-10">
    @if (!empty($data['title']))<h2 class="mb-6 font-display text-4xl text-cream">{{ $data['title'] }}</h2>@endif
    @if ($list->isEmpty())<x-empty-state :text="__('Još nema članaka.')" />@else
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($list as $a)<x-article-card :article="$a" />@endforeach</div>@endif
</div>
