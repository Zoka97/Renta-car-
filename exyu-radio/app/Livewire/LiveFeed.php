<?php

namespace App\Livewire;

use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use Livewire\Attributes\On;
use Livewire\Component;

/** Public live feed of APPROVED listener messages (and approved requests), refreshed by polling. */
class LiveFeed extends Component
{
    public int $limit = 12;

    public bool $withRequests = true;

    /** 2.8.0: on the homepage a link to all messages replaces „Učitaj još“. */
    public ?string $moreUrl = null;

    public function mount(?int $limit = null, bool $withRequests = true, ?string $moreUrl = null): void
    {
        $this->limit = $limit ?? (int) setting('moderation.feed_size', 12);
        $this->withRequests = $withRequests;
        $this->moreUrl = $moreUrl;
    }

    #[On('listener-message-sent')]
    public function refreshFeed(): void {}

    public function loadMore(): void
    {
        $this->limit = min(100, $this->limit + 12);
    }

    public function render()
    {
        $messages = ListenerMessage::approved()->latest('published_at')->latest('id')->take($this->limit)->get()
            ->map(fn ($m) => ['kind' => $m->type, 'name' => $m->name, 'place' => collect([$m->city, $m->country])->filter()->implode(', '),
                'to' => $m->dedicated_to, 'text' => $m->message, 'song' => null, 'at' => $m->published_at ?? $m->created_at, 'id' => 'm'.$m->id]);

        if ($this->withRequests) {
            $requests = MusicRequest::approved()->latest('moderated_at')->take($this->limit)->get()
                ->map(fn ($r) => ['kind' => 'request', 'name' => $r->name, 'place' => collect([$r->city, $r->country])->filter()->implode(', '),
                    'to' => $r->dedicated_to, 'text' => $r->message, 'song' => $r->artist_name.' – '.$r->track_title, 'fulfilled' => $r->stage() === 'played',
                    'at' => $r->moderated_at ?? $r->created_at, 'id' => 'r'.$r->id]);
            $messages = $messages->concat($requests)->sortByDesc('at')->take($this->limit)->values();
        }

        return view('livewire.live-feed', ['items' => $messages]);
    }
}
