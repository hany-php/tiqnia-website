<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminPermission;
use App\Filament\Resources\FaqResource;
use App\Filament\Resources\NavigationItemResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\ProductCategoryResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProjectCategoryResource;
use App\Filament\Resources\ProjectResource;
use App\Filament\Resources\ServiceResource;
use App\Filament\Resources\TestimonialResource;
use App\Models\User;
use App\Services\SectionExcelService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SectionExcelWorkspace extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.section-excel-workspace';

    #[Url]
    public string $section = SectionExcelService::SECTION_SERVICES;

    #[Url]
    public string $mode = 'export';

    #[Url]
    public string $token = '';

    /**
     * @var array{
     *     columns: list<string>,
     *     rows: list<array{id: int, cells: list<string>}>
     * }|null
     */
    public ?array $exportPreviewData = null;

    /**
     * @var array{
     *     token: string,
     *     section: string,
     *     fileName: string,
     *     columns: list<string>,
     *     totalRows: int,
     *     newCount: int,
     *     modifiedCount: int,
     *     unchangedCount: int,
     *     errorCount: int,
     *     rows: list<array{
     *         rowNumber: int,
     *         status: string,
     *         label: string,
     *         error: ?string,
     *         changes: list<array{label: string, from: string, to: string}>,
     *         cells: list<string>,
     *         raw: array<int, mixed>
     *     }>
     * }|null
     */
    public ?array $review = null;

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User;
    }

    public function mount(): void
    {
        if (! in_array($this->mode, ['export', 'import'], true)) {
            $this->mode = 'export';
        }

        if (! isset(self::sectionMeta()[$this->section])) {
            abort(404);
        }

        abort_unless($this->canAccessCurrentMode(), 403);

        if ($this->mode === 'export') {
            $this->exportPreviewData = app(SectionExcelService::class)->exportPreview($this->section);
        } elseif ($this->token !== '') {
            $this->review = app(SectionExcelService::class)->loadReview($this->section, $this->token);
        }
    }

    public function getTitle(): string|Htmlable
    {
        $label = $this->sectionLabel();

        return $this->mode === 'export'
            ? __('ui.admin_section_workspace_export_title', ['section' => $label])
            : __('ui.admin_section_workspace_import_title', ['section' => $label]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->mode === 'export'
            ? __('ui.admin_section_export_preview_help')
            : __('ui.admin_section_import_modal_help');
    }

    public function sectionLabel(): string
    {
        $meta = self::sectionMeta()[$this->section] ?? null;

        return $meta !== null ? (string) __($meta['labelKey']) : $this->section;
    }

    public function backUrl(): string
    {
        $meta = self::sectionMeta()[$this->section] ?? null;

        if ($meta === null) {
            return url('/admin');
        }

        /** @var class-string $resourceClass */
        $resourceClass = $meta['resource'];

        return $resourceClass::getUrl('index');
    }

    public function uploadFileAction(): Action
    {
        return Action::make('uploadFile')
            ->label(__('ui.admin_section_import_excel'))
            ->modalHeading(__('ui.admin_section_import_excel'))
            ->modalDescription(__('ui.admin_section_import_modal_help'))
            ->modalSubmitActionLabel(__('ui.admin_section_import_analyze'))
            ->schema([
                FileUpload::make('file')
                    ->label(__('ui.admin_section_import_file_label'))
                    ->disk('local')
                    ->directory('tmp-section-imports')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                        'text/plain',
                    ])
                    ->maxSize(10240)
                    ->required(),
            ])
            ->action(function (array $data): void {
                abort_unless($this->canAccessCurrentMode(), 403);

                $relativePath = is_string($data['file'] ?? null) ? $data['file'] : '';
                if ($relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
                    Notification::make()
                        ->title(__('ui.admin_section_import_failed', ['error' => 'Uploaded file not found.']))
                        ->danger()
                        ->send();

                    return;
                }

                $fullPath = Storage::disk('local')->path($relativePath);

                try {
                    $uploaded = new UploadedFile($fullPath, basename($fullPath), null, null, true);
                    $this->review = app(SectionExcelService::class)->review($this->section, $uploaded);
                } catch (Throwable $exception) {
                    Notification::make()
                        ->title(__('ui.admin_section_import_failed', ['error' => $exception->getMessage()]))
                        ->danger()
                        ->send();
                } finally {
                    Storage::disk('local')->delete($relativePath);
                }
            });
    }

    /**
     * @param  array<int, mixed>  $selectedIds
     */
    public function exportSelected(array $selectedIds): StreamedResponse
    {
        abort_unless($this->canAccessCurrentMode(), 403);

        $ids = array_values(array_map('intval', array_filter($selectedIds, static fn (mixed $v): bool => is_numeric($v))));

        return app(SectionExcelService::class)->export($this->section, $ids !== [] ? $ids : null);
    }

    /**
     * @param  array<int, mixed>  $selectedRows
     */
    public function confirmSelected(array $selectedRows): void
    {
        abort_unless($this->canAccessCurrentMode(), 403);

        if ($this->review === null) {
            return;
        }

        $rows = array_values(array_map('intval', array_filter($selectedRows, static fn (mixed $v): bool => is_numeric($v))));

        try {
            $result = app(SectionExcelService::class)->confirm($this->section, $this->review['token'], $rows);

            $summary = __('ui.admin_section_import_summary', [
                'created' => $result['created'],
                'updated' => $result['updated'],
                'skipped' => $result['skipped'],
            ]);

            $notification = Notification::make()
                ->title(__('ui.admin_section_import_success'))
                ->body($result['errors'] === []
                    ? $summary
                    : $summary."\n".implode("\n", array_slice($result['errors'], 0, 5)));

            if ($result['errors'] !== []) {
                $notification->warning()->send();
            } else {
                $notification->success()->send();
            }

            $this->review = null;
        } catch (Throwable $exception) {
            Notification::make()
                ->title(__('ui.admin_section_import_failed', ['error' => $exception->getMessage()]))
                ->danger()
                ->send();
        }
    }

    public function cancelReview(): void
    {
        $this->review = null;
    }

    private function canAccessCurrentMode(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        $meta = self::sectionMeta()[$this->section] ?? null;

        if ($meta === null) {
            return false;
        }

        $permission = $this->mode === 'export' ? $meta['export'] : $meta['import'];

        return $user->hasPermission($permission);
    }

    /**
     * @return array<string, array{labelKey: string, resource: class-string, export: AdminPermission, import: AdminPermission}>
     */
    private static function sectionMeta(): array
    {
        return [
            SectionExcelService::SECTION_PRODUCTS => [
                'labelKey' => 'ui.admin_products_label',
                'resource' => ProductResource::class,
                'export' => AdminPermission::ProductsExport,
                'import' => AdminPermission::ProductsImport,
            ],
            SectionExcelService::SECTION_PRODUCT_CATEGORIES => [
                'labelKey' => 'ui.admin_product_categories_label',
                'resource' => ProductCategoryResource::class,
                'export' => AdminPermission::ProductCategoriesExport,
                'import' => AdminPermission::ProductCategoriesImport,
            ],
            SectionExcelService::SECTION_SERVICES => [
                'labelKey' => 'ui.admin_services_label',
                'resource' => ServiceResource::class,
                'export' => AdminPermission::ServicesView,
                'import' => AdminPermission::ServicesUpdate,
            ],
            SectionExcelService::SECTION_PROJECTS => [
                'labelKey' => 'ui.admin_projects_label',
                'resource' => ProjectResource::class,
                'export' => AdminPermission::ProjectsView,
                'import' => AdminPermission::ProjectsUpdate,
            ],
            SectionExcelService::SECTION_PROJECT_CATEGORIES => [
                'labelKey' => 'ui.admin_project_categories_label',
                'resource' => ProjectCategoryResource::class,
                'export' => AdminPermission::ProjectCategoriesView,
                'import' => AdminPermission::ProjectCategoriesUpdate,
            ],
            SectionExcelService::SECTION_PAGES => [
                'labelKey' => 'ui.admin_pages_label',
                'resource' => PageResource::class,
                'export' => AdminPermission::PagesView,
                'import' => AdminPermission::PagesUpdate,
            ],
            SectionExcelService::SECTION_FAQS => [
                'labelKey' => 'ui.admin_faqs_label',
                'resource' => FaqResource::class,
                'export' => AdminPermission::FaqsView,
                'import' => AdminPermission::FaqsUpdate,
            ],
            SectionExcelService::SECTION_TESTIMONIALS => [
                'labelKey' => 'ui.admin_testimonials_label',
                'resource' => TestimonialResource::class,
                'export' => AdminPermission::TestimonialsView,
                'import' => AdminPermission::TestimonialsUpdate,
            ],
            SectionExcelService::SECTION_NAVIGATION_ITEMS => [
                'labelKey' => 'ui.admin_nav_items_label',
                'resource' => NavigationItemResource::class,
                'export' => AdminPermission::NavigationView,
                'import' => AdminPermission::NavigationUpdate,
            ],
        ];
    }
}
