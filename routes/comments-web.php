<?php

use App\Http\Controllers\CommentController;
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
