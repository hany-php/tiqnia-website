@php
    $settings = $this->settingsState;
    $canManage = $this->canManage();
    $baseUrl = rtrim((string) config('app.url'), '/');
@endphp

<x-filament-panels::page>
    <div class="tiqnia-sec-page">
        {{-- Status Summary KPI Cards --}}
        <div class="tiqnia-pos-kpis">
            <div class="tiqnia-pos-kpi">
                <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_pos_sync_status_card') }}</p>
                <p class="tiqnia-pos-kpi-val {{ $settings->pos_sync_enabled ? 'is-active' : 'is-muted' }}">
                    {{ $settings->pos_sync_enabled ? __('ui.admin_pos_sync_enabled_badge') : __('ui.admin_pos_sync_disabled_badge') }}
                </p>
            </div>

            <div class="tiqnia-pos-kpi">
                <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_pos_sync_credentials_card') }}</p>
                <p class="tiqnia-pos-kpi-val is-mono" dir="ltr">
                    {{ $settings->hasCredentials() ? $settings->api_token_prefix : __('ui.admin_pos_sync_no_keys') }}
                </p>
            </div>

            <div class="tiqnia-pos-kpi">
                <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_pos_sync_last_run_card') }}</p>
                <p class="tiqnia-pos-kpi-val is-mono" dir="ltr">
                    {{ $settings->last_sync_at !== '' ? \Illuminate\Support\Carbon::parse($settings->last_sync_at)->format('Y-m-d H:i') : '—' }}
                </p>
            </div>

            <div class="tiqnia-pos-kpi">
                <p class="tiqnia-pos-kpi-label">{{ __('ui.admin_pos_sync_pending_orders_card') }}</p>
                <p class="tiqnia-pos-kpi-val is-primary">
                    {{ $this->pendingWebOrdersCount }}
                </p>
            </div>
        </div>

        {{-- One-Time Credential Reveal Alert --}}
        @if ($revealedToken !== null && $revealedSecret !== null)
            <div role="alert" class="tiqnia-pos-alert">
                <h2 class="tiqnia-pos-alert-title">
                    {{ __('ui.admin_pos_sync_keys_once_warning') }}
                </h2>
                <div class="tiqnia-pos-secret-grid">
                    <div>
                        <label class="tiqnia-pos-field-label" dir="ltr">Bearer API Token</label>
                        <input type="text" readonly dir="ltr" value="{{ $revealedToken }}" class="tiqnia-pos-input">
                    </div>
                    <div>
                        <label class="tiqnia-pos-field-label" dir="ltr">HMAC-SHA256 Secret</label>
                        <input type="text" readonly dir="ltr" value="{{ $revealedSecret }}" class="tiqnia-pos-input">
                    </div>
                </div>
            </div>
        @endif

        {{-- Two-Column Controls & Credentials --}}
        <div class="tiqnia-sec-grid">
            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                            <span class="material-symbols-outlined">shield</span>
                        </span>
                        <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_pos_sync_settings_heading') }}</h2>
                    </div>
                    <span class="tiqnia-sec-count-badge {{ $settings->pos_sync_enabled ? 'is-success' : 'is-warning' }}">
                        {{ $settings->pos_sync_enabled ? 'ON' : 'OFF' }}
                    </span>
                </header>

                <form wire:submit="saveSettings" class="tiqnia-pos-card-body">
                    <label class="tiqnia-pos-toggle-row">
                        <input type="checkbox" wire:model="posSyncEnabled" @disabled(! $canManage) style="margin-top: 0.2rem;">
                        <div>
                            <span class="tiqnia-pos-toggle-title">{{ __('ui.admin_pos_sync_enable_label') }}</span>
                            <span class="tiqnia-pos-toggle-help">{{ __('ui.admin_pos_sync_enable_help') }}</span>
                        </div>
                    </label>

                    <div>
                        <label for="pos-allowed-ips" class="tiqnia-pos-field-label">
                            {{ __('ui.admin_pos_sync_allowed_ips_label') }}
                        </label>
                        <textarea
                            id="pos-allowed-ips"
                            wire:model="allowedIpsText"
                            rows="3"
                            dir="ltr"
                            @disabled(! $canManage)
                            placeholder="197.x.x.x"
                            class="tiqnia-pos-textarea"
                        ></textarea>
                        <p class="tiqnia-pos-muted" style="margin-block-start: 0.35rem;">{{ __('ui.admin_pos_sync_allowed_ips_help') }}</p>
                    </div>

                    @if ($canManage)
                        <div>
                            <x-filament::button type="submit">
                                {{ __('ui.admin_pos_sync_save_btn') }}
                            </x-filament::button>
                        </div>
                    @endif
                </form>
            </section>

            <section class="tiqnia-sec-card">
                <header class="tiqnia-sec-card-head">
                    <div class="tiqnia-sec-card-title-group">
                        <span class="tiqnia-sec-card-icon is-info" aria-hidden="true">
                            <span class="material-symbols-outlined">key</span>
                        </span>
                        <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_pos_sync_credentials_heading') }}</h2>
                    </div>
                </header>

                <div class="tiqnia-pos-card-body">
                    <p class="tiqnia-pos-muted">{{ __('ui.admin_pos_sync_credentials_help') }}</p>

                    @if ($canManage)
                        <div class="tiqnia-pos-btn-row">
                            <x-filament::button
                                color="warning"
                                wire:click="rotateCredentials"
                                wire:confirm="{{ __('ui.admin_pos_sync_rotate_confirm') }}"
                            >
                                {{ $settings->hasCredentials() ? __('ui.admin_pos_sync_rotate_btn') : __('ui.admin_pos_sync_generate_btn') }}
                            </x-filament::button>

                            @if ($settings->hasCredentials())
                                <x-filament::button
                                    color="danger"
                                    wire:click="revokeCredentials"
                                    wire:confirm="{{ __('ui.admin_pos_sync_revoke_confirm') }}"
                                >
                                    {{ __('ui.admin_pos_sync_revoke_btn') }}
                                </x-filament::button>
                            @endif
                        </div>
                    @endif

                    <div class="tiqnia-pos-endpoints">
                        <p class="tiqnia-pos-field-label" style="margin: 0;">{{ __('ui.admin_pos_sync_endpoints_heading') }}</p>
                        <ul class="tiqnia-pos-endpoints-list" dir="ltr">
                            <li>GET    {{ $baseUrl }}/api/v1/pos/health</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/categories-upsert</li>
                            <li>GET    {{ $baseUrl }}/api/v1/pos/categories-changes</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/products-upsert</li>
                            <li>GET    {{ $baseUrl }}/api/v1/pos/products-changes</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/media/check</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/media/upload</li>
                            <li>GET    {{ $baseUrl }}/api/v1/pos/media/{media_id}</li>
                            <li>DELETE {{ $baseUrl }}/api/v1/pos/media/{media_id}</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/catalog-ack</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/stock-deltas</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/stock-snapshot</li>
                            <li>GET    {{ $baseUrl }}/api/v1/pos/pending-web-deductions</li>
                            <li>POST   {{ $baseUrl }}/api/v1/pos/ack-web-deductions</li>
                        </ul>
                        <p class="tiqnia-pos-muted" dir="ltr" style="font-family: ui-monospace, monospace; font-size: 0.72rem;">
                            JSON POST: HMAC-SHA256(timestamp + "." + nonce + "." + rawJsonBody, secret)<br>
                            GET/DELETE: HMAC-SHA256(timestamp + "." + nonce + ".", secret)<br>
                            Media Upload: HMAC-SHA256(timestamp + "." + nonce + "." + sha256 + "." + entity_type + "." + entity_sync_uuid + "." + role + "." + sort_order, secret)
                        </p>
                    </div>
                </div>
            </section>
        </div>

        {{-- Sync Logs Table --}}
        <section class="tiqnia-sec-card">
            <header class="tiqnia-sec-card-head">
                <div class="tiqnia-sec-card-title-group">
                    <span class="tiqnia-sec-card-icon is-primary" aria-hidden="true">
                        <span class="material-symbols-outlined">history</span>
                    </span>
                    <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_pos_sync_logs_heading') }}</h2>
                </div>
            </header>

            <div class="tiqnia-sec-table-wrap">
                <table class="tiqnia-sec-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin_pos_sync_col_time') }}</th>
                            <th>{{ __('ui.admin_pos_sync_col_mode') }}</th>
                            <th>{{ __('ui.admin_pos_sync_col_status') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_total') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_updated') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_unmatched') }}</th>
                            <th>{{ __('ui.admin_pos_sync_col_sample') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_duration') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->recentLogs as $log)
                            <tr>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;">{{ $log->mode }}</td>
                                <td>
                                    <span class="tiqnia-sec-count-badge {{ $log->status === 'success' ? 'is-success' : ($log->status === 'partial' ? 'is-warning' : 'is-danger') }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td style="text-align: center; font-family: ui-monospace, monospace;">{{ $log->total_items }}</td>
                                <td style="text-align: center; font-family: ui-monospace, monospace; font-weight: 700;">{{ $log->updated_count }}</td>
                                <td style="text-align: center; font-family: ui-monospace, monospace;">{{ $log->unmatched_count }}</td>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">
                                    {{ is_array($log->unmatched_barcodes_sample) && $log->unmatched_barcodes_sample !== [] ? implode(', ', $log->unmatched_barcodes_sample) : '—' }}
                                </td>
                                <td style="text-align: center; font-family: ui-monospace, monospace; font-size: 0.78rem;">{{ $log->duration_ms }} ms</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--tiqnia-admin-muted); padding: 1.5rem;">
                                    {{ __('ui.admin_pos_sync_logs_empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Recent Stock Movements --}}
        <section class="tiqnia-sec-card">
            <header class="tiqnia-sec-card-head">
                <div class="tiqnia-sec-card-title-group">
                    <span class="tiqnia-sec-card-icon is-info" aria-hidden="true">
                        <span class="material-symbols-outlined">swap_vert</span>
                    </span>
                    <h2 class="tiqnia-sec-card-title">{{ __('ui.admin_pos_sync_movements_heading') }}</h2>
                </div>
            </header>

            <div class="tiqnia-sec-table-wrap">
                <table class="tiqnia-sec-table">
                    <thead>
                        <tr>
                            <th>{{ __('ui.admin_pos_sync_col_movement_id') }}</th>
                            <th>{{ __('ui.admin_product_barcode') }}</th>
                            <th>{{ __('ui.admin_item_title') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_delta') }}</th>
                            <th style="text-align: center;">{{ __('ui.admin_pos_sync_col_before_after') }}</th>
                            <th>{{ __('ui.admin_pos_sync_col_time') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->recentMovements as $mv)
                            <tr>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">{{ $mv->external_movement_id }}</td>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">{{ $mv->barcode }}</td>
                                <td>{{ $mv->product?->getTranslation('name', app()->getLocale(), true) ?? '—' }}</td>
                                <td style="text-align: center; font-family: ui-monospace, monospace; font-weight: 700;" dir="ltr">
                                    {{ $mv->delta >= 0 ? '+'.$mv->delta : $mv->delta }}
                                </td>
                                <td style="text-align: center; font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">
                                    {{ $mv->before_qty }} → {{ $mv->after_qty }}
                                </td>
                                <td style="font-family: ui-monospace, monospace; font-size: 0.78rem;" dir="ltr">{{ $mv->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--tiqnia-admin-muted); padding: 1.5rem;">
                                    {{ __('ui.admin_pos_sync_movements_empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
