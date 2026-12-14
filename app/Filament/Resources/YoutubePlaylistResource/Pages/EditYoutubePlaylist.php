<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubePlaylistResource\Pages;

use App\Filament\Resources\YoutubePlaylistResource;
use App\Models\YoutubePlaylist;
use App\Services\SiteShellData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditYoutubePlaylist extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = YoutubePlaylistResource::class;

    /** @var array<mixed> */
    protected array $pendingPlaylistItems = [];

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make()
                ->modalDescription(__('ui.admin_video_playlist_delete_confirm')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->record;
        if ($record instanceof YoutubePlaylist) {
            $data['playlist_items'] = $record->videos()
                ->pluck('youtube_videos.id')
                ->map(static fn (int $videoId): array => ['video_id' => $videoId])
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $items = $data['playlist_items'] ?? [];
        $this->pendingPlaylistItems = is_array($items) ? $items : [];
        unset($data['playlist_items']);

        return $data;
    }

    public function updatedActiveLocale(): void
    {
        $preserved = array_intersect_key($this->data ?? [], array_flip(['cover', 'playlist_items']));

        $this->handleTranslatableLocaleChange();

        foreach ($preserved as $key => $value) {
            if (is_array($value)) {
                $this->data[$key] = $value;
            }
        }
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        if ($record instanceof YoutubePlaylist) {
            YoutubePlaylistResource::syncPlaylistVideos($record, $this->pendingPlaylistItems);
            SiteShellData::flushCache();
        }
    }
}
