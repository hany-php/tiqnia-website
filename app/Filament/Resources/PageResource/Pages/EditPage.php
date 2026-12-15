<?php

declare(strict_types=1);

namespace App\Filament\Resources\PageResource\Pages;

use App\Filament\Resources\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditPage extends EditRecord
{
    use Translatable;

    protected static string $resource = PageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! is_array($data['sections'] ?? null)) {
            $data['sections'] = [];
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! PageResource::isSuperAdmin()) {
            unset($data['is_system']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('studio')
                ->label(__('ui.admin_page_studio_nav'))
                ->icon(Heroicon::OutlinedPaintBrush)
                ->color('primary')
                ->url(fn (): string => PageResource::getUrl('studio', ['record' => $this->getRecord()]))
                ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
            Action::make('preview')
                ->label(__('ui.admin_preview_page'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): string => $this->resolvePreviewUrl())
                ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
            DeleteAction::make()
                ->hidden(fn (): bool => $this->isProtectedPage()),
        ];
    }

    private function resolvePreviewUrl(): string
    {
        $record = $this->getRecord();
        $locale = is_string($this->activeLocale) && $this->activeLocale !== '' ? $this->activeLocale : 'ar';

        if ($record instanceof Page) {
            return $record->publicUrl($locale).'?preview=1';
        }

        return '/?preview=1';
    }

    private function isProtectedPage(): bool
    {
        $record = $this->getRecord();

        return $record instanceof Page && ($record->is_system || $record->is_homepage);
    }
}
