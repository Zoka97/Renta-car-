<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\ListenerMessage;
use App\Models\MusicRequest;
use App\Models\Subscriber;
use App\Support\Audit;
use Illuminate\Http\Request;

/** GDPR / ZZPL: find and erase everything a visitor submitted (by email or by name). */
class PrivacyController extends Controller
{
    private function find(?string $email, ?string $name): array
    {
        $email = $email ? mb_strtolower(trim($email)) : null;
        $name = $name ? trim($name) : null;

        return [
            'contact' => $email || $name ? ContactMessage::where(fn ($q) => $q->when($email, fn ($w) => $w->orWhere('email', $email))->when($name, fn ($w) => $w->orWhere('name', $name)))->get() : collect(),
            'subscribers' => $email ? Subscriber::where('email', $email)->get() : collect(),
            'messages' => $name ? ListenerMessage::where('name', $name)->get() : collect(),
            'requests' => $name ? MusicRequest::where('name', $name)->get() : collect(),
        ];
    }

    public function index(Request $request)
    {
        $request->validate(['email' => 'nullable|email', 'name' => 'nullable|string|max:100']);
        $found = $request->filled('email') || $request->filled('name') ? $this->find($request->email, $request->name) : null;

        return view('admin.privacy.index', ['found' => $found]);
    }

    public function erase(Request $request)
    {
        $request->validate(['email' => 'nullable|email', 'name' => 'nullable|string|max:100', 'confirm' => 'accepted']);
        abort_unless($request->filled('email') || $request->filled('name'), 422);
        $found = $this->find($request->email, $request->name);
        $n = 0;
        Audit::withoutAudit(function () use ($found, &$n) {
            foreach ($found as $group) {
                foreach ($group as $item) {
                    // Remove any audit snapshots that could still contain the personal data.
                    \App\Models\AuditLog::where('auditable_type', $item->getMorphClass())->where('auditable_id', $item->getKey())->delete();
                    \App\Models\ModerationLog::where('moderatable_type', $item->getMorphClass())->where('moderatable_id', $item->getKey())->update(['note' => null, 'ip' => null]);
                    $item->delete();
                    $n++;
                }
            }
        });
        Audit::log('privacy.erase', null, sr_text('Brisanje ličnih podataka po zahtevu (:n zapisa)', ['n' => $n]));

        return redirect()->route('admin.privacy.index')->with('success', __('Obrisano je :n zapisa. Akcija je zabeležena u audit logu (bez ličnih podataka).', ['n' => $n]));
    }
}
