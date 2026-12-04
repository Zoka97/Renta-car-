<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Moderation of listener comments. */
class CommentController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), Comment::STATUSES) ? $request->query('status') : 'pending';
        $items = Comment::with('listener', 'commentable', 'parent')->where('status', $status)
            ->when($request->boolean('flagged'), fn ($q) => $q->where('is_flagged', true))
            ->when($request->query('q'), fn ($q, $t) => $q->where('body', 'like', '%'.$t.'%'))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.community.comments', ['items' => $items, 'status' => $status,
            'counts' => Comment::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function moderate(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'integer', 'action' => 'required|in:approve,reject,delete']);
        $q = Comment::whereIn('id', $data['ids']);
        $n = (clone $q)->count();
        if ($data['action'] === 'delete') {
            $q->delete();
        } else {
            $q->update(['status' => $data['action'] === 'approve' ? 'approved' : 'rejected', 'moderated_by' => $request->user()->id, 'moderated_at' => now()]);
        }
        Audit::log('comments.'.$data['action'], null, sr_text(':n komentara', ['n' => $n]));

        return back()->with('success', match ($data['action']) { 'approve' => "Odobreno: $n.", 'reject' => "Odbijeno: $n.", default => "Obrisano: $n." });
    }
}
