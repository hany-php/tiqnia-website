@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => __('ui.compare_title').' | '.$shell->companyName,
    'description' => __('ui.compare_subtitle'),
])

@section('content')
    @php
        $shopUrl = url($locale === 'en' ? '/en/shop' : '/shop');
        $toggleUrl = url($locale === 'en' ? '/en/compare/toggle' : '/compare/toggle');
        $clearUrl = url($locale === 'en' ? '/en/compare/clear' : '/compare/clear');
    @endphp

    <section class="w-full py-10 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-sm text-[var(--color-text-muted)] mb-6">
                <a href="{{ url($locale === 'en' ? '/en' : '/') }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.breadcrumb_home') }}</a>
                <span aria-hidden="true">/</span>
                <a href="{{ $shopUrl }}" class="hover:text-[var(--color-primary-text)]">{{ __('ui.store_page_title') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-[var(--color-text)] font-medium" aria-current="page">{{ __('ui.compare_title') }}</span>
            </nav>

            <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--color-text)]">{{ __('ui.compare_title') }}</h1>
                    <p class="mt-2 text-sm sm:text-base text-[var(--color-text-muted)]">{{ __('ui.compare_subtitle') }}</p>
                </div>

                @if (! empty($items))
                    <form method="POST" action="{{ $clearUrl }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] hover:border-[var(--color-error-border)] hover:text-[var(--color-error)] px-4 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors cursor-pointer"
                        >
                            <x-ui.material-icon name="delete_sweep" class="w-4 h-4" />
                            <span>{{ __('ui.compare_clear_btn') }}</span>
                        </button>
                    </form>
                @endif
            </div>

            @if (session('compare_status'))
                <div role="status" class="mb-6 rounded-xl border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-success)]">
                    {{ session('compare_status') }}
                </div>
            @endif

            @if (session('compare_error'))
                <div role="alert" class="mb-6 rounded-xl border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-4 py-3 text-sm font-semibold text-[var(--color-error)]">
                    {{ session('compare_error') }}
                </div>
            @endif

            @if (empty($items))
                <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-10 text-center space-y-4">
                    <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-primary-text)]">
                        <x-ui.material-icon name="compare_arrows" class="w-7 h-7" />
                    </div>
                    <h2 class="text-xl font-bold text-[var(--color-text)]">{{ __('ui.compare_empty_title') }}</h2>
                    <p class="text-sm text-[var(--color-text-muted)] max-w-md mx-auto">{{ __('ui.compare_empty_hint') }}</p>
                    <a
                        href="{{ $shopUrl }}"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 text-sm font-bold text-white transition-colors"
                    >
                        <x-ui.material-icon name="storefront" class="w-4 h-4" />
                        <span>{{ __('ui.store_back_to_shop') }}</span>
                    </a>
                </div>
            @else
                <div class="overflow-x-auto rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] shadow-xs">
                    <table class="w-full min-w-[640px] border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-[var(--color-border)] bg-[var(--color-surface)] align-top">
                                <th scope="col" class="w-44 p-4 text-start font-bold text-[var(--color-text-muted)]">
                                    {{ __('ui.compare_attribute_col') }}
                                </th>
                                @foreach ($items as $item)
                                    <th scope="col" class="min-w-[200px] p-4 text-start border-s border-[var(--color-border)]">
                                        <div class="flex flex-col gap-3">
                                            <div class="flex items-start justify-between gap-2">
                                                <a href="{{ $item['url'] }}" class="font-bold text-[var(--color-text)] hover:text-[var(--color-primary-text)] line-clamp-2">
                                                    {{ $item['name'] }}
                                                </a>
                                                <form method="POST" action="{{ $toggleUrl }}">
                                                    @csrf
                                                    <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                                    <button
                                                        type="submit"
                                                        aria-label="{{ __('ui.compare_remove_label') }}: {{ $item['name'] }}"
                                                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-card)] text-[var(--color-text-muted)] hover:border-[var(--color-error-border)] hover:text-[var(--color-error)] cursor-pointer"
                                                    >
                                                        <x-ui.material-icon name="close" class="w-4 h-4" />
                                                    </button>
                                                </form>
                                            </div>

                                            @if (! empty($item['cover']))
                                                <a href="{{ $item['url'] }}" class="block overflow-hidden rounded-xl border border-[var(--color-border)] bg-[var(--color-surface-card)]">
                                                    <img
                                                        src="{{ $item['cover'] }}"
                                                        alt="{{ $item['name'] }}"
                                                        width="320"
                                                        height="220"
                                                        loading="lazy"
                                                        class="aspect-[4/3] w-full object-contain"
                                                    >
                                                </a>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--color-border)]">
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_price') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)]">
                                        @if ($item['hasPrice'])
                                            <div class="flex flex-wrap items-baseline gap-2">
                                                <span class="tiqnia-price-text text-lg font-extrabold">{{ $item['formattedSalePrice'] }}</span>
                                                @if (! empty($item['hasActiveDiscount']) && ! empty($item['formattedCompareAtPrice']))
                                                    <span class="text-xs text-[var(--color-text-muted)] line-through">{{ $item['formattedCompareAtPrice'] }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="font-semibold text-[var(--color-secondary-dark)]">{{ __('ui.store_price_on_request') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_availability') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)]">
                                        @if ($item['inStock'])
                                            <span class="inline-flex items-center rounded-full border border-[var(--color-success-border)] bg-[var(--color-success-bg)] px-2.5 py-0.5 text-xs font-bold text-[var(--color-success)]">
                                                {{ $item['lowStock'] ? __('ui.store_low_stock_short') : __('ui.store_in_stock') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-[var(--color-error-border)] bg-[var(--color-error-bg)] px-2.5 py-0.5 text-xs font-bold text-[var(--color-error)]">
                                                {{ __('ui.store_out_of_stock') }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_category') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)] text-[var(--color-text)]">{{ $item['categoryName'] !== '' ? $item['categoryName'] : '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_brand') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)] text-[var(--color-text)]">{{ $item['brand']['label'] ?? '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_sku') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)] font-mono text-xs text-[var(--color-text)]" dir="ltr">{{ $item['sku'] ?? '—' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_warranty') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)] text-[var(--color-text)]">
                                        {{ ! empty($item['warrantyMonths']) ? __('ui.store_warranty_months_badge', ['months' => $item['warrantyMonths']]) : '—' }}
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_rating') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)]">
                                        @if ((int) ($item['reviewsCount'] ?? 0) > 0)
                                            <div class="flex items-center gap-1.5">
                                                <x-shop.rating-stars :rating="$item['reviewsAvg']" size="w-4 h-4" />
                                                <span class="text-xs font-semibold text-[var(--color-text-muted)]" dir="ltr">({{ $item['reviewsCount'] }})</span>
                                            </div>
                                        @else
                                            <span class="text-[var(--color-text-muted)]">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @foreach ($specLabels as $specLabel)
                                <tr>
                                    <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ $specLabel }}</th>
                                    @foreach ($items as $item)
                                        <td class="p-4 border-s border-[var(--color-border)] text-[var(--color-text)]">
                                            {{ $compareService->specValueFor($item, $specLabel) ?? '—' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th scope="row" class="p-4 text-start font-semibold text-[var(--color-text-muted)] bg-[var(--color-surface)]/50">{{ __('ui.compare_row_actions') }}</th>
                                @foreach ($items as $item)
                                    <td class="p-4 border-s border-[var(--color-border)]">
                                        <div class="flex flex-col gap-2">
                                            @if ($enableCart && $item['inStock'] && $item['hasPrice'])
                                                <form method="POST" action="{{ url($locale === 'en' ? '/en/cart/add' : '/cart/add') }}">
                                                    @csrf
                                                    <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex w-full min-h-[44px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-3 py-2 text-xs sm:text-sm font-bold text-white cursor-pointer"
                                                    >
                                                        <x-ui.material-icon name="add_shopping_cart" class="w-4 h-4" />
                                                        <span>{{ __('ui.store_add_to_cart') }}</span>
                                                    </button>
                                                </form>
                                            @endif
                                            <a
                                                href="{{ $item['url'] }}"
                                                class="inline-flex w-full min-h-[44px] items-center justify-center gap-1.5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-3 py-2 text-xs sm:text-sm font-semibold text-[var(--color-text)]"
                                            >
                                                <span>{{ __('ui.blog_view_product_btn') }}</span>
                                            </a>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
