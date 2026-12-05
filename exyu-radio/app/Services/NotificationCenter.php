<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

/**
 * Central Notification Center: every admin notification goes through a rule (enabled, priority,
 * delivery channels, recipients). Without a custom rule the defaults below apply and recipients are
 * the active users that hold the event's permission.
 */
class NotificationCenter
{
    public const PRIORITIES = ['low' => 'Nizak', 'normal' => 'Normalan', 'high' => 'Visok', 'critical' => 'Kritičan'];

    public const CHANNELS = ['database' => 'U administraciji', 'mail' => 'Email'];

    public const EVENTS = [
        'request_new' => ['label' => 'Nova muzička želja', 'perm' => 'requests.moderate', 'priority' => 'normal', 'channels' => ['database', 'mail']],
        'message_new' => ['label' => 'Nova poruka slušaoca', 'perm' => 'messages.moderate', 'priority' => 'normal', 'channels' => ['database', 'mail']],
        'content_report' => ['label' => 'Prijava sadržaja od slušaoca (komentar, poruka, želja)', 'perm' => 'messages.moderate', 'priority' => 'high', 'channels' => ['database', 'mail']],
        'comment_new' => ['label' => 'Novi komentar slušaoca (čeka odobrenje)', 'perm' => 'comments.moderate', 'priority' => 'normal', 'channels' => ['database']],
        'newsletter_done' => ['label' => 'Newsletter kampanja poslata ili prekinuta', 'perm' => 'newsletter.send', 'priority' => 'normal', 'channels' => ['database']],
        'contact_new' => ['label' => 'Nova kontakt poruka', 'perm' => 'contact.view', 'priority' => 'normal', 'channels' => ['database', 'mail']],
        'ai_flagged' => ['label' => 'AI: odbijen ili sumnjiv sadržaj (zahteva pregled)', 'perm' => 'ai.moderation', 'priority' => 'high', 'channels' => ['database']],
        'article_review' => ['label' => 'Članak spreman za proveru / odobravanje', 'perm' => 'articles.approve', 'priority' => 'normal', 'channels' => ['database']],
        'stream_down' => ['label' => 'Problem sa streaming serverom', 'perm' => 'stream.manage', 'priority' => 'critical', 'channels' => ['database', 'mail']],
        'system_error' => ['label' => 'Greška sistema', 'perm' => 'system.update', 'priority' => 'high', 'channels' => ['database']],
        'backup_failed' => ['label' => 'Neuspela backup operacija', 'perm' => 'backups.manage', 'priority' => 'critical', 'channels' => ['database', 'mail']],
        'ai_task_done' => ['label' => 'AI zadatak završen (novi nacrt)', 'perm' => 'ai.review', 'priority' => 'low', 'channels' => ['database']],
        'license_alert' => ['label' => 'Licenca: problem (istekla, opozvana, server nedostupan)', 'perm' => 'license.manage', 'priority' => 'critical', 'channels' => ['database', 'mail']],
        'monitor_alert' => ['label' => 'Monitoring: problem u radu sistema (i oporavak)', 'perm' => 'monitoring.view', 'priority' => 'critical', 'channels' => ['database', 'mail']],
        'seo_report' => ['label' => 'Nedeljni SEO izveštaj', 'perm' => 'seo.manage', 'priority' => 'low', 'channels' => ['database', 'mail']],
        'seo_broken_links' => ['label' => 'SEO: pronađeni novi neispravni linkovi', 'perm' => 'seo.manage', 'priority' => 'normal', 'channels' => ['database']],
        'ad_alert' => ['label' => 'Oglašavanje: kampanja pri kraju (budžet, limit prikaza, datum završetka)', 'perm' => 'ads.manage', 'priority' => 'normal', 'channels' => ['database', 'mail']],
        'encyclopedia_import_done' => ['label' => 'Uvoz enciklopedije (MusicBrainz) završen', 'perm' => 'encyclopedia.manage', 'priority' => 'normal', 'channels' => ['database']],
        'ai_alert' => ['label' => 'AI: greška ili potrošen budžet', 'perm' => 'ai.manage', 'priority' => 'high', 'channels' => ['database']],
    ];

    public static function rule(string $event): array
    {
        $def = self::EVENTS[$event] ?? ['label' => $event, 'perm' => 'dashboard.view', 'priority' => 'normal', 'channels' => ['database']];
        $row = self::rows()[$event] ?? null;

        return [
            'event' => $event, 'label' => $def['label'], 'perm' => $def['perm'],
            'enabled' => $row ? (bool) $row->is_enabled : true,
            'priority' => $row->priority ?? $def['priority'],
            'channels' => $row && $row->channels !== null ? json_decode($row->channels, true) : $def['channels'],
            'role_ids' => $row && $row->role_ids ? json_decode($row->role_ids, true) : [],
            'user_ids' => $row && $row->user_ids ? json_decode($row->user_ids, true) : [],
            'custom' => (bool) $row,
        ];
    }

    private static function rows(): array
    {
        return Cache::remember('exyu.notification_rules', 300, function () {
            if (! Schema::hasTable('notification_rules')) {
                return [];
            }

            return DB::table('notification_rules')->get()->keyBy('event')->all();
        });
    }

    public static function forgetRules(): void
    {
        Cache::forget('exyu.notification_rules');
    }

    /** Who receives the event: chosen roles (or everyone with the event permission) plus chosen users. */
    public static function recipients(string $event, ?string $permission = null): Collection
    {
        $rule = self::rule($event);
        $users = User::where('is_active', true)->with('roles.permissions')->get();
        $base = $rule['role_ids']
            ? $users->filter(fn ($u) => $u->roles->pluck('id')->intersect($rule['role_ids'])->isNotEmpty())
            : $users->filter(fn ($u) => $u->hasPermission($permission ?? $rule['perm']));
        $extra = $rule['user_ids'] ? $users->whereIn('id', $rule['user_ids']) : collect();

        return $base->merge($extra)->unique('id')->values();
    }

    /** Delivery channels for the event (mail only when a real mailer is configured). */
    public static function channels(string $event, bool $mailAllowed = true): array
    {
        $rule = self::rule($event);
        $ch = in_array('database', $rule['channels'], true) ? ['database'] : [];
        if ($mailAllowed && in_array('mail', $rule['channels'], true) && config('mail.default') !== 'log' && config('mail.default') !== 'array') {
            $ch[] = 'mail';
        }

        return $ch;
    }

    public static function enabled(string $event): bool
    {
        return self::rule($event)['enabled'];
    }

    /**
     * Send a generic alert. $throttleKey prevents repeating the same alert (e.g. stream down) within $throttleMinutes.
     */
    public static function send(string $event, string $title, string $text, ?string $url = null, ?string $throttleKey = null, int $throttleMinutes = 30, ?string $permission = null): void
    {
        try {
            if (! self::enabled($event)) {
                return;
            }
            if ($throttleKey && ! Cache::add('exyu.notify.'.$event.'.'.md5($throttleKey), 1, now()->addMinutes($throttleMinutes))) {
                return;
            }
            $users = self::recipients($event, $permission);
            if ($users->isNotEmpty()) {
                Notification::send($users, new SystemAlert($event, $title, $text, $url ?? route('admin.notifications.index'), self::rule($event)['priority']));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function roleOptions(): array
    {
        return Role::orderBy('label')->pluck('label', 'id')->all();
    }
}
