<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\ProductResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

// Target path in repo: app/Filament/Resources/ProductResource/Pages/ListProducts.php
// Pattern copied from App\Filament\Resources\ProjectResource\Pages\ListProjects.

class ListProducts extends ListRecords
{
    use Translatable;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            SectionExcelActions::exportAction(
                SectionExcelService::SECTION_PRODUCTS,
                AdminPermission::ProductsExport,
            ),
            CreateAction::make(),
        ];
    }
}
