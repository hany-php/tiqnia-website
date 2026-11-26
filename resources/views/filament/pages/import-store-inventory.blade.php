<x-filament-panels::page>
    @if (! $review)
        {{-- Unified Import & Export Hub (Products & Categories) --}}
        <div class="tiqnia-ie-grid">
            @if ($this->canExportProducts() || $this->canImportProducts())
                {{-- Card 1: Products & Inventory --}}
                <section class="tiqnia-ie-card">
                    <div class="tiqnia-ie-card-head">
                        <h2 class="tiqnia-ie-card-title">
                            {{ __('ui.admin_import_card_products_title') }}
                        </h2>
                        <p class="tiqnia-ie-card-desc">
                            {{ __('ui.admin_import_card_products_desc') }}
                        </p>
                    </div>

                    <div class="tiqnia-ie-actions">
                        @if ($this->canExportProducts())
                            <button
                                type="button"
                                wire:click="exportProducts"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-export"
                            >
                                {{ __('ui.admin_import_btn_export_products') }}
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="downloadProductsTemplate"
                            wire:loading.attr="disabled"
                            class="tiqnia-ie-btn tiqnia-ie-btn-template"
                        >
                            {{ __('ui.admin_import_btn_template_products') }}
                        </button>

                        @if ($this->canImportProducts())
                            <button
                                type="button"
                                wire:click="mountAction('importProducts')"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-import"
                            >
                                {{ __('ui.admin_import_btn_upload_products') }}
                            </button>
                        @endif
                    </div>
                </section>
            @endif

            @if ($this->canExportCategories() || $this->canImportCategories())
                {{-- Card 2: Categories --}}
                <section class="tiqnia-ie-card">
                    <div class="tiqnia-ie-card-head">
                        <h2 class="tiqnia-ie-card-title">
                            {{ __('ui.admin_import_card_categories_title') }}
                        </h2>
                        <p class="tiqnia-ie-card-desc">
                            {{ __('ui.admin_import_card_categories_desc') }}
                        </p>
                    </div>

                    <div class="tiqnia-ie-actions">
                        @if ($this->canExportCategories())
                            <button
                                type="button"
                                wire:click="exportCategories"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-export"
                            >
                                {{ __('ui.admin_import_btn_export_categories') }}
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="downloadCategoriesTemplate"
                            wire:loading.attr="disabled"
                            class="tiqnia-ie-btn tiqnia-ie-btn-template"
                        >
                            {{ __('ui.admin_import_btn_template_categories') }}
                        </button>

                        @if ($this->canImportCategories())
                            <button
                                type="button"
                                wire:click="mountAction('importCategories')"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-import"
                            >
                                {{ __('ui.admin_import_btn_upload_categories') }}
                            </button>
                        @endif
                    </div>
                </section>
            @endif

            @if ($this->canExportProducts() || $this->canImportProducts() || $this->canExportCategories() || $this->canImportCategories())
                {{-- Card 3: Bulk Product & Category Images (ZIP) --}}
                <section class="tiqnia-ie-card">
                    <div class="tiqnia-ie-card-head">
                        <h2 class="tiqnia-ie-card-title">
                            {{ __('ui.admin_import_card_media_title') }}
                        </h2>
                        <p class="tiqnia-ie-card-desc">
                            {{ __('ui.admin_import_card_media_desc') }}
                        </p>
                    </div>

                    <div class="tiqnia-ie-actions">
                        @if ($this->canExportProducts() || $this->canExportCategories())
                            <button
                                type="button"
                                wire:click="exportImagesZip"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-export"
                            >
                                {{ __('ui.admin_import_btn_export_images_zip') }}
                            </button>
                        @endif

                        @if ($this->canImportProducts())
                            <button
                                type="button"
                                wire:click="mountAction('importProductImages')"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-import"
                            >
                                {{ __('ui.admin_import_btn_upload_product_images') }}
                            </button>
                        @endif

                        @if ($this->canImportCategories())
                            <button
                                type="button"
                                wire:click="mountAction('importCategoryImages')"
                                wire:loading.attr="disabled"
                                class="tiqnia-ie-btn tiqnia-ie-btn-template"
                            >
                                {{ __('ui.admin_import_btn_upload_category_images') }}
                            </button>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        @if ($zipReport !== null)
            <section class="tiqnia-ie-card mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="tiqnia-ie-card-title">{{ __('ui.admin_import_zip_report_heading') }}</h2>
                        <p class="tiqnia-ie-card-desc">
                            @if ($zipReport['target'] === 'categories')
                                {{ __('ui.admin_import_zip_categories_summary', [
                                    'images' => $zipReport['importedImages'],
                                    'records' => $zipReport['matchedRecords'],
                                    'skipped' => count($zipReport['skipped']),
                                ]) }}
                            @else
                                {{ __('ui.admin_import_zip_products_summary', [
                                    'images' => $zipReport['importedImages'],
                                    'records' => $zipReport['matchedRecords'],
                                    'skipped' => count($zipReport['skipped']),
                                ]) }}
                            @endif
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="dismissZipReport"
                        class="tiqnia-ie-btn tiqnia-ie-btn-template"
                    >
                        {{ __('ui.admin_import_zip_dismiss') }}
                    </button>
                </div>

                @if ($zipReport['skipped'] !== [])
                    <div class="mt-4">
                        <p class="text-sm font-semibold mb-2">{{ __('ui.admin_import_zip_skipped_heading') }}</p>
                        <ul class="space-y-1 text-xs">
                            @foreach ($zipReport['skipped'] as $item)
                                <li>
                                    <code dir="ltr">{{ $item['file'] }}</code> — {{ $item['reason'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif
    @else
        @php
            $isProducts = ($review['type'] ?? 'products') === 'products';
            $isLegacyCategories = ! $isProducts && ($review['format'] ?? 'pos') === 'legacy';
            $reviewTitle = $isProducts
                ? __('ui.admin_import_preview_products_title')
                : __('ui.admin_import_preview_categories_title');
            $reviewSubtitle = __('ui.admin_import_preview_subtitle', ['file' => $review['fileName'] ?? '']);
        @endphp

        {{-- Interactive Import Preview & Diff Comparison Panel --}}
        <div
            wire:key="import-review-{{ $review['token'] }}"
            x-data="{
                rows: @js($review['rows'] ?? []),
                filter: 'all',
                search: '',
                selected: [],
                publishNew: false,
                init() {
                    this.selectNewAndModified();
                },
                get counts() {
                    return {
                        all: this.rows.length,
                        new: this.rows.filter(r => r.status === 'new').length,
                        modified: this.rows.filter(r => r.status === 'modified').length,
                        unchanged: this.rows.filter(r => r.status === 'unchanged').length,
                        error: this.rows.filter(r => r.status === 'error').length,
                    };
                },
                get filteredRows() {
                    const q = this.search.trim().toLowerCase();
                    return this.rows.filter(r => {
                        if (this.filter !== 'all' && r.status !== this.filter) {
                            return false;
                        }
                        if (!q) {
                            return true;
                        }
                        const haystack = [
                            r.barcode ?? '',
                            r.name ?? '',
                            r.nameAr ?? '',
                            r.nameEn ?? '',
                            r.slug ?? '',
                            r.category ?? '',
                            r.note ?? '',
                            String(r.row ?? ''),
                        ].join(' ').toLowerCase();
                        return haystack.includes(q);
                    });
                },
                get selectableFilteredRows() {
                    return this.filteredRows.filter(r => r.status !== 'error');
                },
                get allFilteredSelected() {
                    const valid = this.selectableFilteredRows;
                    return valid.length > 0 && valid.every(r => this.selected.includes(r.row));
                },
                get selectedStats() {
                    const set = new Set(this.selected);
                    let n = 0, m = 0, u = 0;
                    for (const r of this.rows) {
                        if (!set.has(r.row)) continue;
                        if (r.status === 'new') n++;
                        else if (r.status === 'modified') m++;
                        else if (r.status === 'unchanged') u++;
                    }
                    return { total: this.selected.length, new: n, modified: m, unchanged: u };
                },
                isSelected(rowNum) {
                    return this.selected.includes(rowNum);
                },
                toggleRow(rowNum) {
                    if (this.selected.includes(rowNum)) {
                        this.selected = this.selected.filter(n => n !== rowNum);
                    } else {
                        this.selected = [...this.selected, rowNum];
                    }
                },
                toggleAllFiltered() {
                    const validIds = this.selectableFilteredRows.map(r => r.row);
                    if (this.allFilteredSelected) {
                        const removeSet = new Set(validIds);
                        this.selected = this.selected.filter(n => !removeSet.has(n));
                    } else {
                        const merged = new Set([...this.selected, ...validIds]);
                        this.selected = Array.from(merged);
                    }
                },
                selectNewAndModified() {
                    this.selected = this.rows
                        .filter(r => r.status === 'new' || r.status === 'modified')
                        .map(r => r.row);
                },
                selectAllValid() {
                    this.selected = this.rows
                        .filter(r => r.status !== 'error')
                        .map(r => r.row);
                },
                clearSelection() {
                    this.selected = [];
                },
                submitSelected() {
                    if (this.selected.length === 0) return;
                    $wire.confirmSelected(this.selected, this.publishNew);
                },
            }"
            class="tiqnia-diff-shell"
        >
            {{-- Header --}}
            <div class="tiqnia-diff-header">
                <div class="tiqnia-diff-header-main">
                    <span class="tiqnia-diff-header-icon" aria-hidden="true">⇄</span>
                    <div>
                        <h2 class="tiqnia-diff-title">{{ $reviewTitle }}</h2>
                        <p class="tiqnia-diff-subtitle">{{ $reviewSubtitle }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="cancelReview"
                    class="tiqnia-diff-close"
                    aria-label="{{ __('ui.admin_import_cancel') }}"
                >
                    ✕
                </button>
            </div>

            {{-- Filter Pills --}}
            <div class="tiqnia-diff-pills" role="tablist">
                <button
                    type="button"
                    @click="filter = 'all'"
                    :class="filter === 'all' ? 'tiqnia-pill tiqnia-pill-all is-active' : 'tiqnia-pill tiqnia-pill-all'"
                >
                    <span>{{ __('ui.admin_import_filter_all') }}</span>
                    (<span x-text="counts.all"></span>)
                </button>
                <button
                    type="button"
                    @click="filter = 'new'"
                    :class="filter === 'new' ? 'tiqnia-pill tiqnia-pill-new is-active' : 'tiqnia-pill tiqnia-pill-new'"
                >
                    <span>{{ __('ui.admin_import_filter_new') }}</span>
                    (<span x-text="counts.new"></span>)
                </button>
                <button
                    type="button"
                    @click="filter = 'modified'"
                    :class="filter === 'modified' ? 'tiqnia-pill tiqnia-pill-modified is-active' : 'tiqnia-pill tiqnia-pill-modified'"
                >
                    <span>{{ __('ui.admin_import_filter_modified') }}</span>
                    (<span x-text="counts.modified"></span>)
                </button>
                <button
                    type="button"
                    @click="filter = 'unchanged'"
                    :class="filter === 'unchanged' ? 'tiqnia-pill tiqnia-pill-unchanged is-active' : 'tiqnia-pill tiqnia-pill-unchanged'"
                >
                    <span>{{ __('ui.admin_import_filter_unchanged') }}</span>
                    (<span x-text="counts.unchanged"></span>)
                </button>
                <button
                    type="button"
                    @click="filter = 'error'"
                    :class="filter === 'error' ? 'tiqnia-pill tiqnia-pill-error is-active' : 'tiqnia-pill tiqnia-pill-error'"
                >
                    <span>{{ __('ui.admin_import_filter_error') }}</span>
                    (<span x-text="counts.error"></span>)
                </button>
            </div>

            {{-- Search & Quick Selection Controls --}}
            <div class="tiqnia-diff-toolbar">
                <div class="tiqnia-diff-search-wrap">
                    <input
                        type="search"
                        x-model="search"
                        placeholder="{{ __('ui.admin_import_search_placeholder') }}"
                        class="tiqnia-diff-search"
                    />
                </div>

                <div class="tiqnia-diff-bulk-btns">
                    <button type="button" @click="selectNewAndModified()" class="tiqnia-diff-tool-btn tiqnia-diff-tool-primary">
                        {{ __('ui.admin_import_select_new_modified') }}
                    </button>
                    <button type="button" @click="selectAllValid()" class="tiqnia-diff-tool-btn">
                        {{ __('ui.admin_import_select_all_valid') }}
                    </button>
                    <button type="button" @click="clearSelection()" class="tiqnia-diff-tool-btn">
                        {{ __('ui.admin_import_clear_selection') }}
                    </button>
                </div>
            </div>

            {{-- Comparison Table --}}
            <div class="tiqnia-diff-table-wrap">
                <table class="tiqnia-diff-table">
                    <thead>
                        <tr>
                            <th class="tiqnia-col-check">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    @change="toggleAllFiltered()"
                                    aria-label="{{ __('ui.admin_import_select_all_valid') }}"
                                />
                            </th>
                            <th>{{ __('ui.admin_import_col_row') }}</th>
                            <th>{{ __('ui.admin_import_col_status') }}</th>
                            <th>{{ __('ui.admin_import_col_diff') }}</th>

                            @if ($isProducts)
                                <th>{{ __('ui.admin_product_sku') }}</th>
                                <th>{{ __('ui.admin_item_title') }}</th>
                                <th>{{ __('ui.admin_product_category') }}</th>
                                <th>{{ __('ui.admin_product_sale_price') }}</th>
                                <th>{{ __('ui.admin_product_cost_price') }}</th>
                                <th>{{ __('ui.admin_product_quantity_short') }}</th>
                                <th>{{ __('ui.admin_product_min_stock_short') }}</th>
                                <th>{{ __('ui.admin_product_track_serial_short') }}</th>
                                <th>{{ __('ui.admin_import_col_notes') }}</th>
                            @else
                                <th>{{ __('ui.admin_category_col_name_ar') }}</th>
                                <th>{{ __('ui.admin_product_count') }}</th>
                                @if ($isLegacyCategories)
                                    <th>{{ __('ui.admin_category_col_name_en') }}</th>
                                    <th>{{ __('ui.admin_page_slug') }}</th>
                                    <th>{{ __('ui.admin_category_col_sort_order') }}</th>
                                    <th>{{ __('ui.admin_is_active') }}</th>
                                @endif
                            @endif
                        </tr>
                    </thead>

                    <tbody>
                        <template x-if="filteredRows.length === 0">
                            <tr>
                                <td colspan="{{ $isProducts ? 13 : ($isLegacyCategories ? 10 : 6) }}" class="tiqnia-diff-empty">
                                    {{ __('ui.admin_import_empty_filter') }}
                                </td>
                            </tr>
                        </template>

                        <template x-for="row in filteredRows" :key="row.row">
                            <tr
                                :class="{
                                    'tiqnia-row-new': row.status === 'new',
                                    'tiqnia-row-modified': row.status === 'modified',
                                    'tiqnia-row-unchanged': row.status === 'unchanged',
                                    'tiqnia-row-error': row.status === 'error',
                                    'is-selected': isSelected(row.row),
                                }"
                            >
                                <td class="tiqnia-col-check">
                                    <input
                                        type="checkbox"
                                        :disabled="row.status === 'error'"
                                        :checked="isSelected(row.row)"
                                        @change="toggleRow(row.row)"
                                    />
                                </td>
                                <td class="tiqnia-num" x-text="row.row"></td>
                                <td>
                                    <span
                                        class="tiqnia-status-badge"
                                        :class="'tiqnia-badge-' + row.status"
                                        x-text="row.status === 'new'
                                            ? @js(__('ui.admin_import_status_new'))
                                            : (row.status === 'modified'
                                                ? @js(__('ui.admin_import_status_modified'))
                                                : (row.status === 'unchanged'
                                                    ? @js(__('ui.admin_import_status_unchanged'))
                                                    : @js(__('ui.admin_import_status_error'))))"
                                    ></span>
                                </td>
                                <td class="tiqnia-col-diff">
                                    <template x-if="row.status === 'error'">
                                        <div class="tiqnia-diff-list">
                                            <template x-for="(err, i) in row.errors" :key="'err-' + i">
                                                <span class="tiqnia-diff-error" x-text="err"></span>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="row.status === 'unchanged'">
                                        <div class="tiqnia-diff-list">
                                            <span class="tiqnia-diff-muted">{{ __('ui.admin_import_diff_unchanged') }}</span>
                                            <template x-for="(warn, i) in row.warnings" :key="'warn-u-' + i">
                                                <span class="tiqnia-diff-warning" x-text="warn"></span>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="row.status === 'new'">
                                        <div class="tiqnia-diff-list">
                                            <span class="tiqnia-diff-new">
                                                {{ $isProducts ? __('ui.admin_import_diff_new_product') : __('ui.admin_import_diff_new_category') }}
                                            </span>
                                            <template x-if="row.categoryIsNew">
                                                <span class="tiqnia-diff-auto-cat">
                                                    {{ __('ui.admin_import_auto_category_badge') }}: <strong x-text="row.category"></strong>
                                                </span>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="row.status === 'modified'">
                                        <div class="tiqnia-diff-list">
                                            <template x-for="(chg, i) in row.changes" :key="'chg-' + i">
                                                <span class="tiqnia-diff-chip">
                                                    <strong x-text="chg.label ?? chg.field"></strong>:
                                                    <span class="tiqnia-diff-from" x-text="chg.from"></span>
                                                    <span aria-hidden="true">←</span>
                                                    <span class="tiqnia-diff-to" x-text="chg.to"></span>
                                                </span>
                                            </template>
                                            <template x-if="row.categoryIsNew">
                                                <span class="tiqnia-diff-auto-cat">
                                                    {{ __('ui.admin_import_auto_category_badge') }}: <strong x-text="row.category"></strong>
                                                </span>
                                            </template>
                                        </div>
                                    </template>
                                </td>

                                @if ($isProducts)
                                    <td dir="ltr" class="tiqnia-sku" x-text="row.barcode ?? '—'"></td>
                                    <td class="tiqnia-name" x-text="row.name || '—'"></td>
                                    <td x-text="row.category ?? '—'"></td>
                                    <td class="tiqnia-num" x-text="row.salePriceEgp ?? '—'"></td>
                                    <td class="tiqnia-num" x-text="row.costPriceEgp ?? '—'"></td>
                                    <td class="tiqnia-num" x-text="row.quantity ?? '—'"></td>
                                    <td class="tiqnia-num" x-text="row.minStock ?? '—'"></td>
                                    <td class="tiqnia-num" x-text="row.trackSerial === null ? '—' : (row.trackSerial ? '1' : '0')"></td>
                                    <td x-text="row.note ?? '—'"></td>
                                @else
                                    <td class="tiqnia-name" x-text="row.nameAr || '—'"></td>
                                    <td class="tiqnia-num" x-text="row.productsCount ?? '—'"></td>
                                    @if ($isLegacyCategories)
                                        <td dir="ltr" x-text="row.nameEn ?? '—'"></td>
                                        <td dir="ltr" x-text="row.slug ?? '—'"></td>
                                        <td class="tiqnia-num" x-text="row.sortOrder ?? '—'"></td>
                                        <td x-text="row.isActive === null ? '—' : (row.isActive ? @js(__('ui.admin_category_yes')) : @js(__('ui.admin_category_no')))"></td>
                                    @endif
                                @endif
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Footer Bar --}}
            <div class="tiqnia-diff-footer">
                <div class="tiqnia-diff-footer-meta">
                    <p class="tiqnia-diff-summary">
                        {{ __('ui.admin_import_footer_summary_prefix') }}
                        <strong x-text="selectedStats.total"></strong>
                        {{ __('ui.admin_import_footer_summary_items') }}
                        (<span>{{ __('ui.admin_import_status_new') }}: <strong x-text="selectedStats.new"></strong></span>
                        | <span>{{ __('ui.admin_import_status_modified') }}: <strong x-text="selectedStats.modified"></strong></span>
                        | <span>{{ __('ui.admin_import_status_unchanged') }}: <strong x-text="selectedStats.unchanged"></strong></span>)
                    </p>

                    @if ($isProducts)
                        <label class="tiqnia-diff-publish-toggle" x-show="counts.new > 0">
                            <input type="checkbox" x-model="publishNew" />
                            <span>{{ __('ui.admin_import_publish_new_toggle') }}</span>
                        </label>
                    @endif
                </div>

                <div class="tiqnia-diff-footer-actions">
                    <button
                        type="button"
                        wire:click="cancelReview"
                        class="tiqnia-ie-btn tiqnia-ie-btn-template tiqnia-diff-cancel-btn"
                    >
                        {{ __('ui.admin_import_cancel') }}
                    </button>

                    <button
                        type="button"
                        @click="submitSelected()"
                        :disabled="selectedStats.total === 0"
                        wire:loading.attr="disabled"
                        class="tiqnia-ie-btn tiqnia-ie-btn-import tiqnia-diff-confirm-btn"
                    >
                        <span>{{ __('ui.admin_import_confirm_selected') }}</span>
                        (<span x-text="selectedStats.total"></span>)
                    </button>
                </div>
            </div>
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
