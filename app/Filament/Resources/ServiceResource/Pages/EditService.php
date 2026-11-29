<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use App\Services\SiteShellData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditService extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make(),
        ];
    }

    public function updatedActiveLocale(): void
    {
        $preservedMedia = array_intersect_key($this->data ?? [], array_flip(['cover', 'gallery']));

        $this->handleTranslatableLocaleChange();

        foreach ($preservedMedia as $key => $value) {
            if (is_array($value) && $value !== []) {
                $this->data[$key] = $value;
            }
        }
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
