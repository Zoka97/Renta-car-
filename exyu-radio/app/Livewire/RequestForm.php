<?php

namespace App\Livewire;

use App\Livewire\Concerns\ProtectedForm;
use App\Models\MusicRequest;
use App\Models\Track;
use App\Notifications\NewListenerSubmission;
use App\Services\ContentFilter;
use Illuminate\Support\Str;
use Livewire\Component;

class RequestForm extends Component
{
    use ProtectedForm;

    public string $name = '';

    public string $city = '';

    public string $country = '';

    public string $artist_name = '';

    public string $track_title = '';

    public ?int $track_id = null;

    public string $dedicated_to = '';

    public string $message = '';

    public bool $accept = false;

    public string $search = '';

    public ?string $resultMessage = null;

    public ?string $statusUrl = null;

    public bool $compact = false;

    /** 2.8.0: homepage form – only the song search first, the other fields open once a song is chosen. */
    public bool $progressive = false;

    public bool $expanded = false;

    public function mount(): void
    {
        if (module_enabled('community') && ($l = auth('listener')->user())) {
            $this->name = $l->name;
            $this->city = (string) $l->city;
        }
        // 2.7.2: "Zatraži" from the music archive pre-selects the song (only songs that can really be requested).
        if (($id = (int) request()->query('track')) && ($t = \App\Models\Track::find($id)) && \App\Models\RequestQueueItem::trackIsBroadcastable($t)) {
            $this->pick($t->id);
        }
    }

    protected function formKey(): string
    {
        return 'request';
    }

    protected function rules(): array
    {
        $max = (int) setting('moderation.max_length', 500);

        return [
            'name' => 'required|string|min:2|max:80',
            'city' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:80',
            'artist_name' => 'required|string|min:2|max:150',
            'track_title' => 'required|string|min:1|max:150',
            'track_id' => 'nullable|integer|exists:tracks,id',
            'dedicated_to' => 'nullable|string|max:120',
            'message' => "nullable|string|max:$max",
            'accept' => 'accepted',
        ];
    }

    /** Suggestions from the music archive. */
    public function getSuggestionsProperty()
    {
        $q = trim($this->search);
        if (mb_strlen($q) < 2) {
            return collect();
        }

        return Track::with('artist')
            ->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('artist', fn ($a) => $a->where('name', 'like', "%$q%")))
            ->orderBy('title')->limit(8)->get();
    }

    public function pick(int $id): void
    {
        $t = Track::with('artist')->find($id);
        if ($t) {
            $this->track_id = $t->id;
            $this->artist_name = $t->artist?->name ?? '';
            $this->track_title = $t->title;
            $this->search = '';
            $this->expanded = true;
        }
    }

    public function updatedArtistName(): void
    {
        $this->track_id = null;
    }

    public function updatedTrackTitle(): void
    {
        $this->track_id = null;
    }

    public function submit(ContentFilter $filter): void
    {
        $this->expanded = true;
        $data = $this->validate();
        $this->guard();
        $data = array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $data);

        if ($reason = $filter->spamReason((string) $data['message'], $data['name'], $data['artist_name'], $data['track_title'])) {
            \App\Support\SecurityLogger::log('spam_blocked', 'notice', meta: ['form' => 'request', 'reason' => $reason]);
            $this->addError('message', __('Poruka je odbijena kao spam.'));
            $this->newChallenge();

            return;
        }
        $bad = $filter->findProfanity((string) $data['message'], $data['name'], (string) $data['dedicated_to'], $data['track_title']);
        $action = setting('moderation.profanity_action', 'flag');
        if ($bad && $action === 'block') {
            $this->addError('message', __('Poruka sadrži neprikladne reči. Molimo izmenite tekst.'));
            $this->newChallenge();

            return;
        }
        $status = $bad && $action === 'reject' ? 'rejected' : ((! $bad && setting('moderation.auto_approve', false)) ? 'approved' : 'pending');

        $req = MusicRequest::create([
            'listener_id' => module_enabled('community') ? auth('listener')->id() : null,
            'name' => Str::limit($data['name'], 80, ''),
            'city' => $data['city'] ?: null,
            'country' => $data['country'] ?: null,
            'artist_name' => $data['artist_name'],
            'track_title' => $data['track_title'],
            'track_id' => $data['track_id'],
            'dedicated_to' => $data['dedicated_to'] ?: null,
            'message' => $data['message'] ?: null,
            'locale' => app()->getLocale(),
            'status' => $status,
            'is_flagged' => (bool) $bad,
            'flag_reason' => $bad ? 'Neprikladna reč: '.$bad : null,
            'ip_hash' => ip_hash(null, 'listener'),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            'public_token' => Str::random(32),
            'processing_status' => $status === 'rejected' ? 'rejected' : 'received',
        ]);

        // AI request manager (if enabled): match → rights → rules → queue, with an immediate reply.
        $reply = 'received';
        try {
            $reply = app(\App\Services\Ai\ListenerModeratorAgent::class)->processRequest($req);
        } catch (\Throwable $e) {
            report($e);
        }
        $req->refresh();
        if ($req->status === 'pending') {
            NewListenerSubmission::dispatchToModerators($req);
        }

        $this->reset(['name', 'city', 'country', 'artist_name', 'track_title', 'track_id', 'dedicated_to', 'message', 'accept', 'search']);
        $this->mount();
        $this->sent = true;
        $this->resultMessage = \App\Services\Requests\RequestReplies::text($reply);
        $this->statusUrl = lroute('requests.status', ['token' => $req->public_token]);
        $this->expanded = false;
        // 2.8.0: the browser keeps this token so it can tell the listener when the request is approved / on air.
        $this->dispatch('exyu-request-sent', token: $req->public_token, song: $req->artist_name.' – '.$req->track_title);
        $this->newChallenge();
    }

    public function again(): void
    {
        $this->sent = false;
        $this->resultMessage = null;
        $this->statusUrl = null;
    }

    public function render()
    {
        return view('livewire.request-form');
    }
}
