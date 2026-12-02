<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeVideoResource\Pages;

use App\Filament\Resources\YoutubeVideoResource;
use App\Models\YoutubeVideo;
use App\Services\Youtube\YoutubeUrlParser;
use App\Services\Youtube\YoutubeVideoImporter;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateYoutubeVideo extends CreateRecord
{
    use Translatable;

    protected static string $resource = YoutubeVideoResource::class;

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
        $parser = app(YoutubeUrlParser::class);
        $videoId = $parser->extractVideoId(is_string($data['youtube_url'] ?? null) ? $data['youtube_url'] : null);

        if ($videoId !== null) {
            $data['youtube_video_id'] = $videoId;
            $data['youtube_url'] = $parser->canonicalVideoUrl($videoId);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        if (! $record instanceof YoutubeVideo) {
            return;
        }

        $thumbUrl = $this->data['fetched_thumbnail_url'] ?? null;
        if (is_string($thumbUrl) && $thumbUrl !== '' && $record->getFirstMedia('thumbnail') === null) {
            app(YoutubeVideoImporter::class)->downloadImage($record, $thumbUrl, 'thumbnail', $record->youtube_video_id);
        }
    }
}
