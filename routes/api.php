<?php

declare(strict_types=1);

use App\Http\Controllers\Api\PosCatalogSyncController;
use App\Http\Controllers\Api\PosMediaSyncController;
use App\Http\Controllers\Api\PosSyncController;
use App\Http\Middleware\VerifyPosHmacSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/pos')
    ->middleware(['throttle:pos-api', VerifyPosHmacSignature::class])
    ->group(static function (): void {
        // v1.1 Health & Capability Discovery
        Route::get('/health', [PosCatalogSyncController::class, 'health'])
            ->name('api.v1.pos.health');

        // v1.1 Full Two-Way Catalog Sync (Categories & Products)
        Route::post('/categories-upsert', [PosCatalogSyncController::class, 'categoriesUpsert'])
            ->name('api.v1.pos.categories-upsert');
        Route::get('/categories-changes', [PosCatalogSyncController::class, 'categoriesChanges'])
            ->name('api.v1.pos.categories-changes');
        Route::post('/products-upsert', [PosCatalogSyncController::class, 'productsUpsert'])
            ->name('api.v1.pos.products-upsert');
        Route::get('/products-changes', [PosCatalogSyncController::class, 'productsChanges'])
            ->name('api.v1.pos.products-changes');
        Route::post('/catalog-ack', [PosCatalogSyncController::class, 'catalogAck'])
            ->name('api.v1.pos.catalog-ack');

        // v1.1 Dual-Hash SHA-256 WebP Media Sync
        Route::post('/media/check', [PosMediaSyncController::class, 'check'])
            ->name('api.v1.pos.media.check');
        Route::post('/media/upload', [PosMediaSyncController::class, 'upload'])
            ->name('api.v1.pos.media.upload');
        Route::get('/media/{mediaId}', [PosMediaSyncController::class, 'download'])
            ->where('mediaId', '[A-Za-z0-9_-]{1,64}')
            ->name('api.v1.pos.media.download');
        Route::delete('/media/{mediaId}', [PosMediaSyncController::class, 'destroy'])
            ->where('mediaId', '[A-Za-z0-9_-]{1,64}')
            ->name('api.v1.pos.media.delete');

        // v1.0 Quantity-Only Stock Sync (Preserved)
        Route::post('/stock-deltas', [PosSyncController::class, 'stockDeltas'])
            ->name('api.v1.pos.stock-deltas');
        Route::post('/stock-snapshot', [PosSyncController::class, 'stockSnapshot'])
            ->name('api.v1.pos.stock-snapshot');
        Route::get('/pending-web-deductions', [PosSyncController::class, 'pendingWebDeductions'])
            ->name('api.v1.pos.pending-web-deductions');
        Route::post('/ack-web-deductions', [PosSyncController::class, 'ackWebDeductions'])
            ->name('api.v1.pos.ack-web-deductions');
    });
