<?php

use App\Modules\Admin\Controllers\AdminCommissionController;
use App\Modules\Admin\Controllers\AdminDashboardController;
use App\Modules\Admin\Controllers\AdminGtmController;
use App\Modules\Admin\Controllers\AdminListingModerationController;
use App\Modules\Admin\Controllers\AdminNativeAdController;
use App\Modules\Admin\Controllers\AdminOrganizationController;
use App\Modules\Admin\Controllers\AdminReportController;
use App\Modules\Admin\Controllers\AdminSettingsController;
use App\Modules\Admin\Controllers\AdminTaxonomyController;
use App\Modules\Admin\Controllers\AdminTransactionController;
use App\Modules\Admin\Controllers\AdminUserController;
use App\Modules\Admin\Controllers\AdminVerificationController;
use App\Modules\Admin\Middleware\EnsurePlatformAdmin;
use App\Modules\AiAssistant\Contracts\AiAssistantServiceInterface;
use App\Modules\AiAssistant\Controllers\AiSuggestController;
use App\Modules\AiAssistant\Services\RuleBasedAiProvider;
use App\Modules\Analytics\Controllers\AnalyticsEventController;
use App\Modules\AuditSecurity\Controllers\AuditSecurityController;
use App\Modules\Billing\Controllers\AdminSubscriptionsController;
use App\Modules\NativeAds\Controllers\AdTrackingController;
use App\Modules\NativeAds\Controllers\AdvertiserCampaignController;
use App\Modules\Notifications\Controllers\NotificationCenterController;
use App\Modules\SeoContent\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

app()->bindIf(AiAssistantServiceInterface::class, RuleBasedAiProvider::class);

/*
|--------------------------------------------------------------------------
| Platform Admin & Governance Control Panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', EnsurePlatformAdmin::class])
    ->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('index');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/api/charts', [AdminDashboardController::class, 'chartData'])->name('api.charts');
        Route::get('/api/export', [AdminDashboardController::class, 'exportCsv'])->name('api.export');

        Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions/{transaction}/reverse', [AdminTransactionController::class, 'reverse'])->name('transactions.reverse');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
        Route::patch('/settings/{setting}', [AdminSettingsController::class, 'updateSetting'])->name('settings.update');
        Route::patch('/feature-flags/{flag}', [AdminSettingsController::class, 'toggleFlag'])->name('feature-flags.toggle');

        Route::get('/gtm', [AdminGtmController::class, 'index'])->name('gtm.index');
        Route::patch('/gtm/{config}', [AdminGtmController::class, 'update'])->name('gtm.update');

        Route::get('/listings', [AdminListingModerationController::class, 'index'])->name('listings.index');
        Route::patch('/listings/{property}/moderate', [AdminListingModerationController::class, 'moderate'])->name('listings.moderate');

        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
        Route::patch('/verifications/{verification}', [AdminVerificationController::class, 'update'])->name('verifications.update');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::patch('/users-terms', [AdminUserController::class, 'updateTerms'])->name('users.terms.update');

        Route::get('/organizations', [AdminOrganizationController::class, 'index'])->name('organizations.index');
        Route::patch('/organizations/{organization}/status', [AdminOrganizationController::class, 'updateStatus'])->name('organizations.status');

        Route::get('/taxonomy', [AdminTaxonomyController::class, 'index'])->name('taxonomy.index');
        Route::post('/taxonomy/categories', [AdminTaxonomyController::class, 'storeCategory'])->name('taxonomy.categories.store');
        Route::patch('/taxonomy/categories/{category}', [AdminTaxonomyController::class, 'updateCategory'])->name('taxonomy.categories.update');
        Route::post('/taxonomy/areas', [AdminTaxonomyController::class, 'storeArea'])->name('taxonomy.areas.store');
        Route::patch('/taxonomy/areas/{area}', [AdminTaxonomyController::class, 'updateArea'])->name('taxonomy.areas.update');

        Route::get('/ads', [AdminNativeAdController::class, 'index'])->name('ads.index');
        Route::patch('/ads/{campaign}/status', [AdminNativeAdController::class, 'updateStatus'])->name('ads.status');

        Route::get('/commissions', [AdminCommissionController::class, 'index'])->name('commissions.index');
        Route::patch('/commissions/{ledger}/approve', [AdminCommissionController::class, 'approve'])->name('commissions.approve');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::patch('/reports/{report}', [AdminReportController::class, 'update'])->name('reports.update');

        Route::get('/subscriptions', [AdminSubscriptionsController::class, 'index'])->name('subscriptions.index');
        Route::patch('/subscriptions/plans/{plan}', [AdminSubscriptionsController::class, 'updatePlan'])->name('subscriptions.plans.update');

        Route::get('/audit-logs', [AuditSecurityController::class, 'index'])->name('audit-logs.index');
    });

/*
|--------------------------------------------------------------------------
| Internal Native Advertising Engine (Zero Google AdSense)
|--------------------------------------------------------------------------
*/
Route::prefix('ads')
    ->name('ads.')
    ->group(function (): void {
        Route::middleware('auth')->group(function (): void {
            Route::get('/campaigns', [AdvertiserCampaignController::class, 'index'])->name('campaigns.index');
            Route::post('/campaigns', [AdvertiserCampaignController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('campaigns.store');
            Route::patch('/campaigns/{campaign}/toggle', [AdvertiserCampaignController::class, 'toggle'])->name('campaigns.toggle');
        });

        Route::post('/impression', [AdTrackingController::class, 'impression'])
            ->middleware('throttle:120,1')
            ->name('impression');
        Route::get('/click/{creative}', [AdTrackingController::class, 'click'])
            ->middleware('throttle:120,1')
            ->name('click');
    });

/*
|--------------------------------------------------------------------------
| Authenticated Notification Center
|--------------------------------------------------------------------------
*/
Route::middleware('auth')
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationCenterController::class, 'index'])->name('index');
        Route::patch('/read-all', [NotificationCenterController::class, 'markAllRead'])->name('read_all');
        Route::patch('/{id}/read', [NotificationCenterController::class, 'markRead'])->name('read');
    });

/*
|--------------------------------------------------------------------------
| First-Party Analytics (Zero PII) & AI Assistant API
|--------------------------------------------------------------------------
*/
Route::post('/api/analytics/event', [AnalyticsEventController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('api.analytics.event');

Route::post('/api/analytics/consent', [AnalyticsEventController::class, 'storeConsent'])
    ->middleware('throttle:60,1')
    ->name('api.analytics.consent');

Route::post('/api/ai/suggest', [AiSuggestController::class, 'suggest'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('api.ai.suggest');

/*
|--------------------------------------------------------------------------
| Dynamic SEO Endpoints
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
