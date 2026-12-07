<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
| Public site
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/journeys', [JourneyController::class, 'index'])->name('journeys.index');
Route::get('/journeys/{slug}', [JourneyController::class, 'show'])->name('journeys.show');

Route::get('/experiences', [ExperienceController::class, 'index'])->name('experiences.index');
Route::get('/experiences/theme/{slug}', [ExperienceController::class, 'theme'])->name('experiences.theme');
Route::get('/experiences/{slug}', [ExperienceController::class, 'show'])->name('experiences.show');

Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.show');

Route::get('/plan-your-trip', [PlannerController::class, 'show'])->name('planner');

Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
Route::get('/journal/category/{slug}', [JournalController::class, 'category'])->name('journal.category');
Route::get('/journal/tag/{slug}', [JournalController::class, 'tag'])->name('journal.tag');

Route::post('/enquire', [LeadController::class, 'store'])->name('leads.store');

// Payments: private links created in the admin (/admin/payments). Never indexed.
Route::prefix('pay/{token}')->name('pay.')->middleware('throttle:30,1')->group(function () {
    Route::get('/', [PaymentController::class, 'show'])->name('show');
    Route::post('razorpay/order', [PaymentController::class, 'razorpayOrder'])->name('razorpay.order');
    Route::post('razorpay/verify', [PaymentController::class, 'razorpayVerify'])->name('razorpay.verify');
    Route::post('paypal/order', [PaymentController::class, 'paypalOrder'])->name('paypal.order');
    Route::post('paypal/capture', [PaymentController::class, 'paypalCapture'])->name('paypal.capture');
});
Route::post('/webhooks/razorpay', [WebhookController::class, 'razorpay'])->middleware('throttle:120,1')->name('webhooks.razorpay');
Route::post('/webhooks/paypal', [WebhookController::class, 'paypal'])->middleware('throttle:120,1')->name('webhooks.paypal');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
Route::get('/feed', [SeoController::class, 'feed'])->name('feed');

/*
| Admin
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('leads', [Admin\LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/export', [Admin\LeadController::class, 'export'])->name('leads.export');
        Route::get('leads/{lead}', [Admin\LeadController::class, 'show'])->name('leads.show');
        Route::put('leads/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [Admin\LeadController::class, 'destroy'])->name('leads.destroy');

        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/create', [Admin\PaymentController::class, 'create'])->name('payments.create');
        Route::post('payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/resend', [Admin\PaymentController::class, 'resend'])->name('payments.resend');
        Route::post('payments/{payment}/extend', [Admin\PaymentController::class, 'extend'])->name('payments.extend');
        Route::post('payments/{payment}/cancel', [Admin\PaymentController::class, 'cancel'])->name('payments.cancel');
        Route::post('payments/{payment}/offline', [Admin\PaymentController::class, 'recordOffline'])->name('payments.offline');

        Route::post('upload', [Admin\UploadController::class, 'store'])->name('upload');
        Route::get('media', [Admin\UploadController::class, 'index'])->name('media');

        Route::get('tools', [Admin\ToolsController::class, 'index'])->name('tools');
        Route::post('tools/missing/{log}', [Admin\ToolsController::class, 'mapMissing'])->name('tools.map');
        Route::delete('tools/missing/{log}', [Admin\ToolsController::class, 'ignoreMissing'])->name('tools.ignore');
        Route::post('tools/cache', [Admin\ToolsController::class, 'clearCache'])->name('tools.cache');

        Route::middleware('admin:full')->group(function () {
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        });

        Route::get('{resource}', [Admin\ResourceController::class, 'index'])->name('resources.index');
        Route::get('{resource}/create', [Admin\ResourceController::class, 'create'])->name('resources.create');
        Route::post('{resource}', [Admin\ResourceController::class, 'store'])->name('resources.store');
        Route::get('{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->whereNumber('id')->name('resources.edit');
        Route::put('{resource}/{id}', [Admin\ResourceController::class, 'update'])->whereNumber('id')->name('resources.update');
        Route::delete('{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->whereNumber('id')->name('resources.destroy');
    });
});

/*
| Root-level slugs: legacy journal URLs (indiachalk.com/{post-slug}/) and CMS pages
| like /about-us, /contact-us, /faq. Must stay last.
*/
Route::get('/{slug}', [JournalController::class, 'resolve'])
    ->where('slug', '[A-Za-z0-9\-_%]+')
    ->name('post.show');
