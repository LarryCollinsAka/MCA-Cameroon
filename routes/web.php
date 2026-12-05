<?php

use App\Http\Controllers\Public\PublicSiteController;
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
| Public Website (CMS-fed)
|--------------------------------------------------------------------------
|
| Public pages use language-prefixed URLs. The SetLocale middleware checks
| the prefix against the ACTIVE languages stored in the database.
|
| Every page, post, menu, block and setting rendered here comes from the
| CMS tables through App\Services\Cms\ContentResolver.
|
| Order matters: fixed sections first, the page catch-all last.
|
*/

Route::prefix('{locale}')
    ->where(['locale' => '[a-z]{2,3}'])
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');

        Route::get('news', [PublicSiteController::class, 'newsIndex'])->name('public.news.index');
        Route::get('news/{slug}', [PublicSiteController::class, 'newsShow'])->name('public.news.show');

        Route::get('blog', [PublicSiteController::class, 'blogIndex'])->name('public.blog.index');
        Route::get('blog/{slug}', [PublicSiteController::class, 'blogShow'])->name('public.blog.show');

        // Slugs may be nested, e.g. about/governance.
        Route::get('{path}', [PublicSiteController::class, 'page'])
            ->where('path', '.+')
            ->name('public.page');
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

require __DIR__.'/settings.php';
