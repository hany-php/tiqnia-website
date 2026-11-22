<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

// Target path in repo: app/Services/StoreOutOfStockException.php
// Thrown by OrderPlacementService when a cart line can no longer be
// fulfilled (stock ran out between cart and checkout). The controller
// catches it and shows ui.store_checkout_out_of_stock.

final class StoreOutOfStockException extends RuntimeException
{
    public function __construct(
        public readonly string $productSlug,
        public readonly int $requestedQuantity,
        public readonly int $availableQuantity,
    ) {
        parent::__construct(
            "Product {$productSlug} is out of stock (requested {$requestedQuantity}, available {$availableQuantity}).",
        );
    }
}
