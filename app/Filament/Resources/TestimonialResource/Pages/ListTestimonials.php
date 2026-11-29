<?php

declare(strict_types=1);

namespace App\Filament\Resources\TestimonialResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\TestimonialResource;
use App\Filament\Support\SectionExcelActions;
use App\Services\SectionExcelService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListTestimonials extends ListRecords
{
    use Translatable;

    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            ...SectionExcelActions::make(
                SectionExcelService::SECTION_TESTIMONIALS,
                AdminPermission::TestimonialsView,
                AdminPermission::TestimonialsUpdate,
            ),
            CreateAction::make(),
        ];
    }
}
