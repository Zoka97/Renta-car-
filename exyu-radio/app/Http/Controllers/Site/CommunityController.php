<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\ListenerMessage;
use App\Models\Sponsorship;
use App\Services\ContentFilter;
use App\Services\NotificationCenter;
use App\Services\SeoManager;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CommunityController extends Controller
{
    /** Public wall of approved dedications (listener messages of type "dedication"). */
    public function dedications(SeoManager $seo)
    {
        $seo->title(__('Posvete'))->description(__('Posvete slušalaca ExYu Radija – pesme i pozdravi za drage ljude.'));

        return view('site.dedications', [
            'items' => ListenerMessage::where('type', 'dedication')->where('status', 'approved')->latest('published_at')->paginate(24),
            'sponsor' => Sponsorship::for('section:dedications'),
        ]);
    }

    public function comment(Request $request, Article $article, ContentFilter $filter)
    {
        abort_unless($article->status === 'published' && setting('community.comments_enabled', true) && $article->comments_open, 404);
        $l = Auth::guard('listener')->user();
        $max = (int) setting('community.comment_max_length', 1500);
        $data = $request->validate(['body' => "required|string|min:3|max:$max", 'parent_id' => 'nullable|integer']);
        $key = 'comment:'.$l->id;
        if (RateLimiter::tooManyAttempts($key, (int) setting('community.comments_per_hour', 10))) {
            throw ValidationException::withMessages(['body' => __('Previše komentara u kratkom roku. Pokušajte kasnije.')]);
        }
        $parent = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::approved()->whereNull('parent_id')->where('commentable_type', $article->getMorphClass())->where('commentable_id', $article->id)->find($data['parent_id']);
            abort_unless($parent, 422);
        }
        $body = trim(strip_tags($data['body']));
        if ($reason = $filter->spamReason($body, $l->name)) {
            SecurityLogger::log('spam_blocked', 'notice', meta: ['form' => 'comment', 'reason' => $reason]);
            throw ValidationException::withMessages(['body' => __('Komentar je odbijen kao spam.')]);
        }
        $bad = $filter->findProfanity($body);
        if ($bad && setting('moderation.profanity_action', 'flag') === 'block') {
            throw ValidationException::withMessages(['body' => __('Komentar sadrži neprikladne reči. Molimo izmenite tekst.')]);
        }
        RateLimiter::hit($key, 3600);

        $trustedAfter = (int) setting('community.trusted_after', 0);
        $trusted = $trustedAfter > 0 && $l->comments()->approved()->count() >= $trustedAfter;
        $status = (! $bad && ($trusted || ! setting('community.comments_premoderate', true))) ? 'approved' : 'pending';

        $c = Comment::create(['commentable_type' => $article->getMorphClass(), 'commentable_id' => $article->id, 'listener_id' => $l->id, 'parent_id' => $parent?->id,
            'body' => $body, 'status' => $status, 'is_flagged' => (bool) $bad, 'flag_reason' => $bad ? 'Neprikladna reč: '.$bad : null, 'ip_hash' => ip_hash(null, 'comment')]);
        if ($status === 'pending') {
            NotificationCenter::send('comment_new', 'Novi komentar čeka odobrenje', $l->name.': '.mb_substr($body, 0, 120), route('admin.comments.index'), 'comment-new', 10);
        }

        return redirect($article->url().'#comments')->with('success', $status === 'approved' ? __('Komentar je objavljen.') : __('Hvala! Komentar će biti objavljen nakon pregleda.'));
    }
}
