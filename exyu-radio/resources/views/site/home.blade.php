<x-layouts.site>
    @forelse ($sections as $section)
        @includeIf('site.sections.'.$section->type, ['section' => $section])
    @empty
        <section class="container-x py-16"><x-empty-state :text="__('Početna stranica još nema aktivnih sekcija.')" /></section>
    @endforelse
</x-layouts.site>
