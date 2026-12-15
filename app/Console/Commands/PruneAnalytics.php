<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AnalyticsDailyEvent;
use App\Models\AnalyticsDailyPage;
use App\Models\AnalyticsDailyReferrer;
use App\Models\AnalyticsDailyTraffic;
use Illuminate\Console\Command;

final class PruneAnalytics extends Command
{
    protected $signature = 'analytics:prune';

    protected $description = 'Retain page/referrer details for 12 months and overall traffic/event rollups for 36 months.';

    public function handle(): int
    {
        $pageCutoff = now()->subMonths(12)->toDateString();
        $trafficCutoff = now()->subMonths(36)->toDateString();

        $deletedPages = AnalyticsDailyPage::query()->where('date', '<', $pageCutoff)->delete();
        $deletedRefs = AnalyticsDailyReferrer::query()->where('date', '<', $pageCutoff)->delete();
        $deletedTraffic = AnalyticsDailyTraffic::query()->where('date', '<', $trafficCutoff)->delete();
        $deletedEvents = AnalyticsDailyEvent::query()->where('date', '<', $trafficCutoff)->delete();

        $this->info("Pruned analytics rollups: pages={$deletedPages}, referrers={$deletedRefs}, traffic={$deletedTraffic}, events={$deletedEvents}.");

        return self::SUCCESS;
    }
}
