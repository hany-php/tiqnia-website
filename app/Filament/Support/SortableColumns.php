<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\SiteShellData;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class SortableColumns
{
    public static function configureTable(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(
                static fn (Action $action, bool $isReordering): Action => $action
                    ->button()
                    ->color($isReordering ? 'success' : 'primary')
                    ->icon($isReordering ? Heroicon::OutlinedCheck : Heroicon::OutlinedArrowsUpDown)
                    ->label($isReordering ? __('ui.admin_reorder_done') : __('ui.admin_reorder_start')),
            )
            ->afterReordering(static function (): void {
                SiteShellData::flushCache();
            });
    }

    public static function formInput(): TextInput
    {
        return TextInput::make('sort_order')
            ->label(__('ui.admin_sort_order'))
            ->helperText(__('ui.admin_sort_order_helper'))
            ->numeric()
            ->integer()
            ->minValue(0)
            ->maxValue(9999)
            ->default(0)
            ->required();
    }

    public static function tableColumn(): TextInputColumn
    {
        return TextInputColumn::make('sort_order')
            ->label(__('ui.admin_sort_order'))
            ->type('number')
            ->inputMode('numeric')
            ->step('1')
            ->rules(['required', 'integer', 'min:0', 'max:9999'])
            ->sortable()
            ->disabled(static fn (?Model $record): bool => $record === null || ! auth()->user()?->can('update', $record));
    }
}
