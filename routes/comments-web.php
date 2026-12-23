<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProjectCommentController;
use Illuminate\Support\Facades\Route;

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
