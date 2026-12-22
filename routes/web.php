<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccumulatorController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\BookmakerOfferController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StaticController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [StaticController::class, 'about'])->name('about');
Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis');
// Lasting hub pages that link every fixture page. Registered before the slug
// route, which would otherwise swallow "archive".
Route::get('/analysis/archive', [AnalysisController::class, 'archive'])->name('analysis.archive');
Route::get('/analysis/day/{date}', [AnalysisController::class, 'day'])
    ->where('date', '\d{4}-\d{2}-\d{2}')
    ->name('analysis.day');
// One permanent page per fixture, e.g. /analysis/man-city-vs-fulham-2026-11-21.
Route::get('/analysis/{slug}', [AnalysisController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('analysis.show');
Route::get('/league/{slug}', [AnalysisController::class, 'league'])->where('slug', '[a-z0-9-]+')->name('league');
Route::get('/combos', [AccumulatorController::class, 'index'])->name('combos');
Route::get('/results', [ResultsController::class, 'index'])->name('results');
Route::get('/disclaimer', [StaticController::class, 'disclaimer'])->name('disclaimer');
Route::get('/privacy-policy', [StaticController::class, 'privacy'])->name('privacy');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Member accounts. None of these are page-cached (see CachePublicPage's allow list).
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    // Token and email stay in the query string: our own page tracking stores the path.
    Route::view('/reset-password', 'auth.reset')->name('password.reset');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AccountController::class, 'login'])->name('login.store');
        Route::post('/register', [AccountController::class, 'register'])->name('register.store');
        Route::post('/forgot-password', [AccountController::class, 'sendResetLink'])->name('password.email');
        Route::post('/reset-password', [AccountController::class, 'resetPassword'])->name('password.update');
    });
});
// Visitors get the page that explains membership; logged-in members get their own page.
Route::get('/members', [AccountController::class, 'show'])->middleware('cache.headers:private;no_store')->name('account');
Route::redirect('/account', '/members');
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
// IndexNow ownership proof: the key file search engines fetch to verify a submission.
Route::get('/{indexnowKey}.txt', function (string $indexnowKey) {
    abort_unless(hash_equals((string) config('lsa.indexnow_key'), $indexnowKey), 404);
    return response($indexnowKey, 200)->header('Content-Type', 'text/plain');
})->where('indexnowKey', '[A-Za-z0-9-]{8,128}')->name('indexnow.key');

// Affiliate click-through — counts the click, then redirects to the real bookmaker URL.
Route::get('/go/{slug}', [BookmakerOfferController::class, 'go'])->name('offer.go');
