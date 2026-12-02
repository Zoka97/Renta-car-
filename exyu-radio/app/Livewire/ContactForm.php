<?php

namespace App\Livewire;

use App\Livewire\Concerns\ProtectedForm;
use App\Models\ContactMessage;
use App\Notifications\NewContactMessage;
use App\Services\ContentFilter;
use Livewire\Component;

class ContactForm extends Component
{
    use ProtectedForm;

    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public bool $accept = false;

    protected function formKey(): string
    {
        return 'contact';
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email:rfc|max:191',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|min:10|max:5000',
            'accept' => 'accepted',
        ];
    }

    public function submit(ContentFilter $filter): void
    {
        $data = $this->validate();
        $this->guard();
        if ($filter->spamReason($data['message'])) {
            $this->addError('message', __('Poruka je odbijena kao spam.'));
            $this->newChallenge();

            return;
        }
        $msg = ContactMessage::create([
            'name' => strip_tags($data['name']), 'email' => $data['email'], 'subject' => $data['subject'] ? strip_tags($data['subject']) : null,
            'message' => strip_tags($data['message']), 'status' => 'new', 'ip_hash' => ip_hash(null, 'contact'),
        ]);
        NewContactMessage::dispatchToStaff($msg);
        $this->reset(['name', 'email', 'subject', 'message', 'accept']);
        $this->sent = true;
        $this->newChallenge();
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
