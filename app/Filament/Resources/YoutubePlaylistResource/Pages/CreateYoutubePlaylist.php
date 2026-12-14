<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubePlaylistResource\Pages;

use App\Filament\Resources\YoutubePlaylistResource;
use App\Models\YoutubePlaylist;
use App\Services\SiteShellData;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateYoutubePlaylist extends CreateRecord
{
    use Translatable;

    protected static string $resource = YoutubePlaylistResource::class;

    /** @var array<mixed> */
    protected array $pendingPlaylistItems = [];

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $items = $data['playlist_items'] ?? [];
        $this->pendingPlaylistItems = is_array($items) ? $items : [];
        unset($data['playlist_items']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        if ($record instanceof YoutubePlaylist) {
            YoutubePlaylistResource::syncPlaylistVideos($record, $this->pendingPlaylistItems);
            SiteShellData::flushCache();
        }
    }
}
