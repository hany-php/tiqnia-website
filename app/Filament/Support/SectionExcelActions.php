<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\AdminPermission;
use App\Filament\Pages\SectionExcelWorkspace;
use App\Models\User;
use App\Services\SectionExcelService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class SectionExcelActions
{
    /**
     * Returns header Export (with column picker popup) and Import (direct file upload popup
     * that opens the full-page tiqnia-diff-shell review workspace immediately).
     *
     * @return list<Action>
     */
    public static function make(
        string $section,
        AdminPermission $exportPermission,
        AdminPermission $importPermission,
    ): array {
        return [
            self::exportAction($section, $exportPermission),
            self::importAction($section, $importPermission),
        ];
    }

    /**
     * Header Export action: opens a fast column-picker modal and downloads immediately.
     */
    public static function exportAction(
        string $section,
        AdminPermission $exportPermission,
        string $actionName = 'exportSectionExcel',
    ): Action {
        return Action::make($actionName)
            ->label(__('ui.admin_section_export_excel'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(static function () use ($exportPermission): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission($exportPermission);
            })
            ->modalHeading(__('ui.admin_section_export_columns_title'))
            ->modalDescription(__('ui.admin_section_export_columns_help'))
            ->modalSubmitActionLabel(__('ui.admin_section_export_now'))
            ->modalWidth('lg')
            ->fillForm(static fn (): array => [
                'columns' => array_keys(app(SectionExcelService::class)->columnOptions($section)),
            ])
            ->schema([
                CheckboxList::make('columns')
                    ->label(__('ui.admin_section_export_columns_label'))
                    ->options(static fn (): array => app(SectionExcelService::class)->columnOptions($section))
                    ->bulkToggleable()
                    ->columns(2)
                    ->required(),
            ])
            ->action(static function (array $data) use ($section): StreamedResponse {
                $rawCols = is_array($data['columns'] ?? null) ? $data['columns'] : [];
                $cols = array_values(array_map('intval', array_filter($rawCols, static fn (mixed $v): bool => is_numeric($v))));

                return app(SectionExcelService::class)->export($section, null, $cols !== [] ? $cols : null);
            });
    }

    /**
     * Table BulkAction: export ONLY the rows checked directly in the resource table,
     * with a column-picker popup.
     */
    public static function bulkExportAction(
        string $section,
        AdminPermission $exportPermission,
    ): BulkAction {
        return BulkAction::make('exportSelectedExcel')
            ->label(__('ui.admin_section_export_selected_rows'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(static function () use ($exportPermission): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission($exportPermission);
            })
            ->modalHeading(__('ui.admin_section_export_columns_title'))
            ->modalDescription(__('ui.admin_section_export_columns_help'))
            ->modalSubmitActionLabel(__('ui.admin_section_export_now'))
            ->modalWidth('lg')
            ->fillForm(static fn (): array => [
                'columns' => array_keys(app(SectionExcelService::class)->columnOptions($section)),
            ])
            ->schema([
                CheckboxList::make('columns')
                    ->label(__('ui.admin_section_export_columns_label'))
                    ->options(static fn (): array => app(SectionExcelService::class)->columnOptions($section))
                    ->bulkToggleable()
                    ->columns(2)
                    ->required(),
            ])
            ->action(static function (Collection $records, array $data) use ($section): StreamedResponse {
                $ids = [];
                foreach ($records as $record) {
                    $key = $record->getKey();
                    if (is_numeric($key)) {
                        $ids[] = (int) $key;
                    }
                }

                $rawCols = is_array($data['columns'] ?? null) ? $data['columns'] : [];
                $cols = array_values(array_map('intval', array_filter($rawCols, static fn (mixed $v): bool => is_numeric($v))));

                return app(SectionExcelService::class)->export($section, $ids !== [] ? $ids : null, $cols !== [] ? $cols : null);
            });
    }

    /**
     * Header Import action: opens file-picker popup directly on the section page,
     * analyzes the file, and immediately opens the full-page tiqnia-diff-shell review table.
     */
    private static function importAction(string $section, AdminPermission $importPermission): Action
    {
        return Action::make('importSectionExcel')
            ->label(__('ui.admin_section_import_excel'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('primary')
            ->visible(static function () use ($importPermission): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission($importPermission);
            })
            ->modalHeading(__('ui.admin_section_import_excel'))
            ->modalDescription(__('ui.admin_section_import_modal_help'))
            ->modalSubmitActionLabel(__('ui.admin_section_import_analyze'))
            ->modalWidth('lg')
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
            ->action(static function (array $data) use ($section): ?RedirectResponse {
                $relativePath = is_string($data['file'] ?? null) ? $data['file'] : '';

                if ($relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
                    Notification::make()
                        ->title(__('ui.admin_section_import_failed', ['error' => 'Uploaded file not found.']))
                        ->danger()
                        ->send();

                    return null;
                }

                $fullPath = Storage::disk('local')->path($relativePath);

                try {
                    $uploaded = new UploadedFile($fullPath, basename($fullPath), null, null, true);
                    $review = app(SectionExcelService::class)->review($section, $uploaded);

                    return redirect()->to(SectionExcelWorkspace::getUrl([
                        'section' => $section,
                        'mode' => 'import',
                        'token' => $review['token'],
                    ]));
                } catch (Throwable $exception) {
                    Notification::make()
                        ->title(__('ui.admin_section_import_failed', ['error' => $exception->getMessage()]))
                        ->danger()
                        ->send();

                    return null;
                } finally {
                    Storage::disk('local')->delete($relativePath);
                }
            });
    }
}
