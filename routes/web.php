<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\taskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'can:access-admin', 'oauth.session'])->group(function () {

    Route::get('/admin', [AdminController::class, 'index'])
        ->name('admin.index');

    Route::patch('/admin/users/{user}/role', [
        AdminController::class,
        'updateUserRole',
    ])->name('admin.users.role.update');
    
});


/*
|--------------------------------------------------------------------------
| Public OAuth routes
|--------------------------------------------------------------------------
*/

Route::get('/oauth/start', [OAuthController::class, 'redirect'])
    ->name('oauth.start');

Route::get('/oauth/callback', [OAuthController::class, 'callback'])
    ->name('oauth.callback');

/*
|--------------------------------------------------------------------------
| Protected application routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'oauth.session'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::resource('projects', ProjectController::class);

    Route::resource('tasks', taskController::class);

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/oauth/success', [OAuthController::class, 'success'])
        ->name('oauth.success');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::post('/oauth/refresh', [OAuthController::class, 'refresh'])
        ->name('oauth.refresh');

    Route::post('/oauth/revoke', [OAuthController::class, 'revoke'])
        ->name('oauth.revoke');
});

require __DIR__.'/auth.php';
require __DIR__.'/comments-web.php';