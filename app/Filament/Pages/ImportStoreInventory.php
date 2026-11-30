<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\ProductCategoryExcelService;
use App\Services\StoreInventoryExcelService;
use App\Services\StoreMediaZipService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ImportStoreInventory extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 23;

    protected string $view = 'filament.pages.import-store-inventory';

    /** @var array<string, mixed>|null The review returned by either products or categories service. */
    public ?array $review = null;

    /** @var array{target: string, matchedRecords: int, importedImages: int, skipped: list<array{file: string, reason: string}>}|null */
    public ?array $zipReport = null;

    /**
     * @var list<string>
     */
    private const ACCEPTED_ZIP_TYPES = [
        'application/zip',
        'application/x-zip',
        'application/x-zip-compressed',
        'multipart/x-zip',
        'application/octet-stream',
    ];

    /**
     * @var list<string>
     */
    private const ACCEPTED_SPREADSHEET_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasAnyPermission([
            AdminPermission::ProductsExport,
            AdminPermission::ProductsImport,
            AdminPermission::ProductCategoriesExport,
            AdminPermission::ProductCategoriesImport,
        ]);
    }

    public function canExportProducts(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ProductsExport);
    }

    public function canImportProducts(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ProductsImport);
    }

    public function canExportCategories(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ProductCategoriesExport);
    }

    public function canImportCategories(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::ProductCategoriesImport);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_import_hub_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_import_hub_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('ui.admin_import_hub_subtitle');
    }

    public function exportProducts(StoreInventoryExcelService $service): StreamedResponse
    {
        abort_unless($this->canExportProducts(), 403);

        return $service->export();
    }

    public function downloadProductsTemplate(StoreInventoryExcelService $service): StreamedResponse
    {
        abort_unless($this->canImportProducts() || $this->canExportProducts(), 403);

        return $service->downloadTemplate();
    }

    public function exportCategories(ProductCategoryExcelService $service): StreamedResponse
    {
        abort_unless($this->canExportCategories(), 403);

        return $service->export();
    }

    public function downloadCategoriesTemplate(ProductCategoryExcelService $service): StreamedResponse
    {
        abort_unless($this->canImportCategories() || $this->canExportCategories(), 403);

        return $service->downloadTemplate();
    }

    public function cancelReview(): void
    {
        if (is_array($this->review) && isset($this->review['token'], $this->review['type'])) {
            $token = (string) $this->review['token'];
            if (in_array($this->review['type'], ['product_images', 'category_images'], true)) {
                app(StoreMediaZipService::class)->cancelReviewedImport($token);
            } elseif ($this->review['type'] === 'products') {
                app(StoreInventoryExcelService::class)->cancelReview($token);
            }
        }

        $this->review = null;
    }

    public function dismissZipReport(): void
    {
        $this->zipReport = null;
    }

    public function exportImagesZip(StoreMediaZipService $service): StreamedResponse
    {
        abort_unless($this->canExportProducts() || $this->canExportCategories(), 403);

        return $service->exportAllImages();
    }

    public function importProductImagesAction(): Action
    {
        return Action::make('importProductImages')
            ->label(__('ui.admin_import_btn_upload_product_images'))
            ->modalHeading(__('ui.admin_import_btn_upload_product_images'))
            ->modalSubmitActionLabel(__('ui.admin_import_zip_submit'))
            ->icon(Heroicon::OutlinedPhoto)
            ->color('warning')
            ->schema([
                FileUpload::make('images_zip')
                    ->label(__('ui.admin_import_zip_file_label'))
                    ->acceptedFileTypes(self::ACCEPTED_ZIP_TYPES)
                    ->maxSize(51200)
                    ->storeFiles(false)
                    ->required(),
                Toggle::make('replace_existing')
                    ->label(__('ui.admin_import_zip_replace_toggle'))
                    ->default(false),
            ])
            ->action(function (array $data, StoreMediaZipService $service): void {
                abort_unless($this->canImportProducts(), 403);

                $file = $data['images_zip'] ?? null;

                if (! $file instanceof TemporaryUploadedFile) {
                    Notification::make()
                        ->title(__('ui.admin_import_no_file_title'))
                        ->body(__('ui.admin_import_no_file_body'))
                        ->danger()
                        ->send();

                    return;
                }

                try {
                    $replaceExisting = (bool) ($data['replace_existing'] ?? false);

                    if (! $replaceExisting) {
                        $this->zipReport = null;
                        $this->review = $service->reviewProductImages($file);

                        return;
                    }

                    $report = $service->importProductImages($file, true);
                    $this->zipReport = $report;

                    Notification::make()
                        ->title(__('ui.admin_import_zip_applied_title'))
                        ->body(__('ui.admin_import_zip_products_summary', [
                            'images' => $report['importedImages'],
                            'records' => $report['matchedRecords'],
                            'skipped' => count($report['skipped']),
                        ]))
                        ->success()
                        ->send();
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->title(__('ui.admin_import_rejected_title'))
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public function importCategoryImagesAction(): Action
    {
        return Action::make('importCategoryImages')
            ->label(__('ui.admin_import_btn_upload_category_images'))
            ->modalHeading(__('ui.admin_import_btn_upload_category_images'))
            ->modalSubmitActionLabel(__('ui.admin_import_zip_submit'))
            ->icon(Heroicon::OutlinedPhoto)
            ->color('warning')
            ->schema([
                FileUpload::make('images_zip')
                    ->label(__('ui.admin_import_zip_file_label'))
                    ->acceptedFileTypes(self::ACCEPTED_ZIP_TYPES)
                    ->maxSize(51200)
                    ->storeFiles(false)
                    ->required(),
                Toggle::make('replace_existing')
                    ->label(__('ui.admin_import_zip_replace_categories_toggle'))
                    ->default(false),
            ])
            ->action(function (array $data, StoreMediaZipService $service): void {
                abort_unless($this->canImportCategories(), 403);

                $file = $data['images_zip'] ?? null;

                if (! $file instanceof TemporaryUploadedFile) {
                    Notification::make()
                        ->title(__('ui.admin_import_no_file_title'))
                        ->body(__('ui.admin_category_import_no_file_body'))
                        ->danger()
                        ->send();

                    return;
                }

                try {
                    $replaceExisting = (bool) ($data['replace_existing'] ?? false);

                    if (! $replaceExisting) {
                        $this->zipReport = null;
                        $this->review = $service->reviewCategoryImages($file);

                        return;
                    }

                    $report = $service->importCategoryImages($file);
                    $this->zipReport = $report;

                    Notification::make()
                        ->title(__('ui.admin_import_zip_applied_title'))
                        ->body(__('ui.admin_import_zip_categories_summary', [
                            'images' => $report['importedImages'],
                            'records' => $report['matchedRecords'],
                            'skipped' => count($report['skipped']),
                        ]))
                        ->success()
                        ->send();
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->title(__('ui.admin_import_rejected_title'))
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * @param  array<int, int|string>  $selectedRows
     */
    public function confirmSelected(array $selectedRows, bool $publishNew = false): void
    {
        if ($this->review === null || ! isset($this->review['token'], $this->review['type'])) {
            return;
        }

        $rowNumbers = array_values(array_unique(array_map(static fn (mixed $v): int => (int) $v, $selectedRows)));

        if ($rowNumbers === []) {
            Notification::make()
                ->title(__('ui.admin_import_none_selected_title'))
                ->body(__('ui.admin_import_none_selected_body'))
                ->warning()
                ->send();

            return;
        }

        $token = (string) $this->review['token'];
        $type = (string) $this->review['type'];

        if (in_array($type, ['product_images', 'category_images'], true)) {
            abort_unless($type === 'product_images' ? $this->canImportProducts() : $this->canImportCategories(), 403);

            try {
                $report = app(StoreMediaZipService::class)->confirmReviewedImport($token, $rowNumbers, $publishNew);
                $this->review = null;
                $this->zipReport = $report;

                $summaryKey = $type === 'category_images'
                    ? 'ui.admin_import_zip_categories_summary'
                    : 'ui.admin_import_zip_products_summary';

                Notification::make()
                    ->title(__('ui.admin_import_zip_applied_title'))
                    ->body(__($summaryKey, [
                        'images' => $report['importedImages'],
                        'records' => $report['matchedRecords'],
                        'skipped' => count($report['skipped']),
                    ]))
                    ->success()
                    ->send();
            } catch (InvalidArgumentException $exception) {
                $this->review = null;
                Notification::make()
                    ->title(__('ui.admin_import_rejected_title'))
                    ->body($exception->getMessage())
                    ->danger()
                    ->send();
            }

            return;
        }

        if ($type === 'categories') {
            abort_unless($this->canImportCategories(), 403);

            $result = app(ProductCategoryExcelService::class)->confirm($token, $rowNumbers);
            $this->review = null;

            Notification::make()
                ->title(__('ui.admin_import_applied_title'))
                ->body(__('ui.admin_category_import_applied_body', [
                    'updated' => $result['updated'],
                    'created' => $result['created'],
                ]))
                ->success()
                ->send();

            return;
        }

        abort_unless($this->canImportProducts(), 403);

        $result = app(StoreInventoryExcelService::class)->confirm($token, $rowNumbers, $publishNew, $this->review);
        $this->review = null;

        if ($result['expired']) {
            Notification::make()
                ->title(__('ui.admin_import_nothing_applied_title'))
                ->body(__('ui.admin_import_session_expired_body'))
                ->danger()
                ->send();

            return;
        }

        if ($result['updated'] === 0 && $result['created'] === 0) {
            $reason = $result['skipReasons'] !== []
                ? implode(' | ', array_slice($result['skipReasons'], 0, 3))
                : __('ui.admin_import_nothing_applied_body');

            Notification::make()
                ->title(__('ui.admin_import_nothing_applied_title'))
                ->body($reason)
                ->warning()
                ->send();

            return;
        }

        $body = $result['categoriesCreated'] > 0
            ? __('ui.admin_import_applied_products_with_categories', [
                'updated' => $result['updated'],
                'created' => $result['created'],
                'categories' => $result['categoriesCreated'],
            ])
            : __('ui.admin_import_applied_body', [
                'updated' => $result['updated'],
                'created' => $result['created'],
            ]);

        Notification::make()
            ->title(__('ui.admin_import_applied_title'))
            ->body($body)
            ->success()
            ->send();
    }

    public function importProductsAction(): Action
    {
        return Action::make('importProducts')
            ->label(__('ui.admin_import_btn_upload_products'))
            ->modalHeading(__('ui.admin_import_btn_upload_products'))
            ->modalSubmitActionLabel(__('ui.admin_import_review_action'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('warning')
            ->schema([
                FileUpload::make('inventory_file')
                    ->label(__('ui.admin_import_file_label'))
                    ->acceptedFileTypes(self::ACCEPTED_SPREADSHEET_TYPES)
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data, StoreInventoryExcelService $service): void {
                abort_unless($this->canImportProducts(), 403);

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
                    $this->review = $this->translateReviewChanges($service->review($file));
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->title(__('ui.admin_import_rejected_title'))
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    public function importCategoriesAction(): Action
    {
        return Action::make('importCategories')
            ->label(__('ui.admin_import_btn_upload_categories'))
            ->modalHeading(__('ui.admin_import_btn_upload_categories'))
            ->modalSubmitActionLabel(__('ui.admin_import_review_action'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('warning')
            ->schema([
                FileUpload::make('categories_file')
                    ->label(__('ui.admin_category_import_file_label'))
                    ->acceptedFileTypes(self::ACCEPTED_SPREADSHEET_TYPES)
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data, ProductCategoryExcelService $service): void {
                abort_unless($this->canImportCategories(), 403);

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
                    $this->review = $this->translateReviewChanges($service->review($file));
                } catch (InvalidArgumentException $exception) {
                    Notification::make()
                        ->title(__('ui.admin_import_rejected_title'))
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }

    /**
     * Resolves translation keys inside row diffs once so Alpine renders localized labels cleanly.
     *
     * @param  array<string, mixed>  $review
     * @return array<string, mixed>
     */
    private function translateReviewChanges(array $review): array
    {
        if (! isset($review['rows']) || ! is_array($review['rows'])) {
            return $review;
        }

        foreach ($review['rows'] as $index => $row) {
            if (! is_array($row) || ! isset($row['changes']) || ! is_array($row['changes'])) {
                continue;
            }

            foreach ($row['changes'] as $changeIndex => $change) {
                if (is_array($change) && isset($change['labelKey']) && is_string($change['labelKey'])) {
                    $review['rows'][$index]['changes'][$changeIndex]['label'] = __($change['labelKey']);
                }
            }
        }

        return $review;
    }
}
