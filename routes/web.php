<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AchieverController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\FestivalController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\TributeController;
use App\Http\Middleware\SetSiteLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(SetSiteLocale::class)->group(function () {
    Route::get('/', [HomeController::class, 'index']);
    Route::get('/about', [AboutController::class, 'index']);

    // Events
    Route::get('/events', [EventController::class, 'index']);
    Route::redirect('/event/register', '/events');
    Route::get('/festivals', [FestivalController::class, 'index']);

    // Members
    Route::get('/members', [MemberController::class, 'index']);
    Route::get('/members-details', [MemberController::class, 'members_details']);
    Route::get('/members-detail/{id}', [MemberController::class, 'members_detail'])->whereNumber('id');
    Route::view('/register', 'register');
    Route::view('/registration-success', 'registration-success');

    Route::get('/gallery', [GalleryController::class, 'index']);
    Route::get('/achievers', [AchieverController::class, 'index']);
    Route::get('/tribute', [TributeController::class, 'index']);
    Route::get('/contact', [ContactController::class, 'index']);

    // Downloads
    Route::get('/download', [HomeController::class, 'documentCategories'])->name('documents');
    Route::get('/download/{slug}', [HomeController::class, 'document'])->name('documents.category');
    Route::get('/documents/{id}/download', [HomeController::class, 'download'])->whereNumber('id')->name('documents.download');

    // Public forms, rate limited against spam
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/events', [EventRegistrationController::class, 'storeForm'])->name('event.register');
        Route::post('/tribute', [TributeController::class, 'store']);
        Route::post('/achievers', [AchieverController::class, 'store']);
        Route::post('/contact', [ContactController::class, 'store']);
    });
});
