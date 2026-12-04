<?php

use App\Models\Role;
use App\Models\User;
use App\Services\BackupService;
use App\Services\ChartService;
use App\Support\Installer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

/*
| EXYU RADIO console commands.
| cPanel cron (every minute):  * * * * * cd /home/USER/exyu && php artisan schedule:run >> /dev/null 2>&1
*/

Artisan::command('exyu:create-admin {email?} {--name=} {--password=} {--role=super_admin}', function () {
    $email = $this->argument('email') ?: $this->ask('Email');
    $name = $this->option('name') ?: $this->ask('Ime i prezime', 'Administrator');
    $password = $this->option('password') ?: $this->secret('Lozinka (min. 12 znakova, velika/mala slova, broj)');
    $v = Validator::make(compact('email', 'name', 'password'), [
        'email' => 'required|email|unique:users,email', 'name' => 'required|max:100',
        'password' => ['required', \Illuminate\Validation\Rules\Password::min(12)->mixedCase()->numbers()],
    ]);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $e) {
            $this->error($e);
        }

        return 1;
    }
    $role = Role::where('name', $this->option('role'))->first();
    if (! $role) {
        $this->error('Nepostojeća uloga: '.$this->option('role').'. Pokrenite: php artisan exyu:sync-permissions');

        return 1;
    }
    $user = User::create(['name' => $name, 'email' => mb_strtolower($email), 'password' => $password, 'is_active' => true]);
    $user->forceFill(['password_changed_at' => now(), 'email_verified_at' => now()])->save();
    $user->roles()->sync([$role->id]);
    if ($role->name === 'super_admin' && ! User::where('is_owner', true)->exists()) {
        $user->forceFill(['is_owner' => true])->save();
        $this->line('Nalog je postavljen kao vlasnik sistema (nije postojao vlasnik).');
    }
    $this->info("Nalog {$user->email} je kreiran ({$role->label}). Prijava: ".url('/admin/login'));
    if ($role->requires_2fa) {
        $this->line('Napomena: pri prvoj prijavi biće zatraženo podešavanje dvofaktorske autentifikacije.');
    }

    return 0;
})->purpose('Kreira administratorski nalog');

Artisan::command('exyu:reset-2fa {email}', function () {
    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (! $user) {
        $this->error('Korisnik ne postoji.');

        return 1;
    }
    $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    \App\Support\SecurityLogger::log('2fa_reset', 'warning', $user->id, $user->email, ['via' => 'cli']);
    $this->info("2FA je isključena za {$user->email}. Pri sledećoj prijavi biće zatraženo novo podešavanje.");

    return 0;
})->purpose('Isključuje 2FA za nalog (oporavak kada je telefon izgubljen)');

Artisan::command('exyu:reset-password {email}', function () {
    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (! $user) {
        $this->error('Korisnik ne postoji.');

        return 1;
    }
    $password = $this->secret('Nova lozinka (min. 12 znakova, velika/mala slova, broj)');
    $v = Validator::make(['password' => $password], ['password' => ['required', \Illuminate\Validation\Rules\Password::min(12)->mixedCase()->numbers()]]);
    if ($v->fails()) {
        $this->error($v->errors()->first());

        return 1;
    }
    $user->forceFill(['password' => $password, 'password_changed_at' => now(), 'is_active' => true])->save();
    DB::table('sessions')->where('user_id', $user->id)->delete();
    $this->info("Lozinka za {$user->email} je promenjena, nalog je aktivan.");

    return 0;
})->purpose('Postavlja novu lozinku za nalog');

Artisan::command('exyu:sync-permissions', function () {
    $this->call('db:seed', ['--class' => \Database\Seeders\RolesAndPermissionsSeeder::class, '--force' => true]);
    $this->info('Uloge i dozvole su sinhronizovane sa config/exyu.php.');
})->purpose('Sinhronizuje uloge i dozvole iz konfiguracije');

Artisan::command('exyu:backup {--type=} {--offsite}', function (BackupService $backups) {
    $type = $this->option('type') ?: setting('backup.type', 'full');
    $b = $backups->create($type, null, 'Automatski backup');
    $this->info("Backup kreiran: {$b->filename} (".number_format($b->size / 1048576, 2).' MB)');
    if ($this->option('offsite') || setting('backup.offsite_driver', 'none') !== 'none') {
        $this->line($backups->sendOffsite($b) ? 'Kopija poslata van hostinga.' : 'Slanje van hostinga NIJE uspelo – pogledajte bezbednosni log.');
    }
    $backups->applyRetention();
})->purpose('Pravi backup baze (i medija)');

