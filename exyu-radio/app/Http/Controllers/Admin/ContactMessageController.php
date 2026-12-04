<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $messages = ContactMessage::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when(trim((string) $request->query('q')), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")->orWhere('subject', 'like', "%$t%")->orWhere('message', 'like', "%$t%")))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.contact.index', ['messages' => $messages, 'statuses' => ContactMessage::STATUSES]);
    }

    public function show(ContactMessage $message)
    {
        if ($message->status === 'new') {
            $message->update(['status' => 'read', 'read_at' => now(), 'handled_by' => auth()->id()]);
        }

        return view('admin.contact.show', ['m' => $message, 'statuses' => ContactMessage::STATUSES]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(ContactMessage::STATUSES))]]);
        $message->update(['status' => $request->status, 'handled_by' => auth()->id()]);

        return back()->with('success', __('Status je promenjen.'));
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.contact.index')->with('success', __('Poruka je obrisana.'));
    }
}
