<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

// Target path in repo: app/Filament/Resources/OrderResource/Pages/ListOrders.php
// CreateAction opens the manual-order page (phone / walk-in orders).
// It reuses OrderPlacementService::place(), so a panel order deducts
// stock exactly once, like a checkout order.

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
