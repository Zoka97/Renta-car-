<x-admin.layout :title="__('Komentari slušalaca')" :subtitle="__('Komentari na članke. Na sajtu se vide samo odobreni.')">
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (\App\Models\Comment::STATUSES as $k => $l)<a href="{{ route('admin.comments.index', ['status' => $k]) }}" class="a-btn {{ $status === $k ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($l)) }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
        <form method="GET" class="ml-auto flex gap-2"><input type="hidden" name="status" value="{{ $status }}"><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga…') }}" class="a-input max-w-xs"></form>
    </div>
    <form method="POST" action="{{ route('admin.comments.moderate') }}" x-data="{ all: false }">
        @csrf
        <div class="a-card">
            <div class="flex flex-wrap items-center gap-2 border-b border-line p-3">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="all" @change="$root.querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = all)"> {{ __('Označi sve') }}</label>
                <button name="action" value="approve" class="a-btn a-btn-primary a-btn-sm">{{ __('Odobri') }}</button>
                <button name="action" value="reject" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbij') }}</button>
                <button name="action" value="delete" class="a-btn a-btn-danger a-btn-sm" onclick="return window.confirm(@js(__('Trajno obrisati označene komentare?')))">{{ __('Obriši') }}</button>
            </div>
            @forelse ($items as $c)
                <label class="flex gap-3 border-b border-line p-4 last:border-0">
                    <input type="checkbox" name="ids[]" value="{{ $c->id }}" class="mt-1">
                    <span class="min-w-0 flex-1">
                        <span class="text-sm font-semibold">{{ $c->listener?->name ?? __('Obrisan nalog') }}</span>
                        <span class="ml-2 text-xs text-muted">{{ $c->created_at->format('d.m.Y H:i') }} · @if ($c->commentable)<a class="text-accent" target="_blank" href="{{ method_exists($c->commentable, 'url') ? $c->commentable->url().'#comments' : '#' }}">{{ $c->commentable->t('title') }}</a>@endif
                            @if ($c->parent) {{ __('· odgovor na: „:c“', ['c' => \Illuminate\Support\Str::limit($c->parent->body, 50)]) }}@endif</span>
                        @if ($c->is_flagged)<span class="badge badge-red ml-2">{{ $c->flag_reason }}</span>@endif
                        <span class="mt-1 block whitespace-pre-line text-sm">{{ $c->body }}</span>
                        @if ($c->listener)<a class="text-xs text-muted hover:text-accent" href="{{ route('admin.listeners.edit', $c->listener) }}">{{ __('nalog:') }} {{ $c->listener->email }}</a>@endif
                    </span>
                </label>
            @empty
                <p class="p-6 text-center text-sm text-muted">{{ __('Nema komentara u ovom statusu.') }}</p>
            @endforelse
        </div>
    </form>
    <div class="mt-4">{{ $items->links() }}</div>
</x-admin.layout>
