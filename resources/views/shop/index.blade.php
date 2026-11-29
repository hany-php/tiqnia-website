@extends('layouts.app', [
    'seo' => $seo ?? null,
    'title' => ($storefront['heroTitle'] ?? __('ui.store_page_title')).' | '.$shell->companyName,
    'description' => $storefront['heroSubtitle'] ?? __('ui.store_page_subtitle'),
    'loadMaterialSymbolsFont' => $loadMaterialSymbolsFont ?? false,
])

@section('content')
    @php
        $showHero = (bool) ($storefront['showHeroBanner'] ?? true);
        $showHeroSearch = (bool) ($storefront['showHeroSearch'] ?? true);
        $showTrustBadges = (bool) ($storefront['showTrustBadges'] ?? true);
        $trustBadges = $storefront['trustBadges'] ?? [];
        $showCategoryStrip = (bool) ($storefront['showCategoryStrip'] ?? true);
        $showFilters = (bool) ($storefront['showFilters'] ?? true);
        $sidebarPosition = (string) ($storefront['sidebarPosition'] ?? 'start');
        $filterBlocks = $storefront['filterBlocks'] ?? [];
        $desktopCols = (int) ($storefront['desktopColumns'] ?? 3);

        $gridColsClass = match ($desktopCols) {
            2 => 'grid-cols-1 sm:grid-cols-2',
            4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4',
            default => 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3',
        };

        $layoutGridClass = $showFilters
            ? ($sidebarPosition === 'end'
                ? 'grid-cols-1 lg:grid-cols-[minmax(0,1fr)_292px]'
                : 'grid-cols-1 lg:grid-cols-[292px_minmax(0,1fr)]')
            : 'grid-cols-1';
    @endphp

    {{-- Storefront Hero + Prominent Live Search --}}
    @if ($showHero)
        <section class="tiqnia-bg-brand-gradient relative overflow-hidden py-10 md:py-14 text-white">
            <div class="tiqnia-store-hero-glow" aria-hidden="true"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-3xl text-center">
                    @if (($storefront['heroBadge'] ?? '') !== '')
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs sm:text-sm font-semibold text-white backdrop-blur-xs mb-4">
                            <x-ui.material-icon name="storefront" class="w-4 h-4" />
                            <span>{{ $storefront['heroBadge'] }}</span>
                        </span>
                    @endif

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white mb-3">
                        {{ $storefront['heroTitle'] ?? __('ui.store_page_title') }}
                    </h1>

                    @if (($storefront['heroSubtitle'] ?? '') !== '')
                        <p class="mx-auto max-w-2xl text-sm sm:text-base lg:text-lg text-white/90 leading-relaxed mb-7">
                            {{ $storefront['heroSubtitle'] }}
                        </p>
                    @endif

                    @if ($showHeroSearch)
                        <search class="block">
                            <form
                                method="GET"
                                action="{{ $shopBaseUrl }}"
                                data-shop-search-form
                                class="mx-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 rounded-[var(--radius-card)] bg-[var(--color-surface-card)] p-2 shadow-xl ring-1 ring-black/10"
                            >
                                <div data-shop-live-region="search-hidden-inputs" class="contents">
                                    @if ($filters['category'] !== null)
                                        <input type="hidden" name="category" value="{{ $filters['category'] }}">
                                    @endif
                                    @if ($filters['brand'] !== null)
                                        <input type="hidden" name="brand" value="{{ $filters['brand'] }}">
                                    @endif
                                    @if ($filters['model'] !== '')
                                        <input type="hidden" name="model" value="{{ $filters['model'] }}">
                                    @endif
                                    @if ($filters['min_price'] !== null)
                                        <input type="hidden" name="min_price" value="{{ $filters['min_price'] }}">
                                    @endif
                                    @if ($filters['max_price'] !== null)
                                        <input type="hidden" name="max_price" value="{{ $filters['max_price'] }}">
                                    @endif
                                    @if ($filters['in_stock'])
                                        <input type="hidden" name="in_stock" value="1">
                                    @endif
                                    @if ($filters['featured'])
                                        <input type="hidden" name="featured" value="1">
                                    @endif
                                    @if ($filters['sort'] !== 'default')
                                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                                    @endif
                                </div>

                                <div class="relative flex flex-1 items-center">
                                    <span class="pointer-events-none absolute start-3.5 text-[var(--color-text-muted)]">
                                        <x-ui.material-icon name="search" class="w-5 h-5" />
                                    </span>
                                    <label for="shop-search" class="sr-only">{{ __('ui.store_search_label') }}</label>
                                    <input
                                        type="search"
                                        id="shop-search"
                                        name="q"
                                        value="{{ $search }}"
                                        placeholder="{{ __('ui.store_search_placeholder') }}"
                                        data-shop-debounced-submit
                                        autocorrect="off"
                                        autocapitalize="none"
                                        spellcheck="false"
                                        enterkeyhint="search"
                                        class="w-full min-h-[48px] rounded-xl border-0 bg-transparent ps-11 pe-4 py-2.5 text-sm sm:text-base text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:outline-none"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-6 py-2.5 text-sm sm:text-base font-bold text-white transition-colors shrink-0"
                                >
                                    <x-ui.material-icon name="search" class="w-4 h-4" />
                                    <span>{{ __('ui.store_search_button') }}</span>
                                </button>
                            </form>
                        </search>
                    @endif

                    @if ($showTrustBadges && $trustBadges !== [])
                        <ul class="mt-6 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs sm:text-sm font-medium text-white/95">
                            @foreach ($trustBadges as $badge)
                                <li class="inline-flex items-center gap-1.5">
                                    <x-ui.material-icon :name="$badge['icon']" class="w-4 h-4 text-white/90" />
                                    <span>{{ $badge['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    @else
        <section class="border-b border-[var(--color-border)] bg-[var(--color-surface-card)] py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--color-text)]">
                    {{ $storefront['heroTitle'] ?? __('ui.store_page_title') }}
                </h1>
            </div>
        </section>
    @endif

    {{-- Category Discovery Strip --}}
    @if ($showCategoryStrip)
        <section class="border-b border-[var(--color-border)] bg-[var(--color-surface-card)] py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" data-shop-live-region="categories">
                <nav aria-label="{{ __('ui.store_categories_nav_label') }}" class="tiqnia-category-strip flex items-center gap-2 overflow-x-auto pb-1 lg:flex-wrap lg:overflow-visible lg:pb-0">
                    @php
                        $allCategoryUrl = $filterService->buildUrl($shopBaseUrl, $filters, ['category' => null]);
                    @endphp
                    <a
                        href="{{ $allCategoryUrl }}"
                        data-shop-live-link
                        @if ($selectedCategory === null) aria-current="true" @endif
                        class="inline-flex min-h-[42px] shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition-colors {{ $selectedCategory === null ? 'border-transparent bg-[var(--color-primary)] text-white shadow-xs' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                    >
                        <x-ui.material-icon name="category" class="w-4 h-4" />
                        <span>{{ __('ui.store_all_categories') }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $selectedCategory === null ? 'bg-white/20 text-white' : 'bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' }}">
                            {{ $totalPublished }}
                        </span>
                    </a>

                    @foreach ($categories as $category)
                        @php
                            $isCurrentCat = $selectedCategory === $category['slug'];
                            $catUrl = $filterService->buildUrl($shopBaseUrl, $filters, ['category' => $category['slug']]);
                        @endphp
                        <a
                            href="{{ $catUrl }}"
                            data-shop-live-link
                            @if ($isCurrentCat) aria-current="true" @endif
                            class="inline-flex min-h-[42px] shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition-colors {{ $isCurrentCat ? 'border-transparent bg-[var(--color-primary)] text-white shadow-xs' : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)]' }}"
                        >
                            <x-ui.material-icon :name="$category['icon']" class="w-4 h-4" />
                            <span>{{ $category['name'] }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $isCurrentCat ? 'bg-white/20 text-white' : 'bg-[var(--color-surface-card)] text-[var(--color-text-muted)]' }}">
                                {{ $category['count'] }}
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>
    @endif

    {{-- Main Catalog Area: Sticky Sidebar + Product Grid --}}
    <section class="w-full py-8 md:py-12" data-shop-storefront>
        <div class="sr-only" aria-live="polite" data-shop-live-announcer></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid {{ $layoutGridClass }} gap-8 items-start">
                {{-- Desktop Sticky Sidebar Filters (start side) --}}
                @if ($showFilters && $sidebarPosition !== 'end')
                    <aside class="hidden lg:block lg:sticky lg:top-24" aria-label="{{ __('ui.store_filters_heading') }}" data-shop-live-region="desktop-sidebar">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h2 class="inline-flex items-center gap-2 text-base font-bold text-[var(--color-text)]">
                                <x-ui.material-icon name="tune" class="w-5 h-5 text-[var(--color-primary)]" />
                                <span>{{ __('ui.store_filters_heading') }}</span>
                            </h2>
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-[var(--color-primary)] px-2 text-xs font-bold text-white">
                                    {{ $activeFilterCount }}
                                </span>
                            @endif
                        </div>

                        <x-shop.filter-form
                            id-prefix="desktop"
                            :locale="$locale"
                            :shop-base-url="$shopBaseUrl"
                            :filters="$filters"
                            :filter-service="$filterService"
                            :filter-blocks="$filterBlocks"
                            :categories="$categories"
                            :brands="$brands"
                            :quick-specs="$quickSpecs"
                            :price-bounds="$priceBounds"
                            :price-presets="$pricePresets"
                            :total-published="$totalPublished"
                            :total-matching="$totalMatching"
                            :active-filter-count="$activeFilterCount"
                        />
                    </aside>
                @endif

                {{-- Main Results Column --}}
                <div class="min-w-0" data-shop-live-region="results">
                    {{-- Toolbar: Mobile Filter Trigger + Results Count + Sort --}}
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] p-3.5 shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            @if ($showFilters)
                                <button
                                    type="button"
                                    data-shop-filter-open
                                    data-testid="shop-mobile-filter-trigger"
                                    class="inline-flex lg:hidden min-h-[44px] items-center gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] hover:border-[var(--color-primary)] px-3.5 py-2 text-sm font-semibold text-[var(--color-text)] transition-colors"
                                >
                                    <x-ui.material-icon name="tune" class="w-4 h-4 text-[var(--color-primary)]" />
                                    <span>{{ __('ui.store_filters_button') }}</span>
                                    @if ($activeFilterCount > 0)
                                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[var(--color-primary)] px-1.5 text-xs font-bold text-white">
                                            {{ $activeFilterCount }}
                                        </span>
                                    @endif
                                </button>
                            @endif

                            <p class="text-sm font-semibold text-[var(--color-text)]" data-testid="shop-results-count">
                                {{ __('ui.store_results_count', ['count' => $totalMatching]) }}
                            </p>
                        </div>

                        <form method="GET" action="{{ $shopBaseUrl }}" data-shop-sort-form class="flex items-center gap-2">
                            @if ($filters['category'] !== null)
                                <input type="hidden" name="category" value="{{ $filters['category'] }}">
                            @endif
                            @if ($filters['q'] !== '')
                                <input type="hidden" name="q" value="{{ $filters['q'] }}">
                            @endif
                            @if ($filters['brand'] !== null)
                                <input type="hidden" name="brand" value="{{ $filters['brand'] }}">
                            @endif
                            @if ($filters['model'] !== '')
                                <input type="hidden" name="model" value="{{ $filters['model'] }}">
                            @endif
                            @if ($filters['min_price'] !== null)
                                <input type="hidden" name="min_price" value="{{ $filters['min_price'] }}">
                            @endif
                            @if ($filters['max_price'] !== null)
                                <input type="hidden" name="max_price" value="{{ $filters['max_price'] }}">
                            @endif
                            @if ($filters['in_stock'])
                                <input type="hidden" name="in_stock" value="1">
                            @endif
                            @if ($filters['featured'])
                                <input type="hidden" name="featured" value="1">
                            @endif

                            <label for="shop-sort" class="text-xs sm:text-sm font-medium text-[var(--color-text-muted)]">
                                {{ __('ui.store_sort_label') }}
                            </label>
                            <select
                                id="shop-sort"
                                name="sort"
                                data-shop-auto-submit
                                class="min-h-[44px] rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-sm font-medium text-[var(--color-text)]"
                            >
                                <option value="default" @selected($sort === 'default')>{{ __('ui.store_sort_default') }}</option>
                                <option value="price_asc" @selected($sort === 'price_asc')>{{ __('ui.store_sort_price_asc') }}</option>
                                <option value="price_desc" @selected($sort === 'price_desc')>{{ __('ui.store_sort_price_desc') }}</option>
                                <option value="newest" @selected($sort === 'newest')>{{ __('ui.store_sort_newest') }}</option>
                                <option value="name_asc" @selected($sort === 'name_asc')>{{ __('ui.store_sort_name_asc') }}</option>
                            </select>
                            <noscript>
                                <button
                                    type="submit"
                                    class="min-h-[44px] rounded-xl bg-[var(--color-primary)] px-3 py-2 text-xs font-semibold text-white"
                                >
                                    {{ __('ui.store_filters_apply') }}
                                </button>
                            </noscript>
                        </form>
                    </div>

                    {{-- Active Filter Chips --}}
                    @if ($activeChips !== [])
                        <div class="mb-6 flex flex-wrap items-center gap-2" data-testid="shop-active-filters">
                            @foreach ($activeChips as $chip)
                                <a
                                    href="{{ $chip['removeUrl'] }}"
                                    data-shop-live-link
                                    aria-label="{{ __('ui.store_remove_filter_label', ['label' => $chip['label']]) }}"
                                    class="inline-flex min-h-[36px] items-center gap-1.5 rounded-full border border-[var(--color-primary)]/30 bg-[var(--color-primary)]/10 px-3 py-1 text-xs sm:text-sm font-semibold text-[var(--color-text)] hover:bg-[var(--color-primary)] hover:text-white transition-colors"
                                >
                                    <span>{{ $chip['label'] }}</span>
                                    <x-ui.material-icon name="close" class="w-4 h-4" />
                                </a>
                            @endforeach

                            <a
                                href="{{ $shopBaseUrl }}"
                                data-shop-live-link
                                class="inline-flex min-h-[36px] items-center gap-1 rounded-full px-3 py-1 text-xs sm:text-sm font-semibold text-[var(--color-secondary-dark)] hover:underline"
                            >
                                <x-ui.material-icon name="restart_alt" class="w-4 h-4" />
                                <span>{{ __('ui.store_reset_filters') }}</span>
                            </a>
                        </div>
                    @endif

                    {{-- Product Grid or Empty State --}}
                    @if ($products === [])
                        <div class="rounded-[var(--radius-card)] border border-[var(--color-border)] bg-[var(--color-surface-card)] px-6 py-14 text-center shadow-xs">
                            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[var(--color-surface)] border border-[var(--color-border)] text-[var(--color-primary)]">
                                <x-ui.material-icon name="search" class="w-8 h-8" />
                            </div>
                            <h2 class="text-xl font-bold text-[var(--color-text)] mb-2">{{ __('ui.store_no_products') }}</h2>
                            <p class="mx-auto max-w-md text-sm text-[var(--color-text-muted)] leading-relaxed mb-6">
                                {{ __('ui.store_no_products_hint') }}
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-3">
                                <a
                                    href="{{ $shopBaseUrl }}"
                                    data-shop-live-link
                                    class="inline-flex min-h-[46px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] px-5 py-2.5 text-sm font-semibold text-white transition-colors"
                                >
                                    <x-ui.material-icon name="restart_alt" class="w-4 h-4" />
                                    <span>{{ __('ui.store_show_all_products') }}</span>
                                </a>
                                @if (($storefront['enableWhatsapp'] ?? true) && $shell->whatsappHref !== '')
                                    <a
                                        href="{{ $shell->whatsappHref }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-[46px] items-center justify-center gap-2 rounded-[var(--radius-card)] bg-[var(--color-whatsapp)] hover:bg-[var(--color-whatsapp-hover)] px-5 py-2.5 text-sm font-semibold text-white transition-colors"
                                    >
                                        <x-ui.whatsapp-icon class="w-4 h-4" />
                                        <span>{{ __('ui.store_whatsapp_button') }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="grid {{ $gridColsClass }} gap-6" data-testid="shop-products-grid">
                            @foreach ($products as $product)
                                <x-shop.product-card :product="$product" :locale="$locale" :storefront="$storefront" heading-tag="h2" :eager="$loop->index < 4" />
                            @endforeach
                        </div>

                        <div class="mt-10" data-shop-pagination>
                            {{ $paginator->links('components.ui.pagination') }}
                        </div>
                    @endif
                </div>

                {{-- Desktop Sticky Sidebar Filters (end side) --}}
                @if ($showFilters && $sidebarPosition === 'end')
                    <aside class="hidden lg:block lg:sticky lg:top-24" aria-label="{{ __('ui.store_filters_heading') }}" data-shop-live-region="desktop-sidebar">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h2 class="inline-flex items-center gap-2 text-base font-bold text-[var(--color-text)]">
                                <x-ui.material-icon name="tune" class="w-5 h-5 text-[var(--color-primary)]" />
                                <span>{{ __('ui.store_filters_heading') }}</span>
                            </h2>
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-[var(--color-primary)] px-2 text-xs font-bold text-white">
                                    {{ $activeFilterCount }}
                                </span>
                            @endif
                        </div>

                        <x-shop.filter-form
                            id-prefix="desktop"
                            :locale="$locale"
                            :shop-base-url="$shopBaseUrl"
                            :filters="$filters"
                            :filter-service="$filterService"
                            :filter-blocks="$filterBlocks"
                            :categories="$categories"
                            :brands="$brands"
                            :quick-specs="$quickSpecs"
                            :price-bounds="$priceBounds"
                            :price-presets="$pricePresets"
                            :total-published="$totalPublished"
                            :total-matching="$totalMatching"
                            :active-filter-count="$activeFilterCount"
                        />
                    </aside>
                @endif
            </div>
        </div>
    </section>

    {{-- Mobile Native Modal Filter Drawer --}}
    @if ($showFilters)
        <dialog
            id="shop-filter-drawer"
            closedby="any"
            aria-labelledby="shop-filter-drawer-title"
            data-testid="shop-filter-drawer"
            class="tiqnia-filter-drawer"
        >
            <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border)] bg-[var(--color-surface-card)] px-5 py-4 sticky top-0 z-10">
                <h2 id="shop-filter-drawer-title" class="inline-flex items-center gap-2 text-base font-bold text-[var(--color-text)]">
                    <x-ui.material-icon name="tune" class="w-5 h-5 text-[var(--color-primary)]" />
                    <span>{{ __('ui.store_filters_heading') }}</span>
                </h2>
                <button
                    type="button"
                    data-shop-filter-close
                    autofocus
                    aria-label="{{ __('ui.store_filters_close') }}"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:border-[var(--color-primary)] transition-colors"
                >
                    <x-ui.material-icon name="close" class="w-5 h-5" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5" data-shop-live-region="mobile-drawer-body">
                <x-shop.filter-form
                    id-prefix="mobile"
                    :locale="$locale"
                    :shop-base-url="$shopBaseUrl"
                    :filters="$filters"
                    :filter-service="$filterService"
                    :filter-blocks="$filterBlocks"
                    :categories="$categories"
                    :brands="$brands"
                    :quick-specs="$quickSpecs"
                    :price-bounds="$priceBounds"
                    :price-presets="$pricePresets"
                    :total-published="$totalPublished"
                    :total-matching="$totalMatching"
                    :active-filter-count="$activeFilterCount"
                />
            </div>
        </dialog>
    @endif
@endsection
