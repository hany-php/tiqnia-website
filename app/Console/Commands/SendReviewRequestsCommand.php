<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\OrderCustomerMailer;
use Illuminate\Console\Command;

final class SendReviewRequestsCommand extends Command
{
    protected $signature = 'reviews:request {--limit=50 : Maximum orders to process per run}';

    protected $description = 'Send one-time post-delivery review request emails to eligible customers.';

    public function handle(OrderCustomerMailer $mailer): int
    {
        $count = $mailer->dispatchPendingReviewRequests((int) $this->option('limit'));
        $this->info("Dispatched {$count} review request email(s).");

        return self::SUCCESS;
    }
}
