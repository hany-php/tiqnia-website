<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\ProjectResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListProjects extends ListRecords
{
    use Translatable;

    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            ...SectionExcelActions::make(
                SectionExcelService::SECTION_PROJECTS,
                AdminPermission::ProjectsView,
                AdminPermission::ProjectsUpdate,
            ),
            CreateAction::make(),
        ];
    }
}
