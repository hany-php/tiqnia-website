<x-filament-panels::page>
    <div
        class="tiqnia-odoo-studio"
        x-data="{
            init() {
                window.addEventListener('message', (event) => {
                    if (event.origin !== window.location.origin || !event.data) return;
                    const d = event.data;
                    if (d.type === 'tiqnia-studio-select' && typeof d.index === 'number') {
                        $wire.selectSection(d.index);
                    } else if (d.type === 'tiqnia-studio-select-widget') {
                        $wire.selectWidget(d.sectionIndex, d.widgetIndex);
                        setTimeout(() => {
                            const el = document.getElementById('studio-widget-box-' + d.widgetIndex);
                            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 180);
                    } else if (d.type === 'tiqnia-studio-reorder-section') {
                        $wire.reorderSection(d.from, d.to);
                    } else if (d.type === 'tiqnia-studio-reorder-widget') {
                        $wire.reorderFlexWidget(d.sectionIndex, d.from, d.to);
                    } else if (d.type === 'tiqnia-studio-move-section') {
                        $wire.moveSection(d.index, d.direction);
                    } else if (d.type === 'tiqnia-studio-delete-section') {
                        $wire.deleteSection(d.index);
                    } else if (d.type === 'tiqnia-studio-delete-widget') {
                        $wire.deleteFlexWidgetFromPreview(d.sectionIndex, d.widgetIndex);
                    } else if (d.type === 'tiqnia-studio-drop-block') {
                        $wire.insertBlockAt(d.blockType, d.atIndex);
                    } else if (d.type === 'tiqnia-studio-drop-widget') {
                        $wire.insertInnerElementAt(d.widgetType, d.sectionIndex, d.atWidgetIndex);
                    }
                });
            },
            returnToOpener(targetUrl = null, reloadOpener = false, fallbackUrl = null) {
                try {
                    if (window.opener && !window.opener.closed) {
                        if (targetUrl) {
                            window.opener.location.href = targetUrl;
                        } else if (reloadOpener) {
                            window.opener.location.reload();
                        }
                        window.opener.focus();
                        window.close();
                        return;
                    }
                } catch (e) {}

                window.close();
                setTimeout(() => {
                    if (!window.closed) {
                        if (targetUrl) {
                            window.location.href = targetUrl;
                        } else if (document.referrer && document.referrer.startsWith(window.location.origin)) {
                            window.location.href = document.referrer;
                        } else if (fallbackUrl) {
                            window.location.href = fallbackUrl;
                        }
                    }
                }, 150);
            }
        }"
        x-on:tiqnia-studio-saved.window="setTimeout(() => { returnToOpener(null, true, $event.detail?.fallbackUrl || null); }, 350)"
        x-on:tiqnia-studio-refresh.window="const f = $refs.studioIframe; if (f && f.contentWindow && $event.detail?.url) { f.contentWindow.postMessage({ type: 'tiqnia-studio-soft-refresh', url: $event.detail.url }, window.location.origin); }"
    >
        {{-- Odoo-Style Dark Edge-to-Edge Sidebar --}}
        <aside class="tiqnia-odoo-sidebar">
            {{-- Top Action Bar (Save / Discard / Mobile / Undo / Redo) --}}
            <div class="tiqnia-odoo-topbar">
                <div class="tiqnia-odoo-topbar-actions">
                    <button
                        type="button"
                        wire:click="save"
                        class="tiqnia-odoo-save-btn"
                    >
                        {{ __('ui.admin_studio_save') }}
                    </button>
                    <button
                        type="button"
                        wire:click="discard"
                        class="tiqnia-odoo-discard-btn"
                    >
                        {{ __('ui.admin_studio_discard') }}
                    </button>
                </div>

                <div class="tiqnia-odoo-topbar-icons">
                    <button
                        type="button"
                        wire:click="setViewport('{{ $viewport === 'mobile' ? 'desktop' : 'mobile' }}')"
                        class="tiqnia-odoo-icon-btn {{ $viewport === 'mobile' ? 'is-active' : '' }}"
                        title="{{ $viewport === 'mobile' ? __('ui.admin_studio_desktop') : __('ui.admin_studio_mobile') }}"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
                    </button>
                    <button
                        type="button"
                        wire:click="undo"
                        @disabled($historyIndex <= 0)
                        class="tiqnia-odoo-icon-btn"
                        title="{{ __('ui.admin_studio_undo') }}"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                    </button>
                    <button
                        type="button"
                        wire:click="redo"
                        @disabled($historyIndex >= count($history) - 1)
                        class="tiqnia-odoo-icon-btn"
                        title="{{ __('ui.admin_studio_redo') }}"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 14l5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/></svg>
                    </button>
                </div>
            </div>

            {{-- Sub-bar: Locale & Back to Detailed Editor --}}
            <div class="tiqnia-odoo-subbar">
                <div class="tiqnia-odoo-locale-pills">
                    <button type="button" wire:click="switchLocale('ar')" class="{{ $activeLocale === 'ar' ? 'is-active' : '' }}">AR</button>
                    <button type="button" wire:click="switchLocale('en')" class="{{ $activeLocale === 'en' ? 'is-active' : '' }}">EN</button>
                </div>
                <a
                    href="{{ \App\Filament\Resources\PageResource::getUrl('edit', ['record' => $record]).'?tab=builder' }}"
                    x-on:click.prevent="returnToOpener($el.href, false, $el.href)"
                    class="tiqnia-odoo-editor-link"
                >
                    {{ __('ui.admin_studio_back_to_editor') }} ↗
                </a>
            </div>

            {{-- 3 Odoo Tabs: Blocks | Customize | Theme --}}
            <nav class="tiqnia-odoo-tabs" role="tablist">
                <button
                    type="button"
                    wire:click="setTab('blocks')"
                    class="tiqnia-odoo-tab {{ $activeTab === 'blocks' ? 'is-active' : '' }}"
                >
                    {{ __('ui.admin_studio_tab_blocks') }}
                </button>
                <button
                    type="button"
                    wire:click="setTab('customize')"
                    class="tiqnia-odoo-tab {{ $activeTab === 'customize' ? 'is-active' : '' }}"
                >
                    {{ __('ui.admin_studio_tab_customize') }}
                </button>
                <button
                    type="button"
                    wire:click="setTab('theme')"
                    class="tiqnia-odoo-tab {{ $activeTab === 'theme' ? 'is-active' : '' }}"
                >
                    {{ __('ui.admin_studio_tab_theme') }}
                </button>
            </nav>

            {{-- Sidebar Scrollable Body --}}
            <div class="tiqnia-odoo-body">
                {{-- TAB 1: BLOCKS (3-Column Visual SVG Cards: Categories + Inner Content) --}}
                @if ($activeTab === 'blocks')
                    <div class="tiqnia-odoo-group-title">{{ __('ui.admin_studio_categories_group') }}</div>
                    <div class="tiqnia-odoo-grid-3">
                        @foreach ($this->blockCatalog() as $item)
                            <button
                                type="button"
                                draggable="true"
                                x-on:dragstart="$event.dataTransfer.setData('text/plain', JSON.stringify({ source: 'sidebar', kind: 'block', type: '{{ $item['type'] }}' }))"
                                wire:click="addBlock('{{ $item['type'] }}')"
                                class="tiqnia-odoo-card {{ $item['type'] === 'flexible_section' ? 'is-highlight' : '' }}"
                            >
                                <span class="tiqnia-odoo-card-svg" aria-hidden="true">
                                    @if ($item['type'] === 'hero')
                                        <svg viewBox="0 0 64 44" fill="none"><rect width="64" height="44" rx="4" fill="#2c4c56"/><rect x="14" y="13" width="36" height="5" rx="2" fill="#e2e8f0"/><rect x="20" y="21" width="24" height="3" rx="1.5" fill="#94a3b8"/><rect x="22" y="28" width="20" height="6" rx="2" fill="#22d3ee"/></svg>
                                    @elseif ($item['type'] === 'store_products')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="4" y="8" width="16" height="28" rx="2" fill="#3a414d"/><rect x="24" y="8" width="16" height="28" rx="2" fill="#3a414d"/><rect x="44" y="8" width="16" height="28" rx="2" fill="#3a414d"/><rect x="7" y="11" width="10" height="10" rx="1.5" fill="#22d3ee" opacity="0.7"/><rect x="27" y="11" width="10" height="10" rx="1.5" fill="#22d3ee" opacity="0.7"/><rect x="47" y="11" width="10" height="10" rx="1.5" fill="#22d3ee" opacity="0.7"/></svg>
                                    @elseif ($item['type'] === 'youtube_videos')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="6" width="52" height="32" rx="4" fill="#2c4c56"/><circle cx="32" cy="22" r="9" fill="#22d3ee" opacity="0.9"/><path d="M29 17l8 5-8 5v-10z" fill="#0f172a"/></svg>
                                    @elseif ($item['type'] === 'blog_posts')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="6" width="52" height="32" rx="3" fill="#2c4c56"/><rect x="11" y="11" width="18" height="22" rx="2" fill="#22d3ee" opacity="0.75"/><rect x="33" y="12" width="20" height="4" rx="1.5" fill="#e2e8f0"/><rect x="33" y="20" width="16" height="3" rx="1.5" fill="#94a3b8"/><rect x="33" y="26" width="18" height="3" rx="1.5" fill="#94a3b8"/></svg>
                                    @elseif ($item['type'] === 'product_bundles')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="5" y="10" width="16" height="24" rx="3" fill="#2c4c56"/><rect x="24" y="6" width="16" height="32" rx="3" fill="#22d3ee" opacity="0.8"/><rect x="43" y="10" width="16" height="24" rx="3" fill="#2c4c56"/><rect x="8" y="14" width="10" height="4" rx="1" fill="#e2e8f0"/><rect x="27" y="11" width="10" height="4" rx="1" fill="#0f172a"/><rect x="46" y="14" width="10" height="4" rx="1" fill="#e2e8f0"/></svg>
                                    @elseif ($item['type'] === 'warranty_lookup')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="8" width="52" height="28" rx="4" fill="#2c4c56"/><path d="M32 13l9 4v6c0 5-4 8-9 10-5-2-9-5-9-10v-6l9-4z" fill="#22d3ee" opacity="0.9"/><path d="M28.5 23l2.5 2.5 5-5" stroke="#0f172a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    @elseif ($item['type'] === 'order_tracking')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="12" width="52" height="20" rx="4" fill="#2c4c56"/><rect x="11" y="18" width="30" height="8" rx="2" fill="#e2e8f0"/><rect x="44" y="18" width="9" height="8" rx="2" fill="#22d3ee"/></svg>
                                    @elseif ($item['type'] === 'about_split' || $item['type'] === 'flexible_section')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="4" y="8" width="26" height="28" rx="2" fill="#3a414d"/><rect x="34" y="10" width="24" height="4" rx="1.5" fill="#cbd5e1"/><rect x="34" y="18" width="20" height="3" rx="1.5" fill="#64748b"/><rect x="34" y="24" width="22" height="3" rx="1.5" fill="#64748b"/><rect x="8" y="13" width="18" height="18" rx="2" fill="#22d3ee" opacity="0.5"/></svg>
                                    @elseif ($item['type'] === 'media_gallery')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="6" width="52" height="32" rx="3" fill="#2c4c56"/><circle cx="22" cy="17" r="4" fill="#fbbf24"/><path d="M10 34l12-11 9 8 8-6 15 9H10z" fill="#22d3ee" opacity="0.8"/></svg>
                                    @elseif ($item['type'] === 'map_contact')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="8" width="52" height="28" rx="3" fill="#2c4c56"/><path d="M8 20h48M26 8v28" stroke="#475569" stroke-width="2"/><circle cx="38" cy="20" r="5" fill="#22d3ee"/></svg>
                                    @else
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="7" width="52" height="8" rx="2" fill="#475569"/><rect x="6" y="19" width="24" height="18" rx="2" fill="#3a414d"/><rect x="34" y="19" width="24" height="18" rx="2" fill="#3a414d"/></svg>
                                    @endif
                                </span>
                                <span class="tiqnia-odoo-card-label">{{ $item['label'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="tiqnia-odoo-group-title" style="margin-top: 0.75rem;">{{ __('ui.admin_studio_inner_content_group') }}</div>
                    <div class="tiqnia-odoo-grid-3">
                        @foreach ($this->flexWidgetCatalog() as $fwItem)
                            <button
                                type="button"
                                draggable="true"
                                x-on:dragstart="$event.dataTransfer.setData('text/plain', JSON.stringify({ source: 'sidebar', kind: 'widget', type: '{{ $fwItem['type'] }}' }))"
                                wire:click="addInnerElement('{{ $fwItem['type'] }}')"
                                class="tiqnia-odoo-card"
                            >
                                <span class="tiqnia-odoo-card-svg" aria-hidden="true">
                                    @if ($fwItem['type'] === 'youtube' || $fwItem['type'] === 'video_library')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="6" width="52" height="32" rx="4" fill="#2c4c56"/><circle cx="32" cy="22" r="8" fill="#e2e8f0"/><path d="M30 18l6 4-6 4v-8z" fill="#2c4c56"/></svg>
                                    @elseif ($fwItem['type'] === 'countdown_timer')
                                        <svg viewBox="0 0 64 44" fill="none"><circle cx="32" cy="22" r="13" stroke="#22d3ee" stroke-width="2.5"/><path d="M32 15v8l5 3" stroke="#e2e8f0" stroke-width="2.5" stroke-linecap="round"/></svg>
                                    @elseif ($fwItem['type'] === 'alert_banner')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="12" width="52" height="20" rx="3" fill="#2c4c56" stroke="#22d3ee" stroke-width="1.5"/><rect x="14" y="19" width="36" height="5" rx="2" fill="#cbd5e1"/></svg>
                                    @elseif ($fwItem['type'] === 'store_widget')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="12" y="14" width="40" height="16" rx="4" fill="#22d3ee" opacity="0.85"/><rect x="20" y="20" width="24" height="4" rx="2" fill="#0f172a"/></svg>
                                    @elseif ($fwItem['type'] === 'blog_posts')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="8" y="8" width="48" height="28" rx="3" fill="#2c4c56"/><rect x="13" y="13" width="15" height="18" rx="2" fill="#22d3ee" opacity="0.8"/><rect x="32" y="14" width="19" height="3.5" rx="1.5" fill="#e2e8f0"/><rect x="32" y="21" width="15" height="3" rx="1.5" fill="#94a3b8"/><rect x="32" y="27" width="17" height="3" rx="1.5" fill="#94a3b8"/></svg>
                                    @elseif ($fwItem['type'] === 'product_bundles')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="10" width="15" height="24" rx="3" fill="#2c4c56"/><rect x="24" y="6" width="16" height="32" rx="3" fill="#22d3ee" opacity="0.8"/><rect x="43" y="10" width="15" height="24" rx="3" fill="#2c4c56"/></svg>
                                    @elseif ($fwItem['type'] === 'warranty_lookup')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="8" width="52" height="28" rx="4" fill="#2c4c56"/><path d="M32 13l9 4v6c0 5-4 8-9 10-5-2-9-5-9-10v-6l9-4z" fill="#22d3ee" opacity="0.9"/></svg>
                                    @elseif ($fwItem['type'] === 'order_tracking')
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="6" y="12" width="52" height="20" rx="4" fill="#2c4c56"/><rect x="11" y="18" width="30" height="8" rx="2" fill="#e2e8f0"/><rect x="44" y="18" width="9" height="8" rx="2" fill="#22d3ee"/></svg>
                                    @else
                                        <svg viewBox="0 0 64 44" fill="none"><rect x="10" y="12" width="44" height="20" rx="3" fill="#3a414d"/><rect x="16" y="18" width="32" height="4" rx="1.5" fill="#cbd5e1"/><rect x="16" y="25" width="20" height="3" rx="1.5" fill="#22d3ee"/></svg>
                                    @endif
                                </span>
                                <span class="tiqnia-odoo-card-label">{{ $fwItem['label'] }}</span>
                            </button>
                        @endforeach
                    </div>

                {{-- TAB 2: CUSTOMIZE --}}
                @elseif ($activeTab === 'customize')
                    <div class="tiqnia-odoo-group-title">{{ __('ui.admin_studio_page_sections') }}</div>
                    <div class="tiqnia-odoo-sec-list">
                        @forelse ($sections as $idx => $sec)
                            @php
                                $secType = \App\Enums\PageBlockType::tryFrom((string) ($sec['type'] ?? ''));
                                $secVisible = (bool) ($sec['data']['is_visible'] ?? true);
                                $secTitle = (string) ($sec['data']['heading'] ?? $sec['data']['section_title'] ?? '');
                            @endphp
                            <div class="tiqnia-odoo-sec-item {{ $selectedIndex === $idx ? 'is-selected' : '' }}">
                                <button type="button" wire:click="selectSection({{ $idx }})" class="tiqnia-odoo-sec-btn">
                                    <span class="tiqnia-odoo-sec-name">{{ $secType?->label() ?? $sec['type'] }}</span>
                                    @if ($secTitle !== '')
                                        <span class="tiqnia-odoo-sec-sub">{{ \Illuminate\Support\Str::limit($secTitle, 26) }}</span>
                                    @endif
                                </button>
                                <div class="tiqnia-odoo-sec-ops">
                                    <button type="button" wire:click="moveSection({{ $idx }}, 'up')">↑</button>
                                    <button type="button" wire:click="moveSection({{ $idx }}, 'down')">↓</button>
                                    <button type="button" wire:click="toggleSectionVisibility({{ $idx }})">{{ $secVisible ? '👁' : '🚫' }}</button>
                                    <button type="button" wire:click="duplicateSection({{ $idx }})">⧉</button>
                                    <button type="button" wire:click="deleteSection({{ $idx }})">✕</button>
                                </div>
                            </div>
                        @empty
                            <p class="tiqnia-odoo-muted">{{ __('ui.admin_studio_no_sections') }}</p>
                        @endforelse
                    </div>

                    @if ($selectedIndex !== null && isset($sections[$selectedIndex]))
                        @php
                            $current = $sections[$selectedIndex];
                            $currentType = (string) ($current['type'] ?? '');
                        @endphp
                        <div class="tiqnia-odoo-divider"></div>
                        <div class="tiqnia-odoo-group-title">{{ __('ui.admin_studio_editing_section') }}</div>

                        <div class="tiqnia-odoo-row">
                            <label>{{ __('ui.admin_block_background') }}</label>
                            <select wire:model="sections.{{ $selectedIndex }}.data.background" wire:change="updateSelectedSection">
                                @foreach (\App\Enums\BlockBackground::options() as $bgKey => $bgLabel)
                                    <option value="{{ $bgKey }}">{{ $bgLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if (array_key_exists('heading', $current['data'] ?? []))
                            <div class="tiqnia-odoo-row-col">
                                <label>{{ __('ui.admin_block_heading') }}</label>
                                <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.heading" wire:change="updateSelectedSection">
                            </div>
                        @endif

                        @if (array_key_exists('subheading', $current['data'] ?? []))
                            <div class="tiqnia-odoo-row-col">
                                <label>{{ __('ui.admin_block_subheading') }}</label>
                                <textarea rows="2" wire:model.blur="sections.{{ $selectedIndex }}.data.subheading" wire:change="updateSelectedSection"></textarea>
                            </div>
                        @endif

                        @if (array_key_exists('body', $current['data'] ?? []))
                            <div class="tiqnia-odoo-row-col">
                                <label>{{ __('ui.admin_block_body') }}</label>
                                <textarea rows="3" wire:model.blur="sections.{{ $selectedIndex }}.data.body" wire:change="updateSelectedSection"></textarea>
                            </div>
                        @endif

                        @if ($currentType === 'store_products')
                            @php
                                $storeMode = (string) ($current['data']['display_mode'] ?? 'all');
                                $selectedPIds = array_map('intval', is_array($current['data']['product_ids'] ?? null) ? $current['data']['product_ids'] : []);
                            @endphp
                            <div class="tiqnia-odoo-row">
                                <label>{{ __('ui.admin_store_block_display_mode') }}</label>
                                <select wire:model="sections.{{ $selectedIndex }}.data.display_mode" wire:change="updateSelectedSection">
                                    <option value="all">{{ __('ui.admin_store_block_mode_all') }}</option>
                                    <option value="featured">{{ __('ui.admin_store_block_mode_featured') }}</option>
                                    <option value="category">{{ __('ui.admin_store_block_mode_category') }}</option>
                                    <option value="selected_ids">{{ __('ui.admin_store_block_mode_selected') }}</option>
                                </select>
                            </div>
                            @if ($storeMode === 'category')
                                <div class="tiqnia-odoo-row">
                                    <label>{{ __('ui.admin_product_category') }}</label>
                                    <select wire:model="sections.{{ $selectedIndex }}.data.category_id" wire:change="updateSelectedSection">
                                        <option value="">—</option>
                                        @foreach ($this->activeCategoryOptions() as $cId => $cLabel)
                                            <option value="{{ $cId }}">{{ $cLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if ($storeMode === 'selected_ids')
                                <div class="tiqnia-odoo-row-col">
                                    <label>{{ __('ui.admin_store_block_select_products') }}</label>
                                    <div class="tiqnia-odoo-check-list">
                                        @foreach ($this->publishedProductOptions() as $pId => $pLabel)
                                            <label class="tiqnia-odoo-check-item">
                                                <input type="checkbox" @checked(in_array((int) $pId, $selectedPIds, true)) wire:click="toggleStoreProductId({{ $pId }})">
                                                <span>{{ $pLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="tiqnia-odoo-row">
                                    <label>{{ __('ui.admin_block_limit') }}</label>
                                    <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.limit" wire:change="updateSelectedSection">
                                </div>
                            @endif
                        @endif

                        @if ($currentType === 'product_bundles')
                            @php
                                $bundleMode = (string) ($current['data']['display_mode'] ?? 'all');
                                $selectedBundleIds = array_map('intval', is_array($current['data']['bundle_ids'] ?? null) ? $current['data']['bundle_ids'] : []);
                            @endphp
                            <div class="tiqnia-odoo-row">
                                <label>{{ __('ui.admin_display_mode') }}</label>
                                <select wire:model="sections.{{ $selectedIndex }}.data.display_mode" wire:change="updateSelectedSection">
                                    <option value="all">{{ __('ui.admin_bundles_block_mode_all') }}</option>
                                    <option value="featured">{{ __('ui.admin_bundles_block_mode_featured') }}</option>
                                    <option value="selected_bundles">{{ __('ui.admin_bundles_block_mode_selected') }}</option>
                                </select>
                            </div>
                            @if ($bundleMode === 'selected_bundles')
                                <div class="tiqnia-odoo-row-col">
                                    <label>{{ __('ui.admin_bundles_block_select') }}</label>
                                    <div class="tiqnia-odoo-check-list">
                                        @foreach ($this->publishedProductBundleOptions() as $pbId => $pbLabel)
                                            <label class="tiqnia-odoo-check-item">
                                                <input type="checkbox" @checked(in_array((int) $pbId, $selectedBundleIds, true)) wire:click="toggleProductBundleId({{ $pbId }})">
                                                <span>{{ $pbLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="tiqnia-odoo-row">
                                    <label>{{ __('ui.admin_block_limit') }}</label>
                                    <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.limit" wire:change="updateSelectedSection">
                                </div>
                            @endif
                        @endif

                        @if ($currentType === 'blog_posts')
                            @php
                                $blogMode = (string) ($current['data']['display_mode'] ?? 'latest');
                                $selectedBlogPostIds = array_map('intval', is_array($current['data']['post_ids'] ?? null) ? $current['data']['post_ids'] : []);
                            @endphp
                            <div class="tiqnia-odoo-row">
                                <label>{{ __('ui.admin_display_mode') }}</label>
                                <select wire:model="sections.{{ $selectedIndex }}.data.display_mode" wire:change="updateSelectedSection">
                                    <option value="latest">{{ __('ui.admin_blog_block_mode_latest') }}</option>
                                    <option value="featured">{{ __('ui.admin_blog_block_mode_featured') }}</option>
                                    <option value="category">{{ __('ui.admin_blog_block_mode_category') }}</option>
                                    <option value="selected_posts">{{ __('ui.admin_blog_block_mode_selected') }}</option>
                                </select>
                            </div>
                            @if ($blogMode === 'category')
                                <div class="tiqnia-odoo-row">
                                    <label>{{ __('ui.admin_blog_category_singular') }}</label>
                                    <select wire:model="sections.{{ $selectedIndex }}.data.category_id" wire:change="updateSelectedSection">
                                        <option value="">—</option>
                                        @foreach ($this->activeBlogCategoryOptions() as $bcId => $bcLabel)
                                            <option value="{{ $bcId }}">{{ $bcLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if ($blogMode === 'selected_posts')
                                <div class="tiqnia-odoo-row-col">
                                    <label>{{ __('ui.admin_blog_block_select_posts') }}</label>
                                    <div class="tiqnia-odoo-check-list">
                                        @foreach ($this->publishedBlogPostOptions() as $bpId => $bpLabel)
                                            <label class="tiqnia-odoo-check-item">
                                                <input type="checkbox" @checked(in_array((int) $bpId, $selectedBlogPostIds, true)) wire:click="toggleBlogPostId({{ $bpId }})">
                                                <span>{{ $bpLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="tiqnia-odoo-row">
                                    <label>{{ __('ui.admin_block_limit') }}</label>
                                    <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.limit" wire:change="updateSelectedSection">
                                </div>
                            @endif
                        @endif

                        @if ($currentType === 'media_gallery')
                            @php
                                $galleryImages = is_array($current['data']['images'] ?? null) ? $current['data']['images'] : [];
                            @endphp
                            <div class="tiqnia-odoo-row">
                                <label>{{ __('ui.admin_block_layout') }}</label>
                                <select wire:model="sections.{{ $selectedIndex }}.data.layout" wire:change="updateSelectedSection">
                                    <option value="grid">Grid</option>
                                    <option value="carousel">Carousel</option>
                                </select>
                            </div>

                            <div class="tiqnia-odoo-row-col">
                                <label>{{ __('ui.admin_studio_upload_image') }}</label>
                                <input type="file" accept="image/png,image/jpeg,image/webp" wire:click="setUploadTarget('gallery')" wire:model="studioUpload" class="tiqnia-odoo-file-input">
                            </div>

                            <button type="button" wire:click="openMediaLibrary('gallery')" class="tiqnia-odoo-save-btn" style="width: 100%; background: #00a09d;">
                                {{ __('ui.admin_studio_open_media_library') }}
                            </button>

                            @if (count($galleryImages) > 0)
                                <div class="tiqnia-odoo-sec-list">
                                    @foreach ($galleryImages as $gIdx => $gImg)
                                        <div class="tiqnia-odoo-widget-box">
                                            <div class="tiqnia-odoo-widget-head">
                                                <img src="{{ $gImg['image'] ?? '' }}" alt="" style="width: 34px; height: 26px; object-fit: cover; border-radius: 0.2rem;">
                                                <button type="button" wire:click="deleteGalleryImage({{ $gIdx }})" class="tiqnia-odoo-discard-btn">✕</button>
                                            </div>
                                            <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.images.{{ $gIdx }}.caption" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_image_caption') }}">
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        @endif

                        @if ($currentType === 'flexible_section')
                            @php
                                $flexWidgets = is_array($current['data']['widgets'] ?? null) ? $current['data']['widgets'] : [];
                            @endphp
                            <div class="tiqnia-odoo-row">
                                <label>{{ __('ui.admin_flex_padding') }}</label>
                                <select wire:model="sections.{{ $selectedIndex }}.data.padding" wire:change="updateSelectedSection">
                                    <option value="compact">{{ __('ui.admin_flex_padding_compact') }}</option>
                                    <option value="normal">{{ __('ui.admin_flex_padding_normal') }}</option>
                                    <option value="spacious">{{ __('ui.admin_flex_padding_spacious') }}</option>
                                </select>
                            </div>

                            <div class="tiqnia-odoo-group-title" style="margin-top: 0.4rem;">{{ __('ui.admin_add_flex_widget') }}</div>
                            <div class="tiqnia-odoo-grid-3">
                                @foreach ($this->flexWidgetCatalog() as $fwAdd)
                                    <button
                                        type="button"
                                        wire:click="addFlexWidget('{{ $fwAdd['type'] }}')"
                                        class="tiqnia-odoo-card"
                                        style="padding: 0.35rem 0.25rem;"
                                    >
                                        <span class="tiqnia-odoo-card-label">+ {{ $fwAdd['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="tiqnia-odoo-group-title" style="margin-top: 0.5rem;">{{ __('ui.admin_flex_widgets') }} ({{ count($flexWidgets) }})</div>
                            @foreach ($flexWidgets as $wIdx => $wItem)
                                @php
                                    $wType = (string) ($wItem['type'] ?? '');
                                    $wSpan = (string) ($wItem['data']['span'] ?? '12');
                                @endphp
                                <div
                                    id="studio-widget-box-{{ $wIdx }}"
                                    wire:key="studio-widget-{{ $selectedIndex }}-{{ $wIdx }}"
                                    class="tiqnia-odoo-widget-box"
                                    style="{{ $selectedWidgetIndex === $wIdx ? 'border-color: #22d3ee; box-shadow: 0 0 0 1px #22d3ee;' : '' }}"
                                >
                                    <div class="tiqnia-odoo-widget-head" style="cursor: pointer;" wire:click="selectWidget({{ $selectedIndex }}, {{ $wIdx }})">
                                        <span>#{{ $wIdx + 1 }} · {{ $wType }}</span>
                                        <div class="tiqnia-odoo-sec-ops">
                                            <button type="button" wire:click="moveFlexWidget({{ $wIdx }}, 'up')">↑</button>
                                            <button type="button" wire:click="moveFlexWidget({{ $wIdx }}, 'down')">↓</button>
                                            <button type="button" wire:click="deleteFlexWidget({{ $wIdx }})">✕</button>
                                        </div>
                                    </div>
                                    <div class="tiqnia-odoo-span-pills">
                                        @foreach (['12' => '100%', '6' => '50%', '4' => '33%', '3' => '25%'] as $sVal => $sLbl)
                                            <button type="button" wire:click="setFlexWidgetSpan({{ $wIdx }}, '{{ $sVal }}')" class="{{ $wSpan === (string) $sVal ? 'is-active' : '' }}">{{ $sLbl }}</button>
                                        @endforeach
                                    </div>
                                    @if ($wType === 'heading')
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.eyebrow" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_eyebrow') }}">
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <div class="tiqnia-odoo-row">
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.level" wire:change="updateSelectedSection">
                                                <option value="h2">H2</option><option value="h3">H3</option><option value="h4">H4</option>
                                            </select>
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.align" wire:change="updateSelectedSection">
                                                <option value="start">{{ __('ui.admin_widget_align_start') }}</option>
                                                <option value="center">{{ __('ui.admin_widget_align_center') }}</option>
                                            </select>
                                        </div>

                                    @elseif ($wType === 'rich_text')
                                        <textarea rows="3" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.content" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_body') }}"></textarea>

                                    @elseif ($wType === 'image')
                                        <input type="file" accept="image/png,image/jpeg,image/webp" wire:click="setUploadTarget('flex:{{ $wIdx }}')" wire:model="studioUpload" class="tiqnia-odoo-file-input">
                                        <button type="button" wire:click="openMediaLibrary('flex:{{ $wIdx }}')" class="tiqnia-odoo-save-btn" style="width: 100%; background: #00a09d; padding: 0.32rem;">
                                            {{ __('ui.admin_studio_open_media_library') }}
                                        </button>
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.image" wire:change="updateSelectedSection" placeholder="/images/brand/logo.png">
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.caption" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_image_caption') }}">
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.link_url" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_nav_url') }}">
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.aspect" wire:change="updateSelectedSection">
                                            <option value="auto">{{ __('ui.admin_widget_aspect_auto') }}</option>
                                            <option value="16/9">16:9</option><option value="4/3">4:3</option><option value="1/1">1:1</option>
                                        </select>

                                    @elseif ($wType === 'youtube')
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.url" wire:change="updateSelectedSection" placeholder="https://www.youtube.com/watch?v=...">
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.title" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_title') }}">

                                    @elseif ($wType === 'buttons')
                                        @foreach (($wItem['data']['buttons'] ?? []) as $bIdx => $btn)
                                            <div class="tiqnia-odoo-row-col" style="padding: 0.35rem; background: #23262b; border-radius: 0.25rem;">
                                                <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.buttons.{{ $bIdx }}.label" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_title') }}">
                                                <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.buttons.{{ $bIdx }}.url" wire:change="updateSelectedSection">
                                                    <option value="">{{ __('ui.admin_nav_link_target') }}</option>
                                                    @foreach ($this->siteLinkOptions() as $grpLbl => $grpOpts)
                                                        <optgroup label="{{ $grpLbl }}">
                                                            @foreach ($grpOpts as $uVal => $uLbl)
                                                                <option value="{{ $uVal }}">{{ $uLbl }}</option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>
                                                <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.buttons.{{ $bIdx }}.url" wire:change="updateSelectedSection" placeholder="/contact">
                                                <div class="tiqnia-odoo-row">
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.buttons.{{ $bIdx }}.style" wire:change="updateSelectedSection">
                                                        <option value="primary">{{ __('ui.admin_widget_btn_primary') }}</option>
                                                        <option value="outline">{{ __('ui.admin_widget_btn_outline') }}</option>
                                                        <option value="whatsapp">{{ __('ui.whatsapp_cta') }}</option>
                                                    </select>
                                                    <button type="button" wire:click="deleteFlexSubItem({{ $wIdx }}, 'buttons', {{ $bIdx }})" class="tiqnia-odoo-discard-btn">✕</button>
                                                </div>
                                            </div>
                                        @endforeach
                                        <button type="button" wire:click="addFlexSubItem({{ $wIdx }}, 'buttons')" class="tiqnia-odoo-discard-btn" style="border: 1px dashed #4b5563;">+ {{ __('ui.widget_buttons') }}</button>

                                    @elseif ($wType === 'icon_box')
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.icon" wire:change="updateSelectedSection">
                                            @foreach (\App\Filament\Blocks\PageBuilderBlocks::iconOptions() as $icKey => $icLabel)
                                                <option value="{{ $icKey }}">{{ $icLabel }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.title" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_title') }}">
                                        <textarea rows="2" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.description" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_description') }}"></textarea>
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.url" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_nav_url') }}">

                                    @elseif ($wType === 'alert_banner')
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.tone" wire:change="updateSelectedSection">
                                            <option value="info">{{ __('ui.admin_widget_alert_info') }}</option>
                                            <option value="success">{{ __('ui.admin_widget_alert_success') }}</option>
                                            <option value="warning">{{ __('ui.admin_widget_alert_warning') }}</option>
                                            <option value="promo">{{ __('ui.admin_widget_alert_promo') }}</option>
                                        </select>
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.title" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_title') }}">
                                        <textarea rows="2" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.message" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_body') }}"></textarea>

                                    @elseif ($wType === 'countdown_timer')
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <input type="datetime-local" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.target_at" wire:change="updateSelectedSection">

                                    @elseif ($wType === 'progress_bars')
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        @foreach (($wItem['data']['bars'] ?? []) as $barIdx => $bar)
                                            <div class="tiqnia-odoo-row">
                                                <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.bars.{{ $barIdx }}.label" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_item_title') }}">
                                                <input type="number" min="0" max="100" style="width: 70px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.bars.{{ $barIdx }}.percent" wire:change="updateSelectedSection">
                                                <button type="button" wire:click="deleteFlexSubItem({{ $wIdx }}, 'bars', {{ $barIdx }})" class="tiqnia-odoo-discard-btn">✕</button>
                                            </div>
                                        @endforeach
                                        <button type="button" wire:click="addFlexSubItem({{ $wIdx }}, 'bars')" class="tiqnia-odoo-discard-btn" style="border: 1px dashed #4b5563;">+ {{ __('ui.widget_progress_bars') }}</button>

                                    @elseif ($wType === 'blockquote')
                                        <textarea rows="2" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.quote" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_testimonial_quote') }}"></textarea>
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.author" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_testimonial_author') }}">
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.role" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_testimonial_role') }}">

                                    @elseif ($wType === 'quick_buy_product')
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.product_id" wire:change="updateSelectedSection">
                                            @foreach ($this->publishedProductOptions() as $pId => $pLabel)
                                                <option value="{{ $pId }}">{{ $pLabel }}</option>
                                            @endforeach
                                        </select>

                                    @elseif ($wType === 'spacer')
                                        <div class="tiqnia-odoo-row">
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.kind" wire:change="updateSelectedSection">
                                                <option value="divider">{{ __('ui.admin_widget_spacer_divider') }}</option>
                                                <option value="space">{{ __('ui.admin_widget_spacer_space') }}</option>
                                            </select>
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.size" wire:change="updateSelectedSection">
                                                <option value="sm">Small</option><option value="md">Medium</option><option value="lg">Large</option>
                                            </select>
                                        </div>

                                    @elseif ($wType === 'store_widget')
                                        @php
                                            $wStoreMode = (string) ($wItem['data']['display_mode'] ?? 'all');
                                            $wPIds = array_map('intval', is_array($wItem['data']['product_ids'] ?? null) ? $wItem['data']['product_ids'] : []);
                                        @endphp
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.display_mode" wire:change="updateSelectedSection">
                                            <option value="all">{{ __('ui.admin_store_block_mode_all') }}</option>
                                            <option value="featured">{{ __('ui.admin_store_block_mode_featured') }}</option>
                                            <option value="category">{{ __('ui.admin_store_block_mode_category') }}</option>
                                            <option value="selected_ids">{{ __('ui.admin_store_block_mode_selected') }}</option>
                                        </select>
                                        @if ($wStoreMode === 'category')
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.category_id" wire:change="updateSelectedSection">
                                                <option value="">—</option>
                                                @foreach ($this->activeCategoryOptions() as $cId => $cLabel)
                                                    <option value="{{ $cId }}">{{ $cLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($wStoreMode === 'selected_ids')
                                            <div class="tiqnia-odoo-check-list">
                                                @foreach ($this->publishedProductOptions() as $pId => $pLabel)
                                                    <label class="tiqnia-odoo-check-item">
                                                        <input type="checkbox" @checked(in_array((int) $pId, $wPIds, true)) wire:click="toggleFlexStoreProductId({{ $wIdx }}, {{ $pId }})">
                                                        <span>{{ $pLabel }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.limit" wire:change="updateSelectedSection">
                                        @endif

                                    @elseif ($wType === 'product_bundles')
                                        @php
                                            $wBundleMode = (string) ($wItem['data']['display_mode'] ?? 'all');
                                            $wPbIds = array_map('intval', is_array($wItem['data']['bundle_ids'] ?? null) ? $wItem['data']['bundle_ids'] : []);
                                        @endphp
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.display_mode" wire:change="updateSelectedSection">
                                            <option value="all">{{ __('ui.admin_bundles_block_mode_all') }}</option>
                                            <option value="featured">{{ __('ui.admin_bundles_block_mode_featured') }}</option>
                                            <option value="selected_bundles">{{ __('ui.admin_bundles_block_mode_selected') }}</option>
                                        </select>
                                        @if ($wBundleMode === 'selected_bundles')
                                            <div class="tiqnia-odoo-check-list">
                                                @foreach ($this->publishedProductBundleOptions() as $pbId => $pbLabel)
                                                    <label class="tiqnia-odoo-check-item">
                                                        <input type="checkbox" @checked(in_array((int) $pbId, $wPbIds, true)) wire:click="toggleFlexProductBundleId({{ $wIdx }}, {{ $pbId }})">
                                                        <span>{{ $pbLabel }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.limit" wire:change="updateSelectedSection">
                                        @endif

                                    @elseif ($wType === 'warranty_lookup' || $wType === 'order_tracking')
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <textarea rows="2" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.subheading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_subheading') }}"></textarea>

                                    @elseif ($wType === 'blog_posts')
                                        @php
                                            $wBlogMode = (string) ($wItem['data']['display_mode'] ?? 'latest');
                                            $wBpIds = array_map('intval', is_array($wItem['data']['post_ids'] ?? null) ? $wItem['data']['post_ids'] : []);
                                        @endphp
                                        <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.display_mode" wire:change="updateSelectedSection">
                                            <option value="latest">{{ __('ui.admin_blog_block_mode_latest') }}</option>
                                            <option value="featured">{{ __('ui.admin_blog_block_mode_featured') }}</option>
                                            <option value="category">{{ __('ui.admin_blog_block_mode_category') }}</option>
                                            <option value="selected_posts">{{ __('ui.admin_blog_block_mode_selected') }}</option>
                                        </select>
                                        @if ($wBlogMode === 'category')
                                            <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.category_id" wire:change="updateSelectedSection">
                                                <option value="">—</option>
                                                @foreach ($this->activeBlogCategoryOptions() as $bcId => $bcLabel)
                                                    <option value="{{ $bcId }}">{{ $bcLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($wBlogMode === 'selected_posts')
                                            <div class="tiqnia-odoo-check-list">
                                                @foreach ($this->publishedBlogPostOptions() as $bpId => $bpLabel)
                                                    <label class="tiqnia-odoo-check-item">
                                                        <input type="checkbox" @checked(in_array((int) $bpId, $wBpIds, true)) wire:click="toggleFlexBlogPostId({{ $wIdx }}, {{ $bpId }})">
                                                        <span>{{ $bpLabel }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @else
                                            <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.limit" wire:change="updateSelectedSection">
                                        @endif

                                    @elseif ($wType === 'safe_html')
                                        <textarea rows="4" dir="ltr" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.html" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_widget_safe_html_label') }}"></textarea>

                                    @elseif ($wType === 'custom_library_block')
                                        <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.content_block_id" wire:change="updateSelectedSection">
                                            @foreach ($this->customBlockOptions() as $cbId => $cbLabel)
                                                <option value="{{ $cbId }}">{{ $cbLabel }}</option>
                                            @endforeach
                                        </select>

                                    @else
                                        @if (array_key_exists('heading', $wItem['data'] ?? []))
                                            <input type="text" wire:model.blur="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.heading" wire:change="updateSelectedSection" placeholder="{{ __('ui.admin_block_heading') }}">
                                        @endif
                                        @if (array_key_exists('limit', $wItem['data'] ?? []))
                                            <input type="number" min="1" max="12" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.limit" wire:change="updateSelectedSection">
                                        @endif
                                    @endif

                                    <div class="tiqnia-odoo-style-details">
                                        <button
                                            type="button"
                                            wire:click="toggleStylePanel({{ $wIdx }})"
                                            style="width: 100%; text-align: start; font-size: 0.72rem; font-weight: 700; color: #93c5fd; cursor: pointer;"
                                        >
                                            {{ $openStyleWidgetIndex === $wIdx ? '▾' : '▸' }} {{ __('ui.admin_studio_widget_style_toggle') }}
                                        </button>
                                        @if ($openStyleWidgetIndex === $wIdx)
                                        <div class="tiqnia-odoo-style-body">
                                            @if ($wType === 'heading')
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_heading_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_text_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_heading_size') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_font_size" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="lg">Large</option><option value="xl">XL</option><option value="2xl">2XL</option><option value="3xl">3XL</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_eyebrow_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_eyebrow_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_eyebrow_size') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_eyebrow_size" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="xs">XS</option><option value="sm">Small</option><option value="base">Normal</option><option value="lg">Large</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_widget_bg_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_bg_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_flex_padding') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_padding" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">{{ __('ui.admin_flex_padding_compact') }}</option><option value="md">{{ __('ui.admin_flex_padding_normal') }}</option><option value="lg">{{ __('ui.admin_flex_padding_spacious') }}</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_theme_button_radius') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_radius" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="none">0px</option><option value="sm">6px</option><option value="md">12px</option><option value="lg">16px</option>
                                                    </select>
                                                </div>

                                            @elseif ($wType === 'image' || $wType === 'youtube')
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_theme_button_radius') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_radius" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="none">0px</option><option value="sm">6px</option><option value="md">12px</option><option value="lg">16px</option><option value="full">24px</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_shadow') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_shadow" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="none">{{ __('ui.admin_theme_link_none') }}</option><option value="sm">Small</option><option value="md">Medium</option><option value="xl">Large</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_widget_bg_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_bg_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_flex_padding') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_padding" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">{{ __('ui.admin_flex_padding_compact') }}</option><option value="md">{{ __('ui.admin_flex_padding_normal') }}</option><option value="lg">{{ __('ui.admin_flex_padding_spacious') }}</option>
                                                    </select>
                                                </div>

                                            @elseif ($wType === 'spacer')
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_divider_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_border_color" wire:change="updateSelectedSection">
                                                </div>

                                            @elseif (in_array($wType, ['icon_box', 'blockquote', 'progress_bars'], true))
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_text_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_text_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_style_accent_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_accent_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_widget_bg_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_bg_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_theme_body_font_size') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_font_size" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">Small</option><option value="base">Normal</option><option value="lg">Large</option><option value="xl">XL</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_widget_align') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_align" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="start">{{ __('ui.admin_widget_align_start') }}</option><option value="center">{{ __('ui.admin_widget_align_center') }}</option><option value="end">{{ __('ui.admin_widget_align_end') }}</option>
                                                    </select>
                                                </div>

                                            @elseif (in_array($wType, ['rich_text', 'alert_banner', 'countdown_timer'], true))
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_text_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_text_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_widget_bg_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_bg_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_theme_body_font_size') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_font_size" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">Small</option><option value="base">Normal</option><option value="lg">Large</option><option value="xl">XL</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_widget_align') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_align" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="start">{{ __('ui.admin_widget_align_start') }}</option><option value="center">{{ __('ui.admin_widget_align_center') }}</option><option value="end">{{ __('ui.admin_widget_align_end') }}</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_flex_padding') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_padding" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">{{ __('ui.admin_flex_padding_compact') }}</option><option value="md">{{ __('ui.admin_flex_padding_normal') }}</option><option value="lg">{{ __('ui.admin_flex_padding_spacious') }}</option>
                                                    </select>
                                                </div>

                                            @else
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_studio_widget_bg_color') }}</label>
                                                    <input type="color" style="width: 44px; height: 26px; padding: 2px;" wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_bg_color" wire:change="updateSelectedSection">
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_flex_padding') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_padding" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="sm">{{ __('ui.admin_flex_padding_compact') }}</option><option value="md">{{ __('ui.admin_flex_padding_normal') }}</option><option value="lg">{{ __('ui.admin_flex_padding_spacious') }}</option>
                                                    </select>
                                                </div>
                                                <div class="tiqnia-odoo-row">
                                                    <label>{{ __('ui.admin_theme_button_radius') }}</label>
                                                    <select wire:model="sections.{{ $selectedIndex }}.data.widgets.{{ $wIdx }}.data.style_radius" wire:change="updateSelectedSection">
                                                        <option value="">{{ __('ui.admin_studio_default_opt') }}</option>
                                                        <option value="none">0px</option><option value="sm">6px</option><option value="md">12px</option><option value="lg">16px</option>
                                                    </select>
                                                </div>
                                            @endif
                                            <button type="button" wire:click="resetFlexWidgetStyle({{ $wIdx }})" class="tiqnia-odoo-discard-btn" style="font-size: 0.68rem; border: 1px solid #3a3f48;">
                                                {{ __('ui.admin_studio_reset_style') }}
                                            </button>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    @endif

                {{-- TAB 3: ODOO-STYLE DARK THEME TAB --}}
                @elseif ($activeTab === 'theme')
                    <div class="tiqnia-odoo-group-title">{{ __('ui.admin_theme_colors_section') }}</div>
                    <div class="tiqnia-odoo-swatches-row">
                        <label class="tiqnia-odoo-swatch-pick" title="{{ __('ui.admin_primary_color') }}">
                            <input type="color" wire:model.live="themeForm.primary_color">
                            <span style="background: {{ $themeForm['primary_color'] ?? '#3D4199' }}"></span>
                        </label>
                        <label class="tiqnia-odoo-swatch-pick" title="{{ __('ui.admin_secondary_color') }}">
                            <input type="color" wire:model.live="themeForm.secondary_color">
                            <span style="background: {{ $themeForm['secondary_color'] ?? '#1C84C3' }}"></span>
                        </label>
                        <label class="tiqnia-odoo-swatch-pick" title="{{ __('ui.admin_accent_color') }}">
                            <input type="color" wire:model.live="themeForm.accent_color">
                            <span style="background: {{ $themeForm['accent_color'] ?? '#E8458F' }}"></span>
                        </label>
                        <label class="tiqnia-odoo-swatch-pick" title="{{ __('ui.admin_surface_color') }}">
                            <input type="color" wire:model.live="themeForm.surface_color">
                            <span style="background: {{ $themeForm['surface_color'] ?? '#F8FAFC' }}"></span>
                        </label>
                        <label class="tiqnia-odoo-swatch-pick" title="{{ __('ui.admin_text_color') }}">
                            <input type="color" wire:model.live="themeForm.text_color">
                            <span style="background: {{ $themeForm['text_color'] ?? '#0F172A' }}"></span>
                        </label>
                    </div>

                    <div class="tiqnia-odoo-row">
                        <label>{{ __('ui.admin_theme_color_preset') }}</label>
                        <select wire:model.live="themeForm.color_preset" wire:change="applyThemePreset($event.target.value)">
                            @foreach (\App\Services\ThemeCssGenerator::presets() as $presetKey => $preset)
                                <option value="{{ $presetKey }}">{{ $preset['label'] }}</option>
                            @endforeach
                            <option value="custom">{{ __('ui.admin_theme_preset_custom') }}</option>
                        </select>
                    </div>

                    <div class="tiqnia-odoo-divider"></div>
                    <div class="tiqnia-odoo-group-title">{{ __('ui.admin_theme_typography_section') }}</div>

                    <div class="tiqnia-odoo-row">
                        <label>{{ __('ui.admin_theme_page_layout') }}</label>
                        <select wire:model.live="themeForm.page_layout">
                            <option value="full">{{ __('ui.admin_theme_layout_full') }}</option>
                            <option value="boxed">{{ __('ui.admin_theme_layout_boxed') }}</option>
                        </select>
                    </div>

                    <div class="tiqnia-odoo-row">
                        <label>{{ __('ui.admin_font_family') }}</label>
                        <select wire:model.live="themeForm.font_family">
                            @foreach (\App\Enums\ThemeFont::options() as $fKey => $fLabel)
                                <option value="{{ $fKey }}">{{ $fLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tiqnia-odoo-row">
                        <label>{{ __('ui.admin_theme_body_font_size') }}</label>
                        <select wire:model.live="themeForm.body_font_size">
                            <option value="14">14 px</option>
                            <option value="15">15 px</option>
                            <option value="16">16 px</option>
                            <option value="17">17 px</option>
                            <option value="18">18 px</option>
                        </select>
                    </div>

                    <div class="tiqnia-odoo-row">
                        <label>{{ __('ui.admin_border_radius_style') }}</label>
                        <select wire:model.live="themeForm.border_radius_style">
                            @foreach (\App\Enums\BorderRadiusStyle::options() as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button
                        type="button"
                        wire:click="saveTheme"
                        class="tiqnia-odoo-save-btn"
                        style="width: 100%; margin-top: 0.75rem; padding: 0.55rem;"
                    >
                        {{ __('ui.admin_studio_save_theme') }}
                    </button>
                @endif
            </div>
        </aside>

        {{-- Full-Height Live Preview Canvas --}}
        <main class="tiqnia-odoo-canvas">
            <div class="tiqnia-odoo-frame {{ $viewport === 'mobile' ? 'is-mobile' : 'is-desktop' }}">
                <div wire:ignore style="width: 100%; height: 100%;">
                    <iframe
                        x-ref="studioIframe"
                        src="{{ $this->previewUrl() }}"
                        title="{{ __('ui.admin_page_studio_title') }}"
                        class="tiqnia-odoo-iframe"
                    ></iframe>
                </div>
            </div>
        </main>

        {{-- Full Site Media Library Modal --}}
        @if ($mediaModalOpen)
            @php
                $libraryItems = $this->siteMediaLibrary();
            @endphp
            <div class="tiqnia-odoo-modal-backdrop" wire:click.self="closeMediaLibrary">
                <div class="tiqnia-odoo-modal" role="dialog" aria-modal="true" aria-label="{{ __('ui.admin_studio_media_modal_title') }}">
                    <header class="tiqnia-odoo-modal-head">
                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                            <strong>{{ __('ui.admin_studio_media_modal_title') }}</strong>
                            <span class="tiqnia-odoo-badge">{{ count($libraryItems) }}</span>
                        </div>
                        <button type="button" wire:click="closeMediaLibrary" class="tiqnia-odoo-discard-btn">✕</button>
                    </header>

                    <div class="tiqnia-odoo-modal-tools">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="mediaSearch"
                            placeholder="{{ __('ui.admin_studio_media_search') }}"
                            class="tiqnia-odoo-modal-search"
                        >
                        <div class="tiqnia-odoo-locale-pills">
                            <button type="button" wire:click="$set('mediaFilter', 'all')" class="{{ $mediaFilter === 'all' ? 'is-active' : '' }}">{{ __('ui.admin_studio_media_all') }}</button>
                            <button type="button" wire:click="$set('mediaFilter', 'products')" class="{{ $mediaFilter === 'products' ? 'is-active' : '' }}">{{ __('ui.admin_products_label') }}</button>
                            <button type="button" wire:click="$set('mediaFilter', 'pages')" class="{{ $mediaFilter === 'pages' ? 'is-active' : '' }}">{{ __('ui.admin_pages_label') }}</button>
                            <button type="button" wire:click="$set('mediaFilter', 'projects')" class="{{ $mediaFilter === 'projects' ? 'is-active' : '' }}">{{ __('ui.admin_projects_label') }}</button>
                        </div>
                        <label class="tiqnia-odoo-save-btn" style="cursor: pointer;">
                            + {{ __('ui.admin_studio_upload_image') }}
                            <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="studioUpload" style="display: none;">
                        </label>
                    </div>

                    <div class="tiqnia-odoo-modal-grid">
                        @forelse ($libraryItems as $mItem)
                            @php
                                $isPicked = in_array($mItem['url'], $selectedMediaUrls, true);
                            @endphp
                            <div
                                class="tiqnia-odoo-modal-card"
                                style="position: relative; {{ $isPicked ? 'border-color: #22d3ee; box-shadow: 0 0 0 2px #22d3ee;' : '' }}"
                                title="{{ $mItem['label'] }}"
                                x-on:click="if ($event.shiftKey || {{ count($selectedMediaUrls) }} > 0) { $wire.toggleMediaSelection('{{ $mItem['url'] }}'); } else { $wire.selectLibraryImage('{{ $mediaModalTarget }}', '{{ $mItem['url'] }}'); }"
                            >
                                <button
                                    type="button"
                                    x-on:click.stop="$wire.toggleMediaSelection('{{ $mItem['url'] }}')"
                                    style="position: absolute; top: 6px; inset-inline-end: 6px; width: 22px; height: 22px; border-radius: 9999px; border: 2px solid #fff; background: {{ $isPicked ? '#00a09d' : 'rgba(0,0,0,0.55)' }}; color: #fff; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; cursor: pointer;"
                                    title="{{ __('ui.admin_studio_media_multi_hint') }}"
                                >
                                    {{ $isPicked ? '✓' : '+' }}
                                </button>
                                <img src="{{ $mItem['thumb'] }}" alt="{{ $mItem['label'] }}" loading="lazy">
                                <span>{{ \Illuminate\Support\Str::limit($mItem['label'], 22) }}</span>
                            </div>
                        @empty
                            <p class="tiqnia-odoo-muted">{{ __('ui.admin_studio_media_empty') }}</p>
                        @endforelse
                    </div>
                    <footer class="tiqnia-odoo-modal-head" style="border-top: 1px solid #32363e; border-bottom: 0;">
                        <span class="tiqnia-odoo-muted">{{ __('ui.admin_studio_media_multi_hint') }}</span>
                        @if (count($selectedMediaUrls) > 0)
                            <button type="button" wire:click="confirmSelectedMedia" class="tiqnia-odoo-save-btn" style="background: #00a09d;">
                                {{ __('ui.admin_studio_media_confirm_multi') }} ({{ count($selectedMediaUrls) }})
                            </button>
                        @endif
                    </footer>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
