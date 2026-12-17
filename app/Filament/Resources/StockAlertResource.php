<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\StockAlertResource\Pages\ListStockAlerts;
use App\Models\StockAlert;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class StockAlertResource extends Resource
{
    protected static ?string $model = StockAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 25;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_stock_alerts_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_stock_alert_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_stock_alerts_label');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label(__('ui.admin_order_item_product'))
                    ->formatStateUsing(static fn (mixed $state, StockAlert $record): string => (string) ($record->product?->getTranslation('name', app()->getLocale(), true) ?? '—'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('ui.contact_email'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('locale')
                    ->label(__('ui.admin_inquiry_locale'))
                    ->badge(),
                IconColumn::make('notified_at')
                    ->label(__('ui.admin_stock_alert_notified'))
                    ->boolean()
                    ->getStateUsing(static fn (StockAlert $record): bool => $record->notified_at !== null),
                TextColumn::make('notified_at')
                    ->label(__('ui.admin_stock_alert_notified_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('ui.admin_created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('notified_at')
                    ->label(__('ui.admin_stock_alert_notified'))
                    ->nullable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockAlerts::route('/'),
        ];
    }
}
