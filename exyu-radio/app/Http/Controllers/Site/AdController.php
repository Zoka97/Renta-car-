<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Services\AdService;

class AdController extends Controller
{
    /** Signed click-tracking redirect (prevents open redirect abuse). */
    public function click(Advertisement $ad, AdService $ads)
    {
        abort_unless($ad->target_url && filter_var($ad->target_url, FILTER_VALIDATE_URL), 404);
        $ads->record($ad, 'click');

        return redirect()->away($ad->target_url);
    }

    public function sponsorClick(\App\Models\Sponsorship $sponsorship)
    {
        abort_unless($sponsorship->target_url && $sponsorship->is_active, 404);
        $sponsorship->increment('clicks_count');

        return redirect()->away($sponsorship->target_url);
    }
}
