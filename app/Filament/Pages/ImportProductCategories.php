<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Models\ProductCategory;
use App\Services\ProductCategoryExcelService;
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

class ImportProductCategories extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 24;

    protected string $view = 'filament.pages.import-product-categories';

    /** @var array<string, mixed>|null The review returned by review(). */
    public ?array $review = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('viewAny', ProductCategory::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_store_import_categories');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_store_import_categories');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCategories')
                ->label(__('ui.admin_store_export_categories'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(static fn (ProductCategoryExcelService $service) => $service->export()),
            Action::make('reviewImport')
                ->label(__('ui.admin_import_review_action'))
                ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                ->schema([
                    FileUpload::make('categories_file')
                        ->label(__('ui.admin_category_import_file_label'))
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(5120)
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, ProductCategoryExcelService $service): void {
                    $file = $data['categories_file'] ?? null;

                    if (! $file instanceof TemporaryUploadedFile) {
                        Notification::make()
                            ->title(__('ui.admin_import_no_file_title'))
                            ->body(__('ui.admin_category_import_no_file_body'))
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
                ->action(function (ProductCategoryExcelService $service): void {
                    if ($this->review === null || ! isset($this->review['token'])) {
                        return;
                    }

                    $result = $service->confirm((string) $this->review['token']);
                    $this->review = null;

                    Notification::make()
                        ->title(__('ui.admin_import_applied_title'))
                        ->body(__('ui.admin_category_import_applied_body', [
                            'updated' => $result['updated'],
                            'created' => $result['created'],
                        ]))
                        ->success()
                        ->send();
                }),
        ];
    }
}
