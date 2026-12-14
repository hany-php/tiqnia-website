<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Youtube\YoutubeDiscoveryService;
use Illuminate\Console\Command;

final class DiscoverYoutubeVideosCommand extends Command
{
    protected $signature = 'videos:discover-new {--force : Run discovery even when daily auto-sync is disabled in settings}';

    protected $description = 'Check published YouTube channels for newly uploaded videos and alert admins in the panel without auto-publishing.';

    public function handle(YoutubeDiscoveryService $service): int
    {
        $force = (bool) $this->option('force');
        $result = $service->discoverAllChannels($force);

        if ($result['skippedDisabled']) {
            $this->info('YouTube daily auto-sync is currently disabled in Video Settings.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Checked %d channel(s): %d new video(s) discovered, %d already known, %d Short(s) skipped.',
            $result['channelsChecked'],
            $result['newFound'],
            $result['skippedExisting'],
            $result['skippedShorts'],
        ));

        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }
}
