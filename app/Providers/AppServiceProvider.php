<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Carbon\CarbonInterval;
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
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::authorizationView('oauth.authorize');

        Passport::tokensCan([
            'user:read' => 'View your account information.',
            'user:write' => 'Update your account information and password.',
            'projects:read' => 'View your projects.',
            'projects:write' => 'Create, update and delete your projects.',
            'tasks:read' => 'View your tasks.',
            'tasks:write' => 'Create, update and delete your tasks.',
        ]);
        Passport::tokensExpireIn(CarbonInterval::minutes(5));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
    }
}
