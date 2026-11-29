<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductCategoryResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\ProductCategoryResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

// Target path in repo: app/Filament/Resources/ProductCategoryResource/Pages/ListProductCategories.php
// Pattern copied from ListProjects.

class ListProductCategories extends ListRecords
{
    use Translatable;

    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            SectionExcelActions::exportAction(
                SectionExcelService::SECTION_PRODUCT_CATEGORIES,
                AdminPermission::ProductCategoriesExport,
            ),
            CreateAction::make(),
        ];
    }
}
