<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\Api\PaperController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProgressLogController;
use App\Http\Controllers\Api\ReadingListController;
use App\Http\Controllers\Api\ResearchItemController;
use App\Http\Controllers\Api\ResearchItemPaperController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health-check', HealthCheckController::class)->name('health-check');

Route::post('/otp-request', [AuthController::class, 'requestOtp'])
    ->middleware('throttle:otp-request')
    ->name('otp.request');
Route::post('/otp-verify', [AuthController::class, 'verifyOtp'])
    ->middleware('throttle:otp-verify')
    ->name('otp.verify');

Route::middleware('throttle:password-otp')->group(function () {
    Route::post('/password/otp-request', [PasswordResetController::class, 'requestOtp'])->name('password.otp.request');
    Route::post('/password/otp-verify', [PasswordResetController::class, 'verifyOtp'])->name('password.otp.verify');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('password.reset');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', fn (Request $request) => \App\Support\ApiResponse::success(
        new \App\Http\Resources\UserResource($request->user()->load('supervisor')),
        'Authenticated user retrieved.'
    ))->name('me');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/research-items', [ResearchItemController::class, 'index'])->name('research-items.index');
    Route::post('/research-items', [ResearchItemController::class, 'store'])->name('research-items.store');
    Route::get('/research-items/{item}', [ResearchItemController::class, 'show'])->name('research-items.show');
    Route::put('/research-items/{item}', [ResearchItemController::class, 'update'])->name('research-items.update');
    Route::delete('/research-items/{item}', [ResearchItemController::class, 'destroy'])->name('research-items.destroy');
    Route::post('/research-items/{item}/logs', [ProgressLogController::class, 'store'])->name('research-items.logs.store');
    Route::post('/research-items/{item}/papers', [ResearchItemPaperController::class, 'sync'])->name('research-items.papers.sync');

    Route::get('/papers', [PaperController::class, 'index'])->name('papers.index');
    Route::post('/papers', [PaperController::class, 'store'])->name('papers.store');
    Route::get('/papers/{paper}', [PaperController::class, 'show'])->name('papers.show');
    Route::put('/papers/{paper}', [PaperController::class, 'update'])->name('papers.update');

    Route::get('/reading-list', [ReadingListController::class, 'index'])->name('reading-list.index');
});
