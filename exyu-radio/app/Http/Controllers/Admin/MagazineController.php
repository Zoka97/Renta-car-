<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiDraft;
use App\Models\Article;
use App\Services\Workflow\ArticleWorkflow;
use Illuminate\Http\Request;

/** Magazine: editorial board – where every article is in the workflow. */
class MagazineController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $base = fn () => Article::with('author')->when(! $u->hasPermission('articles.manage') && ! $u->hasPermission('articles.review') && ! $u->hasPermission('articles.approve'), fn ($q) => $q->where('author_id', $u->id));
        $columns = [
            'draft' => ['Nacrti', $base()->where('status', 'draft')->where(fn ($q) => $q->whereNull('review_status')->orWhere('review_status', 'changes_requested'))->latest('updated_at')->limit(25)->get()],
            'review' => ['Na proveri', $base()->where('status', 'draft')->where('review_status', 'submitted')->oldest('updated_at')->limit(25)->get()],
            'approval' => ['Čeka odobrenje', $base()->where('status', 'draft')->where('review_status', 'reviewed')->oldest('updated_at')->limit(25)->get()],
            'approved' => ['Odobreno', $base()->where('status', 'draft')->where('review_status', 'approved')->latest('updated_at')->limit(25)->get()],
            'scheduled' => ['Zakazano', $base()->where('status', 'scheduled')->orderBy('published_at')->limit(25)->get()],
            'published' => ['Nedavno objavljeno', $base()->where('status', 'published')->latest('published_at')->limit(10)->get()],
        ];
        if (! ArticleWorkflow::enabled()) {
            unset($columns['review'], $columns['approval'], $columns['approved']);
        }

        return view('admin.magazine.index', [
            'columns' => $columns, 'workflow' => ArticleWorkflow::enabled(),
            'aiDrafts' => module_enabled('ai') && $u->hasPermission('ai.review') ? AiDraft::whereIn('status', ['pending_approval', 'needs_sources'])->count() : null,
        ]);
    }
}
