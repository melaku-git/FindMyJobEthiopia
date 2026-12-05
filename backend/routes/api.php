<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\JobSourceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SavedJobController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/jobs', [JobController::class, 'index']);
Route::get('/jobs/{id}', [JobController::class, 'show'])->whereNumber('id');
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/sources', [JobSourceController::class, 'index']);
Route::post('/subscribe', [SubscriptionController::class, 'store']);

// Scheduled cron trigger endpoints (secured by CRON_SECRET Bearer token)
Route::get('/cron/scrape', [CronController::class, 'scrape']);
Route::get('/cron/digest', [CronController::class, 'digest']);
Route::get('/cron/reminders', [CronController::class, 'reminders']);

// Auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [UserController::class, 'profile']);
    Route::put('/user', [UserController::class, 'update']);
    Route::get('/jobs/for-you', [JobController::class, 'forYou']);
    Route::get('/saved-jobs', [SavedJobController::class, 'index']);
    Route::post('/saved-jobs/{jobId}', [SavedJobController::class, 'store'])->whereNumber('jobId');
    Route::post('/saved-jobs/{jobId}/applied', [SavedJobController::class, 'toggleApplied'])->whereNumber('jobId');
    Route::delete('/saved-jobs/{jobId}', [SavedJobController::class, 'destroy'])->whereNumber('jobId');
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/status', [NotificationController::class, 'status']);
    Route::post('/notifications/test', [NotificationController::class, 'sendTest']);
    Route::post('/notifications/send-matching', [NotificationController::class, 'sendMatching']);
});
