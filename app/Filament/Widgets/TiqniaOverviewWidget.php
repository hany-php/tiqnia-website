<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\InquiryStatus;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\ProjectResource;
use App\Filament\Resources\ServiceResource;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TiqniaOverviewWidget extends StatsOverviewWidget
{
    protected ?string $heading = null;

    public function getHeading(): ?string
    {
        return __('ui.admin_dashboard_overview_heading');
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $publishedPages = Page::query()->where('is_published', true)->count();
        $totalPages = Page::query()->count();

        $publishedServices = Service::query()->published()->count();

        $publishedProjects = Project::query()->published()->count();
        $featuredProjects = Project::query()->published()->featured()->count();

        $newInquiries = Inquiry::query()->where('status', InquiryStatus::New->value)->count();
        $totalInquiries = Inquiry::query()->count();

        return [
            Stat::make(__('ui.admin_stat_inquiries'), (string) $newInquiries)
                ->description(__('ui.admin_stat_inquiries_desc', ['total' => $totalInquiries]))
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->color($newInquiries > 0 ? 'warning' : 'success')
                ->url(InquiryResource::getUrl('index')),
            Stat::make(__('ui.admin_stat_pages'), (string) $publishedPages)
                ->description(__('ui.admin_stat_pages_desc', ['total' => $totalPages]))
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color('primary')
                ->url(PageResource::getUrl('index')),
            Stat::make(__('ui.admin_stat_services'), (string) $publishedServices)
                ->description(__('ui.admin_stat_services_desc'))
                ->descriptionIcon(Heroicon::OutlinedWrenchScrewdriver)
                ->color('info')
                ->url(ServiceResource::getUrl('index')),
            Stat::make(__('ui.admin_stat_projects'), (string) $publishedProjects)
                ->description(__('ui.admin_stat_projects_desc', ['featured' => $featuredProjects]))
                ->descriptionIcon(Heroicon::OutlinedBriefcase)
                ->color('gray')
                ->url(ProjectResource::getUrl('index')),
        ];
    }
}
