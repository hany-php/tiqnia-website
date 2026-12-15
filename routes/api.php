<?php

declare(strict_types=1);

use App\Http\Controllers\Api\PosSyncController;
use App\Http\Middleware\VerifyPosHmacSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/pos')
    ->middleware(['throttle:pos-api', VerifyPosHmacSignature::class])
    ->group(static function (): void {
        Route::post('/stock-deltas', [PosSyncController::class, 'stockDeltas'])
            ->name('api.v1.pos.stock-deltas');
        Route::post('/stock-snapshot', [PosSyncController::class, 'stockSnapshot'])
            ->name('api.v1.pos.stock-snapshot');
        Route::get('/pending-web-deductions', [PosSyncController::class, 'pendingWebDeductions'])
            ->name('api.v1.pos.pending-web-deductions');
        Route::post('/ack-web-deductions', [PosSyncController::class, 'ackWebDeductions'])
            ->name('api.v1.pos.ack-web-deductions');
    });
