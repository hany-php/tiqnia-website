<x-filament-panels::page>
    <div class="space-y-6">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('ui.admin_category_import_instructions') }}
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
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_category_col_name_ar') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_category_col_name_en') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_page_slug') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_category_col_sort_order') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('ui.admin_is_active') }}</th>
                            <th class="py-2 text-start">{{ __('ui.admin_import_col_notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($review['rows'] as $row)
                            <tr class="border-b">
                                <td class="py-2 pe-3">{{ $row['row'] }}</td>
                                <td class="py-2 pe-3">{{ __('ui.admin_import_action_'.$row['action']) }}</td>
                                <td class="py-2 pe-3">{{ $row['nameAr'] !== '' ? $row['nameAr'] : '—' }}</td>
                                <td class="py-2 pe-3" dir="ltr">{{ $row['nameEn'] ?? '—' }}</td>
                                <td class="py-2 pe-3" dir="ltr">{{ $row['slug'] ?? '—' }}</td>
                                <td class="py-2 pe-3">{{ $row['sortOrder'] ?? '—' }}</td>
                                <td class="py-2 pe-3">
                                    @if ($row['isActive'] === true)
                                        {{ __('ui.admin_category_yes') }}
                                    @elseif ($row['isActive'] === false)
                                        {{ __('ui.admin_category_no') }}
                                    @else
                                        —
                                    @endif
                                </td>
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
