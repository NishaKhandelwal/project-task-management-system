
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\taskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\OAuthController;
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Project management
    Route::resource('projects', ProjectController::class);

    // Task management
    Route::resource('tasks', taskController::class);

    // Profile management
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
    // OAuth2 Authorization Code + PKCE
    Route::get('/oauth/start', [OAuthController::class, 'redirect'])
        ->name('oauth.start');

    Route::get('/oauth/callback', [OAuthController::class, 'callback'])
        ->name('oauth.callback');
    Route::get('/oauth/success', [OAuthController::class, 'success'])
        ->name('oauth.success');
    Route::get('/oauth/test-api', [OAuthController::class, 'testApiAccess'])
        ->name('oauth.test-api');
    Route::post('/oauth/refresh', [OAuthController::class, 'refresh'])
        ->name('oauth.refresh');
    Route::post('/oauth/revoke', [OAuthController::class, 'revoke'])
        ->name('oauth.revoke');
    });
    

require __DIR__.'/auth.php';
