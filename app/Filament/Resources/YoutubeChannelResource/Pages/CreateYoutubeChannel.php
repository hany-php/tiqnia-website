<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeChannelResource\Pages;

use App\Filament\Resources\YoutubeChannelResource;
use App\Models\YoutubeChannel;
use App\Services\Youtube\YoutubeVideoImporter;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateYoutubeChannel extends CreateRecord
{
    use Translatable;

    protected static string $resource = YoutubeChannelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        if (! $record instanceof YoutubeChannel) {
            return;
        }

        $importer = app(YoutubeVideoImporter::class);

        $avatarUrl = $this->data['fetched_avatar_url'] ?? null;
        if (is_string($avatarUrl) && $avatarUrl !== '' && $record->getFirstMedia('avatar') === null) {
            $importer->downloadImage($record, $avatarUrl, 'avatar', $record->youtube_channel_id.'-avatar');
        }

        $bannerUrl = $this->data['fetched_banner_url'] ?? null;
        if (is_string($bannerUrl) && $bannerUrl !== '' && $record->getFirstMedia('banner') === null) {
            $importer->downloadImage($record, $bannerUrl, 'banner', $record->youtube_channel_id.'-banner');
        }
    }
}
