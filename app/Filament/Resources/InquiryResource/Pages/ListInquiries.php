<?php

declare(strict_types=1);

namespace App\Filament\Resources\InquiryResource\Pages;

use App\Enums\InquiryStatus;
use App\Filament\Resources\InquiryResource;
use App\Models\Inquiry;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInquiries extends ListRecords
{
    protected static string $resource = InquiryResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $newCount = Inquiry::query()->where('status', InquiryStatus::New->value)->count();

        return [
            'all' => Tab::make(__('ui.portfolio_filter_all')),
            'new' => Tab::make(InquiryStatus::New->getLabel())
                ->badge($newCount > 0 ? $newCount : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', InquiryStatus::New->value)),
            'contacted' => Tab::make(InquiryStatus::Contacted->getLabel())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', InquiryStatus::Contacted->value)),
            'completed' => Tab::make(InquiryStatus::Completed->getLabel())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', InquiryStatus::Completed->value)),
            'archived' => Tab::make(InquiryStatus::Archived->getLabel())
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('status', InquiryStatus::Archived->value)),
        ];
    }
}
