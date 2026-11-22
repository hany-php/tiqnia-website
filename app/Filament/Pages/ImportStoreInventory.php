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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

// Target path in repo: app/Filament/Pages/ImportStoreInventory.php
//
// Two-step import page (admin only — the panel's auth middleware applies,
// and the page should additionally be hidden from users without the
// product viewAny permission; wire that check at build time).
//
// Step 1: upload a .xlsx file -> StoreInventoryExcelService::review()
//         returns a report (to update / to create / skipped rows + errors).
// Step 2: the admin reads the report and presses "Confirm import" ->
//         service::confirm($token) applies ONLY the valid rows in one
//         transaction. Nothing is saved before confirmation.
// Step 3 (not in this file): a "Download current stock" export action
//         lives on the ProductResource list page (see ProductResource).
//
// !!! STRUCTURAL DRAFT: the exact Filament v5 / Livewire API for holding
// the review array between the upload action and the confirm action was
// NOT verified against a working example in this repo. The service
// contract (review/confirm/token) is the stable part; the page wiring
// (public properties, form state, table rendering of the review) must be
// finished and tested with a real browser check before merging. Do not
// present this file as working code.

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

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        FileUpload::make('inventory_file')
                            ->label('Inventory file (.xlsx, max 5 MB)')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(5120)
                            ->required(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reviewImport')
                ->label('Review import')
                ->action(function (StoreInventoryExcelService $service): void {
                    $file = $this->form->getState()['inventory_file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        return;
                    }

                    // TODO (verify at build time): convert the Livewire
                    // TemporaryUploadedFile to an UploadedFile the service
                    // accepts, and handle InvalidArgumentException from
                    // review() with an error notification.
                    $this->review = $service->review($file);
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
