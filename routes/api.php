<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ProjectCommentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\OAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

Route::name('api.')->group(function () {

    // API authentication
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:api')->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware([
                CheckToken::using('projects:read'),
                CheckToken::using('tasks:read'),
            ])
            ->name('dashboard');

        // Logout
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');

        // OAuth token management
        Route::post('/oauth/refresh', [OAuthController::class, 'refresh'])
            ->name('oauth.refresh');

        Route::post('/oauth/revoke', [OAuthController::class, 'revoke'])
            ->name('oauth.revoke');

        // Profile: read permission
        Route::get('/profile', [ProfileController::class, 'show'])
            ->middleware(CheckToken::using('user:read'))
            ->name('profile.show');

        // Profile: write permission
        Route::middleware(CheckToken::using('user:write'))->group(function () {

            Route::put('/profile', [ProfileController::class, 'update'])
                ->name('profile.update');

            Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
                ->name('profile.password.update');

            Route::delete('/profile', [ProfileController::class, 'destroy'])
                ->name('profile.destroy');
        });

        // User information
        Route::get('/user', function (Request $request) {
            return $request->user();
        })
            ->middleware(CheckToken::using('user:read'))
            ->name('user');

        // Admin user management
        Route::get('/admin/users', [AdminUserController::class, 'index'])
            ->middleware([
                'can:access-admin',
                CheckToken::using('user:read'),
            ])
            ->name('admin.users.index');

        Route::patch('/admin/users/{user}/role', [
            AdminUserController::class,
            'updateRole',
        ])
            ->middleware([
                'can:access-admin',
                CheckToken::using('user:write'),
            ])
            ->name('admin.users.role.update');

        // Project read operations
        Route::middleware(CheckToken::using('projects:read'))->group(function () {

            Route::get('/projects', [ProjectController::class, 'index'])
                ->name('projects.index');

            Route::get('/projects/{project}', [ProjectController::class, 'show'])
                ->name('projects.show');
        });

        // Project write operations
        Route::middleware(CheckToken::using('projects:write'))->group(function () {

            Route::post('/projects', [ProjectController::class, 'store'])
                ->name('projects.store');

            Route::put('/projects/{project}', [ProjectController::class, 'update'])
                ->name('projects.update');

            Route::patch('/projects/{project}', [ProjectController::class, 'update'])
                ->name('projects.update');

            Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
                ->name('projects.destroy');
        });

        // Task read operations
        Route::middleware(CheckToken::using('tasks:read'))->group(function () {

            Route::get('/tasks', [TaskController::class, 'index'])
                ->name('tasks.index');

            Route::get('/tasks/{task}', [TaskController::class, 'show'])
                ->name('tasks.show');
        });

        // Names only, so owners can assign tasks.
        Route::get('/assignable-users', fn () => response()->json([
            'assignable_users' => \App\Models\User::orderBy('name')->get(['id', 'name']),
        ]))->middleware(CheckToken::using('tasks:write'))->name('users.assignable');

        // Task write operations
        Route::middleware(CheckToken::using('tasks:write'))->group(function () {

            Route::post('/tasks', [TaskController::class, 'store'])
                ->name('tasks.store');

            Route::put('/tasks/{task}', [TaskController::class, 'update'])
                ->name('tasks.update');

            Route::patch('/tasks/{task}', [TaskController::class, 'update'])
                ->name('tasks.update');

            Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
                ->name('tasks.destroy');
        });
    });
});

// Comments
Route::name('api.')->middleware('auth:api')->group(function () {
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index'])
        ->middleware(CheckToken::using('tasks:read'))
        ->name('tasks.comments.index');

    Route::middleware(CheckToken::using('tasks:write'))->group(function () {
        Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])
            ->name('tasks.comments.store');
        Route::put('/tasks/{task}/comments/{comment}', [CommentController::class, 'update'])
            ->name('tasks.comments.update');
        Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy'])
            ->name('tasks.comments.destroy');
    });
});

Route::name('api.')->middleware('auth:api')->group(function () {
    Route::get('/projects/{project}/comments', [ProjectCommentController::class, 'index'])
        ->middleware(CheckToken::using('projects:read'))
        ->name('projects.comments.index');

    Route::middleware(CheckToken::using('projects:write'))->group(function () {
        Route::post('/projects/{project}/comments', [ProjectCommentController::class, 'store'])
            ->name('projects.comments.store');
        Route::put('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'update'])
            ->name('projects.comments.update');
        Route::delete('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'destroy'])
            ->name('projects.comments.destroy');
    });
});
