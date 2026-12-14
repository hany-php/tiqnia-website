<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\YoutubePlaylistResource\Pages\CreateYoutubePlaylist;
use App\Filament\Resources\YoutubePlaylistResource\Pages\EditYoutubePlaylist;
use App\Filament\Resources\YoutubePlaylistResource\Pages\ListYoutubePlaylists;
use App\Filament\Support\SortableColumns;
use App\Models\User;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class YoutubePlaylistResource extends Resource
{
    use Translatable;

    protected static ?string $model = YoutubePlaylist::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 13;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Videos;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_video_playlists_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_video_playlist_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_video_playlists_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('media')->withCount('videos');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('YoutubePlaylistTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_video_playlist_details_tab'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(__('ui.admin_title'))
                                            ->required()
                                            ->maxLength(180)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (?string $state, Set $set, Get $get): void {
                                                $currentSlug = trim((string) $get('slug'));
                                                if ($currentSlug === '' && is_string($state) && trim($state) !== '') {
                                                    $candidate = Str::slug($state);
                                                    if ($candidate !== '') {
                                                        $set('slug', $candidate);
                                                    }
                                                }
                                            }),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_slug'))
                                            ->required()
                                            ->maxLength(160)
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->helperText(__('ui.admin_video_playlist_slug_help')),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_description'))
                                            ->rows(4)
                                            ->maxLength(2000)
                                            ->columnSpanFull(),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_published'))
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label(__('ui.admin_featured'))
                                            ->default(false),
                                        TextInput::make('sort_order')
                                            ->label(__('ui.admin_sort_order'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_video_playlist_videos_tab'))
                            ->schema([
                                Section::make(__('ui.admin_video_playlist_videos_section'))
                                    ->description(__('ui.admin_video_playlist_videos_help'))
                                    ->schema([
                                        Repeater::make('playlist_items')
                                            ->label(__('ui.admin_video_playlist_videos_tab'))
                                            ->schema([
                                                Select::make('video_id')
                                                    ->label(__('ui.admin_video_singular'))
                                                    ->options(static fn (): array => YoutubeVideo::query()
                                                        ->with('channel')
                                                        ->ordered()
                                                        ->get()
                                                        ->mapWithKeys(static function (YoutubeVideo $video): array {
                                                            $locale = app()->getLocale();
                                                            $title = $video->localizedTitle($locale);
                                                            $channel = $video->channel?->localizedTitle($locale);

                                                            return [
                                                                $video->id => $channel !== null ? $title.' — '.$channel : $title,
                                                            ];
                                                        })
                                                        ->all())
                                                    ->searchable()
                                                    ->live()
                                                    ->distinct()
                                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                                    ->required(),
                                            ])
                                            ->reorderable()
                                            ->reorderableWithButtons()
                                            ->reorderableWithDragAndDrop()
                                            ->itemNumbers()
                                            ->itemLabel(static function (array $state): ?string {
                                                $videoId = is_numeric($state['video_id'] ?? null) ? (int) $state['video_id'] : null;
                                                if ($videoId === null) {
                                                    return null;
                                                }

                                                $video = YoutubeVideo::query()->find($videoId);

                                                return $video?->localizedTitle(app()->getLocale());
                                            })
                                            ->collapsible()
                                            ->addActionLabel(__('ui.admin_video_playlist_add_video'))
                                            ->defaultItems(0)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_media'))
                            ->schema([
                                Section::make()
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('cover')
                                            ->label(__('ui.admin_video_playlist_cover'))
                                            ->helperText(__('ui.admin_video_playlist_cover_help'))
                                            ->collection('cover')
                                            ->image()
                                            ->maxSize(5120)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_seo'))
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('seo_title')
                                            ->label(__('ui.admin_seo_title'))
                                            ->maxLength(160),
                                        Textarea::make('seo_description')
                                            ->label(__('ui.admin_seo_description'))
                                            ->rows(3)
                                            ->maxLength(320),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label(__('ui.admin_video_playlist_cover'))
                    ->collection('cover')
                    ->conversion('thumb')
                    ->size(48),
                TextColumn::make('title')
                    ->label(__('ui.admin_title'))
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('slug')
                    ->label(__('ui.admin_slug'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('videos_count')
                    ->label(__('ui.admin_video_playlist_videos_count'))
                    ->badge()
                    ->color('info')
                    ->sortable(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_featured')),
                SortableColumns::tableColumn(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order', static function (): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission(AdminPermission::VideoPlaylistsReorder);
            })
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription(__('ui.admin_video_playlist_delete_confirm')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(__('ui.admin_video_playlist_delete_confirm')),
                ]),
            ]);
    }

    /**
     * Synchronizes the ordered video IDs on the playlist pivot without ever deleting underlying videos.
     *
     * @param  array<mixed>  $items
     */
    public static function syncPlaylistVideos(YoutubePlaylist $playlist, array $items): void
    {
        $syncPayload = [];
        $order = 1;

        foreach ($items as $item) {
            $rawId = is_array($item) ? ($item['video_id'] ?? null) : null;
            if (! is_numeric($rawId)) {
                continue;
            }

            $videoId = (int) $rawId;
            if ($videoId <= 0 || isset($syncPayload[$videoId])) {
                continue;
            }

            $syncPayload[$videoId] = ['sort_order' => $order];
            $order++;
        }

        $playlist->videos()->sync($syncPayload);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYoutubePlaylists::route('/'),
            'create' => CreateYoutubePlaylist::route('/create'),
            'edit' => EditYoutubePlaylist::route('/{record}/edit'),
        ];
    }
}
