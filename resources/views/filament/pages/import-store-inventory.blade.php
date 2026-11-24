<x-filament-panels::page>
    <div class="space-y-6">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('ui.admin_import_instructions') }}
        </p>

        @if ($review)
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="mb-2 text-base font-semibold">
                    {{ __('ui.admin_import_review_heading', ['file' => $review['fileName']]) }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ __('ui.admin_import_review_summary', [
                        'total' => $review['totalRows'],
                        'update' => $review['toUpdate'],
                        'create' => $review['toCreate'],
                        'skipped' => $review['skipped'],
                    ]) }}
                </p>

                <table class="mt-4 w-full text-sm">
                    <thead>
                        <tr class="border-b text-start">
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_import_col_row') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_import_col_action') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_item_title') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_product_barcode') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_product_category') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_product_sale_price') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_product_stock') }}</th>
                            <th class="py-2 text-start">{{ __('ui.admin_import_col_notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($review['rows'] as $row)
                            <tr class="border-b">
                                <td class="py-2 pe-3">{{ $row['row'] }}</td>
                                <td class="py-2 pe-3">{{ __('ui.admin_import_action_'.$row['action']) }}</td>
                                <td class="py-2 pe-3">{{ $row['name'] }}</td>
                                <td class="py-2 pe-3" dir="ltr">{{ $row['barcode'] ?? '—' }}</td>
                                <td class="py-2 pe-3">{{ $row['category'] ?? '—' }}</td>
                                <td class="py-2 pe-3">{{ $row['salePriceEgp'] ?? '—' }}</td>
                                <td class="py-2 pe-3">{{ $row['quantity'] ?? '—' }}</td>
                                <td class="py-2">
                                    @foreach ($row['errors'] as $error)
                                        <span class="block text-red-600">{{ $error }}</span>
                                    @endforeach
                                    @foreach ($row['warnings'] as $warning)
                                        <span class="block text-amber-600">{{ $warning }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
