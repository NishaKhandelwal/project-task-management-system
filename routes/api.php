<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectCommentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

Route::name('api.')->middleware('auth:api')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware([
            CheckToken::using('projects:read'),
            CheckToken::using('tasks:read'),
        ])
        ->name('dashboard');

    // Profile and user information
    Route::middleware(CheckToken::using('user:read'))->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/user', fn (Request $request) => $request->user())->name('user');
    });

    Route::middleware(CheckToken::using('user:write'))->group(function () {
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    // Admin user management
    Route::middleware('can:access-admin')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'index'])
            ->middleware(CheckToken::using('user:read'))
            ->name('admin.users.index');
        Route::patch('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->middleware(CheckToken::using('user:write'))
            ->name('admin.users.role.update');
    });

    // Projects and project discussions
    Route::middleware(CheckToken::using('projects:read'))->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/comments', [ProjectCommentController::class, 'index'])
            ->name('projects.comments.index');
    });

    Route::middleware(CheckToken::using('projects:write'))->group(function () {
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::match(['put', 'patch'], '/projects/{project}', [ProjectController::class, 'update'])
            ->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::post('/projects/{project}/comments', [ProjectCommentController::class, 'store'])
            ->name('projects.comments.store');
        Route::put('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'update'])
            ->name('projects.comments.update');
        Route::delete('/projects/{project}/comments/{comment}', [ProjectCommentController::class, 'destroy'])
            ->name('projects.comments.destroy');
    });

    // Tasks and task discussions
    Route::middleware(CheckToken::using('tasks:read'))->group(function () {
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks/new-assignments', [TaskController::class, 'newAssignments'])
            ->name('tasks.assignments');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tasks/{task}/comments', [CommentController::class, 'index'])
            ->name('tasks.comments.index');
    });

    Route::middleware(CheckToken::using('tasks:write'))->group(function () {
        // Names only, so owners can assign tasks.
        Route::get('/assignable-users', fn () => response()->json([
            'assignable_users' => \App\Models\User::orderBy('name')->get(['id', 'name']),
        ]))->name('users.assignable');

        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::match(['put', 'patch'], '/tasks/{task}', [TaskController::class, 'update'])
            ->name('tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

        Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])
            ->name('tasks.comments.store');
        Route::put('/tasks/{task}/comments/{comment}', [CommentController::class, 'update'])
            ->name('tasks.comments.update');
        Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy'])
            ->name('tasks.comments.destroy');
    });
    Route::name('api.')->middleware('auth:api')->group(function () {
        $c = \App\Http\Controllers\Api\AttachmentController::class;

        Route::get('/tasks/{task}/attachments/{attachment}', [$c, 'show'])
            ->middleware(CheckToken::using('tasks:read'));
        Route::post('/tasks/{task}/attachments', [$c, 'store'])
            ->middleware(CheckToken::using('tasks:write'));
        Route::delete('/tasks/{task}/attachments/{attachment}', [$c, 'destroy'])
            ->middleware(CheckToken::using('tasks:write'));
    });
});