<x-admin.layout title="AI agenti – aktivnost i greške">
    @include('admin.ai._tabs')
    <form class="mb-4 flex flex-wrap gap-2" method="GET">
        <select name="agent" class="a-input !w-auto"><option value="">Svi agenti</option>@foreach (['historian' => 'Istoričar', 'moderator' => 'Moderator', 'system' => 'Sistem'] as $k => $l)<option value="{{ $k }}" @selected(request('agent') === $k)>{{ $l }}</option>@endforeach</select>
        <select name="status" class="a-input !w-auto"><option value="">Svi statusi</option>@foreach (['success', 'failed', 'blocked', 'running', 'skipped'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
        <button class="a-btn a-btn-ghost">Filtriraj</button>
    </form>
    <div class="a-card overflow-x-auto">@include('admin.ai._runs-table', ['runs' => $runs])</div>
    <div class="mt-4">{{ $runs->links() }}</div>
</x-admin.layout>
