<?php

declare(strict_types=1);

use App\Services\SiteShellData;
use App\Services\StoreInventoryExcelService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(static function (): void {
            /** @var array<string, list<array{id: int, products_count: int}>> $groups */
            $groups = [];

            $counts = DB::table('products')
                ->selectRaw('product_category_id, COUNT(*) as cnt')
                ->groupBy('product_category_id')
                ->pluck('cnt', 'product_category_id')
                ->all();

            foreach (DB::table('product_categories')->select(['id', 'name'])->orderBy('id')->get() as $row) {
                $name = json_decode((string) $row->name, true);
                $ar = is_array($name) ? trim((string) ($name['ar'] ?? '')) : '';
                if ($ar === '') {
                    continue;
                }

                $key = StoreInventoryExcelService::normalizeCategoryKey($ar);
                if ($key === '') {
                    continue;
                }

                $id = (int) $row->id;
                $groups[$key][] = [
                    'id' => $id,
                    'products_count' => (int) ($counts[$id] ?? 0),
                ];
            }

            $mergedAny = false;

            foreach ($groups as $categories) {
                if (count($categories) < 2) {
                    continue;
                }

                // Keep the category with the most products (tie-break: lowest id).
                usort($categories, static function (array $a, array $b): int {
                    $countCmp = $b['products_count'] <=> $a['products_count'];

                    return $countCmp !== 0 ? $countCmp : ($a['id'] <=> $b['id']);
                });

                $canonical = array_shift($categories);

                foreach ($categories as $duplicate) {
                    DB::table('products')
                        ->where('product_category_id', $duplicate['id'])
                        ->update(['product_category_id' => $canonical['id']]);

                    DB::table('product_categories')
                        ->where('id', $duplicate['id'])
                        ->delete();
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
