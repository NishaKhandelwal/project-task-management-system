<?php

namespace App\Providers;

use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Admin authorization Gate
        Gate::define('access-admin', function ($user) {
            return $user->role === 'admin';
        });
        Gate::define('access-user', function ($user) {
            return $user->role === 'user';
        });

        // Passport configuration
        Passport::authorizationView('oauth.authorize');

        Passport::tokensCan([
            'user:read' => 'View your account information.',
            'user:write' => 'Update your account information and password.',
            'projects:read' => 'View your projects.',
            'projects:write' => 'Create, update and delete your projects.',
            'tasks:read' => 'View your tasks.',
            'tasks:write' => 'Create, update and delete your tasks.',
            'users:read' => 'View all registered users.',
            'users:write' => 'Manage user roles.',
        ]);

        Passport::tokensExpireIn(CarbonInterval::minutes(5));
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
    }
}
