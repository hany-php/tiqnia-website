<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\SiteShellData;
use App\Services\StoreInventoryExcelService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(static function (): void {
            /** @var array<string, list<ProductCategory>> $groups */
            $groups = [];

            foreach (ProductCategory::query()->withCount('products')->orderBy('id')->get() as $category) {
                $ar = trim((string) $category->getTranslation('name', 'ar', false));
                if ($ar === '') {
                    continue;
                }

                $key = StoreInventoryExcelService::normalizeCategoryKey($ar);
                if ($key === '') {
                    continue;
                }

                $groups[$key][] = $category;
            }

            $mergedAny = false;

            foreach ($groups as $categories) {
                if (count($categories) < 2) {
                    continue;
                }

                // Keep the category with the most products (tie-break: lowest id).
                usort($categories, static function (ProductCategory $a, ProductCategory $b): int {
                    $countCmp = ((int) $b->products_count) <=> ((int) $a->products_count);

                    return $countCmp !== 0 ? $countCmp : ($a->id <=> $b->id);
                });

                $canonical = array_shift($categories);

                foreach ($categories as $duplicate) {
                    Product::query()
                        ->where('product_category_id', $duplicate->id)
                        ->update(['product_category_id' => $canonical->id]);

                    $duplicate->delete();
                    $mergedAny = true;
                }
            }

            if ($mergedAny) {
                SiteShellData::flushCache();
            }
        });
    }

    public function down(): void
    {
        // Data merge migration is intentionally irreversible.
    }
};
