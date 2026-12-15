@php
    $settings = $this->settingsState;
    $canManage = $this->canManage();
    $baseUrl = rtrim(config('app.url'), '/');
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Status Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_status_card') }}</p>
                <p class="mt-1.5 text-lg font-bold {{ $settings->pos_sync_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                    {{ $settings->pos_sync_enabled ? __('ui.admin_pos_sync_enabled_badge') : __('ui.admin_pos_sync_disabled_badge') }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_credentials_card') }}</p>
                <p class="mt-1.5 text-sm font-mono font-bold text-gray-900 dark:text-white" dir="ltr">
                    {{ $settings->hasCredentials() ? $settings->api_token_prefix : __('ui.admin_pos_sync_no_keys') }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_last_run_card') }}</p>
                <p class="mt-1.5 text-sm font-semibold text-gray-900 dark:text-white" dir="ltr">
                    {{ $settings->last_sync_at !== '' ? \Illuminate\Support\Carbon::parse($settings->last_sync_at)->format('Y-m-d H:i') : '—' }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_pending_orders_card') }}</p>
                <p class="mt-1.5 text-2xl font-bold text-primary-600 dark:text-primary-400">
                    {{ $this->pendingWebOrdersCount }}
                </p>
            </div>
        </div>

        {{-- One-Time Credential Reveal Alert --}}
        @if ($revealedToken !== null && $revealedSecret !== null)
            <div role="alert" class="rounded-xl border-2 border-amber-400 bg-amber-50 dark:bg-amber-950/40 p-5 space-y-3">
                <h2 class="text-base font-bold text-amber-900 dark:text-amber-200">
                    {{ __('ui.admin_pos_sync_keys_once_warning') }}
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-semibold text-amber-800 dark:text-amber-300 mb-1">Bearer API Token</label>
                        <input type="text" readonly dir="ltr" value="{{ $revealedToken }}" class="w-full rounded-lg border border-amber-300 bg-white dark:bg-gray-900 px-3 py-2 font-mono text-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-amber-800 dark:text-amber-300 mb-1">HMAC-SHA256 Secret</label>
                        <input type="text" readonly dir="ltr" value="{{ $revealedSecret }}" class="w-full rounded-lg border border-amber-300 bg-white dark:bg-gray-900 px-3 py-2 font-mono text-gray-900 dark:text-white">
                    </div>
                </div>
            </div>
        @endif

        {{-- Controls & Credentials --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-6 space-y-4">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('ui.admin_pos_sync_settings_heading') }}</h2>
                <form wire:submit="saveSettings" class="space-y-4">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" wire:model="posSyncEnabled" @disabled(! $canManage) class="mt-1 h-4 w-4 rounded border-gray-300 text-primary-600">
                        <div>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ __('ui.admin_pos_sync_enable_label') }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_enable_help') }}</span>
                        </div>
                    </label>

                    <div class="space-y-1.5">
                        <label for="pos-allowed-ips" class="block text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('ui.admin_pos_sync_allowed_ips_label') }}
                        </label>
                        <textarea
                            id="pos-allowed-ips"
                            wire:model="allowedIpsText"
                            rows="3"
                            dir="ltr"
                            @disabled(! $canManage)
                            placeholder="197.x.x.x"
                            class="w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-800 px-3 py-2 font-mono text-xs text-gray-900 dark:text-white"
                        ></textarea>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('ui.admin_pos_sync_allowed_ips_help') }}</p>
                    </div>

                    @if ($canManage)
                        <x-filament::button type="submit">
                            {{ __('ui.admin_pos_sync_save_btn') }}
                        </x-filament::button>
                    @endif
                </form>
            </div>

            <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-6 space-y-4">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('ui.admin_pos_sync_credentials_heading') }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ui.admin_pos_sync_credentials_help') }}</p>

                @if ($canManage)
                    <div class="flex flex-wrap gap-3">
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

                <div class="pt-3 border-t border-gray-200 dark:border-white/10 space-y-2 text-xs">
                    <p class="font-bold text-gray-800 dark:text-gray-200">{{ __('ui.admin_pos_sync_endpoints_heading') }}</p>
                    <ul class="space-y-1 font-mono text-gray-600 dark:text-gray-400" dir="ltr">
                        <li>POST {{ $baseUrl }}/api/v1/pos/stock-deltas</li>
                        <li>POST {{ $baseUrl }}/api/v1/pos/stock-snapshot</li>
                        <li>GET  {{ $baseUrl }}/api/v1/pos/pending-web-deductions</li>
                        <li>POST {{ $baseUrl }}/api/v1/pos/ack-web-deductions</li>
                    </ul>
                    <p class="text-gray-500 dark:text-gray-400 font-mono" dir="ltr">
                        X-Pos-Signature = HMAC-SHA256(X-Pos-Timestamp + "." + X-Pos-Nonce + "." + rawBody, secret)
                    </p>
                </div>
            </div>
        </div>

        {{-- Sync Logs Table --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-white/10">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('ui.admin_pos_sync_logs_heading') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_time') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_mode') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_status') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_total') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_updated') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_unmatched') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_sample') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_duration') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($this->recentLogs as $log)
                            <tr>
                                <td class="px-4 py-3 text-xs font-mono" dir="ltr">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $log->mode }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-xs font-bold',
                                        'bg-emerald-100 text-emerald-800' => $log->status === 'success',
                                        'bg-amber-100 text-amber-800' => $log->status === 'partial',
                                        'bg-red-100 text-red-800' => in_array($log->status, ['rejected', 'disabled'], true),
                                    ])>
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-mono">{{ $log->total_items }}</td>
                                <td class="px-4 py-3 text-center font-mono text-emerald-600 font-bold">{{ $log->updated_count }}</td>
                                <td class="px-4 py-3 text-center font-mono {{ $log->unmatched_count > 0 ? 'text-amber-600 font-bold' : '' }}">{{ $log->unmatched_count }}</td>
                                <td class="px-4 py-3 text-xs font-mono text-gray-500" dir="ltr">
                                    {{ is_array($log->unmatched_barcodes_sample) && $log->unmatched_barcodes_sample !== [] ? implode(', ', $log->unmatched_barcodes_sample) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-center text-xs font-mono">{{ $log->duration_ms }} ms</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center text-gray-500">{{ __('ui.admin_pos_sync_logs_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Stock Movements --}}
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-white/10">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ __('ui.admin_pos_sync_movements_heading') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_movement_id') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_product_barcode') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_item_title') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_delta') }}</th>
                            <th class="px-4 py-3 text-center">{{ __('ui.admin_pos_sync_col_before_after') }}</th>
                            <th class="px-4 py-3 text-start">{{ __('ui.admin_pos_sync_col_time') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($this->recentMovements as $mv)
                            <tr>
                                <td class="px-4 py-2.5 text-xs font-mono" dir="ltr">{{ $mv->external_movement_id }}</td>
                                <td class="px-4 py-2.5 text-xs font-mono" dir="ltr">{{ $mv->barcode }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ $mv->product?->getTranslation('name', app()->getLocale(), true) ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-center font-mono font-bold {{ $mv->delta >= 0 ? 'text-emerald-600' : 'text-red-600' }}" dir="ltr">
                                    {{ $mv->delta >= 0 ? '+'.$mv->delta : $mv->delta }}
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs font-mono" dir="ltr">{{ $mv->before_qty }} → {{ $mv->after_qty }}</td>
                                <td class="px-4 py-2.5 text-xs font-mono" dir="ltr">{{ $mv->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ __('ui.admin_pos_sync_movements_empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
