<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubePlaylistResource\Pages;

use App\Filament\Resources\YoutubePlaylistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListYoutubePlaylists extends ListRecords
{
    use Translatable;

    protected static string $resource = YoutubePlaylistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
