<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProjectCommentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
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

    Route::post('/tasks/new-assignments', [TaskController::class, 'newAssignments'])
        ->name('tasks.assignments');

    Route::resource('tasks', TaskController::class);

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

// Comments
Route::middleware(['auth', 'oauth.session'])->group(function () {
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index'])
        ->name('tasks.comments.index');
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])
        ->name('tasks.comments.store');
    Route::put('/tasks/{task}/comments/{comment}', [CommentController::class, 'update'])
        ->name('tasks.comments.update');
    Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy'])
        ->name('tasks.comments.destroy');
});

Route::middleware(['auth', 'oauth.session'])->group(function () {
    Route::get('/projects/{project}/comments', [ProjectCommentController::class, 'index'])
        ->name('projects.comments.index');
    Route::post('/projects/{project}/comments', [ProjectCommentController::class, 'store'])
        ->name('projects.comments.store');
    Route::put('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'update'])
        ->name('projects.comments.update');
    Route::delete('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'destroy'])
        ->name('projects.comments.destroy');
});
Route::middleware(['auth', 'oauth.session'])->group(function () {
    $c = \App\Http\Controllers\AttachmentController::class;

    Route::post('/tasks/{task}/attachments', [$c, 'store'])->name('tasks.attachments.store');
    Route::get('/tasks/{task}/attachments/{attachment}', [$c, 'show'])->name('tasks.attachments.show');
    Route::delete('/tasks/{task}/attachments/{attachment}', [$c, 'destroy'])->name('tasks.attachments.destroy');
    Route::get('/tasks/{task}/attachments', [$c, 'index'])->name('tasks.attachments.index');
});
