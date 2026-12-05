<?php

namespace App\Livewire;

use App\Livewire\Concerns\ProtectedForm;
use App\Mail\NewsletterConfirm;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;

/** Double opt-in newsletter subscription (foundation for a future newsletter system). */
class NewsletterForm extends Component
{
    use ProtectedForm;

    public string $email = '';

    public bool $accept = false;

    /** 2.7.7: the form can appear twice on a page (home section + footer) – unique element ids, compact footer layout. */
    public string $uid = 'nl';

    public bool $compact = false;

    protected function formKey(): string
    {
        return 'newsletter';
    }

    public function submit(): void
    {
        $this->validate(['email' => 'required|email:rfc|max:191', 'accept' => 'accepted']);
        $this->guard();
        $sub = Subscriber::firstOrNew(['email' => Str::lower($this->email)]);
        if (! $sub->exists || $sub->status !== 'confirmed') {
            $sub->fill(['locale' => app()->getLocale(), 'status' => 'pending', 'token' => Str::random(48), 'ip_hash' => ip_hash(null, 'newsletter')])->save();
            try {
                Mail::to($sub->email)->send(new NewsletterConfirm($sub));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $this->reset(['email', 'accept']);
        $this->sent = true;
        $this->newChallenge();
    }

    public function render()
    {
        return view('livewire.newsletter-form');
    }
}
