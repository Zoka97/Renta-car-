<?php

namespace App\Livewire;

use App\Livewire\Concerns\ProtectedForm;
use App\Models\ListenerMessage;
use App\Notifications\NewListenerSubmission;
use App\Services\ContentFilter;
use Illuminate\Support\Str;
use Livewire\Component;

class MessageForm extends Component
{
    use ProtectedForm;

    public string $type = 'greeting';

    public string $name = '';

    public string $city = '';

    public string $country = '';

    public string $dedicated_to = '';

    public string $message = '';

    public bool $accept = false;

    public ?string $resultMessage = null;

    public function mount(): void
    {
        if (module_enabled('community') && ($l = auth('listener')->user())) {
            $this->name = $l->name;
            $this->city = (string) $l->city;
        }
    }

    protected function formKey(): string
    {
        return 'message';
    }

    protected function rules(): array
    {
        $max = (int) setting('moderation.max_length', 500);

        return [
            'type' => 'required|in:'.implode(',', array_keys(ListenerMessage::TYPES)),
            'name' => 'required|string|min:2|max:80',
            'city' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:80',
            'dedicated_to' => 'nullable|string|max:120|required_if:type,dedication',
            'message' => "required|string|min:3|max:$max",
            'accept' => 'accepted',
        ];
    }

    public function submit(ContentFilter $filter): void
    {
        $data = $this->validate();
        $this->guard();

        $clean = fn ($v) => $v === null ? null : trim(strip_tags((string) $v));
        $data = array_map($clean, $data);

        if ($reason = $filter->spamReason($data['message'], $data['name'])) {
            \App\Support\SecurityLogger::log('spam_blocked', 'notice', meta: ['form' => 'message', 'reason' => $reason]);
            $this->addError('message', __('Poruka je odbijena kao spam.'));
            $this->newChallenge();

            return;
        }

        $bad = $filter->findProfanity($data['message'], $data['name'], (string) $data['dedicated_to']);
        $action = setting('moderation.profanity_action', 'flag');
        if ($bad && $action === 'block') {
            $this->addError('message', __('Poruka sadrži neprikladne reči. Molimo izmenite tekst.'));
            $this->newChallenge();

            return;
        }

        $status = 'pending';
        if ($bad && $action === 'reject') {
            $status = 'rejected';
        } elseif (! $bad && setting('moderation.auto_approve', false)) {
            $status = 'approved';
        }

        $msg = ListenerMessage::create([
            'listener_id' => module_enabled('community') ? auth('listener')->id() : null,
            'type' => $data['type'],
            'name' => Str::limit($data['name'], 80, ''),
            'city' => $data['city'] ?: null,
            'country' => $data['country'] ?: null,
            'dedicated_to' => $data['dedicated_to'] ?: null,
            'message' => $data['message'],
            'locale' => app()->getLocale(),
            'status' => $status,
            'is_flagged' => (bool) $bad,
            'flag_reason' => $bad ? 'Neprikladna reč: '.$bad : null,
            'ip_hash' => ip_hash(null, 'listener'),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            'published_at' => $status === 'approved' ? now() : null,
        ]);

        NewListenerSubmission::dispatchToModerators($msg);

        // AI moderator (if enabled) classifies the message after the response is sent.
        if ($status === 'pending' && \App\Models\AiAgent::for(\App\Models\AiAgent::MODERATOR)->is_enabled) {
            $id = $msg->id;
            dispatch(function () use ($id) {
                if ($m = ListenerMessage::find($id)) {
                    app(\App\Services\Ai\ListenerModeratorAgent::class)->moderateMessage($m);
                }
            })->afterResponse();
        }

        $this->reset(['name', 'city', 'country', 'dedicated_to', 'message', 'accept']);
        $this->mount();
        $this->type = 'greeting';
        $this->sent = true;
        $this->resultMessage = $status === 'approved' ? __('Hvala! Vaša poruka je objavljena.') : __('Hvala! Vaša poruka je primljena i biće objavljena nakon pregleda.');
        $this->newChallenge();
        $this->dispatch('listener-message-sent');
    }

    public function again(): void
    {
        $this->sent = false;
        $this->resultMessage = null;
    }

    public function render()
    {
        return view('livewire.message-form');
    }
}
