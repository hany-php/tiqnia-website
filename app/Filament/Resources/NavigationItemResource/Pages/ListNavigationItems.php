<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItemResource\Pages;

use App\Enums\NavigationLocation;
use App\Filament\Resources\NavigationItemResource;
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

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('ui.portfolio_filter_all')),
            'header' => Tab::make(NavigationLocation::Header->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::Header->value)),
            'footer_quick' => Tab::make(NavigationLocation::FooterQuick->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::FooterQuick->value)),
            'footer_services' => Tab::make(NavigationLocation::FooterServices->label())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('location', NavigationLocation::FooterServices->value)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
