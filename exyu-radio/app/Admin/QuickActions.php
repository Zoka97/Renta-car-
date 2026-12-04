<?php

namespace App\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** The most frequent Control Center tasks. Each action is a real route; POST actions submit a form (with confirmation where needed). */
class QuickActions
{
    public static function all(): array
    {
        return [
            ['key' => 'new_article', 'label' => 'Novi članak', 'hint' => 'Magazin', 'route' => 'admin.articles.create', 'perm' => ['articles.manage', 'articles.manage_own'], 'module' => 'magazine', 'icon' => 'M12 5v14M5 12h14'],
            ['key' => 'moderation', 'label' => 'Moderacija na čekanju', 'hint' => 'Poruke i želje', 'route' => 'admin.moderation.queue', 'perm' => ['messages.moderate', 'requests.moderate'], 'icon' => 'M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z'],
            ['key' => 'new_track', 'label' => 'Nova pesma', 'hint' => 'Muzička biblioteka', 'route' => 'admin.tracks.create', 'perm' => 'music.manage', 'icon' => 'M9 18V5l11-2v13'],
            ['key' => 'import_tracks', 'label' => 'Uvoz pesama (CSV)', 'hint' => 'Muzička biblioteka', 'route' => 'admin.tracks.index', 'params' => ['import' => 1], 'perm' => 'music.manage', 'icon' => 'M12 3v12M7 10l5 5 5-5M4 21h16'],
            ['key' => 'new_page', 'label' => 'Nova stranica', 'hint' => 'Page builder', 'route' => 'admin.pages.create', 'perm' => 'pages.manage', 'icon' => 'M6 2h9l5 5v15H6zM14 2v6h6'],
            ['key' => 'upload_media', 'label' => 'Otpremi medije', 'hint' => 'Media Library', 'route' => 'admin.media.index', 'perm' => 'media.upload', 'icon' => 'M3 5h18v14H3zM3 15l5-5 4 4 3-3 6 6'],
            ['key' => 'new_campaign', 'label' => 'Nova reklamna kampanja', 'hint' => 'Oglašavanje', 'route' => 'admin.advertisements.create', 'perm' => 'ads.manage', 'module' => 'advertising', 'icon' => 'M3 11l15-6v14L3 13zM7 13v5'],
            ['key' => 'check_stream', 'label' => 'Proveri stream sada', 'hint' => 'Streaming', 'route' => 'admin.stream.test', 'method' => 'POST', 'perm' => 'stream.manage', 'icon' => 'M2 12h3l3-8 4 16 4-12 2 4h4'],
            ['key' => 'backup_now', 'label' => 'Backup baze sada', 'hint' => 'Backup', 'route' => 'admin.backups.store', 'method' => 'POST', 'fields' => ['type' => 'database', 'notes' => 'Quick Action'], 'perm' => 'backups.manage', 'icon' => 'M4 4h16v6H4zM4 14h16v6H4z', 'confirm' => 'Napraviti backup baze sada?'],
            ['key' => 'clear_cache', 'label' => 'Obriši keš', 'hint' => 'Sistem', 'route' => 'admin.system.cache', 'method' => 'POST', 'perm' => 'system.update', 'icon' => 'M21 12a9 9 0 1 1-3-6.7L21 8M21 3v5h-5', 'confirm' => 'Obrisati keš aplikacije?'],
            ['key' => 'ai_drafts', 'label' => 'AI nacrti za odobravanje', 'hint' => 'AI Content Creator', 'route' => 'admin.ai.drafts.index', 'perm' => 'ai.review', 'module' => 'ai', 'icon' => 'M4 20h4L19 9l-4-4L4 16z'],
            ['key' => 'new_user', 'label' => 'Novi korisnik', 'hint' => 'Korisnici', 'route' => 'admin.users.create', 'perm' => 'users.manage', 'icon' => 'M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
        ];
    }

    public static function for(User $user): array
    {
        $nav = Navigation::for($user);

        return array_values(array_filter(array_map(function ($a) use ($nav) {
            if (! Route::has($a['route']) || ! $nav->can($a['perm'] ?? null) || (! empty($a['module']) && ! module_enabled($a['module']))) {
                return null;
            }

            foreach (['label', 'hint', 'confirm'] as $k) {
                if (isset($a[$k])) {
                    $a[$k] = __($a[$k]);
                }
            }

            return $a + ['method' => 'GET', 'url' => route($a['route'], $a['params'] ?? []), 'fields' => []];
        }, self::all())));
    }
}
