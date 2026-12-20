<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

final class CompareService
{
    public const MAX_ITEMS = 4;

    private const SESSION_KEY = 'store.compare';

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * @return list<int>
     */
    public function productIds(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_slice(array_values(array_unique($ids)), 0, self::MAX_ITEMS);
    }

    public function contains(int $productId): bool
    {
        return in_array($productId, $this->productIds(), true);
    }

    public function count(): int
    {
        $ids = $this->productIds();
        if ($ids === []) {
            return 0;
        }

        return Product::query()
            ->published()
            ->whereIn('id', $ids)
            ->count();
    }

    /**
     * Toggles a published product in the session comparison list (max 4 items).
     *
     * @return array{comparing: bool, limitReached: bool, count: int}
     */
    public function toggle(int $productId): array
    {
        $product = Product::query()->published()->findOrFail($productId);
        $ids = $this->productIds();

        if (in_array($product->id, $ids, true)) {
            $next = array_values(array_filter($ids, static fn (int $id): bool => $id !== $product->id));
            $this->session->put(self::SESSION_KEY, $next);

            return [
                'comparing' => false,
                'limitReached' => false,
                'count' => count($next),
            ];
        }

        // Purge unpublished/deleted IDs before checking capacity.
        $validExisting = Product::query()
            ->published()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $orderedExisting = array_values(array_filter(
            $ids,
            static fn (int $id): bool => in_array($id, $validExisting, true),
        ));

        if (count($orderedExisting) >= self::MAX_ITEMS) {
            $this->session->put(self::SESSION_KEY, $orderedExisting);

            return [
                'comparing' => false,
                'limitReached' => true,
                'count' => count($orderedExisting),
            ];
        }

        $orderedExisting[] = $product->id;
        $this->session->put(self::SESSION_KEY, $orderedExisting);

        return [
            'comparing' => true,
            'limitReached' => false,
            'count' => count($orderedExisting),
        ];
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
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
            ->filter(static fn (?Product $product): bool => $product instanceof Product)
            ->values();
    }

    /**
     * Collects the ordered union of specification labels across the given product DTOs.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<string>
     */
    public function specLabels(array $items): array
    {
        $labels = [];
        $seen = [];

        foreach ($items as $item) {
            $specs = $item['specs'] ?? [];
            if (! is_array($specs)) {
                continue;
            }

            foreach ($specs as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $label = trim((string) ($row['label'] ?? ''));
                $key = mb_strtolower($label);

                if ($label === '' || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $labels[] = $label;
            }
        }

        return $labels;
    }

    /**
     * Finds the specification value for a label inside a product DTO.
     *
     * @param  array<string, mixed>  $item
     */
    public function specValueFor(array $item, string $targetLabel): ?string
    {
        $targetKey = mb_strtolower(trim($targetLabel));
        $specs = $item['specs'] ?? [];

        if (! is_array($specs)) {
            return null;
        }

        foreach ($specs as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = mb_strtolower(trim((string) ($row['label'] ?? '')));
            if ($label === $targetKey) {
                $val = trim((string) ($row['value'] ?? ''));

                return $val !== '' ? $val : null;
            }
        }

        return null;
    }
}
