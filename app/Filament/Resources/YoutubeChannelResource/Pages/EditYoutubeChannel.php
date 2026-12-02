<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeChannelResource\Pages;

use App\Filament\Resources\YoutubeChannelResource;
use App\Models\YoutubeChannel;
use App\Services\SiteShellData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditYoutubeChannel extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = YoutubeChannelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make()
                ->modalDescription(fn (): string => __('ui.admin_channel_delete_confirm', [
                    'count' => $this->record instanceof YoutubeChannel ? $this->record->videos()->count() : 0,
                ])),
        ];
    }

    public function updatedActiveLocale(): void
    {
        $preservedMedia = array_intersect_key($this->data ?? [], array_flip(['avatar', 'banner']));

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
