<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin.locale')->group(function () {
    // Language of the Control Center (also on the login screen)
    Route::post('language', [Admin\AdminLanguageController::class, 'update'])->middleware('throttle:20,1')->name('language');
    // Authentication
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
        Route::get('forgot-password', [Admin\AuthController::class, 'showForgot'])->name('password.request');
        Route::post('forgot-password', [Admin\AuthController::class, 'sendReset'])->middleware('throttle:5,10')->name('password.email');
        Route::get('reset-password/{token}', [Admin\AuthController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [Admin\AuthController::class, 'reset'])->middleware('throttle:5,10')->name('password.update');
    });
    Route::middleware('auth')->group(function () {
        Route::get('2fa', [Admin\AuthController::class, 'showChallenge'])->name('2fa.challenge');
        Route::post('2fa', [Admin\AuthController::class, 'challenge'])->middleware('throttle:6,1')->name('2fa.verify');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
    });

    Route::middleware(['auth', 'admin', 'license', 'admin.visit'])->group(function () {
        // Licence of this installation (status for every admin, actions: license.manage)
        Route::get('license', [Admin\LicenseController::class, 'index'])->name('license');
        Route::middleware(['can:license.manage', 'throttle:10,1'])->group(function () {
            Route::post('license', [Admin\LicenseController::class, 'activate'])->name('license.activate');
            Route::post('license/refresh', [Admin\LicenseController::class, 'refresh'])->name('license.refresh');
            Route::delete('license', [Admin\LicenseController::class, 'deactivate'])->name('license.deactivate');
        });
        // Licensing Manager (issuer) – owner only
        Route::middleware('owner')->prefix('licensing')->name('licensing.')->controller(Admin\LicensingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('events', 'events')->name('events');
            Route::post('issuer', 'initIssuer')->name('issuer.init');
            Route::post('issuer/export', 'exportIssuer')->name('issuer.export')->middleware('throttle:5,1');
            Route::post('/', 'store')->name('store');
            Route::get('{license}', 'show')->name('show');
            Route::put('{license}', 'update')->name('update');
            Route::post('{license}/action', 'action')->name('action');
            Route::post('{license}/reveal', 'reveal')->name('reveal')->middleware('throttle:5,1');
        });
        Route::post('users/{user}/transfer-ownership', [Admin\UserController::class, 'transferOwnership'])->name('users.transfer-ownership')->middleware(['owner', 'throttle:5,1']);

        Route::get('/', [Admin\ControlCenterController::class, 'dashboard'])->name('dashboard')->middleware('can:dashboard.view');
        Route::post('dashboard/layout', [Admin\ControlCenterController::class, 'saveLayout'])->name('dashboard.layout')->middleware('can:dashboard.view');

        // Premium Admin Control Center
        Route::get('search', [Admin\ControlCenterController::class, 'search'])->name('search')->middleware('throttle:120,1');
        Route::post('preferences', [Admin\ControlCenterController::class, 'preferences'])->name('preferences');
        Route::get('activity', [Admin\ControlCenterController::class, 'activity'])->name('activity');
        Route::get('quick-actions', [Admin\ControlCenterController::class, 'quickActions'])->name('quick-actions');
        Route::get('coming-soon/{module}', [Admin\ControlCenterController::class, 'comingSoon'])->name('coming-soon');
        Route::get('help/{doc?}', [Admin\ControlCenterController::class, 'help'])->name('help')->where('doc', '[A-Za-z0-9_.-]+');
        Route::get('logs', [Admin\ControlCenterController::class, 'logs'])->name('logs');
        Route::post('saved-filters', [Admin\ControlCenterController::class, 'storeFilter'])->name('filters.store');
        Route::delete('saved-filters/{filter}', [Admin\ControlCenterController::class, 'destroyFilter'])->name('filters.destroy');
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/bulk', [Admin\NotificationController::class, 'bulk'])->name('notifications.bulk');
        Route::post('notifications/test', [Admin\NotificationController::class, 'test'])->name('notifications.test')->middleware('throttle:6,1');
        Route::middleware('can:notifications.manage')->group(function () {
            Route::get('notification-rules', [Admin\NotificationController::class, 'rules'])->name('notifications.rules');
            Route::put('notification-rules', [Admin\NotificationController::class, 'saveRules'])->name('notifications.rules.save');
            Route::get('workflows', [Admin\WorkflowController::class, 'edit'])->name('workflows.edit');
            Route::put('workflows', [Admin\WorkflowController::class, 'update'])->name('workflows.update');
        });
        Route::get('radio', [Admin\RadioController::class, 'radio'])->name('radio')->middleware('perm:stream.manage|playlists.manage|requests.moderate');
        Route::get('library', [Admin\RadioController::class, 'library'])->name('library')->middleware('can:music.manage');
        Route::get('magazine', [Admin\MagazineController::class, 'index'])->name('magazine')->middleware(['module:magazine', 'perm:articles.manage|articles.manage_own|articles.review|articles.approve']);
        Route::get('integrations', [Admin\IntegrationController::class, 'index'])->name('integrations')->middleware('perm:settings.manage|api.tokens|stream.manage');
        Route::get('permissions', [Admin\PermissionController::class, 'index'])->name('permissions')->middleware('can:roles.manage');
        Route::put('permissions', [Admin\PermissionController::class, 'update'])->name('permissions.update')->middleware('can:roles.manage');
        Route::get('page-builder', [Admin\PageController::class, 'builder'])->name('page-builder')->middleware('can:pages.manage');
        Route::get('appearance', [Admin\ThemeController::class, 'appearance'])->name('appearance')->middleware('can:themes.manage');
        Route::get('fonts-colors', [Admin\ThemeController::class, 'colors'])->name('colors')->middleware('can:themes.manage');
        Route::get('moderation-queue', [Admin\ModerationController::class, 'queue'])->name('moderation.queue');
        Route::post('moderation/{type}/{id}/quick', [Admin\ModerationController::class, 'quick'])->name('moderation.quick')->where(['type' => 'messages|requests', 'id' => '[0-9]+']);

        // Profile & 2FA
        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->name('profile.password');
        Route::get('profile/2fa', [Admin\ProfileController::class, 'twoFactor'])->name('profile.2fa');
        Route::post('profile/2fa/enable', [Admin\ProfileController::class, 'enableTwoFactor'])->name('profile.2fa.enable');
        Route::post('profile/2fa/confirm', [Admin\ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm')->middleware('throttle:6,1');
        Route::post('profile/2fa/disable', [Admin\ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
        Route::post('profile/2fa/recovery', [Admin\ProfileController::class, 'regenerateCodes'])->name('profile.2fa.recovery');
        Route::post('notifications/read', [Admin\NotificationController::class, 'readAll'])->name('notifications.read');
        Route::get('notifications/{id}', [Admin\NotificationController::class, 'open'])->name('notifications.open');

        // Content
        Route::middleware('can:pages.manage')->group(function () {
            Route::resource('pages', Admin\PageController::class)->except('show')->withTrashed(['destroy']);
            Route::post('pages/{id}/untrash', [Admin\PageController::class, 'untrash'])->name('pages.untrash');
            Route::post('pages/{page}/autosave', [Admin\PageController::class, 'autosave'])->name('pages.autosave');
            Route::get('pages/{page}/revisions', [Admin\PageController::class, 'revisions'])->name('pages.revisions');
            Route::post('pages/{page}/revisions/{revision}', [Admin\PageController::class, 'restore'])->name('pages.restore');
            Route::post('pages/{page}/duplicate', [Admin\PageController::class, 'duplicate'])->name('pages.duplicate');
            Route::get('pages/{page}/preview/{locale}', [Admin\PageController::class, 'preview'])->name('pages.preview');
        });
        Route::group([], function () { // permission checked in ArticleController (manage or manage_own)
            Route::resource('articles', Admin\ArticleController::class)->except('show')->withTrashed(['destroy']);
            Route::post('articles/{id}/untrash', [Admin\ArticleController::class, 'untrash'])->name('articles.untrash');
            Route::post('articles/{article}/autosave', [Admin\ArticleController::class, 'autosave'])->name('articles.autosave');
            Route::post('articles-bulk', [Admin\ArticleController::class, 'bulk'])->name('articles.bulk');
            Route::post('articles/{article}/workflow', [Admin\ArticleController::class, 'workflow'])->name('articles.workflow');
            Route::get('articles/{article}/revisions', [Admin\ArticleController::class, 'revisions'])->name('articles.revisions');
            Route::post('articles/{article}/revisions/{revision}', [Admin\ArticleController::class, 'restore'])->name('articles.restore');
            Route::get('articles/{article}/preview/{locale}', [Admin\ArticleController::class, 'preview'])->name('articles.preview');
        });
        Route::middleware('can:categories.manage')->group(function () {
            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::resource('tags', Admin\TagController::class)->except('show');
        });
        Route::resource('facts', Admin\FactController::class)->except('show')->middleware('can:facts.manage');
        Route::resource('custom-fields', Admin\CustomFieldController::class)->except('show')->middleware('can:custom_fields.manage');

        // Media
        Route::middleware('can:media.view')->group(function () {
            Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
            Route::get('media/picker', [Admin\MediaController::class, 'picker'])->name('media.picker');
            Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store')->middleware('can:media.upload');
            Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update')->middleware('can:media.upload');
            Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy')->middleware('can:media.delete');
        });
        Route::resource('galleries', Admin\GalleryController::class)->except('show')->middleware('can:galleries.manage');

        // Structure
        Route::middleware('can:menus.manage')->group(function () {
            Route::get('menus', [Admin\MenuController::class, 'index'])->name('menus.index');
            Route::get('menus/{menu}', [Admin\MenuController::class, 'edit'])->name('menus.edit');
            Route::put('menus/{menu}', [Admin\MenuController::class, 'update'])->name('menus.update');
        });
        Route::middleware('can:homepage.manage')->group(function () {
            Route::get('homepage', [Admin\HomeSectionController::class, 'index'])->name('homepage.index');
            Route::post('homepage/options', [Admin\HomeSectionController::class, 'options'])->name('homepage.options');
            Route::post('homepage/review-mode', [Admin\HomeSectionController::class, 'reviewMode'])->name('homepage.review_mode');
            Route::post('homepage/preview', [Admin\HomeSectionController::class, 'preview'])->name('homepage.preview');
            Route::get('homepage/preview/end', [Admin\HomeSectionController::class, 'endPreview'])->name('homepage.preview_end');
            Route::post('homepage/publish', [Admin\HomeSectionController::class, 'publish'])->name('homepage.publish');
            Route::post('homepage/discard', [Admin\HomeSectionController::class, 'discard'])->name('homepage.discard');
            Route::post('homepage/reorder', [Admin\HomeSectionController::class, 'reorder'])->name('homepage.reorder');
            Route::post('homepage', [Admin\HomeSectionController::class, 'store'])->name('homepage.store');
            Route::get('homepage/{section}/edit', [Admin\HomeSectionController::class, 'edit'])->name('homepage.edit');
            Route::put('homepage/{section}', [Admin\HomeSectionController::class, 'update'])->name('homepage.update');
            Route::post('homepage/{section}/toggle', [Admin\HomeSectionController::class, 'toggle'])->name('homepage.toggle');
            Route::delete('homepage/{section}', [Admin\HomeSectionController::class, 'destroy'])->name('homepage.destroy');
        });
        // settings.manage for all groups; SEO managers may edit the "seo" group (checked in the controller)
        Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings-mail-test', [Admin\SettingController::class, 'testMail'])->name('settings.mail-test')->middleware('can:settings.manage');
        Route::get('translations', [Admin\TranslationController::class, 'index'])->name('translations.index')->middleware('can:translations.manage');
        Route::put('translations', [Admin\TranslationController::class, 'update'])->name('translations.update')->middleware('can:translations.manage');
        Route::get('modules', [Admin\ModuleController::class, 'index'])->name('modules.index')->middleware('can:modules.manage');
        Route::post('modules/{module}', [Admin\ModuleController::class, 'toggle'])->name('modules.toggle')->middleware('can:modules.manage')->where('module', '[a-z_]+');

        // Listeners
        Route::get('moderation/{type}', [Admin\ModerationController::class, 'index'])->name('moderation.index')->where('type', 'messages|requests');
        Route::get('moderation-log', [Admin\ModerationController::class, 'log'])->name('moderation.log');
        Route::middleware('can:contact.view')->group(function () {
            Route::get('contact', [Admin\ContactMessageController::class, 'index'])->name('contact.index');
            Route::get('contact/{message}', [Admin\ContactMessageController::class, 'show'])->name('contact.show');
            Route::put('contact/{message}', [Admin\ContactMessageController::class, 'update'])->name('contact.update');
            Route::delete('contact/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('contact.destroy');
        });
        // Listener Community (phase 4)
        // 2.7.7: content reports (messages and requests exist without the community module)
        Route::middleware('perm:messages.moderate|comments.moderate')->group(function () {
            Route::get('reports', [Admin\ContentReportController::class, 'index'])->name('reports.index');
            Route::post('reports/{report}', [Admin\ContentReportController::class, 'resolve'])->name('reports.resolve');
        });
        Route::middleware('module:community')->group(function () {
            Route::get('community', [Admin\CommunityController::class, 'index'])->name('community')->middleware('perm:community.manage|comments.moderate');
            Route::middleware('can:community.manage')->group(function () {
                Route::resource('listeners', Admin\ListenerAccountController::class)->only(['index', 'edit', 'update', 'destroy']);
                Route::post('listeners/{listener}/verify', [Admin\ListenerAccountController::class, 'verify'])->name('listeners.verify');
                Route::post('listeners/{listener}/resend', [Admin\ListenerAccountController::class, 'resend'])->name('listeners.resend')->middleware('throttle:10,1');
            });
            Route::middleware('can:comments.moderate')->group(function () {
                Route::get('comments', [Admin\CommentController::class, 'index'])->name('comments.index');
                Route::post('comments/moderate', [Admin\CommentController::class, 'moderate'])->name('comments.moderate');
            });
        });
        Route::middleware(['can:newsletter.send', 'module:newsletter'])->group(function () {
            Route::resource('newsletter', Admin\NewsletterCampaignController::class)->parameters(['newsletter' => 'newsletter']);
            Route::post('newsletter/{newsletter}/test', [Admin\NewsletterCampaignController::class, 'test'])->name('newsletter.test')->middleware('throttle:10,1');
            Route::post('newsletter/{newsletter}/send', [Admin\NewsletterCampaignController::class, 'send'])->name('newsletter.send');
            Route::post('newsletter/{newsletter}/stop', [Admin\NewsletterCampaignController::class, 'stop'])->name('newsletter.stop');
            Route::post('newsletter/{newsletter}/resume', [Admin\NewsletterCampaignController::class, 'resume'])->name('newsletter.resume');
            Route::post('newsletter/{newsletter}/duplicate', [Admin\NewsletterCampaignController::class, 'duplicate'])->name('newsletter.duplicate');
        });
        Route::middleware(['can:subscribers.manage', 'module:newsletter'])->group(function () {
            Route::get('subscribers', [Admin\SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get('subscribers/export', [Admin\SubscriberController::class, 'export'])->name('subscribers.export');
            Route::delete('subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
        });
        Route::middleware('can:settings.manage')->group(function () {
            Route::get('privacy', [Admin\PrivacyController::class, 'index'])->name('privacy.index');
            Route::post('privacy/erase', [Admin\PrivacyController::class, 'erase'])->name('privacy.erase');
        });

        // Music
        Route::middleware('can:music.manage')->group(function () {
            Route::resource('artists', Admin\ArtistController::class)->except('show');
            Route::resource('albums', Admin\AlbumController::class)->except('show');
            Route::resource('tracks', Admin\TrackController::class)->except('show');
            Route::post('tracks-import', [Admin\TrackController::class, 'import'])->name('tracks.import');
            Route::get('tracks-search', [Admin\TrackController::class, 'search'])->name('tracks.search');
            Route::get('tracks-duplicates', [Admin\TrackController::class, 'duplicates'])->name('tracks.duplicates');
            Route::post('tracks-merge', [Admin\TrackController::class, 'merge'])->name('tracks.merge');
            Route::resource('genres', Admin\GenreController::class)->except('show');
            Route::get('history', [Admin\TrackController::class, 'history'])->name('history.index');
        });
        // Music Encyclopedia (phase 2)
        Route::get('encyclopedia', [Admin\EncyclopediaController::class, 'index'])->name('encyclopedia')->middleware('perm:encyclopedia.manage|retro.manage');
        Route::middleware(['can:encyclopedia.manage', 'module:encyclopedia'])->group(function () {
            Route::resource('labels', Admin\LabelController::class)->except('show');
            Route::resource('festivals', Admin\FestivalController::class)->except('show');
            Route::resource('festival-editions', Admin\FestivalEditionController::class)->except('show');
            Route::resource('festival-performances', Admin\FestivalPerformanceController::class)->except('show');
            Route::resource('artist-members', Admin\ArtistMemberController::class)->except('show');
            Route::resource('historical-events', Admin\HistoricalEventController::class)->except('show');
            Route::resource('places', Admin\PlaceController::class)->except('show');
            // 2.7.0: AI encyclopedia editor – completeness, gaps, suggestions (nothing is written without an editor)
            Route::get('encyclopedia-ai', [Admin\EncyclopediaAiController::class, 'index'])->name('encyclopedia-ai.index');
            Route::get('encyclopedia-import', [Admin\EncyclopediaImportController::class, 'index'])->name('encyclopedia-import.index');
            Route::put('encyclopedia-import/settings', [Admin\EncyclopediaImportController::class, 'settings'])->name('encyclopedia-import.settings');
            Route::post('encyclopedia-import/run', [Admin\EncyclopediaImportController::class, 'run'])->name('encyclopedia-import.run')->middleware('throttle:6,1');
            Route::post('encyclopedia-import/artist', [Admin\EncyclopediaImportController::class, 'artist'])->name('encyclopedia-import.artist')->middleware('throttle:20,1');
            Route::post('encyclopedia-import/retry', [Admin\EncyclopediaImportController::class, 'retry'])->name('encyclopedia-import.retry');
            Route::post('encyclopedia-import/stop', [Admin\EncyclopediaImportController::class, 'stop'])->name('encyclopedia-import.stop');
            Route::post('encyclopedia-import/images', [Admin\EncyclopediaImportController::class, 'images'])->name('encyclopedia-import.images')->middleware('throttle:6,1');
            Route::post('encyclopedia-import/images/approve-all', [Admin\EncyclopediaImportController::class, 'approveImages'])->name('encyclopedia-import.images.approve-all');
            Route::post('encyclopedia-import/images/{item}/approve', [Admin\EncyclopediaImportController::class, 'approveImage'])->name('encyclopedia-import.images.approve');
            Route::post('encyclopedia-import/images/{item}/reject', [Admin\EncyclopediaImportController::class, 'rejectImage'])->name('encyclopedia-import.images.reject');
            Route::post('encyclopedia-import/upgrade', [Admin\EncyclopediaImportController::class, 'upgrade'])->name('encyclopedia-import.upgrade')->middleware('throttle:6,1');
            Route::get('encyclopedia-facts', [Admin\EncyclopediaFactController::class, 'index'])->name('encyclopedia-facts.index');
            Route::get('encyclopedia-facts/subjects', [Admin\EncyclopediaFactController::class, 'subjects'])->name('encyclopedia-facts.subjects');
            Route::post('encyclopedia-facts', [Admin\EncyclopediaFactController::class, 'store'])->name('encyclopedia-facts.store');
            Route::put('encyclopedia-facts/{fact}', [Admin\EncyclopediaFactController::class, 'update'])->name('encyclopedia-facts.update');
            Route::delete('encyclopedia-facts/{fact}', [Admin\EncyclopediaFactController::class, 'destroy'])->name('encyclopedia-facts.destroy');
            Route::get('encyclopedia-import/progress', [Admin\EncyclopediaImportController::class, 'progress'])->name('encyclopedia-import.progress');
            Route::get('encyclopedia-ai/suggestions/{suggestion}', [Admin\EncyclopediaAiController::class, 'show'])->name('encyclopedia-ai.show');
            Route::post('encyclopedia-ai/suggestions/{suggestion}/apply', [Admin\EncyclopediaAiController::class, 'apply'])->name('encyclopedia-ai.apply');
            Route::post('encyclopedia-ai/suggestions/{suggestion}/reject', [Admin\EncyclopediaAiController::class, 'reject'])->name('encyclopedia-ai.reject');
            Route::post('encyclopedia-ai/scan', [Admin\EncyclopediaAiController::class, 'scan'])->name('encyclopedia-ai.scan')->middleware('throttle:6,1');
            Route::middleware('can:ai.manage')->group(function () {
                Route::put('encyclopedia-ai/settings', [Admin\EncyclopediaAiController::class, 'settings'])->name('encyclopedia-ai.settings');
                Route::post('encyclopedia-ai/research', [Admin\EncyclopediaAiController::class, 'research'])->name('encyclopedia-ai.research')->middleware('throttle:10,1');
                Route::post('encyclopedia-ai/discover', [Admin\EncyclopediaAiController::class, 'discover'])->name('encyclopedia-ai.discover')->middleware('throttle:6,1');
            });
        });
        // Retro Music Features (phase 2)
        Route::middleware(['can:retro.manage', 'module:retro_features'])->group(function () {
            Route::resource('songs-of-day', Admin\SongOfDayController::class)->except('show')->parameters(['songs-of-day' => 'song']);
            Route::post('songs-of-day-auto', [Admin\EncyclopediaController::class, 'autoSong'])->name('songs-of-day.auto');
            Route::resource('archive-items', Admin\ArchiveItemController::class)->except('show');
            Route::resource('quizzes', Admin\QuizController::class)->except('show');
            Route::resource('quiz-questions', Admin\QuizQuestionController::class)->except('show');
        });
        // Radio Automation (phase 3)
        Route::middleware(['can:automation.manage', 'module:automation'])->group(function () {
            Route::get('automation', [Admin\AutomationController::class, 'index'])->name('automation');
            Route::resource('rotation-categories', Admin\RotationCategoryController::class)->except('show');
            Route::resource('rotation-clocks', Admin\RotationClockController::class)->except('show');
            Route::resource('jingles', Admin\JingleController::class)->except('show');
            Route::get('automation/schedule', [Admin\AutomationController::class, 'schedule'])->name('automation.schedule');
            Route::put('automation/schedule', [Admin\AutomationController::class, 'saveSchedule'])->name('automation.schedule.save');
            Route::post('automation/generate', [Admin\AutomationController::class, 'generate'])->name('automation.generate');
            Route::get('automation/playlists', [Admin\AutomationController::class, 'playlists'])->name('automation.playlists');
            Route::get('automation/playlists/{playlist}', [Admin\AutomationController::class, 'show'])->name('automation.playlists.show');
            Route::get('automation/playlists/{playlist}/csv', [Admin\AutomationController::class, 'export'])->name('automation.playlists.export');
            Route::delete('automation/playlists/{playlist}', [Admin\AutomationController::class, 'destroy'])->name('automation.playlists.destroy');
            Route::get('automation/report', [Admin\AutomationController::class, 'report'])->name('automation.report');
        });
        // Listener Analytics (phase 3)
        // GA4 reports (2.4, optional – needs the owner's Google account)
        Route::middleware('perm:analytics.listeners|seo.manage|ads.reports')->group(function () {
            Route::get('ga4', [Admin\Ga4Controller::class, 'index'])->name('analytics.ga4');
            Route::post('ga4/refresh', [Admin\Ga4Controller::class, 'refresh'])->name('analytics.ga4.refresh')->middleware('throttle:6,1');
            Route::put('ga4/property', [Admin\Ga4Controller::class, 'property'])->name('analytics.ga4.property')->middleware('perm:seo.manage|settings.manage');
        });
        Route::middleware(['can:analytics.listeners', 'module:listener_analytics'])->group(function () {
            Route::get('listener-analytics', [Admin\ListenerAnalyticsController::class, 'index'])->name('analytics.listeners');
        });
        Route::middleware('can:playlists.manage')->group(function () {
            Route::resource('playlists', Admin\PlaylistController::class)->except('show');
            Route::put('playlists/{playlist}/items', [Admin\PlaylistController::class, 'items'])->name('playlists.items');
        });
        Route::middleware(['can:charts.manage', 'module:chart'])->group(function () {
            Route::get('chart', [Admin\ChartController::class, 'index'])->name('chart.index');
            Route::put('chart/votable', [Admin\ChartController::class, 'votable'])->name('chart.votable');
            Route::post('chart/snapshot', [Admin\ChartController::class, 'snapshot'])->name('chart.snapshot');
            Route::get('chart/snapshots/{snapshot}', [Admin\ChartController::class, 'show'])->name('chart.show');
            Route::delete('chart/snapshots/{snapshot}', [Admin\ChartController::class, 'destroy'])->name('chart.destroy');
        });
        Route::middleware('can:stream.manage')->group(function () {
            Route::get('stream', [Admin\StreamController::class, 'edit'])->name('stream.edit');
            Route::put('stream', [Admin\StreamController::class, 'update'])->name('stream.update');
            Route::post('stream/test', [Admin\StreamController::class, 'test'])->name('stream.test');
            Route::post('stream/token', [Admin\StreamController::class, 'token'])->name('stream.token');
            Route::put('stream/requests', [Admin\StreamController::class, 'requests'])->name('stream.requests');
            Route::put('stream/provider', [Admin\StreamController::class, 'provider'])->name('stream.provider');
            Route::post('stream/sync', [Admin\StreamController::class, 'sync'])->name('stream.sync');
            // Icecast admin API (listener countries/cities) – edited in the Provider Manager, used by Listener Analytics.
            Route::put('listener-analytics/icecast', [Admin\ListenerAnalyticsController::class, 'saveIcecast'])->name('analytics.icecast');
            Route::post('listener-analytics/icecast/test', [Admin\ListenerAnalyticsController::class, 'testIcecast'])->name('analytics.icecast.test');
        });

        // Advertising
        Route::middleware(['can:ads.manage', 'module:advertising'])->group(function () {
            Route::resource('advertisements', Admin\AdvertisementController::class)->except('show');
            Route::post('advertisements/{advertisement}/toggle', [Admin\AdvertisementController::class, 'toggle'])->name('advertisements.toggle');
            Route::resource('advertisers', Admin\AdvertiserController::class)->except('show');
            Route::resource('sponsorships', Admin\SponsorshipController::class)->except('show');
            Route::resource('placements', Admin\PlacementController::class)->except('show');
        });
        Route::middleware(['can:ads.reports', 'module:advertising'])->group(function () {
            Route::get('ad-reports', [Admin\AdReportController::class, 'index'])->name('ad-reports.index');
            Route::get('ad-reports/export', [Admin\AdReportController::class, 'export'])->name('ad-reports.export');
            Route::get('ad-reports/print', [Admin\AdReportController::class, 'print'])->name('ad-reports.print');
        });

        // SEO
        Route::middleware('can:seo.manage')->group(function () {
            Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
            Route::get('seo/{type}/{id}', [Admin\SeoController::class, 'edit'])->name('seo.edit')->where('type', 'page|article|category');
            Route::put('seo/{type}/{id}', [Admin\SeoController::class, 'update'])->name('seo.update')->where('type', 'page|article|category');
        });
        // Advanced SEO (phase 5)
        Route::middleware(['can:seo.manage', 'module:seo_advanced'])->prefix('seo-tools')->name('seo.')->controller(Admin\SeoToolsController::class)->group(function () {
            Route::get('audits', 'audits')->name('audits');
            Route::post('audits', 'runAudits')->name('audits.run')->middleware('throttle:6,1');
            Route::get('links', 'links')->name('links');
            Route::post('links/scan', 'scanLinks')->name('links.scan')->middleware('throttle:4,1');
            Route::post('links/{link}/recheck', 'recheck')->name('links.recheck')->middleware('throttle:30,1');
            Route::post('links/{link}/ignore', 'ignoreLink')->name('links.ignore');
            Route::get('duplicates', 'duplicates')->name('duplicates');
            Route::get('alt', 'alt')->name('alt');
            Route::post('alt/{media}', 'saveAlt')->name('alt.save');
            Route::get('reports', 'reports')->name('reports');
            Route::post('reports', 'makeReport')->name('reports.store')->middleware('throttle:6,1');
            Route::get('reports/{report}', 'showReport')->name('reports.show');
            Route::post('reports/{report}/ai', 'summarizeReport')->name('reports.ai')->middleware(['module:ai_seo', 'throttle:6,1']);
            Route::get('search-console', 'searchConsole')->name('gsc');
            Route::put('search-console/client', 'saveGscClient')->name('gsc.client');
            Route::post('search-console/connect', 'connectGsc')->name('gsc.connect');
            Route::get('search-console/callback', 'gscCallback')->name('gsc.callback');
            Route::post('search-console/property', 'gscProperty')->name('gsc.property');
            Route::post('search-console/sync', 'gscSync')->name('gsc.sync')->middleware('throttle:4,1');
            Route::post('search-console/disconnect', 'gscDisconnect')->name('gsc.disconnect');
            Route::delete('search-console/data', 'gscPurge')->name('gsc.purge');
            Route::post('assistant/{suggestion}', 'decide')->name('assistant.decide')->middleware('module:ai_seo');
        });
        Route::middleware(['module:seo_advanced', 'module:ai_seo', 'perm:seo.manage|ai.view'])->prefix('seo-tools')->name('seo.')->controller(Admin\SeoToolsController::class)->group(function () {
            Route::get('assistant', 'assistant')->name('assistant');
            Route::post('assistant-run', 'runAi')->name('assistant.run')->middleware(['perm:seo.manage|ai.manage', 'throttle:10,1']);
        });
        Route::middleware('can:redirects.manage')->group(function () {
            Route::resource('redirects', Admin\RedirectController::class)->except('show');
            Route::get('not-found', [Admin\NotFoundController::class, 'index'])->name('not-found.index');
            Route::post('not-found/{log}/ignore', [Admin\NotFoundController::class, 'ignore'])->name('not-found.ignore');
            Route::delete('not-found', [Admin\NotFoundController::class, 'clear'])->name('not-found.clear');
        });

        // System
        Route::resource('users', Admin\UserController::class)->except('show')->middleware('can:users.manage');
        Route::post('users/{user}/reset-2fa', [Admin\UserController::class, 'resetTwoFactor'])->name('users.reset-2fa')->middleware('can:users.manage');
        Route::resource('roles', Admin\RoleController::class)->except('show')->middleware('can:roles.manage');
        Route::get('audit', [Admin\AuditLogController::class, 'index'])->name('audit.index')->middleware('can:audit.view');
        Route::get('audit/{log}', [Admin\AuditLogController::class, 'show'])->name('audit.show')->middleware('can:audit.view');
        Route::get('security', [Admin\SecurityController::class, 'index'])->name('security.index')->middleware('can:security.view');
        Route::post('security/block', [Admin\SecurityController::class, 'block'])->name('security.block')->middleware('can:security.manage');
        Route::delete('security/block/{blocked}', [Admin\SecurityController::class, 'unblock'])->name('security.unblock')->middleware('can:security.manage');
        // Appearance & themes
        Route::middleware('can:themes.manage')->group(function () {
            Route::get('themes', [Admin\ThemeController::class, 'index'])->name('themes.index');
            Route::get('themes/{theme}/preview', [Admin\ThemeController::class, 'preview'])->name('themes.preview');
            Route::post('themes-preview/stop', [Admin\ThemeController::class, 'stopPreview'])->name('themes.preview.stop');
            Route::post('themes/{theme}/activate', [Admin\ThemeController::class, 'activate'])->name('themes.activate');
            Route::post('themes/{theme}/deactivate', [Admin\ThemeController::class, 'deactivate'])->name('themes.deactivate');
            Route::post('themes-revert', [Admin\ThemeController::class, 'revert'])->name('themes.revert');
            Route::get('themes/{theme}/settings', [Admin\ThemeController::class, 'settings'])->name('themes.settings');
            Route::put('themes/{theme}/settings', [Admin\ThemeController::class, 'saveSettings'])->name('themes.settings.update');
            Route::post('themes/{theme}/settings/reset', [Admin\ThemeController::class, 'resetSettings'])->name('themes.settings.reset');
            Route::post('themes/{theme}/palettes/{preset}/preview', [Admin\ThemeController::class, 'previewPreset'])->name('themes.presets.preview')->where('preset', '[a-z0-9_]+');
            Route::post('themes/{theme}/palettes/{preset}/apply', [Admin\ThemeController::class, 'applyPreset'])->name('themes.presets.apply')->where('preset', '[a-z0-9_]+');
        });
        Route::middleware('can:themes.install')->group(function () {
            Route::post('themes-install', [Admin\ThemeController::class, 'install'])->name('themes.install');
            Route::delete('themes/{theme}', [Admin\ThemeController::class, 'destroy'])->name('themes.destroy');
        });

        // AI agents (Historian + Listener moderator / request manager)
        Route::middleware(['can:ai.view', 'module:ai'])->prefix('ai')->name('ai.')->group(function () {
            Route::get('/', [Admin\AiController::class, 'index'])->name('index');
            Route::get('costs', [Admin\AiController::class, 'costs'])->name('costs');
            Route::get('rules', [Admin\AiController::class, 'rules'])->name('rules');
            Route::get('runs', [Admin\AiController::class, 'runs'])->name('runs.index');
            Route::get('runs/{run}', [Admin\AiController::class, 'showRun'])->name('runs.show');
            Route::get('decisions', [Admin\AiController::class, 'decisions'])->name('decisions.index');
            Route::get('drafts', [Admin\AiContentController::class, 'drafts'])->name('drafts.index');
            Route::get('drafts/{draft}', [Admin\AiContentController::class, 'showDraft'])->name('drafts.show');
            Route::get('topics', [Admin\AiContentController::class, 'topics'])->name('topics.index');
            Route::get('queue', [Admin\RequestQueueController::class, 'index'])->name('queue.index');
            // Stopping an agent is always allowed to anyone who can see the panel; starting it again needs ai.manage.
            Route::post('agents/{agent}/kill', [Admin\AiController::class, 'kill'])->name('agents.kill');
            Route::get('orchestration', [Admin\AiController::class, 'orchestration'])->name('orchestration');
            Route::post('orchestration/kill-all', [Admin\AiController::class, 'killAll'])->name('orchestration.kill-all');
            Route::get('journalist', [Admin\JournalistController::class, 'index'])->name('journalist.index');
            Route::get('journalist/articles/{draft}', [Admin\JournalistController::class, 'show'])->name('journalist.show');
            Route::get('trivia', [Admin\TriviaController::class, 'index'])->name('trivia.index');
            Route::get('trivia/stories/{draft}', [Admin\TriviaController::class, 'show'])->name('trivia.show');

            Route::middleware('can:ai.manage')->group(function () {
                Route::put('settings', [Admin\AiController::class, 'updateSettings'])->name('settings');
                Route::put('content-settings', [Admin\AiController::class, 'updateContentSettings'])->name('content-settings');
                Route::put('orchestration', [Admin\AiController::class, 'saveOrchestration'])->name('orchestration.save');
                Route::post('orchestration/resume-all', [Admin\AiController::class, 'resumeAll'])->name('orchestration.resume-all');
                Route::post('test', [Admin\AiController::class, 'test'])->name('test')->middleware('throttle:6,1');
                Route::get('agents/{agent}', [Admin\AiController::class, 'edit'])->name('agents.edit');
                Route::put('agents/{agent}', [Admin\AiController::class, 'update'])->name('agents.update');
                Route::post('agents/{agent}/toggle', [Admin\AiController::class, 'toggle'])->name('agents.toggle');
                Route::post('historian/run', [Admin\AiContentController::class, 'runTask'])->name('historian.run')->middleware('throttle:10,1');
                Route::put('journalist/settings', [Admin\JournalistController::class, 'settings'])->name('journalist.settings');
                Route::post('journalist/auto-publish', [Admin\JournalistController::class, 'autoPublish'])->name('journalist.auto-publish');
                Route::post('journalist/run', [Admin\JournalistController::class, 'run'])->name('journalist.run')->middleware('throttle:6,1');
                Route::put('trivia/settings', [Admin\TriviaController::class, 'settings'])->name('trivia.settings');
                Route::post('trivia/auto-publish', [Admin\TriviaController::class, 'autoPublish'])->name('trivia.auto-publish');
                Route::post('trivia/run', [Admin\TriviaController::class, 'run'])->name('trivia.run')->middleware('throttle:6,1');
            });
            Route::middleware('can:ai.review')->group(function () {
                Route::put('drafts/{draft}', [Admin\AiContentController::class, 'updateDraft'])->name('drafts.update');
                Route::post('drafts/{draft}/approve', [Admin\AiContentController::class, 'approve'])->name('drafts.approve');
                Route::post('drafts/{draft}/reject', [Admin\AiContentController::class, 'reject'])->name('drafts.reject');
                Route::post('journalist/articles/{draft}/check', [Admin\JournalistController::class, 'check'])->name('journalist.check')->middleware('throttle:20,1');
                Route::post('journalist/articles/{draft}/approve', [Admin\JournalistController::class, 'approve'])->name('journalist.approve');
                Route::post('journalist/articles/{draft}/reject', [Admin\JournalistController::class, 'reject'])->name('journalist.reject');
                Route::post('trivia/stories/{draft}/check', [Admin\TriviaController::class, 'check'])->name('trivia.check')->middleware('throttle:20,1');
                Route::post('trivia/stories/{draft}/approve', [Admin\TriviaController::class, 'approve'])->name('trivia.approve');
                Route::post('trivia/stories/{draft}/reject', [Admin\TriviaController::class, 'reject'])->name('trivia.reject');
                Route::post('topics', [Admin\AiContentController::class, 'storeTopic'])->name('topics.store');
                Route::post('topics/{topic}/reject', [Admin\AiContentController::class, 'rejectTopic'])->name('topics.reject');
            });
            Route::middleware('can:ai.moderation')->group(function () {
                Route::post('decisions/{decision}/override', [Admin\AiController::class, 'override'])->name('decisions.override');
                Route::post('queue', [Admin\RequestQueueController::class, 'store'])->name('queue.store');
                Route::put('queue/{item}', [Admin\RequestQueueController::class, 'update'])->name('queue.update');
                Route::post('queue-health', [Admin\RequestQueueController::class, 'health'])->name('queue.health');
            });
        });

        Route::middleware(['can:monitoring.view', 'module:monitoring'])->controller(Admin\MonitoringController::class)->group(function () {
            Route::get('monitoring', 'index')->name('monitoring');
            Route::post('monitoring', 'run')->name('monitoring.run')->middleware('throttle:6,1');
            Route::get('performance', 'performance')->name('performance');
            Route::middleware('can:system.update')->group(function () {
                Route::post('performance/optimize', 'optimize')->name('performance.optimize')->middleware('throttle:4,1');
                Route::post('performance/clear', 'clear')->name('performance.clear')->middleware('throttle:6,1');
                Route::put('performance/cdn', 'saveCdn')->name('performance.cdn')->middleware('throttle:6,1');
                Route::post('performance/cdn/verify', 'verifyCdn')->name('performance.cdn.verify')->middleware('throttle:6,1');
            });
        });
        Route::middleware('can:backups.manage')->group(function () {
            Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
            Route::post('backups', [Admin\BackupController::class, 'store'])->name('backups.store');
            Route::get('backups/{backup}/download', [Admin\BackupController::class, 'download'])->name('backups.download');
            Route::post('backups/{backup}/offsite', [Admin\BackupController::class, 'offsite'])->name('backups.offsite');
            Route::post('backups/{backup}/restore', [Admin\BackupController::class, 'restore'])->name('backups.restore');
            Route::post('backups-upload', [Admin\BackupController::class, 'upload'])->name('backups.upload');
            Route::delete('backups/{backup}', [Admin\BackupController::class, 'destroy'])->name('backups.destroy');
            Route::post('backups-offsite-test', [Admin\BackupController::class, 'testOffsite'])->name('backups.offsite-test');
        });
        Route::middleware('can:system.update')->group(function () {
            Route::get('system', [Admin\SystemController::class, 'index'])->name('system.index');
            Route::post('system/migrate', [Admin\SystemController::class, 'migrate'])->name('system.migrate');
            Route::post('system/cache', [Admin\SystemController::class, 'clearCache'])->name('system.cache');
            Route::post('system/update', [Admin\SystemController::class, 'update'])->name('system.update');
        });
        Route::middleware('can:api.tokens')->group(function () {
            Route::get('api-tokens', [Admin\ApiTokenController::class, 'index'])->name('api-tokens.index');
            Route::post('api-tokens', [Admin\ApiTokenController::class, 'store'])->name('api-tokens.store');
            Route::delete('api-tokens/{id}', [Admin\ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
        });
    });
});
