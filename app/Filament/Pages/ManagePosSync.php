<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PosStockMovement;
use App\Models\PosSyncLog;
use App\Models\User;
use App\Services\Pos\PosStockSyncService;
use App\Settings\PosSyncSettings;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use UnitEnum;

class ManagePosSync extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.manage-pos-sync';

    public bool $posSyncEnabled = false;

    public string $allowedIpsText = '';

    public ?string $revealedToken = null;

    public ?string $revealedSecret = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::PosSyncView);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_pos_sync_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_pos_sync_title');
    }

    public function mount(PosSyncSettings $settings): void
    {
        $this->posSyncEnabled = $settings->pos_sync_enabled;
        $this->allowedIpsText = implode("\n", $settings->allowed_ips);
    }

    public function canManage(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::PosSyncManage);
    }

    public function saveSettings(PosSyncSettings $settings): void
    {
        abort_unless($this->canManage(), 403);

        $lines = preg_split('/[\r\n,]+/', $this->allowedIpsText) ?: [];
        $validIps = [];

        foreach ($lines as $rawLine) {
            $candidate = trim($rawLine);
            if ($candidate === '') {
                continue;
            }

            // Accept valid IPv4/IPv6 or CIDR notation only
            [$ipOnly, $cidr] = array_pad(explode('/', $candidate, 2), 2, null);
            $isValidIp = filter_var($ipOnly, FILTER_VALIDATE_IP) !== false;
            $isValidCidr = $cidr === null || (ctype_digit($cidr) && (int) $cidr >= 0 && (int) $cidr <= 128);

            if ($isValidIp && $isValidCidr) {
                $validIps[] = $candidate;
            }
        }

        $settings->pos_sync_enabled = $this->posSyncEnabled;
        $settings->allowed_ips = array_values(array_unique($validIps));
        $settings->save();

        $this->allowedIpsText = implode("\n", $settings->allowed_ips);

        Notification::make()
            ->title(__('ui.admin_pos_sync_saved'))
            ->success()
            ->send();
    }

    public function rotateCredentials(PosStockSyncService $syncService): void
    {
        abort_unless($this->canManage(), 403);

        $generated = $syncService->rotateCredentials();
        $this->revealedToken = $generated['token'];
        $this->revealedSecret = $generated['secret'];

        Notification::make()
            ->title(__('ui.admin_pos_sync_keys_rotated'))
            ->body(__('ui.admin_pos_sync_keys_once_warning'))
            ->warning()
            ->send();
    }

    public function revokeCredentials(PosStockSyncService $syncService): void
    {
        abort_unless($this->canManage(), 403);

        $syncService->revokeCredentials();
        $this->posSyncEnabled = false;
        $this->revealedToken = null;
        $this->revealedSecret = null;

        Notification::make()
            ->title(__('ui.admin_pos_sync_keys_revoked'))
            ->danger()
            ->send();
    }

    /**
     * @return Collection<int, PosSyncLog>
     */
    public function getRecentLogsProperty(): Collection
    {
        return PosSyncLog::query()
            ->latest('id')
            ->limit(25)
            ->get();
    }

    /**
     * @return Collection<int, PosStockMovement>
     */
    public function getRecentMovementsProperty(): Collection
    {
        return PosStockMovement::query()
            ->with('product:id,name')
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function getPendingWebOrdersCountProperty(): int
    {
        return Order::query()
            ->whereNull('pos_deducted_at')
            ->whereNull('stock_restored_at')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->count();
    }

    public function getSettingsStateProperty(): PosSyncSettings
    {
        return app(PosSyncSettings::class);
    }
}
