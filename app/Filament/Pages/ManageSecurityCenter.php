<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\FrontendRuntimeAuditService;
use App\Services\SecurityAuditService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManageSecurityCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 16;

    protected string $view = 'filament.pages.manage-security-center';

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    public string $lastUpdateOutput = '';

    public ?string $lastRebuildCommand = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SecurityAuditManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_security_center_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_security_center_title');
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $latest = app(SecurityAuditService::class)->latestReport();
        $count = is_array($latest) ? (int) ($latest['advisoryCount'] ?? 0) : 0;

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function mount(SecurityAuditService $auditService): void
    {
        $this->report = $auditService->ensureFreshAutomaticScan(24);
    }

    public function canApplyUpdate(): bool
    {
        $user = auth()->user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->is_super_admin
            || ! (bool) ($this->report['canApplyLiveUpdate'] ?? false)
        ) {
            return false;
        }

        $recommended = is_array($this->report['recommendedPackages'] ?? null)
            ? $this->report['recommendedPackages']
            : [];
        $transitives = is_array($this->report['updatableTransitivePackages'] ?? null)
            ? $this->report['updatableTransitivePackages']
            : [];

        return $recommended !== [] || $transitives !== [];
    }

    public function canApplySafeUpdates(): bool
    {
        $user = auth()->user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->is_super_admin
            || ! (bool) ($this->report['canApplyLiveUpdate'] ?? false)
        ) {
            return false;
        }

        return app(SecurityAuditService::class)->safeUpdatableDirectPackages($this->report) !== [];
    }

    public function canApplySafeNpmUpdates(): bool
    {
        $user = auth()->user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->is_super_admin
            || ! (bool) ($this->report['canApplyNpmUpdate'] ?? false)
        ) {
            return false;
        }

        /** @var list<array<string, mixed>> $npmOutdated */
        $npmOutdated = is_array($this->report['npmOutdated'] ?? null)
            ? $this->report['npmOutdated']
            : [];

        return app(FrontendRuntimeAuditService::class)->safeUpdatableNpmPackages($npmOutdated) !== [];
    }

    public function canApplyRuntimeUpdates(): bool
    {
        $user = auth()->user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->is_super_admin
            || ! (bool) ($this->report['canApplyRuntimeUpdate'] ?? false)
        ) {
            return false;
        }

        $items = is_array($this->report['runtimeItems'] ?? null)
            ? $this->report['runtimeItems']
            : [];

        foreach ($items as $item) {
            if (is_array($item) && (bool) ($item['hasUpdate'] ?? false) && (bool) ($item['isSafe'] ?? false)) {
                return true;
            }
        }

        return false;
    }

    public function manualUpdateCommand(): ?string
    {
        /** @var list<array{name: string, current: string, target: string}> $recommended */
        $recommended = is_array($this->report['recommendedPackages'] ?? null)
            ? $this->report['recommendedPackages']
            : [];

        if ($recommended !== []) {
            $specs = array_map(
                static fn (array $r): string => $r['name'].':'.$r['target'],
                $recommended,
            );

            return 'composer require '.implode(' ', $specs).' --with-all-dependencies';
        }

        /** @var list<string> $transitives */
        $transitives = is_array($this->report['updatableTransitivePackages'] ?? null)
            ? $this->report['updatableTransitivePackages']
            : [];

        if ($transitives !== []) {
            return 'composer update '.implode(' ', $transitives).' --with-dependencies';
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runScanNow')
                ->label(__('ui.admin_security_run_scan_btn'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->color('info')
                ->action(function (SecurityAuditService $auditService): void {
                    $this->report = $auditService->runScan(true);
                    $count = (int) ($this->report['advisoryCount'] ?? 0);

                    if ($count > 0) {
                        Notification::make()
                            ->title(__('ui.admin_security_scan_found', ['count' => $count]))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('ui.admin_security_scan_clean'))
                        ->success()
                        ->send();
                }),
            Action::make('applySecurityUpdate')
                ->label(__('ui.admin_security_apply_update_btn'))
                ->icon(Heroicon::OutlinedArrowUpCircle)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading(__('ui.admin_security_confirm_heading'))
                ->modalDescription(function (): string {
                    /** @var list<array{name: string, current: string, target: string}> $targets */
                    $targets = is_array($this->report['recommendedPackages'] ?? null)
                        ? $this->report['recommendedPackages']
                        : [];

                    if ($targets !== []) {
                        $summary = implode(', ', array_map(
                            static fn (array $t): string => $t['name'].' ('.$t['current'].' → '.$t['target'].')',
                            $targets,
                        ));

                        return __('ui.admin_security_confirm_desc', ['packages' => $summary]);
                    }

                    /** @var list<string> $transitives */
                    $transitives = is_array($this->report['updatableTransitivePackages'] ?? null)
                        ? $this->report['updatableTransitivePackages']
                        : [];

                    return __('ui.admin_security_confirm_desc', ['packages' => implode(', ', $transitives)]);
                })
                ->modalSubmitActionLabel(__('ui.admin_security_confirm_yes'))
                ->visible(fn (): bool => $this->canApplyUpdate())
                ->action(function (SecurityAuditService $auditService): void {
                    $actor = auth()->user();
                    $result = $auditService->applySecurityUpdate($actor instanceof User ? $actor : null);
                    $this->report = $result['report'];
                    $this->lastUpdateOutput = $result['output'];

                    $notification = Notification::make()->title($result['message']);
                    if ($result['ok']) {
                        $notification->success();
                    } else {
                        $notification->danger();
                    }
                    $notification->send();
                }),
            Action::make('applySafePackagesUpdate')
                ->label(__('ui.admin_security_apply_safe_updates_btn'))
                ->icon(Heroicon::OutlinedArrowPathRoundedSquare)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('ui.admin_security_safe_confirm_heading'))
                ->modalDescription(function (SecurityAuditService $auditService): string {
                    $targets = $auditService->safeUpdatableDirectPackages($this->report);
                    $summary = implode(', ', array_map(
                        static fn (array $t): string => $t['name'].' ('.$t['current'].' → '.$t['target'].')',
                        $targets,
                    ));

                    return __('ui.admin_security_safe_confirm_desc', [
                        'count' => count($targets),
                        'packages' => $summary,
                    ]);
                })
                ->modalSubmitActionLabel(__('ui.admin_security_safe_confirm_yes'))
                ->visible(fn (): bool => $this->canApplySafeUpdates())
                ->action(function (SecurityAuditService $auditService): void {
                    $actor = auth()->user();
                    $result = $auditService->applySafePackagesUpdate($actor instanceof User ? $actor : null);
                    $this->report = $result['report'];
                    $this->lastUpdateOutput = $result['output'];

                    $notification = Notification::make()->title($result['message']);
                    if ($result['ok']) {
                        $notification->success();
                    } else {
                        $notification->danger();
                    }
                    $notification->send();
                }),
            Action::make('applySafeNpmUpdate')
                ->label(__('ui.admin_security_apply_npm_btn'))
                ->icon(Heroicon::OutlinedCube)
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading(__('ui.admin_security_npm_confirm_heading'))
                ->modalDescription(function (FrontendRuntimeAuditService $frontendAudit): string {
                    /** @var list<array<string, mixed>> $npmOutdated */
                    $npmOutdated = is_array($this->report['npmOutdated'] ?? null)
                        ? $this->report['npmOutdated']
                        : [];
                    $targets = $frontendAudit->safeUpdatableNpmPackages($npmOutdated);
                    $summary = implode(', ', array_map(
                        static fn (array $t): string => $t['name'].' ('.$t['current'].' → '.$t['target'].')',
                        $targets,
                    ));

                    return __('ui.admin_security_npm_confirm_desc', [
                        'count' => count($targets),
                        'packages' => $summary,
                    ]);
                })
                ->modalSubmitActionLabel(__('ui.admin_security_npm_confirm_yes'))
                ->visible(fn (): bool => $this->canApplySafeNpmUpdates())
                ->action(function (SecurityAuditService $auditService): void {
                    $actor = auth()->user();
                    $result = $auditService->applySafeNpmUpdate($actor instanceof User ? $actor : null);
                    $this->report = $result['report'];
                    $this->lastUpdateOutput = $result['output'];
                    $this->lastRebuildCommand = $result['rebuildCommand'];

                    $notification = Notification::make()->title($result['message']);
                    if ($result['ok']) {
                        $notification->success();
                    } else {
                        $notification->danger();
                    }
                    $notification->send();
                }),
            Action::make('applySafeRuntimeUpdate')
                ->label(__('ui.admin_security_apply_runtime_btn'))
                ->icon(Heroicon::OutlinedServerStack)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(__('ui.admin_security_runtime_confirm_heading'))
                ->modalDescription(function (): string {
                    $items = is_array($this->report['runtimeItems'] ?? null)
                        ? $this->report['runtimeItems']
                        : [];
                    $updatable = array_values(array_filter(
                        $items,
                        static fn (mixed $item): bool => is_array($item) && (bool) ($item['hasUpdate'] ?? false) && (bool) ($item['isSafe'] ?? false),
                    ));
                    $summary = implode(', ', array_map(
                        static fn (array $item): string => (string) $item['label'].' ('.(string) $item['currentTag'].' → '.(string) $item['latestTag'].')',
                        $updatable,
                    ));

                    return __('ui.admin_security_runtime_confirm_desc', [
                        'count' => count($updatable),
                        'packages' => $summary,
                    ]);
                })
                ->modalSubmitActionLabel(__('ui.admin_security_runtime_confirm_yes'))
                ->visible(fn (): bool => $this->canApplyRuntimeUpdates())
                ->action(function (SecurityAuditService $auditService): void {
                    $actor = auth()->user();
                    $result = $auditService->applySafeRuntimeUpdate($actor instanceof User ? $actor : null);
                    $this->report = $result['report'];
                    $this->lastUpdateOutput = $result['output'];
                    $this->lastRebuildCommand = $result['rebuildCommand'];

                    $notification = Notification::make()->title($result['message']);
                    if ($result['ok']) {
                        $notification->success();
                    } else {
                        $notification->danger();
                    }
                    $notification->send();
                }),
        ];
    }
}
