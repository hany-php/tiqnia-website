<?php

declare(strict_types=1);

namespace App\Services\CustomerAccount;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Support\Facades\DB;

final class CustomerAddressService
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(Customer $customer, array $validated): CustomerAddress
    {
        $isDefault = (bool) ($validated['is_default'] ?? false) || $customer->addresses()->count() === 0;

        /** @var CustomerAddress $address */
        $address = DB::transaction(static function () use ($customer, $validated, $isDefault): CustomerAddress {
            if ($isDefault) {
                $customer->addresses()->update(['is_default' => false]);
            }

            /** @var CustomerAddress $created */
            $created = $customer->addresses()->create([
                'label' => trim((string) $validated['label']),
                'recipient_name' => trim((string) $validated['recipient_name']),
                'phone' => trim((string) $validated['phone']),
                'city' => trim((string) $validated['city']),
                'address_line' => trim((string) $validated['address_line']),
                'notes' => isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
                    ? trim($validated['notes'])
                    : null,
                'is_default' => $isDefault,
            ]);

            return $created;
        });

        return $address;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(Customer $customer, CustomerAddress $address, array $validated): void
    {
        $isDefault = (bool) ($validated['is_default'] ?? false);

        DB::transaction(static function () use ($customer, $address, $validated, $isDefault): void {
            if ($isDefault) {
                $customer->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update([
                'label' => trim((string) $validated['label']),
                'recipient_name' => trim((string) $validated['recipient_name']),
                'phone' => trim((string) $validated['phone']),
                'city' => trim((string) $validated['city']),
                'address_line' => trim((string) $validated['address_line']),
                'notes' => isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
                    ? trim($validated['notes'])
                    : null,
                'is_default' => $isDefault || $address->is_default,
            ]);
        });
    }

    public function setDefault(Customer $customer, CustomerAddress $address): void
    {
        DB::transaction(static function () use ($customer, $address): void {
            $customer->addresses()->update(['is_default' => false]);
            $address->forceFill(['is_default' => true])->save();
        });
    }

    public function delete(Customer $customer, CustomerAddress $address): void
    {
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $customer->addresses()->first();
            if ($next instanceof CustomerAddress) {
                $next->forceFill(['is_default' => true])->save();
            }
        }
    }
}
