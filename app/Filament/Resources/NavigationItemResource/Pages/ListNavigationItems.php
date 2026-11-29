<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItemResource\Pages;

use App\Enums\AdminPermission;
use App\Enums\NavigationLocation;
use App\Filament\Resources\NavigationItemResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListNavigationItems extends ListRecords
{
    use Translatable;

    protected static string $resource = NavigationItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            ...SectionExcelActions::make(
                SectionExcelService::SECTION_NAVIGATION_ITEMS,
                AdminPermission::NavigationView,
                AdminPermission::NavigationUpdate,
            ),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('ui.admin_studio_media_all')),
            'header' => Tab::make(NavigationLocation::Header->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::Header->value)),
            'footer_quick' => Tab::make(NavigationLocation::FooterQuick->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::FooterQuick->value)),
            'footer_services' => Tab::make(NavigationLocation::FooterServices->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::FooterServices->value)),
        ];
    }
}
