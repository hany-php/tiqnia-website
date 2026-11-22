<x-filament-panels::page>
    <div class="space-y-6">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            ارفع ملف مخزون Excel بنفس أعمدة الملف الحالي (9 أعمدة بنفس الترتيب).
            اضغط "Review import" لرفع الملف وعرض المراجعة أولاً، وبعد التأكد اضغط
            "Confirm import" للحفظ — لا يتم حفظ أي شيء قبل التأكيد.
        </p>

        @if ($review)
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="mb-2 text-base font-semibold">مراجعة الاستيراد — {{ $review['fileName'] }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    إجمالي الصفوف: {{ $review['totalRows'] }} —
                    تحديث: {{ $review['toUpdate'] }} —
                    جديد: {{ $review['toCreate'] }} —
                    متخطى: {{ $review['skipped'] }}
                </p>

                <table class="mt-4 w-full text-sm">
                    <thead>
                        <tr class="border-b text-right">
                            <th class="py-2">الصف</th>
                            <th class="py-2">الإجراء</th>
                            <th class="py-2">الاسم</th>
                            <th class="py-2">الباركود</th>
                            <th class="py-2">الفئة</th>
                            <th class="py-2">سعر البيع</th>
                            <th class="py-2">الكمية</th>
                            <th class="py-2">ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($review['rows'] as $row)
                            <tr class="border-b">
                                <td class="py-2">{{ $row['row'] }}</td>
                                <td class="py-2">{{ $row['action'] }}</td>
                                <td class="py-2">{{ $row['name'] }}</td>
                                <td class="py-2">{{ $row['barcode'] ?? '—' }}</td>
                                <td class="py-2">{{ $row['category'] ?? '—' }}</td>
                                <td class="py-2">{{ $row['salePriceEgp'] ?? '—' }}</td>
                                <td class="py-2">{{ $row['quantity'] ?? '—' }}</td>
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
