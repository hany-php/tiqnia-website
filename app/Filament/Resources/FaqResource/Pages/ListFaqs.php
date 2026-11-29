<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\FaqResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListFaqs extends ListRecords
{
    use Translatable;

    protected static string $resource = FaqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            ...SectionExcelActions::make(
                SectionExcelService::SECTION_FAQS,
                AdminPermission::FaqsView,
                AdminPermission::FaqsUpdate,
            ),
            CreateAction::make(),
        ];
    }
}
