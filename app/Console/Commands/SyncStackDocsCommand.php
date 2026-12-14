<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\StackDocsVersionSyncService;
use Illuminate\Console\Command;

class SyncStackDocsCommand extends Command
{
    protected $signature = 'security:sync-stack-docs';

    protected $description = 'Synchronize pinned Composer package versions from composer.lock across AGENTS.md, README.md, docs/STACK.md, and docs/FILES.md.';

    public function handle(StackDocsVersionSyncService $syncService): int
    {
        $result = $syncService->sync();

        if ($result['updatedFiles'] === []) {
            $this->info('All stack documentation files are already in sync with composer.lock.');

            return self::SUCCESS;
        }

        $this->info('Synchronized pinned package versions in: '.implode(', ', $result['updatedFiles']));

        return self::SUCCESS;
    }
}
