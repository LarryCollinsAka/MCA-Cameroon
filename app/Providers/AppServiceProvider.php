<?php

namespace App\Providers;

use App\Listeners\ActivatePendingAccount;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use App\Models\Passkey as AppPasskey;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use App\Services\Cms\ContentResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Passkeys;
use App\Models\PersonalAccessToken as AppPersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        // Use the application UUID-compatible authentication models.
        Passkeys::usePasskeyModel(AppPasskey::class);
        Sanctum::usePersonalAccessTokenModel(AppPersonalAccessToken::class);

        $this->configureDefaults();

        // Public views receive their menus, settings and languages from the CMS.
        View::composer(['layouts.public', 'pages.public.*'], function ($view): void {
            $view->with('chrome', app(ContentResolver::class)->chrome(app()->getLocale()));
        });

        Event::listen(PasswordReset::class, ActivatePendingAccount::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn(): ?Password => app()->isProduction()
                ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
                : null,
        );
    }
}
