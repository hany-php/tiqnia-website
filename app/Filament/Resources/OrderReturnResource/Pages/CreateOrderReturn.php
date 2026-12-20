<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrderReturnResource\Pages;

use App\Filament\Resources\OrderReturnResource;
use App\Models\Order;
use App\Services\OrderReturnService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

class CreateOrderReturn extends CreateRecord
{
    protected static string $resource = OrderReturnResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $order = Order::query()->findOrFail((int) $data['order_id']);
        $quantities = [];

        foreach ((array) ($data['requested_items'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $itemId = (int) ($row['order_item_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            if ($itemId > 0 && $qty > 0) {
                $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $qty;
            }
        }

        try {
            return app(OrderReturnService::class)->createReturn(
                order: $order,
                quantitiesByOrderItemId: $quantities,
                reason: (string) $data['reason'],
                notes: isset($data['notes']) ? (string) $data['notes'] : null,
                enforceWindow: false,
            );
        } catch (LogicException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            throw ValidationException::withMessages(['order_id' => $e->getMessage()]);
        }
    }
}
