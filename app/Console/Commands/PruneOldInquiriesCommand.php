<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Inquiry;
use Illuminate\Console\Command;

class PruneOldInquiriesCommand extends Command
{
    protected $signature = 'inquiries:prune {--months=24 : Retain inquiries created within the last N months}';

    protected $description = 'Prune customer inquiries older than the configured PDPL retention period (default 24 months).';

    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $cutoff = now()->subMonths($months);

        $deleted = Inquiry::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} inquiry record(s) older than {$months} months.");

        return self::SUCCESS;
    }
}
