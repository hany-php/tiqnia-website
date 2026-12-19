<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Product;
use App\Services\BackInStockAlertService;
use Throwable;

final class ProductObserver
{
    public function __construct(
        private readonly BackInStockAlertService $backInStockAlertService,
    ) {}

    public function updated(Product $product): void
    {
        $wasOutOfStock = $product->wasChanged('stock_quantity')
            && (int) $product->getOriginal('stock_quantity') <= 0;

        if (! $wasOutOfStock || ! $product->is_published || $product->stock_quantity <= 0) {
            return;
        }

        try {
            $this->backInStockAlertService->notifyProductRestocked($product);
        } catch (Throwable) {
            // Never allow stock-alert mail dispatch issues to fail a product or stock update.
        }
    }
}
