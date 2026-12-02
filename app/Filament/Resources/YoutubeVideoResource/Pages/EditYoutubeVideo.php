<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeVideoResource\Pages;

use App\Filament\Resources\YoutubeVideoResource;
use App\Models\YoutubeVideo;
use App\Services\SiteShellData;
use App\Services\Youtube\YoutubeUrlParser;
use App\Services\Youtube\YoutubeVideoImporter;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditYoutubeVideo extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected handleTranslatableLocaleChange;
    }

    protected static string $resource = YoutubeVideoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            DeleteAction::make(),
        ];
    }

    public function updatedActiveLocale(): void
    {
        $preservedMedia = array_intersect_key($this->data ?? [], array_flip(['thumbnail']));

        $this->handleTranslatableLocaleChange();

        foreach ($preservedMedia as $key => $value) {
            if (is_array($value) && $value !== []) {
                $this->data[$key] = $value;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $parser = app(YoutubeUrlParser::class);
        $videoId = $parser->extractVideoId(is_string($data['youtube_url'] ?? null) ? $data['youtube_url'] : null);

        if ($videoId !== null) {
            $data['youtube_video_id'] = $videoId;
            $data['youtube_url'] = $parser->canonicalVideoUrl($videoId);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        if ($record instanceof YoutubeVideo) {
            $thumbUrl = $this->data['fetched_thumbnail_url'] ?? null;
            if (is_string($thumbUrl) && $thumbUrl !== '' && $record->getFirstMedia('thumbnail') === null) {
                app(YoutubeVideoImporter::class)->downloadImage($record, $thumbUrl, 'thumbnail', $record->youtube_video_id);
            }
        }

        SiteShellData::flushCache();
    }
}
