<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Installer (disabled automatically after installation)
|--------------------------------------------------------------------------
*/
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'welcome'])->name('welcome');
    Route::get('/requirements', [InstallController::class, 'requirements'])->name('requirements');
    Route::get('/database', [InstallController::class, 'database'])->name('database');
    Route::post('/database', [InstallController::class, 'saveDatabase'])->name('database.save')->middleware('throttle:10,1');
    Route::get('/admin', [InstallController::class, 'admin'])->name('admin');
    Route::post('/admin', [InstallController::class, 'saveAdmin'])->name('admin.save')->middleware('throttle:10,1');
    Route::get('/finish', [InstallController::class, 'finish'])->name('finish');
});

/*
|--------------------------------------------------------------------------
| Non-localised public endpoints
|--------------------------------------------------------------------------
*/
Route::get('/', [Site\HomeController::class, 'root'])->name('root');
Route::get('/sitemap.xml', [Site\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/feed/{locale}.xml', [Site\SeoController::class, 'feed'])->name('feed')->where('locale', '[a-z]{2}');
Route::get('/robots.txt', [Site\SeoController::class, 'robots'])->name('robots');
Route::get('/manifest.webmanifest', [Site\PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/offline', [Site\PwaController::class, 'offline'])->name('pwa.offline');
Route::get('/ad/{ad}/click', [Site\AdController::class, 'click'])->name('ads.click')->middleware('signed');
Route::get('/sponsor/{sponsorship}/click', [Site\AdController::class, 'sponsorClick'])->name('sponsor.click')->middleware(['signed', 'throttle:60,1']);
Route::get('/newsletter/confirm/{token}', [Site\NewsletterController::class, 'confirm'])->name('newsletter.confirm');
// 2.7.6: listener sign-in with Google (one redirect address for all languages – entered in Google Cloud Console)
Route::get('/auth/google', [Site\GoogleAuthController::class, 'redirect'])->name('google.redirect')->middleware('throttle:20,1');
Route::get('/auth/google/callback', [Site\GoogleAuthController::class, 'callback'])->name('google.callback')->middleware('throttle:20,1');
// 2.7.7: „Prijavi sadržaj“ (EU Digital Services Act notice & action)
Route::post('/report', [Site\ReportController::class, 'store'])->name('report.store')->middleware('throttle:10,1');
Route::get('/newsletter/unsubscribe/{token}', [Site\NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
// 2.8.0: ♥ for the playing song (a Top lista vote) and the status of the listener's own request (no personal data in the answer)
Route::post('/np/like', [Site\HomeExtrasController::class, 'like'])->name('np.like')->middleware('throttle:20,1');
Route::get('/request-status/{token}.json', [Site\HomeExtrasController::class, 'requestStatus'])->name('requests.status.json')->middleware(['module:requests', 'throttle:60,1'])->where('token', '[A-Za-z0-9]{32}');

/*
|--------------------------------------------------------------------------
| Admin panel  (/admin)
|--------------------------------------------------------------------------
*/
require __DIR__.'/admin.php';

/*
|--------------------------------------------------------------------------
| Localised public site: /sr/... and /en/...
|--------------------------------------------------------------------------
*/
foreach (array_keys(config('exyu.locales')) as $locale) {
    $s = fn (string $k) => config("exyu.segments.$locale.$k");

    Route::prefix($locale)->name($locale.'.')->middleware(['locale:'.$locale, 'track'])->group(function () use ($s) {
        Route::get('/', [Site\HomeController::class, 'index'])->name('home');

        Route::middleware('module:magazine')->group(function () use ($s) {
            Route::get($s('magazine'), [Site\ArticleController::class, 'index'])->name('magazine');
            Route::get($s('magazine').'/'.$s('category').'/{slug}', [Site\ArticleController::class, 'category'])->name('category');
            Route::get($s('magazine').'/'.$s('tag').'/{slug}', [Site\ArticleController::class, 'tag'])->name('tag');
            Route::get($s('magazine').'/{slug}', [Site\ArticleController::class, 'show'])->name('article');
        });

        Route::middleware('module:music_archive')->group(function () use ($s) {
            Route::get($s('archive'), [Site\MusicController::class, 'index'])->name('archive');
            Route::get($s('archive').'/suggest', [Site\MusicController::class, 'suggest'])->name('archive.suggest')->middleware('throttle:90,1');
            Route::get($s('archive').'/'.$s('artist').'/{slug}', [Site\MusicController::class, 'artist'])->name('artist');
            Route::get($s('archive').'/'.$s('album').'/{slug}', [Site\MusicController::class, 'album'])->name('album');
            Route::get($s('archive').'/'.$s('song').'/{slug}', [Site\MusicController::class, 'song'])->name('song');
            Route::get($s('archive').'/panel/'.$s('song').'/{track}', [Site\MusicController::class, 'songPanel'])->name('song.panel')->whereNumber('track')->middleware('throttle:120,1');
            Route::get($s('archive').'/panel/'.$s('album').'/{album}', [Site\MusicController::class, 'albumPanel'])->name('album.panel')->whereNumber('album')->middleware('throttle:120,1');
        });

        Route::middleware('module:encyclopedia')->group(function () use ($s) {
            Route::get($s('encyclopedia'), [Site\EncyclopediaController::class, 'index'])->name('encyclopedia');
            Route::get($s('encyclopedia').'/'.$s('label').'/{slug}', [Site\EncyclopediaController::class, 'label'])->name('label');
            Route::get($s('encyclopedia').'/'.$s('festival').'/{slug}', [Site\EncyclopediaController::class, 'festival'])->name('festival');
            Route::get($s('timeline'), [Site\EncyclopediaController::class, 'timeline'])->name('timeline');
            Route::get($s('map'), [Site\EncyclopediaController::class, 'map'])->name('map');
        });

        Route::middleware('module:retro_features')->group(function () use ($s) {
            Route::get($s('song_of_day'), [Site\RetroController::class, 'songOfDay'])->name('song_of_day');
            Route::get($s('on_this_day'), [Site\RetroController::class, 'onThisDay'])->name('on_this_day');
            Route::get($s('decade').'/{decade}', [Site\RetroController::class, 'decade'])->name('decade')->whereNumber('decade');
            Route::get($s('quizzes'), [Site\RetroController::class, 'quizzes'])->name('quizzes');
            Route::get($s('quizzes').'/{slug}', [Site\RetroController::class, 'quiz'])->name('quiz');
            Route::post($s('quizzes').'/{slug}', [Site\RetroController::class, 'submitQuiz'])->name('quiz.submit')->middleware('throttle:20,1');
            Route::get($s('retro_archive'), [Site\RetroController::class, 'archive'])->name('retro_archive');
        });

        // Listener Community (phase 4)
        Route::middleware('module:community')->group(function () use ($s) {
            $a = $s('account');
            Route::get($a.'/'.$s('login'), [Site\AccountController::class, 'showLogin'])->name('account.login');
            Route::post($a.'/'.$s('login'), [Site\AccountController::class, 'login'])->name('account.login.post')->middleware('throttle:20,1');
            Route::get($a.'/'.$s('register'), [Site\AccountController::class, 'showRegister'])->name('account.register');
            Route::post($a.'/'.$s('register'), [Site\AccountController::class, 'register'])->name('account.register.post')->middleware('throttle:10,1');
            Route::get($a.'/'.$s('verify').'/{id}/{hash}', [Site\AccountController::class, 'verify'])->name('account.verify')->middleware(['signed', 'throttle:10,1'])->whereNumber('id');
            Route::get($a.'/'.$s('forgot'), [Site\AccountController::class, 'showForgot'])->name('account.forgot');
            Route::post($a.'/'.$s('forgot'), [Site\AccountController::class, 'forgot'])->name('account.forgot.post')->middleware('throttle:10,1');
            Route::get($a.'/'.$s('reset').'/{token}', [Site\AccountController::class, 'showReset'])->name('account.reset');
            Route::post($a.'/'.$s('reset'), [Site\AccountController::class, 'reset'])->name('account.reset.post')->middleware('throttle:10,1');
            Route::get($s('listener').'/{id}', [Site\AccountController::class, 'profile'])->name('listener.profile')->whereNumber('id');
            Route::get($s('dedications'), [Site\CommunityController::class, 'dedications'])->name('dedications');

            Route::middleware('listener')->group(function () use ($a) {
                Route::get($a, [Site\AccountController::class, 'show'])->name('account');
                Route::post($a.'/logout', [Site\AccountController::class, 'logout'])->name('account.logout');
                Route::post($a.'/verify-resend', [Site\AccountController::class, 'resend'])->name('account.resend')->middleware('throttle:6,1');
                Route::put($a, [Site\AccountController::class, 'update'])->name('account.update');
                Route::put($a.'/password', [Site\AccountController::class, 'password'])->name('account.password');
                Route::get($a.'/export', [Site\AccountController::class, 'export'])->name('account.export');
                Route::delete($a, [Site\AccountController::class, 'destroy'])->name('account.destroy');
                Route::delete($a.'/google', [Site\AccountController::class, 'unlinkGoogle'])->name('account.google.unlink');
            });
            Route::middleware(['listener:verified', 'throttle:60,1'])->group(function () use ($a) {
                Route::post($a.'/favorites/{track}', [Site\AccountController::class, 'toggleFavorite'])->name('account.favorite')->whereNumber('track');
                Route::post('comments/article/{article}', [Site\CommunityController::class, 'comment'])->name('comment.store')->whereNumber('article');
            });
        });

        Route::get($s('chart'), [Site\ChartController::class, 'index'])->name('chart')->middleware('module:chart');
        Route::get($s('chart').'/{type}/{period}', [Site\ChartController::class, 'archive'])->name('chart.archive')->middleware('module:chart')->where('type', 'weekly|monthly');
        Route::get($s('requests'), [Site\ListenerController::class, 'requests'])->name('requests')->middleware('module:requests');
        Route::get($s('requests').'/status/{token}', [Site\ListenerController::class, 'requestStatus'])->name('requests.status')->middleware(['module:requests', 'throttle:30,1'])->where('token', '[A-Za-z0-9]{32}');
        Route::get($s('messages'), [Site\ListenerController::class, 'messages'])->name('messages')->middleware('module:live_feed');
        Route::get($s('history'), [Site\ListenerController::class, 'history'])->name('history');
        Route::get($s('live'), [Site\ListenerController::class, 'live'])->name('live');
        Route::get($s('now_playing'), [Site\ListenerController::class, 'nowPlaying'])->name('now_playing');
        Route::get($s('facts'), [Site\HomeController::class, 'facts'])->name('facts');
        Route::get($s('contact'), [Site\ContactController::class, 'show'])->name('contact');
        Route::get($s('search').'/instant', [Site\SearchController::class, 'instant'])->name('search.instant')->middleware('throttle:90,1');
        Route::get($s('search'), [Site\SearchController::class, 'index'])->name('search');
        Route::get($s('gallery').'/{slug}', [Site\GalleryController::class, 'show'])->name('gallery');

        // CMS pages (catch-all, keep last)
        Route::get('{path}', [Site\PageController::class, 'show'])->name('page')->where('path', '[a-z0-9\-/]+');
    });
}
