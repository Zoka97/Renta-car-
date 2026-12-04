<?php

namespace App\Livewire\Admin;

use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Live moderation queue for listener messages and song requests (polls every 10 s, sound on new items). */
class ModerationQueue extends Component
{
    use WithPagination;

    public string $type = 'messages';

    #[Url]
    public string $status = 'pending';

    #[Url]
    public string $q = '';

    #[Url]
    public string $flagged = '';

    #[Url]
    public string $fulfilled = '';

    /** Music requests: one of the seven unified statuses (MusicRequest::STAGES). */
    #[Url]
    public string $stage = '';

    public array $selected = [];

    public int $lastPendingId = 0;

    public bool $sound = true;

    /** Result of putting an approved music request into the broadcast queue (shown above the list). */
    public ?string $queueNotice = null;

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ['messages', 'requests'], true), 404);
        $this->type = $type;
        $this->authorizeType();
        $this->lastPendingId = (int) $this->model()::pending()->max('id');
    }

    private function authorizeType(): void
    {
        abort_unless(auth()->user()?->hasPermission($this->type === 'messages' ? 'messages.moderate' : 'requests.moderate'), 403);
    }

    private function model(): string
    {
        return $this->type === 'messages' ? ListenerMessage::class : MusicRequest::class;
    }

    public function updating($name): void
    {
        if ($name === 'stage') {
            $this->status = 'all';
        }
        if (in_array($name, ['status', 'q', 'flagged', 'fulfilled', 'stage'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    /** Called by wire:poll – plays a sound in the browser when new pending items arrive. */
    public function checkNew(): void
    {
        $max = (int) $this->model()::pending()->max('id');
        if ($max > $this->lastPendingId) {
            $this->lastPendingId = $max;
            $this->dispatch('moderation-new', count: $this->model()::pending()->count());
        }
    }

    public function setStatus(int $id, string $status): void
    {
        $this->authorizeType();
        abort_unless(array_key_exists($status, ListenerMessage::STATUSES), 422);
        $item = $this->model()::findOrFail($id);
        $item->moderate($status, auth()->user());
        $this->queueNotice = $item instanceof MusicRequest && $item->queueResult ? __(MusicRequest::QUEUE_RESULTS[$item->queueResult]) : null;
        $this->selected = array_values(array_diff($this->selected, [(string) $id, $id]));
    }

    /** "U red": puts an approved request (e.g. after linking a track) into the broadcast queue. */
    public function queue(int $id): void
    {
        $this->authorizeType();
        abort_unless($this->type === 'requests', 404);
        $r = MusicRequest::findOrFail($id);
        abort_unless($r->status === 'approved', 422);
        $this->queueNotice = __(MusicRequest::QUEUE_RESULTS[$r->queueForBroadcast(auth()->user())]);
    }

    public function toggleFulfilled(int $id): void
    {
        $this->authorizeType();
        abort_unless($this->type === 'requests', 404);
        $r = MusicRequest::findOrFail($id);
        $r->markFulfilled(auth()->user(), ! $r->is_fulfilled);
    }

    public function delete(int $id): void
    {
        $this->authorizeType();
        $item = $this->model()::findOrFail($id);
        $item->moderate('archived', auth()->user(), 'Obrisano', 'deleted');
        $item->delete();
    }

    public function bulk(string $action): void
    {
        $this->authorizeType();
        $ids = array_map('intval', $this->selected);
        if (! $ids) {
            return;
        }
        foreach ($this->model()::whereIn('id', $ids)->get() as $item) {
            if ($action === 'delete') {
                $item->moderate('archived', auth()->user(), 'Grupno brisanje', 'deleted');
                $item->delete();
            } elseif (array_key_exists($action, ListenerMessage::STATUSES)) {
                $item->moderate($action, auth()->user(), 'Grupna akcija');
                if ($item instanceof MusicRequest && $item->queueResult) {
                    $results[$item->queueResult] = ($results[$item->queueResult] ?? 0) + 1;
                }
            }
        }
        $this->selected = [];
        session()->flash('success', __(':ids stavki je obrađeno.', ['ids' => count($ids)]));
        $this->queueNotice = isset($results) ? collect($results)->map(fn ($n, $k) => $n.' × '.__(MusicRequest::QUEUE_RESULTS[$k]))->join(' ') : null;
    }

    public function selectPage(array $ids): void
    {
        $this->selected = count(array_diff($ids, $this->selected)) ? array_values(array_unique(array_merge($this->selected, $ids))) : array_values(array_diff($this->selected, $ids));
    }

    public function render()
    {
        $m = $this->model();
        $items = $m::query()
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->flagged === '1', fn ($q) => $q->where('is_flagged', true))
            ->when($this->type === 'requests' && $this->fulfilled !== '', fn ($q) => $q->where('is_fulfilled', $this->fulfilled === '1'))
            ->when($this->type === 'requests' && array_key_exists($this->stage, MusicRequest::STAGES), fn ($q) => $q->stage($this->stage))
            ->when(trim($this->q), function ($q) {
                $t = '%'.trim($this->q).'%';
                $q->where(function ($w) use ($t) {
                    $w->where('name', 'like', $t)->orWhere('message', 'like', $t)->orWhere('city', 'like', $t)->orWhere('dedicated_to', 'like', $t);
                    if ($this->type === 'requests') {
                        $w->orWhere('artist_name', 'like', $t)->orWhere('track_title', 'like', $t);
                    }
                });
            })
            ->with('moderator')
            ->orderByDesc('id')
            ->paginate(25);

        $counts = $m::query()->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status')->all();

        $stageCounts = $this->type === 'requests' ? collect(MusicRequest::STAGES)->map(fn ($l, $k) => MusicRequest::query()->stage($k)->count())->all() : [];

        return view('livewire.admin.moderation-queue', ['items' => $items, 'counts' => $counts, 'statuses' => ListenerMessage::STATUSES, 'stageCounts' => $stageCounts]);
    }
}
