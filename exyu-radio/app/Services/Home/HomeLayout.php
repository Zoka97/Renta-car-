<?php

namespace App\Services\Home;

use App\Models\HomeSection;

/**
 * 2.8.0 homepage layout: hero with the cassette deck, „Emitovanje“, „Danas“ (song of the day + on this day),
 * one „Muzičke želje i pozdravi“ section, „Liste“, generations, magazine, music facts.
 * Sections that the new ones replace are only switched off (never deleted) and can be switched on again
 * in Admin → Početna strana. Idempotent: new sections are added only once.
 */
class HomeLayout
{
    public const REPLACED = ['player', 'request_cta', 'requests', 'live_feed', 'popular', 'chart'];

    public const NEW = [
        'today' => [['sr' => 'Danas na ExYu Radiju', 'en' => 'Today on ExYu Radio'], null, ['song_of_day' => true, 'on_this_day' => true, 'count' => 2]],
        'community' => [['sr' => 'Muzičke želje i pozdravi', 'en' => 'Song requests and greetings'], ['sr' => 'Uživo od slušalaca', 'en' => 'Live from listeners'], ['count' => 3]],
        'lists' => [['sr' => 'Liste', 'en' => 'Charts'], null, ['count' => 8, 'days' => 30, 'show_voted' => true, 'show_played' => true, 'show_artists' => true]],
    ];

    public const ORDER = ['hero', 'ad:hero', 'now_playing', 'today', 'community', 'lists', 'generations', 'latest_articles', 'facts'];

    public static function apply(): void
    {
        if (HomeSection::whereIn('type', array_keys(self::NEW))->exists()) {
            return; // already on the 2.8 layout – the admin's later choices stay untouched
        }
        foreach (self::NEW as $type => [$title, $subtitle, $settings]) {
            HomeSection::create(['type' => $type, 'title' => $title, 'subtitle' => $subtitle, 'settings' => $settings, 'is_active' => true, 'sort_order' => 999]);
        }
        HomeSection::whereIn('type', self::REPLACED)->update(['is_active' => false]);
        foreach (HomeSection::where('type', 'hero')->get() as $hero) {
            $hero->update(['settings' => array_merge((array) $hero->settings, ['show_deck' => true])]);
        }
        foreach (HomeSection::where('type', 'latest_articles')->get() as $mag) {
            if ((int) $mag->setting('count', 6) === 6) {
                $mag->update(['settings' => array_merge((array) $mag->settings, ['count' => 5])]);
            }
        }

        $all = HomeSection::orderBy('sort_order')->orderBy('id')->get();
        $order = [];
        foreach (self::ORDER as $key) {
            [$type, $placement] = array_pad(explode(':', $key), 2, null);
            $match = $all->first(fn ($s) => $s->type === $type && ! in_array($s->id, $order, true)
                && ($placement === null || $s->setting('placement') === $placement));
            if ($match) {
                $order[] = $match->id;
            }
        }
        foreach ($all as $s) {
            if (! in_array($s->id, $order, true)) {
                $order[] = $s->id;
            }
        }
        foreach ($order as $i => $id) {
            HomeSection::whereKey($id)->update(['sort_order' => $i]);
        }
    }

    public static function revert(): void
    {
        HomeSection::whereIn('type', array_keys(self::NEW))->delete();
        HomeSection::whereIn('type', self::REPLACED)->update(['is_active' => true]);
    }
}
