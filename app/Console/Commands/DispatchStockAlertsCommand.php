<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BackInStockAlertService;
use Illuminate\Console\Command;

class DispatchStockAlertsCommand extends Command
{
    protected $signature = 'stock-alerts:dispatch';

    protected $description = 'Dispatch pending back-in-stock notifications for published in-stock products';

    public function handle(BackInStockAlertService $service): int
    {
        $sent = $service->dispatchAllPending();
        $this->info("Dispatched {$sent} back-in-stock alert(s).");

        return self::SUCCESS;
    }
}
