@php
    use App\Support\Money;

    $report = $this->reportData;
    $locale = app()->getLocale();
    $canFinancial = (bool) ($report['include_financial'] ?? false);
    $canExport = $this->canExport();
    $period = $report['period'];
    $sales = $report['sales'];
    $traffic = $report['traffic'];
    $content = $report['content'];
    $customers = $report['customers'];
    $events = $traffic['events'];

    $presetLabels = [
        'today' => __('ui.admin_reports_preset_today'),
        '7d' => __('ui.admin_reports_preset_7d'),
        '30d' => __('ui.admin_reports_preset_30d'),
        'this_month' => __('ui.admin_reports_preset_this_month'),
        'this_year' => __('ui.admin_reports_preset_this_year'),
        'custom' => __('ui.admin_reports_preset_custom'),
    ];

    $tabs = [
        'sales' => ['icon' => 'payments', 'label' => __('ui.admin_reports_tab_sales')],
        'traffic' => ['icon' => 'monitoring', 'label' => __('ui.admin_reports_tab_traffic')],
        'content' => ['icon' => 'article', 'label' => __('ui.admin_reports_tab_content')],
        'customers' => ['icon' => 'groups', 'label' => __('ui.admin_reports_tab_customers')],
    ];
@endphp

<x-filament-panels::page>
    <div class="tiqnia-sec-page">
        {{-- Top Control Bar: Period Presets + Custom Dates + Export Actions --}}
        <section class="tiqnia-sec-card">
            <div class="tiqnia-rep-toolbar">
                <div class="tiqnia-rep-presets" role="group" aria-label="{{ __('ui.admin_reports_period_label') }}">
                    @foreach ($presetLabels as $key => $label)
                        <button
                            type="button"
                            wire:click="setPreset('{{ $key }}')"
                            class="tiqnia-rep-pill {{ $preset === $key ? 'is-active' : '' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="tiqnia-rep-toolbar-end">
                    <span class="tiqnia-sec-count-badge" dir="ltr">
                        {{ $period['from_date'] }} → {{ $period['to_date'] }}
                    </span>

                    @if ($canExport)
                        <div class="tiqnia-rep-export-group">
                            <button type="button" wire:click="exportXlsx" class="tiqnia-pos-btn is-primary">
                                <span class="material-symbols-outlined" aria-hidden="true">download</span>
                                <span>{{ __('ui.admin_reports_export_xlsx') }}</span>
                            </button>
                            <button type="button" wire:click="exportCsv" class="tiqnia-pos-btn">
                                <span class="material-symbols-outlined" aria-hidden="true">table_view</span>
                                <span>{{ __('ui.admin_reports_export_csv') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if ($preset === 'custom')
                <div class="tiqnia-rep-custom-range">
                    <div class="tiqnia-rep-date-field">
                        <label for="rep-from-date" class="tiqnia-pos-field-label">{{ __('ui.admin_reports_date_from') }}</label>
                        <input id="rep-from-date" type="date" wire:model.live="customFrom" class="tiqnia-pos-input">
                    </div>
                    <div class="tiqnia-rep-date-field">
                        <label for="rep-to-date" class="tiqnia-pos-field-label">{{ __('ui.admin_reports_date_to') }}</label>
                        <input id="rep-to-date" type="date" wire:model.live="customTo" class="tiqnia-pos-input">
                    </div>
                    <p class="tiqnia-rep-sub" style="align-self: flex-end; margin: 0;">
                        {{ ($period['is_capped'] ?? false) ? __('ui.admin_reports_range_capped_notice') : __('ui.admin_reports_max_range_hint') }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Interactive Section Tabs --}}
        <div class="tiqnia-rep-tabs" role="tablist">
            @foreach ($tabs as $tabKey => $tabMeta)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="tiqnia-rep-tab {{ $activeTab === $tabKey ? 'is-active' : '' }}"
                >
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $tabMeta['icon'] }}</span>
                    <span>{{ $tabMeta['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- TAB 1: SALES, ORDERS, INVENTORY & OPTIONAL FINANCIALS --}}
        @if ($activeTab === 'sales')
            <div class="tiqnia-pos-kpis">
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_active_revenue') }}</p>
                    <p class="tiqnia-pos-kpi-val is-primary">{{ Money::format((int) $sales['active_revenue_piasters'], $locale) }}</p>
                    @if ($sales['revenue_growth_pct'] !== null)
                        <p class="tiqnia-rep-delta {{ $sales['revenue_growth_pct'] >= 0 ? 'is-up' : 'is-down' }}" dir="ltr">
                            {{ $sales['revenue_growth_pct'] >= 0 ? '+' : '' }}{{ $sales['revenue_growth_pct'] }}%
                        </p>
                    @endif
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_delivered_revenue') }}</p>
                    <p class="tiqnia-pos-kpi-val is-active">{{ Money::format((int) $sales['delivered_revenue_piasters'], $locale) }}</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_delivered_orders') }}: {{ $sales['delivered_orders_count'] }}</p>
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_active_orders') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ $sales['active_orders_count'] }}</p>
                    <p class="tiqnia-rep-sub">
                        {{ __('ui.admin_reports_cancelled_orders') }}: {{ $sales['cancelled_orders_count'] }}
                        @if ($sales['orders_growth_pct'] !== null)
                            · <span dir="ltr">{{ $sales['orders_growth_pct'] >= 0 ? '+' : '' }}{{ $sales['orders_growth_pct'] }}%</span>
                        @endif
                    </p>
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_avg_order_value') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ Money::format((int) $sales['avg_order_value_piasters'], $locale) }}</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_inv_retail_val') }}: {{ Money::format((int) $sales['inventory']['retail_valuation_piasters'], $locale) }}</p>
                </div>
            </div>

            {{-- Financial Profitability Cards (STRICTLY guarded by reports.financial.view) --}}
            @if ($canFinancial && is_array($sales['financial']))
                @php
                    $fin = $sales['financial'];
                    $inv = $sales['inventory'];
                @endphp
                <div class="tiqnia-pos-kpis">
                    <div class="tiqnia-pos-kpi tiqnia-rep-kpi-financial">
                        <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_gross_profit') }}</p>
                        <p class="tiqnia-pos-kpi-val is-active">{{ Money::format((int) $fin['gross_profit_piasters'], $locale) }}</p>
                        <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_gross_margin') }}: <strong dir="ltr">{{ $fin['gross_margin_pct'] }}%</strong></p>
                    </div>

                    <div class="tiqnia-pos-kpi tiqnia-rep-kpi-financial">
                        <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_cogs') }}</p>
                        <p class="tiqnia-pos-kpi-val">{{ Money::format((int) $fin['delivered_cogs_piasters'], $locale) }}</p>
                        @if ($fin['missing_cost_units'] > 0)
                            <p class="tiqnia-rep-sub tiqnia-rep-warn">{{ __('ui.admin_reports_missing_cost_units', ['count' => $fin['missing_cost_units']]) }}</p>
                        @endif
                    </div>

                    <div class="tiqnia-pos-kpi tiqnia-rep-kpi-financial">
                        <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_inv_cost_val') }}</p>
                        <p class="tiqnia-pos-kpi-val">{{ Money::format((int) $inv['cost_valuation_piasters'], $locale) }}</p>
                        @if ((int) $inv['missing_cost_products_count'] > 0)
                            <p class="tiqnia-rep-sub tiqnia-rep-warn">{{ __('ui.admin_reports_missing_cost_products', ['count' => $inv['missing_cost_products_count']]) }}</p>
                        @endif
                    </div>

                    <div class="tiqnia-pos-kpi tiqnia-rep-kpi-financial">
                        <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_inv_expected_profit') }}</p>
                        <p class="tiqnia-pos-kpi-val is-primary">{{ Money::format((int) $inv['expected_profit_piasters'], $locale) }}</p>
                        <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_stock_units_total', ['count' => $inv['total_units_in_stock']]) }}</p>
                    </div>
                </div>
            @endif

            <div class="tiqnia-sec-grid">
                {{-- Order Status Breakdown --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                                <span class="material-symbols-outlined">receipt_long</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_status_breakdown') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <thead>
                                <tr>
                                    <th>{{ __('ui.admin_reports_col_status') }}</th>
                                    <th>{{ __('ui.admin_reports_col_orders_count') }}</th>
                                    <th>{{ __('ui.admin_reports_col_total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sales['status_breakdown'] as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>{{ $row['count'] }}</td>
                                        <td>{{ Money::format((int) $row['total_piasters'], $locale) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Fulfilment & Inventory Health --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-success" aria-hidden="true">
                                <span class="material-symbols-outlined">inventory_2</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_fulfilment_inventory_title') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <thead>
                                <tr>
                                    <th>{{ __('ui.admin_reports_col_method') }}</th>
                                    <th>{{ __('ui.admin_reports_col_orders_count') }}</th>
                                    <th>{{ __('ui.admin_reports_col_total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sales['fulfilment_breakdown'] as $row)
                                    <tr>
                                        <td>{{ $row['label'] }}</td>
                                        <td>{{ $row['count'] }}</td>
                                        <td>{{ Money::format((int) $row['total_piasters'], $locale) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="tiqnia-rep-health-strip">
                        <span class="tiqnia-sec-count-badge">{{ __('ui.admin_reports_inv_published', ['count' => $sales['inventory']['published_products_count']]) }}</span>
                        <span class="tiqnia-sec-count-badge is-warn">{{ __('ui.admin_reports_inv_low_stock', ['count' => $sales['inventory']['low_stock_count']]) }}</span>
                        <span class="tiqnia-sec-count-badge is-danger">{{ __('ui.admin_reports_inv_out_stock', ['count' => $sales['inventory']['out_of_stock_count']]) }}</span>
                    </div>
                </section>
            </div>

            {{-- Top 10 Selling Products --}}
            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-warning" aria-hidden="true">
                            <span class="material-symbols-outlined">trending_up</span>
                        </span>
                        <div>
                            <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_top_products_title') }}</h2>
                        </div>
                    </div>
                </header>
                <div class="tiqnia-sec-table-wrap">
                    <table class="tiqnia-sec-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.admin_reports_col_product') }}</th>
                                <th>{{ __('ui.admin_reports_col_barcode') }}</th>
                                <th>{{ __('ui.admin_reports_col_units_sold') }}</th>
                                <th>{{ __('ui.admin_reports_col_revenue') }}</th>
                                @if ($canFinancial)
                                    <th>{{ __('ui.admin_reports_cogs') }}</th>
                                    <th>{{ __('ui.admin_reports_gross_profit') }}</th>
                                    <th>{{ __('ui.admin_reports_gross_margin') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sales['top_products'] as $p)
                                <tr>
                                    <td>{{ $p['name'] }}</td>
                                    <td dir="ltr">{{ $p['barcode'] !== '' ? $p['barcode'] : '—' }}</td>
                                    <td>{{ $p['units_sold'] }}</td>
                                    <td>{{ Money::format((int) $p['revenue_piasters'], $locale) }}</td>
                                    @if ($canFinancial)
                                        <td>{{ Money::format((int) ($p['cogs_piasters'] ?? 0), $locale) }}</td>
                                        <td>{{ Money::format((int) ($p['profit_piasters'] ?? 0), $locale) }}</td>
                                        <td dir="ltr">{{ $p['margin_pct'] ?? 0 }}%</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canFinancial ? 7 : 4 }}" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Slow-Moving Stocked Products --}}
            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon" aria-hidden="true">
                            <span class="material-symbols-outlined">hourglass_empty</span>
                        </span>
                        <div>
                            <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_slow_moving_title') }}</h2>
                        </div>
                    </div>
                </header>
                <div class="tiqnia-sec-table-wrap">
                    <table class="tiqnia-sec-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.admin_reports_col_product') }}</th>
                                <th>{{ __('ui.admin_reports_col_barcode') }}</th>
                                <th>{{ __('ui.admin_reports_col_stock') }}</th>
                                <th>{{ __('ui.admin_reports_inv_retail_val') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sales['slow_moving_products'] as $sp)
                                <tr>
                                    <td>{{ $sp['name'] }}</td>
                                    <td dir="ltr">{{ $sp['barcode'] !== '' ? $sp['barcode'] : '—' }}</td>
                                    <td>{{ $sp['stock_quantity'] }}</td>
                                    <td>{{ Money::format((int) $sp['retail_value_piasters'], $locale) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- TAB 2: TRAFFIC & CONVERSIONS (PRIVACY-FIRST ANALYTICS) --}}
        @if ($activeTab === 'traffic')
            <div class="tiqnia-pos-kpis">
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_total_views') }}</p>
                    <p class="tiqnia-pos-kpi-val is-primary">{{ number_format((int) $traffic['total_views']) }}</p>
                    @if ($traffic['views_growth_pct'] !== null)
                        <p class="tiqnia-rep-delta {{ $traffic['views_growth_pct'] >= 0 ? 'is-up' : 'is-down' }}" dir="ltr">
                            {{ $traffic['views_growth_pct'] >= 0 ? '+' : '' }}{{ $traffic['views_growth_pct'] }}%
                        </p>
                    @endif
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_unique_visitors') }}</p>
                    <p class="tiqnia-pos-kpi-val is-active">{{ number_format((int) $traffic['total_unique_visitors']) }}</p>
                    @if ($traffic['unique_growth_pct'] !== null)
                        <p class="tiqnia-rep-delta {{ $traffic['unique_growth_pct'] >= 0 ? 'is-up' : 'is-down' }}" dir="ltr">
                            {{ $traffic['unique_growth_pct'] >= 0 ? '+' : '' }}{{ $traffic['unique_growth_pct'] }}%
                        </p>
                    @endif
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_checkout_conv') }}</p>
                    <p class="tiqnia-pos-kpi-val" dir="ltr">{{ $events['checkout_conversion_pct'] }}%</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_orders_vs_cart', ['orders' => $events['orders_placed'], 'cart' => $events['add_to_cart']]) }}</p>
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_visitor_to_lead') }}</p>
                    <p class="tiqnia-pos-kpi-val" dir="ltr">{{ $events['visitor_to_lead_pct'] }}%</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_privacy_badge') }}</p>
                </div>
            </div>

            {{-- Conversion Funnel Counts --}}
            <div class="tiqnia-pos-kpis">
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_whatsapp_clicks') }}</p>
                    <p class="tiqnia-pos-kpi-val is-active">{{ number_format((int) $events['whatsapp_click']) }}</p>
                </div>
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_phone_clicks') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ number_format((int) $events['phone_click']) }}</p>
                </div>
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_add_to_cart') }}</p>
                    <p class="tiqnia-pos-kpi-val is-primary">{{ number_format((int) $events['add_to_cart']) }}</p>
                </div>
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_video_plays') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ number_format((int) $events['video_play']) }}</p>
                </div>
            </div>

            {{-- Daily Trend Bar Chart (Pure Server-Rendered SVG / CSS, zero external scripts) --}}
            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                            <span class="material-symbols-outlined">bar_chart</span>
                        </span>
                        <div>
                            <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_daily_trend_title') }}</h2>
                        </div>
                    </div>
                </header>
                @php
                    $series = $traffic['daily_series'];
                    $maxDailyViews = max(1, (int) collect($series)->max('views'));
                @endphp
                @if (count($series) > 0)
                    <div class="tiqnia-rep-bars" dir="ltr">
                        @foreach ($series as $point)
                            @php
                                $pct = max(4, (int) round(($point['views'] / $maxDailyViews) * 100));
                            @endphp
                            <div class="tiqnia-rep-bar-col" title="{{ $point['date'] }}: {{ $point['views'] }} ({{ $point['unique_visitors'] }})">
                                <span class="tiqnia-rep-bar-val">{{ $point['views'] }}</span>
                                <div class="tiqnia-rep-bar-track">
                                    <div class="tiqnia-rep-bar-fill" style="height: {{ $pct }}%"></div>
                                </div>
                                <span class="tiqnia-rep-bar-date">{{ substr($point['date'], 5) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</p>
                @endif
            </section>

            <div class="tiqnia-sec-grid">
                {{-- Devices & Locales --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                                <span class="material-symbols-outlined">devices</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_devices_locales_title') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <tbody>
                                <tr>
                                    <td>{{ __('ui.admin_reports_device_mobile') }}</td>
                                    <td>{{ number_format((int) ($traffic['device_breakdown']['mobile'] ?? 0)) }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('ui.admin_reports_device_desktop') }}</td>
                                    <td>{{ number_format((int) ($traffic['device_breakdown']['desktop'] ?? 0)) }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('ui.admin_reports_device_tablet') }}</td>
                                    <td>{{ number_format((int) ($traffic['device_breakdown']['tablet'] ?? 0)) }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('ui.admin_reports_locale_ar') }}</td>
                                    <td>{{ number_format((int) ($traffic['locale_breakdown']['ar'] ?? 0)) }}</td>
                                </tr>
                                <tr>
                                    <td>{{ __('ui.admin_reports_locale_en') }}</td>
                                    <td>{{ number_format((int) ($traffic['locale_breakdown']['en'] ?? 0)) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Top Referrers --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-success" aria-hidden="true">
                                <span class="material-symbols-outlined">public</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_referrers_title') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <thead>
                                <tr>
                                    <th>{{ __('ui.admin_reports_col_source') }}</th>
                                    <th>{{ __('ui.admin_reports_total_views') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($traffic['top_referrers'] as $ref)
                                    <tr>
                                        <td dir="ltr">{{ $ref['host'] === 'direct' ? __('ui.admin_reports_direct_source') : $ref['host'] }}</td>
                                        <td>{{ number_format((int) $ref['visits']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        @endif

        {{-- TAB 3: CONTENT PERFORMANCE --}}
        @if ($activeTab === 'content')
            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                            <span class="material-symbols-outlined">visibility</span>
                        </span>
                        <div>
                            <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_top_pages_title') }}</h2>
                        </div>
                    </div>
                </header>
                <div class="tiqnia-sec-table-wrap">
                    <table class="tiqnia-sec-table">
                        <thead>
                            <tr>
                                <th>{{ __('ui.admin_reports_col_page') }}</th>
                                <th>{{ __('ui.admin_reports_col_path') }}</th>
                                <th>{{ __('ui.admin_reports_total_views') }}</th>
                                <th>{{ __('ui.admin_reports_unique_visitors') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($content['top_pages'] as $pg)
                                <tr>
                                    <td>{{ $pg['title'] }}</td>
                                    <td dir="ltr">{{ $pg['path'] }}</td>
                                    <td>{{ number_format((int) $pg['views']) }}</td>
                                    <td>{{ number_format((int) $pg['unique_visitors']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="tiqnia-sec-grid">
                @foreach ([
                    'top_services' => __('ui.admin_reports_top_services_title'),
                    'top_products' => __('ui.admin_reports_top_viewed_products_title'),
                    'top_blog_posts' => __('ui.admin_reports_top_blog_title'),
                    'top_videos' => __('ui.admin_reports_top_videos_title'),
                ] as $sectionKey => $sectionTitle)
                    <section class="tiqnia-sec-card">
                        <header class="tiqnia-sec-card-head">
                            <div class="tiqnia-sec-card-title-group">
                                <h2 class="tiqnia-sec-card-title">{{ $sectionTitle }}</h2>
                            </div>
                        </header>
                        <div class="tiqnia-sec-table-wrap">
                            <table class="tiqnia-sec-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('ui.admin_reports_col_page') }}</th>
                                        <th>{{ __('ui.admin_reports_total_views') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($content[$sectionKey] as $item)
                                        <tr>
                                            <td>{{ $item['title'] }}</td>
                                            <td>{{ number_format((int) $item['views']) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        {{-- TAB 4: CUSTOMERS & INQUIRIES --}}
        @if ($activeTab === 'customers')
            <div class="tiqnia-pos-kpis">
                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_total_customers') }}</p>
                    <p class="tiqnia-pos-kpi-val is-primary">{{ number_format((int) $customers['total_customers']) }}</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_repeat_customers', ['count' => $customers['repeat_customers']]) }}</p>
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_new_customers') }}</p>
                    <p class="tiqnia-pos-kpi-val is-active">{{ number_format((int) $customers['new_customers']) }}</p>
                    @if ($customers['new_customers_growth_pct'] !== null)
                        <p class="tiqnia-rep-delta {{ $customers['new_customers_growth_pct'] >= 0 ? 'is-up' : 'is-down' }}" dir="ltr">
                            {{ $customers['new_customers_growth_pct'] >= 0 ? '+' : '' }}{{ $customers['new_customers_growth_pct'] }}%
                        </p>
                    @endif
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_ordering_vs_guest') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ $customers['active_ordering_customers'] }} / {{ $customers['guest_orders_count'] }}</p>
                    <p class="tiqnia-rep-sub">{{ __('ui.admin_reports_registered_vs_guest_hint') }}</p>
                </div>

                <div class="tiqnia-pos-kpi">
                    <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_reports_inquiries_total') }}</p>
                    <p class="tiqnia-pos-kpi-val">{{ number_format((int) $customers['inquiries_total']) }}</p>
                    @if ($customers['inquiries_growth_pct'] !== null)
                        <p class="tiqnia-rep-delta {{ $customers['inquiries_growth_pct'] >= 0 ? 'is-up' : 'is-down' }}" dir="ltr">
                            {{ $customers['inquiries_growth_pct'] >= 0 ? '+' : '' }}{{ $customers['inquiries_growth_pct'] }}%
                        </p>
                    @endif
                </div>
            </div>

            <div class="tiqnia-sec-grid">
                {{-- Top Customers --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                                <span class="material-symbols-outlined">workspace_premium</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_customers_top_title') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <thead>
                                <tr>
                                    <th>{{ __('ui.admin_reports_col_customer') }}</th>
                                    <th>{{ __('ui.admin_reports_col_phone') }}</th>
                                    <th>{{ __('ui.admin_reports_col_orders_count') }}</th>
                                    <th>{{ __('ui.admin_reports_col_total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($customers['top_customers'] as $cust)
                                    <tr>
                                        <td>{{ $cust['name'] }}</td>
                                        <td dir="ltr">{{ $cust['phone'] }}</td>
                                        <td>{{ $cust['orders_count'] }}</td>
                                        <td>{{ Money::format((int) $cust['total_spent_piasters'], $locale) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="tiqnia-sec-empty">{{ __('ui.admin_reports_empty_period') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Inquiries Breakdown --}}
                <section class="tiqnia-sec-card">
                    <header class="tiqnia-sec-card-head">
                        <div class="tiqnia-sec-card-title-group">
                            <span class="tiqnia-sec-card-icon is-success" aria-hidden="true">
                                <span class="material-symbols-outlined">support_agent</span>
                            </span>
                            <div>
                                <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_reports_inquiries_breakdown_title') }}</h2>
                            </div>
                        </div>
                    </header>
                    <div class="tiqnia-sec-table-wrap">
                        <table class="tiqnia-sec-table">
                            <thead>
                                <tr>
                                    <th>{{ __('ui.admin_reports_col_status') }}</th>
                                    <th>{{ __('ui.admin_reports_col_orders_count') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers['inquiries_by_status'] as $inqRow)
                                    <tr>
                                        <td>{{ $inqRow['label'] }}</td>
                                        <td>{{ $inqRow['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if (count($customers['top_inquiry_services']) > 0)
                        <div class="tiqnia-rep-subtable-wrap">
                            <h3 class="tiqnia-rep-subtitle">{{ __('ui.admin_reports_top_inquiry_services') }}</h3>
                            <table class="tiqnia-sec-table">
                                <tbody>
                                    @foreach ($customers['top_inquiry_services'] as $svcRow)
                                        <tr>
                                            <td>{{ $svcRow['label'] }}</td>
                                            <td>{{ $svcRow['count'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
