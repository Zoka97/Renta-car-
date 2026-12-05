<?php

namespace App\Services\Legal;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Support\Facades\Schema;

/**
 * 2.7.7: the six legal pages (privacy policy, terms of use, community rules, data processing, cookies, imprint).
 * They are ordinary CMS pages with a "Pravni dokument" block whose text is generated from LegalProfile,
 * so it changes automatically with the operator type (individual / entrepreneur / company) and with the modules in use.
 * They go to the footer only – never to the main menu.
 */
class LegalPages
{
    public const DOCS = [
        'privacy' => ['title' => ['sr' => 'Politika privatnosti', 'en' => 'Privacy policy'], 'slug' => ['sr' => 'politika-privatnosti', 'en' => 'privacy-policy']],
        'terms' => ['title' => ['sr' => 'Uslovi korišćenja', 'en' => 'Terms of use'], 'slug' => ['sr' => 'uslovi-koriscenja', 'en' => 'terms-of-use']],
        'rules' => ['title' => ['sr' => 'Pravila korišćenja', 'en' => 'Community rules'], 'slug' => ['sr' => 'pravila-koriscenja', 'en' => 'community-rules']],
        'data' => ['title' => ['sr' => 'Obrada podataka', 'en' => 'Data processing'], 'slug' => ['sr' => 'obrada-podataka', 'en' => 'data-processing']],
        'cookies' => ['title' => ['sr' => 'Kolačići', 'en' => 'Cookies'], 'slug' => ['sr' => 'kolacici', 'en' => 'cookies']],
        'imprint' => ['title' => ['sr' => 'Impresum', 'en' => 'Imprint'], 'slug' => ['sr' => 'impresum', 'en' => 'imprint']],
    ];

    /** Markers of the short starter texts from the installation (those may be replaced; edited pages never are). */
    private const STARTER = ['polazni tekst', 'starter text', 'Sajt koristi neophodne kolačiće (sesija, CSRF zaštita, izbor jezika, pristanak).'];

    private static array $urls = [];

    public static function block(string $doc): array
    {
        return ['id' => bin2hex(random_bytes(6)), 'type' => 'legal_document', 'data' => ['document' => $doc]];
    }

    /** Idempotent: creates missing pages, replaces untouched starter texts, adds the pages to the footer menu. */
    public function install(): array
    {
        $done = ['created' => [], 'replaced' => [], 'kept' => []];
        foreach (self::DOCS as $key => $def) {
            $page = Page::withTrashed()->where('system_key', $key)->first()
                ?? Page::withTrashed()->where('slug->sr', $def['slug']['sr'])->first();
            if (! $page) {
                $page = Page::create(['title' => $def['title'], 'slug' => $def['slug'], 'status' => 'published', 'published_at' => now(), 'is_system' => true,
                    'system_key' => $key, 'show_in_sitemap' => true, 'translation_status' => ['sr' => 'published', 'en' => 'published'],
                    'blocks' => ['sr' => [self::block($key)], 'en' => [self::block($key)]]]);
                $done['created'][] = $key;
            } else {
                $page->system_key = $key;
                if (! $this->hasBlock($page) && $this->isStarter($page)) {
                    $page->createRevision('Pre zamene pravnim dokumentom (2.7.7)');
                    $page->blocks = ['sr' => [self::block($key)], 'en' => [self::block($key)]];
                    $page->title = $def['title'];
                    $done['replaced'][] = $key;
                } elseif (! $this->hasBlock($page)) {
                    $done['kept'][] = $key;
                }
                $page->save();
            }
        }
        $this->ensureFooterMenu();
        self::$urls = [];

        return $done;
    }

    public function hasBlock(Page $page): bool
    {
        foreach ((array) $page->getAttribute('blocks') as $blocks) {
            foreach ((array) $blocks as $b) {
                if (($b['type'] ?? null) === 'legal_document') {
                    return true;
                }
            }
        }

        return false;
    }

    private function isStarter(Page $page): bool
    {
        $text = '';
        $blocks = (array) $page->getAttribute('blocks');
        array_walk_recursive($blocks, function ($v) use (&$text) {
            $text .= ' '.(is_string($v) ? strip_tags($v) : '');
        });
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        foreach (self::STARTER as $m) {
            if (mb_stripos($text, $m) !== false) {
                return true;
            }
        }

        return false;
    }

    /** The legal pages go into the footer "Informacije" menu (never the main menu). Items the admin removed are not forced back. */
    private function ensureFooterMenu(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }
        $menu = Menu::firstOrCreate(['location' => 'footer_legal'], ['name' => 'Footer – pravne informacije']);
        if (setting('legal.menu_installed')) {
            return;
        }
        $pageIds = MenuItem::where('menu_id', $menu->id)->where('type', 'page')->pluck('target')->map(fn ($v) => (string) $v)->all();
        $order = 0;
        foreach (array_keys(self::DOCS) as $key) {
            $page = Page::where('system_key', $key)->first();
            if (! $page) {
                continue;
            }
            if (! in_array((string) $page->id, $pageIds, true)) {
                MenuItem::create(['menu_id' => $menu->id, 'label' => self::DOCS[$key]['title'], 'type' => 'page', 'target' => (string) $page->id, 'sort_order' => $order, 'is_active' => true]);
            } else {
                MenuItem::where('menu_id', $menu->id)->where('type', 'page')->where('target', (string) $page->id)->update(['sort_order' => $order]);
            }
            $order++;
        }
        MenuItem::where('menu_id', $menu->id)->where(fn ($q) => $q->where('type', '!=', 'page')->orWhereNotIn('target', Page::whereNotNull('system_key')->pluck('id')->map(fn ($v) => (string) $v)))
            ->orderBy('sort_order')->get()->each(function ($i) use (&$order) {
                $i->update(['sort_order' => $order++]);
            });
        app(\App\Support\Settings::class)->set('legal.menu_installed', true, 'legal');
        if (function_exists('flush_menu_cache')) {
            flush_menu_cache();
        }
    }

    /** Public URL of a legal page, or null when it does not exist / is not published. */
    public static function url(string $key, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $k = $key.'|'.$locale;
        if (! array_key_exists($k, self::$urls)) {
            try {
                $page = Page::where('system_key', $key)->where('status', 'published')->first();
                self::$urls[$k] = $page ? $page->url($locale) : null;
            } catch (\Throwable) {
                self::$urls[$k] = null;
            }
        }

        return self::$urls[$k];
    }

    /** Pages that exist but do not use the generated text (edited by the admin before 2.7.7). */
    public function customized(): array
    {
        return Page::whereNotNull('system_key')->get()->reject(fn ($p) => $this->hasBlock($p))->mapWithKeys(fn ($p) => [$p->system_key => $p])->all();
    }
}
