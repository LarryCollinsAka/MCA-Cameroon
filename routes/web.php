<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Default Language Redirect
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/' . config('app.locale'));

/*
|--------------------------------------------------------------------------
| Public Website
|--------------------------------------------------------------------------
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
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__ . '/settings.php';
