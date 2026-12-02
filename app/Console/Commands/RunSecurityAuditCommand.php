<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SecurityAuditService;
use Illuminate\Console\Command;

final class RunSecurityAuditCommand extends Command
{
    protected $signature = 'security:audit {--no-outdated : Skip checking outdated direct packages}';

    protected $description = 'Run Composer security advisory scan and cache the latest security report for the admin panel';

    public function handle(SecurityAuditService $auditService): int
    {
        $report = $auditService->runScan(! (bool) $this->option('no-outdated'));
        $count = $report['advisoryCount'];

        if ($count > 0) {
            $this->warn("Security audit detected {$count} vulnerability advisory(ies). Review in /admin/manage-security-center.");

            return self::FAILURE;
        }

        $this->info('Security audit clean: 0 vulnerability advisories found.');

        return self::SUCCESS;
    }
}
