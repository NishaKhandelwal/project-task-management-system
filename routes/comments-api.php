<?php

use App\Http\Controllers\Api\CommentController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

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
