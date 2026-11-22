<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Services\StoreInventoryExcelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

// Target path in repo: app/Filament/Pages/ImportStoreInventory.php
//
// Two-step import page (admin only — the panel's auth middleware applies,
// and the page should additionally be hidden from users without the
// product viewAny permission; wire that check at build time).
//
// Step 1: the admin presses "Review import" -> a modal asks for the .xlsx
//         file -> StoreInventoryExcelService::review() returns a report
//         (to update / to create / skipped rows + errors). The report is
//         shown on this page; nothing is saved yet.
// Step 2: the admin reads the report and presses "Confirm import" ->
//         service::confirm($token) applies ONLY the valid rows in one
//         transaction. Nothing is saved before confirmation.
// Step 3 (not in this file): a "Download current stock" export action
//         lives on the ProductResource list page (see ProductResource).
//
// Filament v5 wiring: the upload field lives on the review action itself
// (->schema() + array $data), not on a page-level form — pages in v5 do
// not expose a $this->form property. storeFiles(false): by default
// Filament stores the upload and hands the action only a path string,
// which review() cannot open — with this flag the action receives the
// TemporaryUploadedFile itself (same pattern as Filament's own
// ImportAction).

class ImportStoreInventory extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?string $title = 'Import inventory';

    protected string $view = 'filament.pages.import-store-inventory';

    /** @var array<string, mixed>|null The review returned by review(). */
    public ?array $review = null;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reviewImport')
                ->label('Review import')
                ->schema([
                    FileUpload::make('inventory_file')
                        ->label('Inventory file (.xlsx, max 5 MB)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, StoreInventoryExcelService $service): void {
                    $file = $data['inventory_file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()
                            ->title('No file selected')
                            ->body('Choose an .xlsx inventory file first.')
                            ->danger()
                            ->send();

                        return;
                    }

                    try {
                        $this->review = $service->review($file);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->title('Import file rejected')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('confirmImport')
                ->label('Confirm import')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->review !== null)
                ->action(function (StoreInventoryExcelService $service): void {
                    if ($this->review === null || ! isset($this->review['token'])) {
                        return;
                    }

                    $result = $service->confirm((string) $this->review['token']);
                    $this->review = null;

                    Notification::make()
                        ->title('Import applied')
                        ->body("Updated: {$result['updated']}. Created: {$result['created']}.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
