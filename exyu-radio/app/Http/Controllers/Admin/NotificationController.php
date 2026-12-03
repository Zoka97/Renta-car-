<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationCenter;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Notification Center: the user's notifications + delivery rules per event. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->notifications()
            ->when($request->query('show') === 'unread', fn ($w) => $w->whereNull('read_at'))
            ->when($request->query('priority'), fn ($w, $p) => $w->where('data->priority', $p))
            ->when($request->query('event'), fn ($w, $e) => $w->where('data->event', $e));

        return view('admin.notifications.index', ['items' => $q->latest()->paginate(30)->withQueryString()]);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    public function bulk(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'string|max:64', 'action' => 'required|in:read,unread,delete']);
        $q = $request->user()->notifications()->whereIn('id', $data['ids']);
        match ($data['action']) {
            'read' => $q->update(['read_at' => now()]),
            'unread' => $q->update(['read_at' => null]),
            'delete' => $q->delete(),
        };

        return back()->with('success', __('Obeleženo: :data.', ['data' => count($data['ids'])]));
    }

    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();
        $url = $n->data['url'] ?? route('admin.dashboard');

        // Only follow internal links.
        return redirect()->to(str_starts_with($url, url('/')) ? $url : route('admin.dashboard'));
    }

    public function rules()
    {
        return view('admin.notifications.rules', [
            'rules' => collect(array_keys(NotificationCenter::EVENTS))->map(fn ($e) => NotificationCenter::rule($e)),
            'roles' => NotificationCenter::roleOptions(),
            'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'mailReady' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function saveRules(Request $request)
    {
        $events = array_keys(NotificationCenter::EVENTS);
        $request->validate([
            'rules' => 'required|array',
            'rules.*.priority' => ['required', Rule::in(array_keys(NotificationCenter::PRIORITIES))],
            'rules.*.channels' => 'nullable|array', 'rules.*.channels.*' => Rule::in(array_keys(NotificationCenter::CHANNELS)),
            'rules.*.role_ids' => 'nullable|array', 'rules.*.role_ids.*' => 'integer|exists:roles,id',
            'rules.*.user_ids' => 'nullable|array', 'rules.*.user_ids.*' => 'integer|exists:users,id',
        ]);
        foreach ($events as $e) {
            $r = (array) $request->input("rules.$e", []);
            DB::table('notification_rules')->updateOrInsert(['event' => $e], [
                'is_enabled' => (bool) ($r['enabled'] ?? false),
                'priority' => $r['priority'] ?? 'normal',
                'channels' => json_encode(array_values((array) ($r['channels'] ?? []))),
                'role_ids' => json_encode(array_map('intval', (array) ($r['role_ids'] ?? []))),
                'user_ids' => json_encode(array_map('intval', (array) ($r['user_ids'] ?? []))),
                'updated_at' => now(), 'created_at' => now(),
            ]);
        }
        NotificationCenter::forgetRules();
        Audit::log('notification_rules_updated', null, sr_text('Pravila obaveštenja su izmenjena'));

        return back()->with('success', __('Pravila obaveštenja su sačuvana.'));
    }

    /** Sends a test notification to the current user through the database channel. */
    public function test(Request $request)
    {
        $request->user()->notify(new \App\Notifications\SystemAlert('system_test', 'Probno obaveštenje', 'Notification Center radi. Ovo obaveštenje je poslato samo vama.', route('admin.notifications.index'), 'low'));

        return back()->with('success', __('Probno obaveštenje je poslato.'));
    }
}
