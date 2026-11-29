<x-filament-panels::page>
    @if ($mode === 'export' && $exportPreviewData !== null)
        <div
            wire:key="section-export-preview-{{ $section }}"
            x-data="{
                columns: @js($exportPreviewData['columns']),
                rows: @js($exportPreviewData['rows']),
                search: '',
                selected: [],
                init() {
                    this.selectAll();
                },
                get filteredRows() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.rows;
                    return this.rows.filter(r => r.cells.join(' ').toLowerCase().includes(q));
                },
                get allFilteredSelected() {
                    const list = this.filteredRows;
                    return list.length > 0 && list.every(r => this.selected.includes(r.id));
                },
                isSelected(id) {
                    return this.selected.includes(id);
                },
                toggleRow(id) {
                    if (this.selected.includes(id)) {
                        this.selected = this.selected.filter(x => x !== id);
                    } else {
                        this.selected = [...this.selected, id];
                    }
                },
                toggleAllFiltered() {
                    const ids = this.filteredRows.map(r => r.id);
                    if (this.allFilteredSelected) {
                        const rem = new Set(ids);
                        this.selected = this.selected.filter(x => !rem.has(x));
                    } else {
                        this.selected = Array.from(new Set([...this.selected, ...ids]));
                    }
                },
                selectAll() {
                    this.selected = this.rows.map(r => r.id);
                },
                clearSelection() {
                    this.selected = [];
                },
                submitExport() {
                    if (this.selected.length === 0) return;
                    $wire.exportSelected(this.selected);
                },
            }"
            class="tiqnia-diff-shell"
        >
            <div class="tiqnia-diff-header">
                <div class="tiqnia-diff-header-main">
                    <span class="tiqnia-diff-header-icon" aria-hidden="true">⇩</span>
                    <div>
                        <h2 class="tiqnia-diff-title">
                            {{ __('ui.admin_section_workspace_export_title', ['section' => $this->sectionLabel()]) }}
                        </h2>
                        <p class="tiqnia-diff-subtitle">
                            {{ __('ui.admin_section_export_preview_help') }}
                        </p>
                    </div>
                </div>
                <a
                    href="{{ $this->backUrl() }}"
                    class="tiqnia-diff-close"
                    aria-label="{{ __('ui.admin_section_workspace_back') }}"
                >
                    ✕
                </a>
            </div>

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
                    <button type="button" @click="selectAll()" class="tiqnia-diff-tool-btn tiqnia-diff-tool-primary">
                        {{ __('ui.admin_section_select_all') }} (<span x-text="rows.length"></span>)
                    </button>
                    <button type="button" @click="clearSelection()" class="tiqnia-diff-tool-btn">
                        {{ __('ui.admin_import_btn_clear_selection') }}
                    </button>
                </div>
            </div>

            <div class="tiqnia-diff-table-wrap">
                <table class="tiqnia-diff-table">
                    <thead>
                        <tr>
                            <th class="tiqnia-col-check">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    @change="toggleAllFiltered()"
                                    aria-label="{{ __('ui.admin_section_select_all') }}"
                                />
                            </th>
                            <template x-for="(col, ci) in columns" :key="ci">
                                <th x-text="col"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="filteredRows.length === 0">
                            <tr>
                                <td :colspan="columns.length + 1" class="tiqnia-diff-empty">
                                    {{ __('ui.admin_import_no_matching_rows') }}
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in filteredRows" :key="row.id">
                            <tr :class="{ 'is-selected': isSelected(row.id) }">
                                <td class="tiqnia-col-check">
                                    <input
                                        type="checkbox"
                                        :checked="isSelected(row.id)"
                                        @change="toggleRow(row.id)"
                                    />
                                </td>
                                <template x-for="(cell, idx) in row.cells" :key="idx">
                                    <td x-text="cell || '—'"></td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="tiqnia-diff-footer">
                <div class="tiqnia-diff-footer-meta">
                    <p class="tiqnia-diff-summary">
                        {{ __('ui.admin_section_selected_for_export') }}:
                        <strong x-text="selected.length"></strong>
                        / <span x-text="rows.length"></span>
                    </p>
                </div>

                <div class="tiqnia-diff-footer-actions">
                    <a
                        href="{{ $this->backUrl() }}"
                        class="tiqnia-ie-btn tiqnia-ie-btn-template tiqnia-diff-cancel-btn"
                    >
                        {{ __('ui.admin_import_btn_cancel') }}
                    </a>
                    <button
                        type="button"
                        @click="submitExport()"
                        :disabled="selected.length === 0"
                        wire:loading.attr="disabled"
                        class="tiqnia-ie-btn tiqnia-ie-btn-import tiqnia-diff-confirm-btn"
                    >
                        <span>{{ __('ui.admin_section_export_confirm') }}</span>
                        (<span x-text="selected.length"></span>)
                    </button>
                </div>
            </div>
        </div>
    @elseif ($review === null)
        <section class="tiqnia-ie-card">
            <div class="tiqnia-ie-card-head">
                <h2 class="tiqnia-ie-card-title">
                    {{ __('ui.admin_section_workspace_import_title', ['section' => $this->sectionLabel()]) }}
                </h2>
                <p class="tiqnia-ie-card-desc">
                    {{ __('ui.admin_section_import_modal_help') }}
                </p>
            </div>

            <div class="tiqnia-ie-actions">
                <button
                    type="button"
                    wire:click="mountAction('uploadFile')"
                    wire:loading.attr="disabled"
                    class="tiqnia-ie-btn tiqnia-ie-btn-import"
                >
                    {{ __('ui.admin_section_import_excel') }}
                </button>

                <a
                    href="{{ \App\Filament\Pages\SectionExcelWorkspace::getUrl(['section' => $section, 'mode' => 'export']) }}"
                    class="tiqnia-ie-btn tiqnia-ie-btn-export"
                >
                    {{ __('ui.admin_section_export_excel') }}
                </a>

                <a href="{{ $this->backUrl() }}" class="tiqnia-ie-btn tiqnia-ie-btn-template">
                    {{ __('ui.admin_section_workspace_back') }}
                </a>
            </div>
        </section>
    @else
        <div
            wire:key="section-import-review-{{ $review['token'] }}"
            x-data="{
                columns: @js($review['columns']),
                rows: @js($review['rows']),
                filter: 'all',
                search: '',
                selected: [],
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
                        if (this.filter !== 'all' && r.status !== this.filter) return false;
                        if (!q) return true;
                        return (r.label + ' ' + r.cells.join(' ') + ' ' + String(r.rowNumber)).toLowerCase().includes(q);
                    });
                },
                get selectableFilteredRows() {
                    return this.filteredRows.filter(r => r.status !== 'error');
                },
                get allFilteredSelected() {
                    const valid = this.selectableFilteredRows;
                    return valid.length > 0 && valid.every(r => this.selected.includes(r.rowNumber));
                },
                get selectedStats() {
                    const set = new Set(this.selected);
                    let n = 0, m = 0, u = 0;
                    for (const r of this.rows) {
                        if (!set.has(r.rowNumber)) continue;
                        if (r.status === 'new') n++;
                        else if (r.status === 'modified') m++;
                        else if (r.status === 'unchanged') u++;
                    }
                    return { total: this.selected.length, new: n, modified: m, unchanged: u };
                },
                isSelected(num) {
                    return this.selected.includes(num);
                },
                toggleRow(num) {
                    if (this.selected.includes(num)) {
                        this.selected = this.selected.filter(x => x !== num);
                    } else {
                        this.selected = [...this.selected, num];
                    }
                },
                toggleAllFiltered() {
                    const validIds = this.selectableFilteredRows.map(r => r.rowNumber);
                    if (this.allFilteredSelected) {
                        const rem = new Set(validIds);
                        this.selected = this.selected.filter(x => !rem.has(x));
                    } else {
                        this.selected = Array.from(new Set([...this.selected, ...validIds]));
                    }
                },
                selectNewAndModified() {
                    this.selected = this.rows
                        .filter(r => r.status === 'new' || r.status === 'modified')
                        .map(r => r.rowNumber);
                },
                selectAllValid() {
                    this.selected = this.rows
                        .filter(r => r.status !== 'error')
                        .map(r => r.rowNumber);
                },
                clearSelection() {
                    this.selected = [];
                },
                submitSelected() {
                    if (this.selected.length === 0) return;
                    $wire.confirmSelected(this.selected);
                },
            }"
            class="tiqnia-diff-shell"
        >
            <div class="tiqnia-diff-header">
                <div class="tiqnia-diff-header-main">
                    <span class="tiqnia-diff-header-icon" aria-hidden="true">⇄</span>
                    <div>
                        <h2 class="tiqnia-diff-title">
                            {{ __('ui.admin_section_workspace_import_title', ['section' => $this->sectionLabel()]) }}
                        </h2>
                        <p class="tiqnia-diff-subtitle">
                            {{ __('ui.admin_import_preview_subtitle', ['file' => $review['fileName']]) }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="cancelReview"
                    class="tiqnia-diff-close"
                    aria-label="{{ __('ui.admin_import_btn_cancel') }}"
                >
                    ✕
                </button>
            </div>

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
                        {{ __('ui.admin_import_btn_select_new_modified') }}
                    </button>
                    <button type="button" @click="selectAllValid()" class="tiqnia-diff-tool-btn">
                        {{ __('ui.admin_import_btn_select_all_valid') }}
                    </button>
                    <button type="button" @click="clearSelection()" class="tiqnia-diff-tool-btn">
                        {{ __('ui.admin_import_btn_clear_selection') }}
                    </button>
                </div>
            </div>

            <div class="tiqnia-diff-table-wrap">
                <table class="tiqnia-diff-table">
                    <thead>
                        <tr>
                            <th class="tiqnia-col-check">
                                <input
                                    type="checkbox"
                                    :checked="allFilteredSelected"
                                    @change="toggleAllFiltered()"
                                    aria-label="{{ __('ui.admin_import_btn_select_all_valid') }}"
                                />
                            </th>
                            <th>{{ __('ui.admin_import_col_row') }}</th>
                            <th>{{ __('ui.admin_import_col_status') }}</th>
                            <th>{{ __('ui.admin_import_col_diff') }}</th>
                            <template x-for="(col, ci) in columns" :key="ci">
                                <th x-text="col"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="filteredRows.length === 0">
                            <tr>
                                <td :colspan="columns.length + 4" class="tiqnia-diff-empty">
                                    {{ __('ui.admin_import_no_matching_rows') }}
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in filteredRows" :key="row.rowNumber">
                            <tr
                                :class="{
                                    'tiqnia-row-new': row.status === 'new',
                                    'tiqnia-row-modified': row.status === 'modified',
                                    'tiqnia-row-unchanged': row.status === 'unchanged',
                                    'tiqnia-row-error': row.status === 'error',
                                    'is-selected': isSelected(row.rowNumber),
                                }"
                            >
                                <td class="tiqnia-col-check">
                                    <input
                                        type="checkbox"
                                        :disabled="row.status === 'error'"
                                        :checked="isSelected(row.rowNumber)"
                                        @change="toggleRow(row.rowNumber)"
                                    />
                                </td>
                                <td class="tiqnia-num" x-text="row.rowNumber"></td>
                                <td>
                                    <span
                                        class="tiqnia-status-badge"
                                        :class="'tiqnia-badge-' + row.status"
                                        x-text="row.status === 'new' ? @js(__('ui.admin_import_badge_new')) : (row.status === 'modified' ? @js(__('ui.admin_import_badge_modified')) : (row.status === 'unchanged' ? @js(__('ui.admin_import_badge_unchanged')) : @js(__('ui.admin_import_badge_error'))))"
                                    ></span>
                                </td>
                                <td class="tiqnia-col-diff">
                                    <template x-if="row.status === 'error'">
                                        <div class="tiqnia-diff-list">
                                            <span class="tiqnia-diff-error" x-text="row.error"></span>
                                        </div>
                                    </template>
                                    <template x-if="row.status === 'new'">
                                        <span class="tiqnia-diff-new-note">{{ __('ui.admin_section_diff_new_record') }}</span>
                                    </template>
                                    <template x-if="row.status === 'unchanged'">
                                        <span class="tiqnia-diff-unchanged-note">{{ __('ui.admin_import_unchanged_note') }}</span>
                                    </template>
                                    <template x-if="row.status === 'modified'">
                                        <div class="tiqnia-diff-list">
                                            <template x-for="(chg, di) in row.changes" :key="di">
                                                <div class="tiqnia-diff-item">
                                                    <strong x-text="chg.label + ':'"></strong>
                                                    <span class="tiqnia-diff-from" x-text="chg.from"></span>
                                                    <span aria-hidden="true">→</span>
                                                    <span class="tiqnia-diff-to" x-text="chg.to"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </td>
                                <template x-for="(cell, idx) in row.cells" :key="idx">
                                    <td x-text="cell || '—'"></td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="tiqnia-diff-footer">
                <div class="tiqnia-diff-footer-meta">
                    <p class="tiqnia-diff-summary">
                        {{ __('ui.admin_section_selected_for_import') }}:
                        <strong x-text="selectedStats.total"></strong>
                        (<span>{{ __('ui.admin_import_badge_new') }}: <strong x-text="selectedStats.new"></strong></span>
                        | <span>{{ __('ui.admin_import_badge_modified') }}: <strong x-text="selectedStats.modified"></strong></span>
                        | <span>{{ __('ui.admin_import_badge_unchanged') }}: <strong x-text="selectedStats.unchanged"></strong></span>)
                    </p>
                </div>

                <div class="tiqnia-diff-footer-actions">
                    <button
                        type="button"
                        wire:click="cancelReview"
                        class="tiqnia-ie-btn tiqnia-ie-btn-template tiqnia-diff-cancel-btn"
                    >
                        {{ __('ui.admin_import_btn_cancel') }}
                    </button>
                    <button
                        type="button"
                        @click="submitSelected()"
                        :disabled="selectedStats.total === 0"
                        wire:loading.attr="disabled"
                        class="tiqnia-ie-btn tiqnia-ie-btn-import tiqnia-diff-confirm-btn"
                    >
                        <span>{{ __('ui.admin_section_confirm_import_selected') }}</span>
                        (<span x-text="selectedStats.total"></span>)
                    </button>
                </div>
            </div>
        </div>
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
