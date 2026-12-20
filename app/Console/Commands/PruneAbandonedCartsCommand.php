<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AbandonedCart;
use Illuminate\Console\Command;

final class PruneAbandonedCartsCommand extends Command
{
    protected $signature = 'abandoned-carts:prune';

    protected $description = 'Delete expired opt-in abandoned cart reminders older than 30 days.';

    public function handle(): int
    {
        $deleted = AbandonedCart::query()
            ->where('expires_at', '<=', now())
            ->delete();

        $this->info("Pruned {$deleted} expired abandoned cart(s).");

        return self::SUCCESS;
    }
}
