<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\QaController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,15');

Route::get('/posts/published', [PostController::class, 'published']);
Route::get('/posts/slug/{slug}', [PostController::class, 'showBySlug']);

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:8,10');

Route::post('/analytics/visit', [AnalyticsController::class, 'track'])->middleware('throttle:120,1');

Route::get('/questions', [QaController::class, 'index']);
Route::get('/questions/{id}', [QaController::class, 'show']);
Route::post('/questions', [QaController::class, 'store'])->middleware('throttle:10,10');
Route::post('/questions/{id}/answers', [QaController::class, 'storeAnswer'])->middleware('throttle:20,10');
Route::post('/questions/{id}/answers/{answerId}/comments', [QaController::class, 'storeComment'])->middleware('throttle:30,10');
Route::post('/questions/{id}/vote', [QaController::class, 'voteQuestion'])->middleware('throttle:60,10');
Route::post('/questions/{id}/answers/{answerId}/vote', [QaController::class, 'voteAnswer'])->middleware('throttle:60,10');

Route::middleware('admin.jwt')->group(function () {
    Route::get('/posts', [PostController::class, 'index']);
    Route::post('/posts', [PostController::class, 'store']);
    Route::get('/posts/{id}', [PostController::class, 'show']);
    Route::put('/posts/{id}', [PostController::class, 'update']);
    Route::delete('/posts/{id}', [PostController::class, 'destroy']);

    Route::get('/media', [MediaController::class, 'index']);
    Route::post('/media/upload', [MediaController::class, 'upload']);
    Route::get('/media/{id}', [MediaController::class, 'show']);
    Route::patch('/media/{id}', [MediaController::class, 'update']);
    Route::put('/media/{id}', [MediaController::class, 'update']);
    Route::delete('/media/{id}', [MediaController::class, 'destroy']);

    Route::get('/contact', [ContactController::class, 'index']);
    Route::get('/contact/{id}', [ContactController::class, 'show']);
    Route::post('/contact/{id}/read', [ContactController::class, 'markRead']);
    Route::delete('/contact/{id}', [ContactController::class, 'destroy']);

    Route::get('/analytics/summary', [AnalyticsController::class, 'summary']);
});
