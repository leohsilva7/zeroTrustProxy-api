<?php

declare(strict_types=1);

use App\Http\Controllers\AIQueryController;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\JwtAuthMiddleware;
use App\Http\Middleware\ObfuscationMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function () {
    Route::get('/nonce', [AuthController::class, 'nonce']);
    Route::post('/verify', [AuthController::class, 'verify']);
});

Route::post('/v1/ask', [AIQueryController::class, 'ask'])
    ->middleware([
        JwtAuthMiddleware::class,
        ObfuscationMiddleware::class,
    ]);
