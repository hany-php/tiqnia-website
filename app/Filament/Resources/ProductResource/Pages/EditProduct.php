<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Services\SiteShellData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

// Target path in repo: app/Filament/Resources/ProductResource/Pages/EditProduct.php

class EditProduct extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make(),
        ];
    }

    public function updatedActiveLocale(): void
    {
        $preservedMedia = array_intersect_key($this->data ?? [], array_flip(['cover', 'images']));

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
