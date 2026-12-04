<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use App\Services\ArchiveSearch;
use Tests\TestCase;

/** 2.7.2: public music archive search – diacritics, several words, authors, tabs, filters and suggestions. */
class ArchiveSearchTest extends TestCase
{
    private Artist $corba;

    private Artist $balasevic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->corba = Artist::create(['name' => 'Riblja čorba', 'slug' => 'riblja-corba', 'kind' => 'band', 'country' => 'Srbija', 'active_from' => 1978, 'aliases' => 'Riblja corba']);
        $this->balasevic = Artist::create(['name' => 'Đorđe Balašević', 'slug' => 'djordje-balasevic', 'kind' => 'solo', 'country' => 'Srbija', 'birth_year' => 1953, 'roles' => 'singer,composer']);
        $dugme = Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band', 'country' => 'Bosna i Hercegovina', 'active_from' => 1974]);
        $album = Album::create(['artist_id' => $this->corba->id, 'title' => 'Kost u grlu', 'slug' => 'kost-u-grlu', 'release_year' => 1979]);
        Track::create(['artist_id' => $this->corba->id, 'album_id' => $album->id, 'title' => 'Lutka sa naslovne strane', 'slug' => 'lutka', 'release_year' => 1979, 'broadcast_rights' => 'cleared'])
            ->forceFill(['play_count' => 12])->save();
        Track::create(['artist_id' => $this->corba->id, 'title' => 'Ostani đubre do kraja', 'slug' => 'ostani', 'release_year' => 1982]);
        Track::create(['artist_id' => $this->balasevic->id, 'title' => 'Ne lomite mi bagrenje', 'slug' => 'bagrenje', 'release_year' => 1983, 'composer' => 'Đorđe Balašević', 'lyricist' => 'Đorđe Balašević']);
        Track::create(['artist_id' => $dugme->id, 'title' => 'Selma', 'slug' => 'selma', 'release_year' => 1974, 'composer' => 'Goran Bregović', 'lyricist' => 'Vlado Dijak', 'origin' => 'musicbrainz', 'is_requestable' => false]);
    }

    private function titles($q, array $f = []): array
    {
        return app(ArchiveSearch::class)->tracks($q, $f)->pluck('title')->all();
    }

    public function test_search_ignores_diacritics_case_and_word_order(): void
    {
        $this->assertSame(['Lutka sa naslovne strane'], $this->titles('riblja lutka'));
        $this->assertSame(['Lutka sa naslovne strane'], $this->titles('LUTKA corba'));
        $this->assertSame(['Ostani đubre do kraja'], $this->titles('djubre'));
        $this->assertSame(['Ostani đubre do kraja'], $this->titles('Đubre'));
        $this->assertSame(['Ne lomite mi bagrenje'], $this->titles('balasevic bagrenje'));
        $this->assertSame(['Lutka sa naslovne strane'], $this->titles('kost u grlu'), 'Album title.');
        $this->assertSame(['Selma'], $this->titles('bregovic'), 'Composer.');
        $this->assertSame(['Selma'], $this->titles('dijak'), 'Lyricist.');
        $this->assertSame([], $this->titles('riblja selma'), 'Every word must match.');
        $this->assertCount(2, $this->titles('riblja'));

        $s = app(ArchiveSearch::class);
        $this->assertSame(['Đorđe Balašević'], $s->artists('djordje')->pluck('name')->all());
        $this->assertSame(['Riblja čorba'], $s->artists('Corba')->pluck('name')->all());
        $this->assertSame(['Kost u grlu'], $s->albums('čorba')->pluck('title')->all(), 'Albums by artist name.');
    }

    public function test_filters_sorting_and_letters(): void
    {
        $s = app(ArchiveSearch::class);
        $this->assertSame(['Selma'], $this->titles('', ['decade' => 1970, 'country' => 'Bosna i Hercegovina']));
        $this->assertSame(['Lutka sa naslovne strane'], $this->titles('', ['played' => true]));
        $this->assertSame('Ne lomite mi bagrenje', $this->titles('', ['sort' => 'year_desc'])[0]);
        $this->assertSame('Lutka sa naslovne strane', $this->titles('', ['sort' => 'plays'])[0]);
        $this->assertSame(['Đorđe Balašević'], $s->artists('', ['kind' => 'solo'])->pluck('name')->all());
        $this->assertSame(['Đorđe Balašević'], $s->artists('', ['role' => 'composer'])->pluck('name')->all());
        $this->assertSame(['Bijelo dugme'], $s->artists('', ['letter' => 'b'])->pluck('name')->all());
        $this->assertSame(['Đorđe Balašević'], $s->artists('', ['letter' => 'd'])->pluck('name')->all(), 'Đ is listed under D.');
    }

    public function test_archive_page_tabs_top_hit_and_suggestions(): void
    {
        $url = lroute('archive');
        $this->get($url)->assertOk()->assertSee('content="index, follow"', false);
        $this->get($url.'?q=riblja')->assertOk()->assertSee('Lutka sa naslovne strane')->assertSee('data-archive-top', false)
            ->assertSee('data-archive-tab="artists"', false)->assertSee('noindex', false);
        // nothing among songs → the artists tab opens by itself
        $this->get($url.'?q=dugme&in=albums')->assertOk()->assertSee('data-archive-results="albums"', false);
        $this->get($url.'?q=zzzz')->assertOk()->assertSee('Proverite pravopis');
        $this->get($url.'?q=balasevic&in=artists&kind=solo')->assertOk()->assertSee('Đorđe Balašević')->assertDontSee('Riblja čorba</p>', false);
        $this->get($url.'?q=bregovic')->assertOk()->assertSee('muzika: Goran Bregović')->assertSee('tekst: Vlado Dijak');

        $json = $this->getJson(lroute('archive.suggest').'?q=corba')->assertOk()->json();
        $this->assertSame('Riblja čorba', $json['artists'][0]['name']);
        $this->assertSame($this->corba->url(), $json['artists'][0]['url']);
        $this->assertContains('Lutka sa naslovne strane', array_column($json['tracks'], 'name'));
        $this->assertSame(['artists' => [], 'tracks' => [], 'albums' => []], $this->getJson(lroute('archive.suggest').'?q=a')->json());
    }

    public function test_only_songs_that_can_be_requested_get_a_request_link(): void
    {
        $lutka = Track::where('title', 'Lutka sa naslovne strane')->first();
        $selma = Track::where('title', 'Selma')->first();
        $this->get(lroute('archive'))->assertOk()
            ->assertSee('data-request-track="'.$lutka->id.'"', false)
            ->assertDontSee('data-request-track="'.$selma->id.'"', false);
        $this->get(lroute('requests', ['track' => $lutka->id]))->assertOk()->assertSee('Lutka sa naslovne strane');
    }

    public function test_search_key_follows_name_and_alias_changes(): void
    {
        $this->balasevic->update(['aliases' => 'Panonski mornar']);
        $this->assertSame(['Đorđe Balašević'], app(ArchiveSearch::class)->artists('panonski')->pluck('name')->all());
        $this->assertStringContainsString(' djordje balasevic ', (string) $this->balasevic->fresh()->search_key);
    }
}
