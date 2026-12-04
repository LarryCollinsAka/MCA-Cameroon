<?php

use App\Http\Middleware\RedirectToPreferredLocale;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Default Language Resolution
|--------------------------------------------------------------------------
|
| Visitors accessing the root URL are redirected to the language selected
| by their saved preference, browser settings or application fallback.
|
*/

Route::get('/', function () {
    // The language middleware handles this request before this callback.
    return redirect('/en');
})->middleware(RedirectToPreferredLocale::class)->name('home');

/*
|--------------------------------------------------------------------------
| Public Website
|--------------------------------------------------------------------------
|
| Public pages use language-prefixed URLs.
| The SetLocale middleware activates the language specified in the URL.
|
*/

Route::prefix('{locale}')
    ->where(['locale' => 'en|fr'])
    ->middleware(SetLocale::class)
    ->group(function () {

        Route::view('/', 'pages.public.home')
            ->name('public.home');
    });

/*
|--------------------------------------------------------------------------
| Authenticated Application
|--------------------------------------------------------------------------
|
| The administrative workspace remains outside the public locale routes.
|
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__ . '/settings.php';