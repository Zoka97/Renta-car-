<?php

namespace Tests\Feature;

use App\Models\MusicRequest;
use App\Models\Page;
use Database\Seeders\CoreSeeder;
use Tests\TestCase;

/** 2.3.0: seven unified request statuses; public pages "Slušaj uživo", "Trenutno se emituje" and the system page "O nama". */
class RequestStagesAndPagesTest extends TestCase
{
    private function req(array $attrs = []): MusicRequest
    {
        return MusicRequest::create($attrs + ['name' => 'Marko', 'artist_name' => 'Bijelo dugme', 'track_title' => 'Lipe cvatu', 'status' => 'pending', 'processing_status' => 'received', 'public_token' => str()->random(32)]);
    }

    public function test_every_combination_maps_to_one_of_seven_statuses_and_the_query_scope_agrees(): void
    {
        $cases = [
            'received' => [[]],
            'review' => [['processing_status' => 'escalated'], ['is_flagged' => true]],
            'approved' => [['status' => 'approved']],
            'rejected' => [['status' => 'rejected'], ['processing_status' => 'not_found'], ['processing_status' => 'unavailable'], ['processing_status' => 'limited'], ['processing_status' => 'expired']],
            'queued' => [['processing_status' => 'queued', 'status' => 'approved'], ['processing_status' => 'sent'], ['processing_status' => 'confirmed'], ['processing_status' => 'duplicate']],
            'played' => [['processing_status' => 'played'], ['is_fulfilled' => true, 'status' => 'approved']],
            'error' => [['processing_status' => 'failed']],
        ];
        $this->assertSame(array_keys(MusicRequest::STAGES), array_keys($cases));
        $this->assertCount(7, MusicRequest::STAGES);
        $ids = [];
        foreach ($cases as $stage => $variants) {
            foreach ($variants as $attrs) {
                $r = $this->req($attrs);
                $this->assertSame($stage, $r->fresh()->stage(), json_encode($attrs));
                $ids[$stage][] = $r->id;
            }
        }
        foreach ($cases as $stage => $_) {
            $this->assertEqualsCanonicalizing($ids[$stage], MusicRequest::query()->stage($stage)->pluck('id')->all(), "scope $stage");
        }
        $this->assertSame(['Primljen', 'Na proveri', 'Odobren', 'Odbijen', 'U redu čekanja', 'Emitovan', 'Greška u obradi'], array_values(MusicRequest::STAGES));
    }

    public function test_admin_and_listener_see_the_same_status(): void
    {
        $this->actingAsAdmin();
        $r = $this->req(['processing_status' => 'not_found']);
        $this->get(route('admin.moderation.index', 'requests').'?status=all')->assertOk()->assertSee('data-stage="rejected"', false)->assertSee('Odbijen')->assertSee('Nije u biblioteci');
        \Livewire\Livewire::test(\App\Livewire\Admin\ModerationQueue::class, ['type' => 'requests'])->set('stage', 'rejected')->assertSee('Lipe cvatu')->set('stage', 'played')->assertDontSee('Lipe cvatu');

        $this->get(lroute('requests.status', ['token' => $r->public_token], 'sr'))->assertOk()->assertSee('data-stage="rejected"', false)->assertSee('Odbijen');
        $q = $this->req(['processing_status' => 'queued', 'status' => 'approved']);
        $this->get(lroute('requests.status', ['token' => $q->public_token], 'en'))->assertOk()->assertSee('data-stage="queued"', false)->assertSee('In the queue');
    }

    public function test_listen_live_and_now_playing_pages_show_no_invented_data(): void
    {
        foreach (['sr' => ['Slušaj uživo', 'Trenutno se emituje'], 'en' => ['Listen live', 'Now playing']] as $loc => [$live, $np]) {
            $this->get(lroute('live', [], $loc))->assertOk()->assertSee($live)->assertDontSee('LIVE</span>', false);
            $this->get(lroute('now_playing', [], $loc))->assertOk()->assertSee($np);
        }
        $this->get(lroute('now_playing', [], 'sr'))->assertSee('Istorija emitovanja biće dostupna kada stream bude povezan.');
    }

    public function test_about_page_is_created_at_install_as_a_system_page(): void
    {
        $this->seed(CoreSeeder::class);
        $about = Page::where('slug->sr', 'o-nama')->first();
        $this->assertNotNull($about);
        $this->assertTrue((bool) $about->is_system);
        $this->get('/sr/o-nama')->assertOk()->assertSee('O nama');
        $this->get('/en/about-us')->assertOk()->assertSee('About us');
    }
}
