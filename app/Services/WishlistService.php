<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerWishlist;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

final class WishlistService
{
    private const SESSION_KEY = 'store.wishlist';

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * @return list<int>
     */
    public function productIds(): array
    {
        $customer = $this->activeCustomer();

        if ($customer !== null) {
            return CustomerWishlist::query()
                ->where('customer_id', $customer->id)
                ->orderByDesc('id')
                ->pluck('product_id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        return $this->sessionIds();
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->productIds(), true);
    }

    public function count(): int
    {
        $customer = $this->activeCustomer();

        if ($customer !== null) {
            return CustomerWishlist::query()
                ->where('customer_id', $customer->id)
                ->whereHas('product', static fn ($q) => $q->published())
                ->count();
        }

        $ids = $this->sessionIds();
        if ($ids === []) {
            return 0;
        }

        return Product::query()
            ->published()
            ->whereIn('id', $ids)
            ->count();
    }

    /**
     * Toggles a published product in the active customer's DB wishlist or guest session.
     *
     * @return bool true when added, false when removed
     */
    public function toggle(int $productId): bool
    {
        $product = Product::query()->published()->findOrFail($productId);
        $customer = $this->activeCustomer();

        if ($customer !== null) {
            $existing = CustomerWishlist::query()
                ->where('customer_id', $customer->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existing !== null) {
                $existing->delete();

                return false;
            }

            CustomerWishlist::query()->create([
                'customer_id' => $customer->id,
                'product_id' => $product->id,
                'created_at' => now(),
            ]);

            return true;
        }

        $ids = $this->sessionIds();
        if (in_array($product->id, $ids, true)) {
            $ids = array_values(array_filter($ids, static fn (int $id): bool => $id !== $product->id));
            $this->session->put(self::SESSION_KEY, $ids);

            return false;
        }

        array_unshift($ids, $product->id);
        $this->session->put(self::SESSION_KEY, array_slice(array_values(array_unique($ids)), 0, 50));

        return true;
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        $ids = $this->productIds();

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->published()
            ->with('media', 'category.media')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(static fn (int $id): ?Product => $products->get($id))
            ->filter(static fn (?Product $p): bool => $p instanceof Product)
            ->values();
    }

    public function mergeSessionToCustomer(Customer $customer): void
    {
        $ids = $this->sessionIds();

        if ($ids === []) {
            return;
        }

        $validIds = Product::query()
            ->published()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        foreach ($validIds as $productId) {
            CustomerWishlist::query()->firstOrCreate(
                [
                    'customer_id' => $customer->id,
                    'product_id' => $productId,
                ],
                ['created_at' => now()],
            );
        }

        $this->session->forget(self::SESSION_KEY);
    }

    private function activeCustomer(): ?Customer
    {
        $user = Auth::guard('customer')->user();

        return $user instanceof Customer && $user->is_active ? $user : null;
    }

    /**
     * @return list<int>
     */
    private function sessionIds(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $val) {
            $intVal = (int) $val;
            if ($intVal > 0) {
                $ids[] = $intVal;
            }
        }

        return array_values(array_unique($ids));
    }
}
