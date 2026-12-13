<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Command;

class AnonymizeOldOrdersCommand extends Command
{
    public const ANONYMIZED_NAME = 'Anonymized Customer';

    public const ANONYMIZED_PHONE = 'REDACTED';

    protected $signature = 'orders:anonymize-old
        {--months=36 : Anonymize personal contact fields on closed orders older than N months}
        {--dry-run : Report how many closed orders qualify without modifying data}';

    protected $description = 'Anonymize customer PII on closed (delivered/cancelled) store orders older than the PDPL retention period while preserving accounting totals.';

    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subMonths($months);

        $query = Order::query()
            ->whereIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value])
            ->where('created_at', '<', $cutoff)
            ->where(static function ($builder): void {
                $builder
                    ->where('customer_name', '!=', self::ANONYMIZED_NAME)
                    ->orWhere('customer_phone', '!=', self::ANONYMIZED_PHONE)
                    ->orWhereNotNull('customer_email')
                    ->orWhereNotNull('delivery_address');
            });

        $count = $query->count();

        if ($dryRun) {
            $this->info("[Dry Run] {$count} closed order(s) older than {$months} months qualify for PII anonymization.");

            return self::SUCCESS;
        }

        if ($count === 0) {
            $this->info("No closed order(s) older than {$months} months require PII anonymization.");

            return self::SUCCESS;
        }

        $updated = $query->update([
            'customer_name' => self::ANONYMIZED_NAME,
            'customer_phone' => self::ANONYMIZED_PHONE,
            'customer_email' => null,
            'delivery_address' => null,
        ]);

        $this->info("Anonymized personal contact fields on {$updated} closed order(s) older than {$months} months.");

        return self::SUCCESS;
    }
}
