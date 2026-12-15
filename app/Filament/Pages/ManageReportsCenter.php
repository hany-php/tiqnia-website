<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\Reports\BusinessReportsService;
use App\Services\Reports\ReportsExcelExporter;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ManageReportsCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'reports-center';

    protected string $view = 'filament.pages.manage-reports-center';

    public string $preset = '30d';

    public string $customFrom = '';

    public string $customTo = '';

    public string $activeTab = 'sales';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ReportsView);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Reports;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_reports_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_reports_title');
    }

    public function mount(): void
    {
        $this->customFrom = now()->subDays(29)->toDateString();
        $this->customTo = now()->toDateString();
    }

    public function canViewFinancial(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ReportsFinancialView);
    }

    public function canExport(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ReportsExport);
    }

    public function setPreset(string $preset): void
    {
        if (in_array($preset, BusinessReportsService::PRESETS, true)) {
            $this->preset = $preset;
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['sales', 'traffic', 'content', 'customers'], true)) {
            $this->activeTab = $tab;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportDataProperty(): array
    {
        return app(BusinessReportsService::class)->build(
            preset: $this->preset,
            customFrom: $this->customFrom !== '' ? $this->customFrom : null,
            customTo: $this->customTo !== '' ? $this->customTo : null,
            includeFinancial: $this->canViewFinancial(),
            locale: app()->getLocale(),
        );
    }

    public function exportXlsx(): StreamedResponse
    {
        abort_unless($this->canExport(), 403);

        return app(ReportsExcelExporter::class)->exportXlsx(
            preset: $this->preset,
            customFrom: $this->customFrom !== '' ? $this->customFrom : null,
            customTo: $this->customTo !== '' ? $this->customTo : null,
            includeFinancial: $this->canViewFinancial(),
            locale: app()->getLocale(),
        );
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless($this->canExport(), 403);

        return app(ReportsExcelExporter::class)->exportCsv(
            preset: $this->preset,
            customFrom: $this->customFrom !== '' ? $this->customFrom : null,
            customTo: $this->customTo !== '' ? $this->customTo : null,
            includeFinancial: $this->canViewFinancial(),
            locale: app()->getLocale(),
        );
    }
}
