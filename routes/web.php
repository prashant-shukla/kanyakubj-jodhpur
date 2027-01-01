<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AchieverController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\FestivalController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MemberAccountController;
use App\Http\Controllers\MemberAlertController;
use App\Http\Controllers\MemberCardController;
use App\Http\Controllers\MemberConnectController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberDirectoryController;
use App\Http\Controllers\MemberEventController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\TributeController;
use App\Http\Middleware\FeatureOn;
use App\Http\Middleware\MemberLogin;
use App\Http\Middleware\SetSiteLocale;
use Illuminate\Support\Facades\Route;

// Payment news from Cashfree, checked by signature
Route::post('/payments/cashfree/webhook', [MembershipController::class, 'webhook'])->middleware('throttle:300,1');

// Members and admins both look at these, each with their own login; the controller checks who may
Route::get('/matrimonial-photo/{id}/{key?}', [MatchController::class, 'photo'])->whereNumber('id')->middleware(FeatureOn::class.':matrimonial');
Route::get('/business-photo/{id}', [BusinessController::class, 'photo'])->whereNumber('id')->middleware(FeatureOn::class.':business');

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

    // Terms, privacy and refunds; the wording is in views/policy, one file for each language
    foreach (['terms', 'privacy', 'refund'] as $page) {
        Route::view("/$page", 'policy', ['page' => $page]);
    }

    // The QR code on membership cards. Printed cards carry this address, so it must not change.
    Route::get('/card/{number}/{code}', MemberCardController::class)->middleware('throttle:60,1');

    // Business directory
    Route::middleware(FeatureOn::class.':business')->group(function () {
        Route::get('/business', [BusinessController::class, 'index']);
        Route::get('/business/{id}', [BusinessController::class, 'show'])->whereNumber('id');
    });

    Route::get('/registration-success', [MemberAccountController::class, 'registered']);
    Route::get('/registration-success/pdf', [MemberAccountController::class, 'registeredPdf'])->middleware('throttle:20,1');

    // Links inside emails, checked by signature
    Route::get('/alerts/{id}/{action}', [MemberAlertController::class, 'show'])->whereNumber('id')->whereIn('action', ['confirm', 'off'])->middleware('throttle:60,1')->name('alerts');
    Route::post('/alerts/{id}/{action}', [MemberAlertController::class, 'apply'])->whereNumber('id')->whereIn('action', ['confirm', 'off'])->middleware('throttle:60,1');

    // Member login
    Route::get('/login', [MemberAccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [MemberAccountController::class, 'login'])->middleware('throttle:20,1');
    Route::post('/logout', [MemberAccountController::class, 'logout']);
    Route::middleware(MemberLogin::class)->group(function () {
        Route::get('/account', [MemberAccountController::class, 'account']);
        Route::get('/account/pdf', [MemberAccountController::class, 'accountPdf'])->middleware('throttle:20,1');
        Route::get('/account/card', [MemberAccountController::class, 'card'])->middleware('throttle:20,1');
        Route::get('/account/edit', [MemberAccountController::class, 'edit']);
        Route::post('/account/edit/withdraw', [MemberAccountController::class, 'withdraw']);
        Route::post('/account/sharing', [MemberAccountController::class, 'sharing']);
        Route::post('/account/alerts', [MemberAlertController::class, 'save'])->middleware('throttle:20,1');
        Route::post('/account/alerts/resend', [MemberAlertController::class, 'resend'])->middleware('throttle:10,1');
        Route::get('/account/members', [MemberDirectoryController::class, 'index']);
        Route::get('/account/members/{id}', [MemberDirectoryController::class, 'show'])->whereNumber('id');
        Route::get('/account/members/{id}/contact', [MemberDirectoryController::class, 'contact'])->whereNumber('id');
        Route::post('/account/members/{id}/follow', [MemberConnectController::class, 'follow'])->whereNumber('id')->middleware('throttle:60,1');
        Route::post('/account/members/{id}/number', [MemberConnectController::class, 'askNumber'])->whereNumber('id')->middleware('throttle:10,1');
        Route::post('/account/members/{id}/block', [MemberConnectController::class, 'block'])->whereNumber('id')->middleware('throttle:30,1');
        Route::get('/account/messages', [MemberConnectController::class, 'inbox']);
        Route::get('/account/messages/{id}', [MemberConnectController::class, 'conversation'])->whereNumber('id');
        Route::post('/account/messages/{id}', [MemberConnectController::class, 'send'])->whereNumber('id')->middleware('throttle:20,1');
        Route::post('/account/number-requests/{link}', [MemberConnectController::class, 'answerNumber'])->whereNumber('link');
        Route::middleware(FeatureOn::class.':matrimonial')->group(function () {
            Route::get('/account/matrimonial', [MatchController::class, 'index']);
            Route::get('/account/matrimonial/mine', [MatchController::class, 'mine']);
            Route::get('/account/matrimonial/new', [MatchController::class, 'form']);
            Route::post('/account/matrimonial/new', [MatchController::class, 'save'])->middleware('throttle:20,1');
            Route::post('/account/matrimonial/star', [MatchController::class, 'star'])->middleware('throttle:30,1');
            Route::get('/account/matrimonial/{id}', [MatchController::class, 'show'])->whereNumber('id');
            Route::get('/account/matrimonial/{id}/edit', [MatchController::class, 'form'])->whereNumber('id');
            Route::post('/account/matrimonial/{id}/edit', [MatchController::class, 'save'])->whereNumber('id')->middleware('throttle:20,1');
            Route::post('/account/matrimonial/{id}/change', [MatchController::class, 'change'])->whereNumber('id');
            Route::post('/account/matrimonial/{id}/interest', [MatchController::class, 'interest'])->whereNumber('id')->middleware('throttle:20,1');
            Route::post('/account/matrimonial/{id}/mark', [MatchController::class, 'mark'])->whereNumber('id')->middleware('throttle:60,1');
            Route::post('/account/matrimonial/{id}/report', [MatchController::class, 'report'])->whereNumber('id')->middleware('throttle:10,1');
            Route::get('/account/matrimonial/{id}/biodata', [MatchController::class, 'biodata'])->whereNumber('id')->middleware('throttle:20,1');
            Route::post('/account/matrimonial/interests/{id}', [MatchController::class, 'answer'])->whereNumber('id');
        });
        Route::middleware(FeatureOn::class.':business')->group(function () {
            Route::get('/account/business', [BusinessController::class, 'mine']);
            Route::get('/account/business/new', [BusinessController::class, 'form']);
            Route::post('/account/business/new', [BusinessController::class, 'save'])->middleware('throttle:20,1');
            Route::get('/account/business/{id}/edit', [BusinessController::class, 'form'])->whereNumber('id');
            Route::post('/account/business/{id}/edit', [BusinessController::class, 'save'])->whereNumber('id')->middleware('throttle:20,1');
            Route::post('/account/business/{id}/change', [BusinessController::class, 'change'])->whereNumber('id');
        });
        Route::get('/account/membership', [MembershipController::class, 'index']);
        Route::post('/account/membership', [MembershipController::class, 'start'])->middleware('throttle:10,1');
        Route::get('/account/membership/pay/{order}', [MembershipController::class, 'pay']);
        Route::get('/account/membership/return', [MembershipController::class, 'returned'])->middleware('throttle:30,1');
        Route::get('/account/membership/receipt/{order}', [MembershipController::class, 'receipt'])->middleware('throttle:20,1');
        Route::get('/account/events', [MemberEventController::class, 'index']);
        Route::get('/account/events/{event}/calendar', [MemberEventController::class, 'calendar']);
        Route::post('/account/events/{event}', [MemberEventController::class, 'answer'])->middleware('throttle:30,1');
        Route::get('/account/password', [MemberAccountController::class, 'passwordForm']);
        Route::post('/account/password', [MemberAccountController::class, 'updatePassword'])->middleware('throttle:10,1');
    });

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
