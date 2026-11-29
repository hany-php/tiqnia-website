<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProjectCategoryResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\ProjectCategoryResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListProjectCategories extends ListRecords
{
    use Translatable;

    protected static string $resource = ProjectCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            ...SectionExcelActions::make(
                SectionExcelService::SECTION_PROJECT_CATEGORIES,
                AdminPermission::ProjectCategoriesView,
                AdminPermission::ProjectCategoriesUpdate,
            ),
            CreateAction::make(),
        ];
    }
}
