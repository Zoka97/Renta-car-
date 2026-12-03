<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Listener;
use App\Models\NewsletterCampaign;
use App\Models\Subscriber;
use App\Models\Track;
use App\Models\Vote;
use App\Services\ChartService;
use App\Services\Community\NewsletterSender;
use Illuminate\Support\Facades\DB;

class CommunityController extends Controller
{
    public function index()
    {
        return view('admin.community.index', [
            'listeners' => ['total' => Listener::count(), 'verified' => Listener::whereNotNull('email_verified_at')->count(), 'new30' => Listener::where('created_at', '>=', now()->subDays(30))->count(),
                'banned' => Listener::where('is_banned', true)->count(), 'public' => Listener::where('is_public', true)->count()],
            'comments' => Comment::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'favorites' => DB::table('listener_favorites')->count(),
            'topFavorites' => Track::with('artist')->withCount('favoritedBy')->whereHas('favoritedBy')->orderByDesc('favorited_by_count')->limit(10)->get(),
            'accountVotes' => Vote::where('period_week', ChartService::weekKey())->whereNotNull('listener_id')->count(),
            'allVotes' => Vote::where('period_week', ChartService::weekKey())->count(),
            'subscribers' => Subscriber::where('status', 'confirmed')->count(),
            'lastCampaign' => NewsletterCampaign::latest('updated_at')->first(),
            'mailOk' => NewsletterSender::mailConfigured(),
        ]);
    }
}