Artisan::command('exyu:chart-snapshots', function (ChartService $chart) {
    $chart->snapshotFinishedPeriods();
    $this->info('Rezultati završenih nedelja/meseci su arhivirani.');
})->purpose('Arhivira rezultate top liste za završene periode');

Artisan::command('exyu:privacy-purge', function () {
    $days = max(7, (int) setting('privacy.retention_days', 180));
    $cut = now()->subDays($days);
    $n = 0;
    foreach (['contact_messages', 'listener_messages', 'music_requests', 'subscribers', 'ad_events', 'comments'] as $t) {
        $n += DB::table($t)->whereNotNull('ip_hash')->where('created_at', '<', $cut)->update(['ip_hash' => null]);
    }
    $n += DB::table('votes')->where('created_at', '<', $cut)->delete();
    $n += DB::table('security_logs')->where('created_at', '<', now()->subDays(max($days, 90)))->delete();
    $n += DB::table('page_views')->where('viewed_on', '<', now()->subDays(max($days, 400))->toDateString())->delete();
    $n += DB::table('not_found_logs')->where('updated_at', '<', $cut)->delete();
    // Listener accounts that never confirmed their email address are removed after 30 days.
    $n += \App\Models\Listener::whereNull('email_verified_at')->where('created_at', '<', now()->subDays(30))->delete();
    DB::table('blocked_ips')->whereNotNull('expires_at')->where('expires_at', '<', now())->delete();
    $this->info("Uklonjeno/anonimizovano zapisa: $n (starije od $days dana).");
})->purpose('Briše/anonimizuje stare lične podatke (GDPR / ZZPL)');

Artisan::command('exyu:publish-scheduled', function () {
    // Content goes live by itself (published_at <= now); this only flushes caches so menus/sitemaps refresh.
    flush_menu_cache();
    \Illuminate\Support\Facades\Cache::forget('exyu.sitemap');
    $this->info('Keš osvežen.');
})->purpose('Osvežava keš za zakazane objave');

if (Installer::isInstalled()) {
    try {
        $freq = setting('backup.schedule', 'daily');
        if ($freq === 'daily') {
            Schedule::command('exyu:backup')->dailyAt('03:30')->withoutOverlapping();
        } elseif ($freq === 'weekly') {
            Schedule::command('exyu:backup')->weeklyOn(1, '03:30')->withoutOverlapping();
        }
    } catch (\Throwable) {
        // database not reachable yet
    }
    Schedule::command('exyu:chart-snapshots')->hourly();
    Schedule::command('exyu:privacy-purge')->dailyAt('04:15');
    Schedule::command('exyu:publish-scheduled')->everyFiveMinutes();
    Schedule::command('exyu:song-of-day')->dailyAt('00:05');
    Schedule::command('exyu:listeners')->everyMinute()->withoutOverlapping(5);
    Schedule::command('exyu:generate-schedule --auto')->dailyAt('22:40')->withoutOverlapping();
    Schedule::command('auth:clear-resets')->daily();
    Schedule::command('auth:clear-resets listeners')->daily();
    Schedule::command('exyu:newsletter')->everyMinute()->withoutOverlapping(10);
    Schedule::command('exyu:seo-audit')->dailyAt('03:20')->withoutOverlapping(60);
    Schedule::command('exyu:seo-links')->dailyAt('03:45')->withoutOverlapping(60);
    Schedule::command('exyu:gsc-sync')->dailyAt('05:15')->withoutOverlapping(30);
    Schedule::command('exyu:seo-weekly')->weeklyOn(1, '07:10')->withoutOverlapping(60);
    // --scheduled: results are stored and alerts sent (notification center); a failing check is not a failed cron job.
    Schedule::command('exyu:monitor --scheduled')->everyFiveMinutes()->withoutOverlapping(10);
    Schedule::call(fn () => app(\App\Services\AdService::class)->alerts())->name('exyu-ad-alerts')->hourly()->withoutOverlapping();
    Schedule::command('exyu:license-check')->dailyAt('04:47')->withoutOverlapping(10);
    // Heartbeat so Admin → System can show whether the cron job runs.
    Schedule::call(fn () => cache()->forever('exyu:schedule_last_run', now()->toIso8601String()))->everyMinute()->name('exyu-heartbeat');
}

