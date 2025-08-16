<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StoryController;
use App\Http\Controllers\Api\Admin\FileController;
use App\Http\Controllers\Api\Admin\StatsController;
use App\Http\Controllers\Api\Admin\AdminStoryController;

// Public routes
Route::get('/stories', [StoryController::class, 'index']);
Route::get('/stories/{slug}', [StoryController::class, 'show']);
Route::get('/stories/{slug}/data', [StoryController::class, 'getDataTable']);

// Auth routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Admin routes
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::apiResource('stories', AdminStoryController::class);
    Route::post('stories/{story}/submit-approval', [AdminStoryController::class, 'submitForApproval']);
    Route::post('stories/{story}/approve', [AdminStoryController::class, 'approve']);
    Route::post('stories/{story}/reject', [AdminStoryController::class, 'reject']);
    // File management
    Route::post('upload/image', [FileController::class, 'uploadImage']);
    Route::post('upload/data', [FileController::class, 'uploadData']);
    Route::delete('files', [FileController::class, 'deleteFile']);
    
    // Statistics
    Route::get('stats/dashboard', [StatsController::class, 'getDashboardStats']);
    Route::get('stats/popular', [StatsController::class, 'getPopularStories']);
    
    // Stories with additional endpoints
    Route::apiResource('stories', AdminStoryController::class);
    Route::post('stories/{story}/submit-approval', [AdminStoryController::class, 'submitForApproval']);
    Route::post('stories/{story}/approve', [AdminStoryController::class, 'approve']);
    Route::post('stories/{story}/reject', [AdminStoryController::class, 'reject']);
    Route::post('stories/{story}/clone', [AdminStoryController::class, 'clone']);
    Route::post('stories/bulk-delete', [AdminStoryController::class, 'bulkDelete']);
    Route::post('stories/bulk-approve', [AdminStoryController::class, 'bulkApprove']);
});