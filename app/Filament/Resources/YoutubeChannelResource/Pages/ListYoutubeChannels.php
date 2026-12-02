<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeChannelResource\Pages;

use App\Enums\AdminPermission;
use App\Filament\Pages\ImportYoutubeVideos;
use App\Filament\Resources\YoutubeChannelResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListYoutubeChannels extends ListRecords
{
    use Translatable;

    protected static string $resource = YoutubeChannelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('importChannelVideos')
                ->label(__('ui.admin_video_import_nav'))
                ->icon(Heroicon::OutlinedCloudArrowDown)
                ->color('info')
                ->visible(static function (): bool {
                    $user = auth()->user();

                    return $user instanceof User && $user->hasPermission(AdminPermission::VideosImport);
                })
                ->url(ImportYoutubeVideos::getUrl()),
            CreateAction::make(),
        ];
    }
}
