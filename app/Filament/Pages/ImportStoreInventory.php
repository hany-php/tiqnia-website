<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Models\Product;
use App\Services\StoreInventoryExcelService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class ImportStoreInventory extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 23;

    protected string $view = 'filament.pages.import-store-inventory';

    /** @var array<string, mixed>|null The review returned by review(). */
    public ?array $review = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('viewAny', Product::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_store_import_inventory');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_store_import_inventory');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reviewImport')
                ->label(__('ui.admin_import_review_action'))
                ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                ->schema([
                    FileUpload::make('inventory_file')
                        ->label(__('ui.admin_import_file_label'))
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
                            ->title(__('ui.admin_import_no_file_title'))
                            ->body(__('ui.admin_import_no_file_body'))
                            ->danger()
                            ->send();

                        return;
                    }

                    try {
                        $this->review = $service->review($file);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->title(__('ui.admin_import_rejected_title'))
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('confirmImport')
                ->label(__('ui.admin_import_confirm_action'))
                ->icon(Heroicon::OutlinedCheck)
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
                        ->title(__('ui.admin_import_applied_title'))
                        ->body(__('ui.admin_import_applied_body', [
                            'updated' => $result['updated'],
                            'created' => $result['created'],
                        ]))
                        ->success()
                        ->send();
                }),
        ];
    }
}
