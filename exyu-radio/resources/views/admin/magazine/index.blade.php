<x-admin.layout :title="__('ExYu Magazine – urednički tok')">
    <x-slot:actions>
        @if ($aiDrafts)<a href="{{ route('admin.ai.drafts.index') }}" class="a-btn a-btn-ghost">{{ __('AI nacrti za pregled') }} <span class="badge badge-orange">{{ $aiDrafts }}</span></a>@endif
        @if (auth()->user()->hasPermission('notifications.manage'))<a href="{{ route('admin.workflows.edit') }}" class="a-btn a-btn-ghost">{{ __('Podesi radni tok') }}</a>@endif
        <a href="{{ route('admin.articles.create') }}" class="a-btn a-btn-primary">{{ __('+ Novi članak') }}</a>
    </x-slot:actions>
    @unless ($workflow)
        <p class="mb-4 rounded-xl border border-line bg-panel p-3 text-sm text-muted">{{ __('Urednički radni tok (provera → odobrenje) je isključen, pa se prikazuju samo nacrti, zakazani i objavljeni članci.') }} @if (auth()->user()->hasPermission('notifications.manage'))<a href="{{ route('admin.workflows.edit') }}" class="text-accent">{{ __('Uključite radni tok') }}</a>.@endif</p>
    @endunless
    <div class="flex gap-4 overflow-x-auto pb-3 [scroll-snap-type:x_mandatory]">
        @foreach ($columns as $key => [$label, $items])
            <section class="w-72 shrink-0 [scroll-snap-align:start]" aria-labelledby="col-{{ $key }}">
                <h2 id="col-{{ $key }}" class="mb-2 flex items-center gap-2 px-1 text-sm font-semibold text-cream">{{ __((string) ($label)) }} <span class="badge">{{ $items->count() }}</span></h2>
                <div class="space-y-2">
                    @forelse ($items as $a)
                        <a href="{{ route('admin.articles.edit', $a) }}" class="a-card block p-3 hover:border-accent">
                            <p class="line-clamp-2 text-sm font-semibold text-cream">{{ $a->t('title') ?: __('(bez naslova)') }}</p>
                            <p class="mt-1 text-[11px] text-muted">{{ $a->author?->name ?? '—' }} · {{ $key === 'scheduled' ? 'objava '.$a->published_at?->format('d.m. H:i') : ($key === 'published' ? $a->published_at?->format('d.m.Y.') : 'izmenjeno '.$a->updated_at?->diffForHumans()) }}</p>
                            @if ($a->review_status === 'changes_requested')<span class="badge badge-red mt-2">{{ __('Vraćeno na doradu') }}</span>@endif
                        </a>
                    @empty
                        <p class="rounded-xl border border-dashed border-line p-4 text-center text-xs text-muted">{{ __('Prazno') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</x-admin.layout>
