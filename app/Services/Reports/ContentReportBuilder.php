<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\AnalyticsDailyPage;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class ContentReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(CarbonImmutable $from, CarbonImmutable $to, string $locale): array
    {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $rawPages = AnalyticsDailyPage::query()
            ->whereBetween('date', [$fromDate, $toDate])
            ->groupBy('path', 'entity_type', 'entity_id')
            ->orderByDesc('views_total')
            ->limit(60)
            ->selectRaw('path, entity_type, entity_id, COALESCE(SUM(views_count), 0) as views_total, COALESCE(SUM(unique_visitors_count), 0) as unique_total')
            ->get();

        $titles = $this->resolveEntityTitles($rawPages, $locale);

        $allPages = [];
        $byType = [
            'service' => [],
            'product' => [],
            'blog_post' => [],
            'video' => [],
        ];

        foreach ($rawPages as $row) {
            $type = $row->entity_type;
            $id = $row->entity_id !== null ? (int) $row->entity_id : null;
            $key = $id !== null ? "{$type}:{$id}" : '';
            $title = $key !== '' && isset($titles[$key]) ? $titles[$key] : $row->path;

            $entry = [
                'path' => $row->path,
                'title' => $title,
                'entity_type' => $type,
                'entity_id' => $id,
                'views' => (int) ($row->getAttribute('views_total') ?? 0),
                'unique_visitors' => (int) ($row->getAttribute('unique_total') ?? 0),
            ];

            if (count($allPages) < 15) {
                $allPages[] = $entry;
            }

            if (isset($byType[$type]) && count($byType[$type]) < 5) {
                $byType[$type][] = $entry;
            }
        }

        return [
            'top_pages' => $allPages,
            'top_services' => $byType['service'],
            'top_products' => $byType['product'],
            'top_blog_posts' => $byType['blog_post'],
            'top_videos' => $byType['video'],
        ];
    }

    /**
     * @param  Collection<int, AnalyticsDailyPage>  $rows
     * @return array<string, string>
     */
    private function resolveEntityTitles(Collection $rows, string $locale): array
    {
        $idsByType = [];
        foreach ($rows as $row) {
            if ($row->entity_id !== null) {
                $idsByType[$row->entity_type][] = (int) $row->entity_id;
            }
        }

        $titles = [];

        if (! empty($idsByType['service'])) {
            foreach (Service::query()->whereIn('id', array_unique($idsByType['service']))->get(['id', 'title']) as $m) {
                $titles['service:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['project'])) {
            foreach (Project::query()->whereIn('id', array_unique($idsByType['project']))->get(['id', 'title']) as $m) {
                $titles['project:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['product'])) {
            foreach (Product::query()->whereIn('id', array_unique($idsByType['product']))->get(['id', 'name']) as $m) {
                $titles['product:'.$m->id] = (string) ($m->getTranslation('name', $locale) ?: $m->getTranslation('name', 'ar'));
            }
        }
        if (! empty($idsByType['blog_post'])) {
            foreach (BlogPost::query()->whereIn('id', array_unique($idsByType['blog_post']))->get(['id', 'title']) as $m) {
                $titles['blog_post:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['video'])) {
            foreach (YoutubeVideo::query()->whereIn('id', array_unique($idsByType['video']))->get(['id', 'title']) as $m) {
                $titles['video:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['playlist'])) {
            foreach (YoutubePlaylist::query()->whereIn('id', array_unique($idsByType['playlist']))->get(['id', 'title']) as $m) {
                $titles['playlist:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }
        if (! empty($idsByType['page'])) {
            foreach (Page::query()->whereIn('id', array_unique($idsByType['page']))->get(['id', 'title']) as $m) {
                $titles['page:'.$m->id] = (string) ($m->getTranslation('title', $locale) ?: $m->getTranslation('title', 'ar'));
            }
        }

        return $titles;
    }
}
