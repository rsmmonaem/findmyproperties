<?php

declare(strict_types=1);

use App\Modules\Marketplace\Http\Controllers\HomeController;
use App\Modules\Marketplace\Http\Controllers\ListingController;
use App\Modules\Marketplace\Http\Controllers\PropertyEnquiryController;
use App\Modules\Marketplace\Http\Controllers\PropertyReportController;
use App\Modules\Marketplace\Http\Controllers\PublicRequirementController;
use App\Modules\SavedAlerts\Http\Controllers\SavedPropertyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/properties', [ListingController::class, 'index'])->name('listings.index');

Route::get('/listings', function (Request $request) {
    return redirect()->route('listings.index', $request->query(), 301);
});

Route::get('/properties/{property:slug}', [ListingController::class, 'show'])->name('listings.show');

Route::post('/properties/{property:slug}/enquire', [PropertyEnquiryController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('listings.enquire');

Route::post('/properties/{property}/save', [SavedPropertyController::class, 'toggle'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('listings.save');

Route::post('/properties/{property}/report', [PropertyReportController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('listings.report');

Route::post('/appraisal-enquiry', [PropertyEnquiryController::class, 'storeAppraisal'])
    ->middleware('throttle:15,1')
    ->name('marketplace.appraisal');

Route::get('/saved', [SavedPropertyController::class, 'index'])
    ->middleware('auth')
    ->name('saved.index');

Route::get('/requirements', [PublicRequirementController::class, 'index'])->name('requirements.index');

Route::post('/requirements', [PublicRequirementController::class, 'store'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('requirements.store');
