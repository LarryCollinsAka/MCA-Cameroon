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

        Route::get('sitemap', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');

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

/*
|--------------------------------------------------------------------------
| CMS administration
|--------------------------------------------------------------------------
|
| Each screen is protected by an explicit permission (default deny).
|
*/

Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    Route::livewire('settings', 'pages::admin.settings')
        ->middleware('can:cms.settings.manage')
        ->name('admin.settings');

    Route::middleware('can:cms.pages.manage')->group(function () {
        Route::livewire('pages', 'pages::admin.pages.index')->name('admin.pages.index');
        Route::livewire('pages/create', 'pages::admin.pages.edit')->name('admin.pages.create');
        Route::livewire('pages/{pageId}/edit', 'pages::admin.pages.edit')->name('admin.pages.edit');
    });

    Route::middleware('can:cms.posts.manage')->group(function () {
        Route::livewire('posts', 'pages::admin.posts.index')->name('admin.posts.index');
        Route::livewire('posts/create', 'pages::admin.posts.edit')->name('admin.posts.create');
        Route::livewire('posts/{postId}/edit', 'pages::admin.posts.edit')->name('admin.posts.edit');
    });

    Route::livewire('media', 'pages::admin.media.index')
        ->middleware('can:cms.media.manage')
        ->name('admin.media.index');

    Route::middleware('can:cms.menus.manage')->group(function () {
        Route::livewire('menus', 'pages::admin.menus.index')
            ->name('admin.menus.index');

        Route::livewire('menus/{menuId}', 'pages::admin.menus.edit')
            ->name('admin.menus.edit');
    });

    Route::livewire('languages', 'pages::admin.languages.index')
        ->middleware('can:cms.languages.manage')
        ->name('admin.languages.index');

    Route::middleware('can:cms.users.manage')->group(function () {
        Route::livewire('users', 'pages::admin.users.index')
            ->name('admin.users.index');

        Route::livewire('users/create', 'pages::admin.users.edit')
            ->name('admin.users.create');

        Route::livewire('users/{userId}', 'pages::admin.users.edit')
            ->name('admin.users.edit');
    });

    Route::livewire('roles', 'pages::admin.roles.index')
        ->middleware('can:cms.roles.manage')
        ->name('admin.roles.index');
});

require __DIR__.'/settings.php';
