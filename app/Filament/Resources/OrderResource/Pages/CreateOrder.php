<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\FulfilmentMethod;
use App\Filament\Resources\OrderResource;
use App\Models\Product;
use App\Services\OrderPlacementService;
use App\Services\StoreOutOfStockException;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

// Target path in repo: app/Filament/Resources/OrderResource/Pages/CreateOrder.php
//
// Manual order (phone / walk-in) created by an admin in the panel —
// decided with Hany 22 Nov 2026 18:29. It reuses
// OrderPlacementService::place(), the SAME validation and the SAME
// single transactional stock deduction as the public checkout. There
// is no second code path for stock: the admin order is deducted once,
// at creation, and admin confirm afterwards never deducts again.
//
// !!! VERIFY AT BUILD TIME: (1) a page-level form() override on a
// CreateRecord page in Filament 5.11, (2) the handleRecordCreation()
// hook signature. Both follow the Filament v3 pattern and the
// standalone-page form() pattern used by ImportStoreInventory, but
// neither was verified against a working Filament v5 example in this
// repo. If the override does not take effect, move the items form
// into OrderResource::form() branched on the current page instead.

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_order_customer'))
                    ->description(__('ui.admin_order_manual_hint'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.store_checkout_name'))
                            ->required()
                            ->minLength(2)
                            ->maxLength(120),
                        TextInput::make('phone')
                            ->label(__('ui.store_checkout_phone'))
                            ->required()
                            ->maxLength(30)
                            ->regex('/^[0-9+\-\s()]{7,25}$/'),
                        Select::make('fulfilment')
                            ->label(__('ui.store_checkout_fulfilment'))
                            ->options(FulfilmentMethod::options())
                            ->required()
                            ->live()
                            ->default(FulfilmentMethod::Pickup->value),
                        Textarea::make('delivery_address')
                            ->label(__('ui.store_checkout_address'))
                            ->rows(2)
                            ->maxLength(300)
                            ->required(fn ($get): bool => $get('fulfilment') === FulfilmentMethod::TahtaDelivery->value),
                        Textarea::make('notes')
                            ->label(__('ui.store_checkout_notes'))
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_order_items'))
                    ->schema([
                        Repeater::make('items')
                            ->label(__('ui.admin_order_items'))
                            ->schema([
                                Select::make('product_id')
                                    ->label(__('ui.admin_order_item_product'))
                                    ->options(static fn (): array => Product::query()
                                        ->published()
                                        ->ordered()
                                        ->get()
                                        ->mapWithKeys(static fn (Product $product): array => [
                                            $product->id => $product->getTranslation('name', app()->getLocale()).' — '.__('ui.admin_product_stock').': '.$product->stock_quantity,
                                        ])
                                        ->all())
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->searchable()
                                    ->required(),
                                TextInput::make('quantity')
                                    ->label(__('ui.admin_order_item_quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->addActionLabel(__('ui.admin_order_add_item'))
                            ->reorderable(false)
                            ->required(),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var array<int, int> $lines product_id => quantity */
        $lines = [];

        foreach ($data['items'] as $row) {
            $lines[(int) $row['product_id']] = (int) $row['quantity'];
        }

        try {
            return app(OrderPlacementService::class)->place([
                'name' => trim((string) $data['name']),
                'phone' => trim((string) $data['phone']),
                'fulfilment' => FulfilmentMethod::from((string) $data['fulfilment']),
                'delivery_address' => isset($data['delivery_address']) && is_string($data['delivery_address']) && $data['delivery_address'] !== ''
                    ? trim($data['delivery_address'])
                    : null,
                'notes' => isset($data['notes']) && is_string($data['notes']) && $data['notes'] !== ''
                    ? trim($data['notes'])
                    : null,
                'locale' => app()->getLocale(),
            ], $lines);
        } catch (StoreOutOfStockException) {
            throw ValidationException::withMessages([
                'items' => __('ui.admin_order_create_failed'),
            ]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
