<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Artist;
use App\Models\Track;
use App\Services\SiteSearch;
use Tests\TestCase;

/** 2.9.0: instant site search (header window) and the search page. */
class SiteSearchTest extends TestCase
{
    private function music(): Track
    {
        $a = Artist::create(['name' => 'Riblja Čorba', 'slug' => 'riblja-corba', 'kind' => 'band']);

        return Track::create(['artist_id' => $a->id, 'title' => 'Lutka sa naslovne strane', 'slug' => 'lutka-sa-naslovne-strane', 'match_key' => 'riblja corba|lutka sa naslovne strane', 'broadcast_rights' => 'cleared']);
    }

    public function test_instant_finds_music_without_diacritics_and_in_any_order(): void
    {
        $t = $this->music();
        $d = $this->getJson(route('sr.search.instant', ['q' => 'lutka corba']))->assertOk()->json();
        $tracks = collect($d['groups'])->firstWhere('key', 'tracks');
        $this->assertNotNull($tracks);
        $this->assertSame('Lutka sa naslovne strane', $tracks['items'][0]['title']);
        $this->assertSame($t->panelUrl(), $tracks['items'][0]['panel']);
        $this->assertStringContainsString('/pretraga?q=', $d['all']);

        $artists = collect($this->getJson(route('sr.search.instant', ['q' => 'riblja corba']))->json('groups'))->firstWhere('key', 'artists');
        $this->assertSame('Riblja Čorba', $artists['items'][0]['title']);
    }

    public function test_cyrillic_query_is_understood(): void
    {
        $this->music();
        $this->assertSame('riblja čorba', SiteSearch::clean('рибља чорба'));
        $groups = collect($this->getJson(route('sr.search.instant', ['q' => 'рибља чорба']))->json('groups'));
        $this->assertNotNull($groups->firstWhere('key', 'artists'));
    }

    public function test_site_sections_and_articles_are_found(): void
    {
        $d = $this->getJson(route('sr.search.instant', ['q' => 'top lista']))->assertOk()->json();
        $this->assertSame('sections', $d['groups'][0]['key']);

        Article::create(['title' => ['sr' => 'Priča o Azri', 'en' => 'Azra story'], 'slug' => ['sr' => 'prica-o-azri', 'en' => 'azra-story'], 'excerpt' => ['sr' => 'Kratko'], 'body' => ['sr' => '<p>Tekst</p>'], 'status' => 'published', 'published_at' => now()->subDay()]);
        $groups = collect($this->getJson(route('sr.search.instant', ['q' => 'azri']))->json('groups'));
        $this->assertSame('Priča o Azri', $groups->firstWhere('key', 'articles')['items'][0]['title'] ?? null);
    }

    public function test_similar_results_when_not_all_words_match(): void
    {
        $this->music();
        $d = $this->getJson(route('sr.search.instant', ['q' => 'lutka xyzqw']))->json();
        $this->assertTrue($d['similar']);
        $this->assertGreaterThan(0, $d['total']);
    }

    public function test_short_query_and_empty_query(): void
    {
        $this->getJson(route('sr.search.instant', ['q' => 'a']))->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('sr.search.instant'))->assertOk()->assertJsonStructure(['popular']);
    }

    public function test_header_opens_the_window_and_page_still_works(): void
    {
        $this->music();
        $html = $this->get('/sr')->assertOk()->getContent();
        $this->assertStringContainsString('data-search-overlay', $html);
        $this->assertStringContainsString('data-search-open', $html);
        $this->get(route('sr.search', ['q' => 'corba']))->assertOk()->assertSee('Riblja Čorba')->assertSee('data-search-group="artists"', false);
    }
}
