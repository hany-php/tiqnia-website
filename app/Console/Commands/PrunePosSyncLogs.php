<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PosStockMovement;
use App\Models\PosSyncLog;
use Illuminate\Console\Command;

final class PrunePosSyncLogs extends Command
{
    protected $signature = 'pos-sync:prune {--days=90 : Retain POS sync logs and movement records for this many days}';

    protected $description = 'Prune TechZone-POS stock movements and sync logs older than the configured retention period.';

    public function handle(): int
    {
        $days = max(7, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deletedLogs = PosSyncLog::query()->where('created_at', '<', $cutoff)->delete();
        $deletedMovements = PosStockMovement::query()->where('created_at', '<', $cutoff)->delete();

        $this->info("Pruned {$deletedLogs} POS sync logs and {$deletedMovements} stock movement records older than {$days} days.");

        return self::SUCCESS;
    }
}