// ---------------- AI agents & Music Request Scheduler ----------------
Schedule::call(function () {
    try {
        app(\App\Services\Requests\RequestScheduler::class)->tick();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-request-scheduler')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => app(\App\Services\Requests\RequestScheduler::class)->checkHealth())->name('exyu-request-driver-health')->everyFifteenMinutes();

Schedule::call(function () {
    try {
        app(\App\Services\Ai\HistorianAgent::class)->runScheduled();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-ai-historian')->hourly()->withoutOverlapping();

Schedule::call(function () {
    try {
        $j = app(\App\Services\Ai\JournalistAgent::class);
        $j->autoPublishTick();
        $j->runScheduled();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-ai-journalist')->everyFiveMinutes()->withoutOverlapping(30);

// 2.7.0: "Ex-Yu Muzičke Zanimljivosti" – slots every 5 minutes (a cache lock inside prevents double runs).
Schedule::call(function () {
    try {
        $t = app(\App\Services\Ai\TriviaAgent::class);
        $t->autoPublishTick();
        $t->runScheduled();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-ai-trivia')->everyFiveMinutes()->withoutOverlapping(30);

// 2.7.0: encyclopedia editor – checked hourly, works once a night at the configured hour.
Schedule::call(function () {
    try {
        app(\App\Services\Ai\EncyclopediaCurator::class)->runScheduled();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-ai-encyclopedia')->hourly()->withoutOverlapping(120);

Schedule::call(function () {
    try {
        app(\App\Services\Ai\ArticleRetention::class)->run();
    } catch (\Throwable $e) {
        report($e);
    }
})->name('exyu-ai-retention')->dailyAt('04:35')->withoutOverlapping(60);

// 2.6.0: removal of old AI articles (rules: AI → Pregled AI agenata → Fotografije i čišćenje). --dry-run only lists them.
Artisan::command('exyu:ai-retention {--dry-run}', function () {
    $r = app(\App\Services\Ai\ArticleRetention::class);
    $cfg = \App\Services\Ai\ArticleRetention::config();
    if (! $cfg['enabled'] && ! $this->option('dry-run')) {
        $this->warn('Automatsko brisanje AI članaka je isključeno. Pregled bez izmena: --dry-run');

        return;
    }
    $out = $r->run((bool) $this->option('dry-run'));
    $this->info(($this->option('dry-run') ? 'Za uklanjanje' : 'Uklonjeno').' ('.$out['mode'].', starije od '.$cfg['days'].' dana): '.$out['articles'].' članaka'
        .($this->option('dry-run') ? ' ['.implode(', ', $out['ids']).']' : ', '.$out['photos'].' fotografija, '.round($out['bytes'] / 1048576, 2).' MB'));
});

Artisan::command('exyu:ai-journalist {task=scheduled} {--category=}', function (string $task) {
    $j = app(\App\Services\Ai\JournalistAgent::class);
    if ($task === 'write') {
        $run = $j->write($this->option('category') ?: $j->nextCategory());
        $this->info($run->status.': '.($run->summary ?? $run->error));
    } elseif ($task === 'publish') {
        $this->info('Automatski objavljeno: '.$j->autoPublishTick());
    } else {
        $this->info((string) ($j->runScheduled() ?? 'Nijedan termin nije na redu.'));
    }
})->purpose('Run the AI journalist (scheduled|write|publish)');

Artisan::command('exyu:ai-trivia {task=scheduled} {--topic=}', function (string $task) {
    $t = app(\App\Services\Ai\TriviaAgent::class);
    if ($task === 'write') {
        $run = $t->write($this->option('topic') ?: $t->nextTopic());
        $this->info($run->status.': '.($run->summary ?? $run->error));
    } elseif ($task === 'publish') {
        $this->info('Automatski objavljeno: '.$t->autoPublishTick());
    } elseif ($task === 'hints') {
        $this->line(json_encode($t->hints(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    } else {
        $this->info((string) ($t->runScheduled() ?? 'Nijedan termin nije na redu.'));
    }
})->purpose('Ex-Yu Muzičke Zanimljivosti (scheduled|write|publish|hints)');

Artisan::command('exyu:encyclopedia {task=report} {--type=artist} {--id=} {--country=} {--decade=}', function (string $task) {
    $c = app(\App\Services\Ai\EncyclopediaCurator::class);
    switch ($task) {
        case 'scores':
            $this->info('Ocenjeno odrednica: '.$c->refreshScores());
            break;
        case 'duplicates':
            $this->info('Novih predloga „mogući duplikat“: '.$c->findDuplicates());
            break;
        case 'research':
            $class = ['artist' => \App\Models\Artist::class, 'album' => \App\Models\Album::class, 'label' => \App\Models\Label::class, 'festival' => \App\Models\Festival::class][$this->option('type')] ?? null;
            $m = $class ? $class::find($this->option('id')) : null;
            if (! $m) {
                $this->error('Odrednica nije pronađena (--type=artist|album|label|festival --id=N).');

                return 1;
            }
            $run = $c->research($m);
            $this->info($run->status.': '.($run->summary ?? $run->error));
            break;
        case 'discover':
            $run = $c->discover($this->option('type'), $this->option('country') ?: null, $this->option('decade') ? (int) $this->option('decade') : null);
            $this->info($run->status.': '.($run->summary ?? $run->error));
            break;
        case 'nightly':
            $this->info((string) ($c->runScheduled(true) ?? 'Preskočeno.'));
            break;
        default:
            $c->refreshScores();
            $r = $c->report(true);
            $this->table(['Kategorija', 'Unosa', 'Kompletnost', 'Najslabija polja'], collect($r['categories'])->map(fn ($x) => [$x['label'], $x['total'], $x['pct'].'%', collect($x['weakest'])->map(fn ($p, $f) => "$f $p%")->implode(', ')])->all());
            $this->table(['Država', 'Izvođača', 'Prosečna kompletnost'], collect($r['countries'])->map(fn ($x, $k) => [$k, $x['n'], $x['pct'].'%'])->values()->all());
            $this->line('Slabe kategorije: '.(implode('; ', $c->thin($r)) ?: '—'));
    }

    return 0;
})->purpose('Muzička enciklopedija: report|scores|duplicates|research|discover|nightly');

// MusicBrainz import of the encyclopedia (2.7.1): open data, a source link on every entry, empty fields only.
Artisan::command('exyu:import-musicbrainz {--minutes=9} {--items=} {--force} {--seed} {--artist=}', function () {
    $imp = app(\App\Services\Encyclopedia\MusicBrainzImporter::class);
    $cfg = \App\Services\Encyclopedia\MusicBrainzImporter::config();
    if ($this->option('seed')) {
        $this->info('Dodato u red: '.$imp->seed());

        return 0;
    }
    // 2.7.5: once after the update, the already imported archive is brought up to date (compilations, song order, facts)
    if ($n = $imp->upgradeIfNeeded()) {
        $this->info('Ažuriranje uvezene arhive: '.$n.' koraka u redu.');
    }
    $idle = ! $cfg['enabled'] && ! \App\Services\Encyclopedia\MusicBrainzImporter::job() && ! $this->option('force');
    if ($mbid = $this->option('artist')) {
        $imp->enqueue('artist', $mbid, null, 1);
    } elseif ($idle && \App\Models\EncyclopediaImportItem::where('status', 'pending')->where('priority', '<', 10)->whereIn('type', ['song_facts', 'album_facts'])->exists()) {
        // songs and albums a listener opened get their facts, also when the import is otherwise off
        $this->line('Zanimljivosti za otvorene pesme i albume: '.$imp->runOnDemand().' koraka.');

        return 0;
    } elseif ($idle) {
        $this->line('Uvoz iz MusicBrainz-a je isključen (Muzička enciklopedija → Uvoz). Za ručno pokretanje: --force');

        return 0;
    }
    $r = $imp->run(max(1, min(55, (int) $this->option('minutes'))) * 60, $this->option('items') ? (int) $this->option('items') : null);
    if (isset($r['skipped'])) {
        $this->line($r['skipped']);

        return 0;
    }
    $this->info("Koraka: {$r['items']}, novih izvođača: {$r['artists']}, albuma: {$r['albums']}, pesama: {$r['tracks']}, članova: {$r['members']}, izdavača: {$r['labels']}, dopunjenih polja: {$r['filled']}, grešaka: {$r['errors']}");

    return 0;
})->purpose('Uvoz enciklopedije iz MusicBrainz-a (otvoreni podaci, izvor uz svaki unos)');

if (Installer::isInstalled()) {
    // Every minute: continues a started job or the automatic import right away; exits at once when there is nothing to do.
    Schedule::command('exyu:import-musicbrainz --minutes=9')->name('exyu-import-musicbrainz')->everyMinute()->withoutOverlapping(15)->runInBackground();
}

Artisan::command('exyu:requests-tick', function () {
    $this->info(json_encode(app(\App\Services\Requests\RequestScheduler::class)->tick()));
})->purpose('Run the Music Request Scheduler once');

Artisan::command('exyu:ai-historian {task=scheduled}', function (string $task) {
    $agent = app(\App\Services\Ai\HistorianAgent::class);
    $run = match ($task) {
        'topics' => $agent->suggestTopics(),
        'facts' => $agent->writeFacts(),
        default => null,
    };
    $this->info($run ? $run->status.': '.($run->summary ?? $run->error) : (string) ($agent->runScheduled() ?? 'Nije na rasporedu.'));
})->purpose('Run the AI historian (topics|facts|scheduled)');

Artisan::command('exyu:ai-kill {agent?}', function (?string $agent = null) {
    $q = \App\Models\AiAgent::query();
    if ($agent) {
        $q->where('key', $agent);
    }
    $n = $q->update(['is_enabled' => false, 'killed_at' => now()]);
    $this->warn("Zaustavljeno agenata: $n");
})->purpose('Emergency stop for AI agents (kill switch)');

Artisan::command('exyu:themes-publish', function () {
    $m = app(\App\Services\Themes\ThemeManager::class);
    $slugs = $m->sync();
    foreach (\App\Models\Theme::whereIn('slug', $slugs)->get() as $t) {
        $m->publishAssets($t);
    }
    $this->info('Teme registrovane i javni fajlovi objavljeni: '.implode(', ', $slugs));
})->purpose('Registers themes from /themes and (re)publishes their assets to public/themes (run after every update).');

Artisan::command('exyu:song-of-day', function () {
    if (! module_enabled('retro_features') || ! setting('retro.song_of_day_auto', false)) {
        $this->line('Automatski izbor pesme dana je isključen.');

        return 0;
    }
    $song = app(\App\Services\Retro\SongOfDayPicker::class)->pick();
    $this->line($song ? 'Pesma dana: '.$song->track?->title : 'U biblioteci nema pesama sa potvrđenim pravom emitovanja.');

    return 0;
})->purpose('Automatski izbor pesme dana (ako je uključen i urednik nije izabrao)');

Artisan::command('exyu:listeners', function () {
    if (! module_enabled('listener_analytics')) {
        return 0;
    }
    $sampler = app(\App\Services\ListenerAnalytics\ListenerSampler::class);
    $snap = $sampler->sample();
    $this->line($snap ? 'Slušalaca: '.$snap->listeners : 'Stream nije podešen ili server ne vraća broj slušalaca – uzorak nije zabeležen.');
    if (now()->minute % 5 === 0) {
        $geo = $sampler->sampleGeo();
        if ($geo !== null) {
            $this->line('Geo uzorak: '.$geo.' konekcija.');
        }
    }
    if (now()->minute === 2) {
        $sampler->rollup();
        $sampler->purge();
    }

    return 0;
})->purpose('Uzorak broja slušalaca sa streaming servera (svakog minuta)');

Artisan::command('exyu:generate-schedule {--date= : Datum (Y-m-d), podrazumevano sutra} {--hours=24} {--replace} {--auto : Samo ako je automatsko generisanje uključeno i raspored ne postoji}', function () {
    if (! module_enabled('automation')) {
        $this->line('Modul Radio Automation je isključen.');

        return 0;
    }
    $gen = app(\App\Services\Automation\PlaylistGenerator::class);
    $from = $this->option('date') ? \Illuminate\Support\Carbon::parse($this->option('date'))->startOfDay() : now()->addDay()->startOfDay();
    $hours = (int) $this->option('hours');
    if ($this->option('auto')) {
        if (! setting('automation.auto_generate', false)) {
            $this->line('Automatsko generisanje je isključeno.');

            return 0;
        }
        if ($gen->overlapping($from, $from->copy()->addHours($hours))->isNotEmpty()) {
            $this->line('Raspored za taj period već postoji.');

            return 0;
        }
    }
    try {
        $p = $gen->generate($from, $hours, null, (bool) $this->option('replace'));
    } catch (\RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $r = $p->report;
    $this->info($p->name.': '.$r['tracks'].' pesama, praznih mesta: '.count($r['empty_slots']).', sati bez šablona: '.count($r['no_clock']).'.');
    if (count($r['empty_slots']) || count($r['no_clock'])) {
        \App\Services\NotificationCenter::send('system_error', 'Raspored emitovanja nije potpun', $p->name.': '.count($r['empty_slots']).' praznih mesta, '.count($r['no_clock']).' sati bez šablona.', route('admin.automation.playlists.show', $p), 'schedule:'.$p->id, 60);
    }

    return 0;
})->purpose('Generisanje rasporeda emitovanja iz satnih šablona (Radio Automation)');

Artisan::command('exyu:newsletter', function () {
    $n = app(\App\Services\Community\NewsletterSender::class)->tick();
    if ($n) {
        $this->info("Poslato emailova: $n");
    }
})->purpose('Šalje sledeću seriju newsletter kampanja (zakazuje se svakog minuta)');

// ---------------- Advanced SEO & AI SEO agent (phase 5) ----------------
Artisan::command('exyu:seo-audit', function () {
    if (! module_enabled('seo_advanced')) {
        return;
    }
    $this->info('SEO analiza: '.app(\App\Services\Seo\SeoAnalyzer::class)->auditAll().' stavki.');
})->purpose('SEO ocena svih objavljenih članaka i stranica (po jezicima)');

Artisan::command('exyu:seo-links {--limit=150}', function () {
    if (! module_enabled('seo_advanced')) {
        return;
    }
    $c = app(\App\Services\Seo\LinkChecker::class);
    $before = \App\Models\LinkCheck::where('result', 'broken')->pluck('id')->all();
    [$found, $new, $removed] = $c->collect();
    $s = $c->checkDue((int) $this->option('limit'));
    $this->info("Linkova: $found (novih $new, uklonjenih $removed), provereno {$s['checked']}, neispravnih {$s['broken']}.");
    $fresh = \App\Models\LinkCheck::where('result', 'broken')->where('is_ignored', false)->whereNotIn('id', $before ?: [0])->count();
    if ($fresh) {
        \App\Services\NotificationCenter::send('seo_broken_links', 'Novi neispravni linkovi', "Pronađeno novih neispravnih linkova u sadržaju: $fresh.", route('admin.seo.links', ['result' => 'broken']), 'seo-broken-links', 720);
    }
})->purpose('Prikuplja linkove iz sadržaja i proverava ih (neispravan tek posle dve uzastopne greške)');

Artisan::command('exyu:gsc-sync', function () {
    $gsc = app(\App\Services\Seo\SearchConsole::class);
    if (! module_enabled('seo_advanced') || ! $gsc->connected() || ! $gsc->property()) {
        $this->line('Search Console nije povezan.');

        return;
    }
    try {
        $this->info('Uvezeno dana: '.$gsc->sync(10));
    } catch (\Throwable $e) {
        $this->error($e->getMessage());
    }
})->purpose('Uvoz Google Search Console podataka (završeni dani)');

Artisan::command('exyu:seo-weekly', function () {
    if (! module_enabled('seo_advanced') || ! setting('seo.weekly_report', true)) {
        return;
    }
    $report = app(\App\Services\Seo\SeoReportBuilder::class)->build();
    $this->info('SEO izveštaj #'.$report->id);
    if (module_enabled('ai_seo') && module_enabled('ai')) {
        $this->info(app(\App\Services\Ai\SeoManagerAgent::class)->runWeekly($report));
        $report->refresh();
    }
    $d = $report->data;
    \App\Services\NotificationCenter::send('seo_report', 'Nedeljni SEO izveštaj',
        'Prosečna SEO ocena: '.($d['audits']['avg'] ?? '—').', neispravnih linkova: '.$d['links']['broken'].', mogućih duplikata: '.$d['duplicates']['articles']
        .($d['gsc'] ? ', klikova iz Google pretrage: '.$d['gsc']['current']['clicks'] : '').'.', route('admin.seo.reports.show', $report));
})->purpose('Nedeljni SEO izveštaj (+ AI rezime i predlozi ako je AI SEO agent uključen)');

// ---------------- Monitoring & staging (phase 6) ----------------
Artisan::command('exyu:monitor {--scheduled : exit code 0 even when a check fails (used by the scheduler)}', function () {
    if (! module_enabled('monitoring')) {
        return;
    }
    $fail = false;
    foreach (app(\App\Services\Monitoring\Monitor::class)->run() as $k => $r) {
        $this->line(str_pad($k, 12).str_pad(strtoupper($r['status']), 9).$r['message']);
        $fail = $fail || $r['status'] === 'fail';
    }

    // Manual / external monitoring: exit code 1 when a check fails. From the scheduler (2.6.1) always 0 – otherwise
    // every 5 minutes a "Scheduled command failed" error was logged, and those errors then made the "errors" check fail too.
    return $fail && ! $this->option('scheduled') ? 1 : 0;
})->purpose('Provera sistema: stream, cron, queue, disk, backup, baza, greške, SSL, email, migracije, CDN');

Artisan::command('exyu:staging-prepare {--force}', function () {
    if (! is_staging()) {
        $this->error('Ova komanda radi samo u testnom okruženju (EXYU_ENVIRONMENT=staging u .env). Na pravom sajtu bi obrisala podatke.');

        return 1;
    }
    if (! $this->option('force') && ! $this->confirm('Anonimizovati podatke slušalaca i obrisati tajne ključeve u OVOJ (testnoj) bazi?')) {
        return 1;
    }
    $db = \Illuminate\Support\Facades\DB::class;
    $fake = fn (string $prefix) => $db::raw($db::connection()->getDriverName() === 'sqlite' ? "'$prefix' || id || '@staging.invalid'" : "CONCAT('$prefix', id, '@staging.invalid')");
    $n = [];
    $n['listeners'] = $db::table('listeners')->update(['email' => $fake('listener'), 'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(40)), 'remember_token' => null]);
    $n['subscribers'] = $db::table('subscribers')->update(['email' => $fake('subscriber'), 'ip_hash' => null]);
    $n['contact'] = $db::table('contact_messages')->update(['email' => $fake('contact'), 'ip_hash' => null]);
    foreach (['music_requests', 'listener_messages'] as $t) {
        $db::table($t)->update(['ip_hash' => null, 'user_agent' => null]);
    }
    foreach (['comments', 'votes', 'quiz_attempts'] as $t) {
        if (\Illuminate\Support\Facades\Schema::hasColumn($t, 'ip_hash')) {
            $db::table($t)->update(['ip_hash' => null]);
        }
    }
    $db::table('listener_password_resets')->delete();
    $db::table('sessions')->delete();
    $settings = app(\App\Support\Settings::class);
    foreach (['ai.api_key', 'mail.password', 'backup.offsite_password', 'seo.gsc_refresh_token', 'seo.gsc_client_secret', 'security.captcha_secret'] as $k) {
        $settings->set($k, null, explode('.', $k)[0]);
    }
    foreach (['ai.enabled' => false, 'backup.offsite_driver' => 'none', 'cdn.enabled' => false, 'cdn.healthy' => false, 'seo.allow_indexing' => false] as $k => $v) {
        $settings->set($k, $v, explode('.', $k)[0]);
    }
    $db::table('ai_agents')->update(['is_enabled' => false]);
    \App\Models\StreamSetting::query()->update(['request_driver' => 'none', 'request_api_key' => null, 'icecast_admin_password' => null]);
    $db::table('personal_access_tokens')->delete();
    $db::table('password_reset_tokens')->delete();
    \App\Support\Audit::log('staging_prepared', null, 'Testna kopija pripremljena: '.json_encode($n));
    $this->info('Gotovo. Anonimizovano: '.json_encode($n).'. Obrisane tajne (AI ključ, SMTP i FTP lozinke, Google token, CAPTCHA, API tokeni), isključeni AI, backup van servera, CDN i slanje želja streamu.');
    $this->line('Administratorski nalozi su zadržani (prijava kao na pravom sajtu).');
})->purpose('Priprema testne kopije posle vraćanja backup-a: anonimizacija i brisanje tajnih ključeva (samo staging)');

// ---------------- Owner and licensing ----------------
Artisan::command('exyu:owner {email}', function () {
    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (! $user) {
        $this->error('Nalog sa tim emailom ne postoji. Kreirajte ga: php artisan exyu:create-admin '.$this->argument('email'));

        return 1;
    }
    $current = User::where('is_owner', true)->first();
    if ($current?->id === $user->id && $user->isSuperAdmin()) {
        $this->info('Ovaj nalog je već vlasnik.');

        return 0;
    }
    if (! $this->confirm('Postaviti '.$user->email.' za vlasnika sistema'.($current ? ' (umesto '.$current->email.')' : '').'?', true)) {
        return 1;
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
        User::where('is_owner', true)->update(['is_owner' => false]);
        $user->forceFill(['is_owner' => true, 'is_active' => true])->save();
        $user->roles()->syncWithoutDetaching([Role::where('name', 'super_admin')->value('id')]);
    });
    \App\Support\SecurityLogger::log('ownership_transferred', 'warning', $user->id, $user->email, ['by' => 'cli', 'from' => $current?->id]);
    $this->info('Vlasnik sistema: '.$user->email.' (Super Admin). Pri prijavi je obavezna dvofaktorska autentifikacija.');

    return 0;
})->purpose('Postavlja vlasnika sistema (Super Admin sa upravljanjem licencama) – zahteva pristup serveru');

Artisan::command('exyu:license-check', function () {
    [$ok, $msg] = app(\App\Services\Licensing\LicenseClient::class)->refresh();
    $this->line(($ok ? 'OK  ' : 'NE  ').$msg);

    return $ok ? 0 : 1;
})->purpose('Proverava licencu ove instalacije kod licencnog servera (cron, jednom dnevno)');

Artisan::command('exyu:license-issuer-export {file}', function () {
    $issuer = app(\App\Services\Licensing\Issuer::class);
    if (! $issuer->exists()) {
        $this->error('Licensing Manager nije pokrenut na ovoj instalaciji.');

        return 1;
    }
    file_put_contents($this->argument('file'), $issuer->export()."\n");
    @chmod($this->argument('file'), 0600);
    $this->info('Ključ izdavača je sačuvan u '.$this->argument('file').'. Čuvajte ga van servera – ko ima ovaj fajl može izdavati licence.');

    return 0;
})->purpose('Rezervna kopija ključa izdavača licenci');

Artisan::command('exyu:license-issuer-import {file} {--force}', function () {
    try {
        app(\App\Services\Licensing\Issuer::class)->import((string) @file_get_contents($this->argument('file')), (bool) $this->option('force'));
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Ključ izdavača je vraćen. Licensing Manager i postojeće licence rade na ovom serveru.');

    return 0;
})->purpose('Vraća ključ izdavača licenci (seljenje ili kvar servera)');

// Repairs titles saved before 2.5.1 with HTML entities or double-encoded UTF-8 (Icecast diacritics) and links them to the archive.
// Make a backup first. Safe to run more than once; use --dry-run to only count.
Artisan::command('exyu:repair-stream-titles {--dry-run}', function (App\Services\StreamService $stream) {
    $fixed = $linked = 0;
    App\Models\TrackHistory::query()->chunkById(1000, function ($rows) use ($stream, &$fixed, &$linked) {
        foreach ($rows as $h) {
            $clean = fn (?string $v) => $v === null ? null : App\Services\StreamService::cleanText($v);
            $data = ['raw_title' => $clean($h->raw_title), 'artist_name' => $clean($h->artist_name), 'track_title' => $clean($h->track_title)];
            if ($data === ['raw_title' => $h->raw_title, 'artist_name' => $h->artist_name, 'track_title' => $h->track_title]) {
                continue;
            }
            $fixed++;
            if (! $h->track_id) {
                [$a, $t] = $data['artist_name'] || $data['track_title'] ? [$data['artist_name'], $data['track_title']] : App\Services\StreamService::splitTitle($data['raw_title']);
                if ($track = $stream->matchTrack($a, $t)) {
                    $data['track_id'] = $track->id;
                    $linked++;
                }
            }
            if (! $this->option('dry-run')) {
                $h->forceFill($data)->saveQuietly();
            }
        }
    });
    $this->info(($this->option('dry-run') ? '[dry-run] ' : '')."Ispravljeno naslova: $fixed, povezano sa arhivom: $linked.");
})->purpose('Ispravlja naslove sa dijakritikom u istoriji emitovanja (HTML entiteti, dvostruko UTF-8)');

Artisan::command('exyu:integrations {--only= : Zarezom odvojeno: stream,azuracast,ai,smtp,captcha,ga4,gsc} {--with-ai : AI provera uživo (troši nekoliko tokena)} {--mail-to= : Pošalji i probnu poruku na ovu adresu}', function () {
    $only = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('only')))));
    $unknown = array_diff($only, \App\Services\IntegrationCheck::CHECKS);
    if ($unknown) {
        $this->error('Nepoznato: '.implode(', ', $unknown));

        return 2;
    }
    $res = app(\App\Services\IntegrationCheck::class)->run($only, (bool) $this->option('with-ai'), $this->option('mail-to') ?: null);
    $labels = ['ok' => 'OK', 'warning' => 'UPOZOR.', 'fail' => 'GREŠKA', 'not_configured' => 'NIJE POD.'];
    foreach ($res as $k => $r) {
        $this->line(str_pad($k, 11).str_pad($labels[$r['status']] ?? $r['status'], 11).$r['message']);
    }
    \App\Support\SecurityLogger::log('integrations_checked', 'info', null, meta: collect($res)->map(fn ($r) => $r['status'])->all());

    return collect($res)->contains(fn ($r) => $r['status'] === 'fail') ? 1 : 0;
})->purpose('Provera spoljnih integracija uživo (stream, AzuraCast, AI, SMTP, captcha, GA4, Search Console) – bez prikaza ključeva');
