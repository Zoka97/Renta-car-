<?php

namespace Tests\Feature;

use App\Models\AdPlacement;
use App\Models\Advertisement;
use App\Services\AdService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** 2.4.0 – advertising: day/hour scheduling, per-visitor frequency cap and campaign alerts. */
class AdSchedulingTest extends TestCase
{
    private AdPlacement $placement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->placement = AdPlacement::firstOrCreate(['code' => 'test_slot'], ['name' => 'Test', 'is_active' => true]);
    }

    private function ad(array $attrs = []): Advertisement
    {
        return Advertisement::create($attrs + ['ad_placement_id' => $this->placement->id, 'name' => 'Kampanja', 'type' => 'html', 'html_code' => '<b>x</b>', 'device' => 'all', 'is_active' => true, 'priority' => 1, 'weight' => 1]);
    }

    public function test_ads_show_only_on_chosen_days_and_hours(): void
    {
        $ad = $this->ad(['days' => [1, 2, 3, 4, 5], 'hour_from' => 7, 'hour_to' => 10]);
        Carbon::setTestNow('2027-03-01 08:30'); // Monday
        $this->assertSame($ad->id, app(AdService::class)->pick('test_slot')?->id);
        Carbon::setTestNow('2027-03-01 10:00');
        $this->assertNull(app(AdService::class)->pick('test_slot'));
        Carbon::setTestNow('2027-03-06 08:30'); // Saturday
        $this->assertNull(app(AdService::class)->pick('test_slot'));
        $this->assertSame('Van termina prikazivanja', $ad->fresh()->statusLabel());

        // Over midnight: 22–6.
        $night = $this->ad(['name' => 'Noćna', 'hour_from' => 22, 'hour_to' => 6]);
        $this->assertTrue($night->inSchedule(Carbon::parse('2027-03-06 23:10')));
        $this->assertTrue($night->inSchedule(Carbon::parse('2027-03-07 05:59')));
        $this->assertFalse($night->inSchedule(Carbon::parse('2027-03-07 12:00')));
        Carbon::setTestNow();
    }

    public function test_frequency_cap_per_visitor_per_day(): void
    {
        $capped = $this->ad(['name' => 'Ograničena', 'priority' => 5, 'max_per_visitor_day' => 2]);
        $other = $this->ad(['name' => 'Rezervna', 'priority' => 1]);
        $svc = app(AdService::class);
        $this->assertSame($capped->id, $svc->pick('test_slot')->id);
        $this->assertSame($capped->id, $svc->pick('test_slot')->id);
        $this->assertSame($other->id, $svc->pick('test_slot')->id); // the same visitor already saw it twice today
        Carbon::setTestNow(now()->addDay());
        $this->assertSame($capped->id, $svc->pick('test_slot')->id);
        Carbon::setTestNow();
    }

    public function test_admin_saves_schedule_and_cap(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.advertisements.store'), ['name' => 'Jutarnji blok', 'ad_placement_id' => $this->placement->id, 'type' => 'html', 'html_code' => '<b>x</b>', 'device' => 'all', 'is_active' => 1,
            'days' => [1, 3, 5], 'hour_from' => 6, 'hour_to' => 9, 'max_per_visitor_day' => 3])->assertRedirect();
        $ad = Advertisement::where('name', 'Jutarnji blok')->first();
        $this->assertSame([1, 3, 5], $ad->days);
        $this->assertSame([6, 9, 3], [$ad->hour_from, $ad->hour_to, $ad->max_per_visitor_day]);
        $this->get(route('admin.advertisements.index'))->assertSee('Pon, Sre, Pet · 06–09 h');
        $this->get(route('admin.advertisements.edit', $ad))->assertOk()->assertSee('Termin prikazivanja');
        $this->post(route('admin.advertisements.store'), ['name' => 'Loš', 'ad_placement_id' => $this->placement->id, 'type' => 'html', 'html_code' => 'x', 'device' => 'all', 'hour_from' => 5, 'hour_to' => 5])->assertSessionHasErrors('hour_to');
    }

    public function test_campaign_alerts_are_sent_once(): void
    {
        $this->makeUser();
        $ad = $this->ad(['name' => 'Budžetska', 'price_model' => 'cpm', 'price' => 10, 'budget' => 10, 'max_impressions' => 1000, 'ends_at' => now()->addDays(2)]);
        $ad->forceFill(['impressions_count' => 950])->save(); // spend 9.50 of 10 → 95 %
        $svc = app(AdService::class);
        $this->assertSame(3, $svc->alerts()); // budget 90 %, impressions 90 %, ends within 3 days
        $this->assertSame(0, $svc->alerts());
        $this->assertEqualsCanonicalizing(['budget90', 'impressions90', 'ends3'], array_keys($ad->fresh()->alerts_sent));
        $this->assertTrue(\Illuminate\Support\Facades\DB::table('notifications')->where('data', 'like', '%ad_alert%')->exists());

        $ad->forceFill(['impressions_count' => 1000])->save();
        $this->assertSame(2, $svc->alerts()); // budget used up, impression limit reached
    }
}
