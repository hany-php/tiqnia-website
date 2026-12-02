<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Pages\ImportYoutubeVideos;
use App\Filament\Resources\YoutubeChannelResource\Pages\CreateYoutubeChannel;
use App\Filament\Resources\YoutubeChannelResource\Pages\EditYoutubeChannel;
use App\Filament\Resources\YoutubeChannelResource\Pages\ListYoutubeChannels;
use App\Filament\Support\SortableColumns;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Rules\UniqueYoutubeChannel;
use App\Services\Youtube\YoutubeApiClient;
use App\Services\Youtube\YoutubeApiException;
use App\Services\Youtube\YoutubeVideoImporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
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
use Illuminate\Support\Facades\RateLimiter;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class YoutubeChannelResource extends Resource
{
    use Translatable;

    protected static ?string $model = YoutubeChannel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTv;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Videos;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_channels_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_channel_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_channels_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('media')->withCount('videos');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('YoutubeChannelTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_project_details'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('url')
                                            ->label(__('ui.admin_channel_url'))
                                            ->helperText(__('ui.admin_channel_url_help'))
                                            ->placeholder('https://www.youtube.com/@TiqniaTech')
                                            ->required()
                                            ->maxLength(255)
                                            ->rule(static fn (?YoutubeChannel $record): UniqueYoutubeChannel => new UniqueYoutubeChannel($record?->id))
                                            ->suffixAction(
                                                Action::make('fetchChannelInfo')
                                                    ->label(__('ui.admin_channel_fetch_btn'))
                                                    ->icon(Heroicon::OutlinedCloudArrowDown)
                                                    ->action(static function (?string $state, Set $set, Get $get, ?YoutubeChannel $record): void {
                                                        $raw = trim((string) $state);
                                                        if ($raw === '') {
                                                            Notification::make()
                                                                ->title(__('ui.youtube_error_invalid_url'))
                                                                ->warning()
                                                                ->send();

                                                            return;
                                                        }

                                                        $rateKey = 'youtube-api:'.(string) auth()->id();
                                                        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
                                                            Notification::make()
                                                                ->title(__('ui.youtube_error_rate_limited'))
                                                                ->danger()
                                                                ->send();

                                                            return;
                                                        }
                                                        RateLimiter::hit($rateKey, 60);

                                                        try {
                                                            $dto = app(YoutubeApiClient::class)->fetchChannel($raw);
                                                        } catch (YoutubeApiException $exception) {
                                                            Notification::make()
                                                                ->title($exception->getMessage())
                                                                ->danger()
                                                                ->send();

                                                            return;
                                                        }

                                                        $existing = YoutubeChannel::query()
                                                            ->where('youtube_channel_id', $dto->channelId)
                                                            ->when($record?->id !== null, static fn (Builder $q) => $q->where('id', '!=', $record->id))
                                                            ->first();

                                                        if ($existing !== null) {
                                                            Notification::make()
                                                                ->title(__('ui.admin_channel_duplicate_error', [
                                                                    'channel' => $existing->localizedTitle(app()->getLocale()),
                                                                ]))
                                                                ->danger()
                                                                ->send();

                                                            return;
                                                        }

                                                        $importer = app(YoutubeVideoImporter::class);

                                                        $set('youtube_channel_id', $dto->channelId);
                                                        $set('handle', $dto->handle);
                                                        $set('url', $dto->url);
                                                        $set('uploads_playlist_id', $dto->uploadsPlaylistId);
                                                        $set('subscriber_count', $dto->subscriberCount);
                                                        $set('video_count', $dto->videoCount);
                                                        $set('fetched_avatar_url', $dto->avatarUrl);
                                                        $set('fetched_banner_url', $dto->bannerUrl);

                                                        if (trim((string) $get('title')) === '') {
                                                            $set('title', $dto->title);
                                                        }
                                                        if (trim((string) $get('description')) === '' && $dto->description !== '') {
                                                            $set('description', $dto->description);
                                                        }
                                                        if (trim((string) $get('slug')) === '') {
                                                            $set('slug', $importer->uniqueChannelSlug($dto->title, $dto->channelId, $record?->id));
                                                        }

                                                        Notification::make()
                                                            ->title(__('ui.admin_channel_fetched_ok'))
                                                            ->success()
                                                            ->send();
                                                    }),
                                            )
                                            ->columnSpanFull(),
                                        TextInput::make('youtube_channel_id')
                                            ->label(__('ui.admin_channel_youtube_id'))
                                            ->required()
                                            ->regex('/^UC[A-Za-z0-9_-]{22}$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(24),
                                        TextInput::make('handle')
                                            ->label(__('ui.admin_channel_handle'))
                                            ->maxLength(64),
                                        TextInput::make('title')
                                            ->label(__('ui.admin_item_title'))
                                            ->required()
                                            ->maxLength(160),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(120),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_video_description'))
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label(__('ui.admin_is_featured'))
                                            ->default(false),
                                        SortableColumns::formInput(),
                                        Hidden::make('uploads_playlist_id'),
                                        Hidden::make('subscriber_count'),
                                        Hidden::make('video_count'),
                                        Hidden::make('fetched_avatar_url')->dehydrated(false),
                                        Hidden::make('fetched_banner_url')->dehydrated(false),
                                    ]),
                                Section::make(__('ui.admin_seo_section'))
                                    ->collapsed()
                                    ->schema([
                                        TextInput::make('seo_title')
                                            ->label(__('ui.admin_seo_title'))
                                            ->maxLength(70),
                                        Textarea::make('seo_description')
                                            ->label(__('ui.admin_seo_description'))
                                            ->rows(2)
                                            ->maxLength(160),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_project_media'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('avatar')
                                            ->label(__('ui.admin_channel_avatar'))
                                            ->collection('avatar')
                                            ->conversion('thumb')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->imagePreviewHeight('160')
                                            ->openable()
                                            ->downloadable()
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(5120),
                                        SpatieMediaLibraryFileUpload::make('banner')
                                            ->label(__('ui.admin_channel_banner'))
                                            ->collection('banner')
                                            ->conversion('banner')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->imagePreviewHeight('160')
                                            ->openable()
                                            ->downloadable()
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(5120),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SortableColumns::configureTable($table)
            ->columns([
                SpatieMediaLibraryImageColumn::make('avatar')
                    ->label(__('ui.admin_channel_avatar'))
                    ->collection('avatar')
                    ->conversion('thumb')
                    ->circular()
                    ->defaultImageUrl(asset('images/brand/logo.png')),
                TextColumn::make('title')
                    ->label(__('ui.admin_item_title'))
                    ->searchable(),
                TextColumn::make('handle')
                    ->label(__('ui.admin_channel_handle'))
                    ->placeholder('—')
                    ->badge(),
                TextColumn::make('videos_count')
                    ->label(__('ui.admin_channel_videos_count'))
                    ->counts('videos')
                    ->numeric(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_is_featured')),
                TextColumn::make('last_synced_at')
                    ->label(__('ui.admin_channel_last_synced'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—'),
                SortableColumns::tableColumn(),
            ])
            ->recordActions([
                Action::make('importVideos')
                    ->label(__('ui.admin_channel_import_videos'))
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->color('info')
                    ->visible(static function (): bool {
                        $user = auth()->user();

                        return $user instanceof User && $user->hasPermission(AdminPermission::VideosImport);
                    })
                    ->url(static fn (YoutubeChannel $record): string => ImportYoutubeVideos::getUrl(['channel' => $record->id])),
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (YoutubeChannel $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription(static fn (YoutubeChannel $record): string => __('ui.admin_channel_delete_confirm', [
                        'count' => $record->videos()->count(),
                    ])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(__('ui.admin_channel_bulk_delete_confirm')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYoutubeChannels::route('/'),
            'create' => CreateYoutubeChannel::route('/create'),
            'edit' => EditYoutubeChannel::route('/{record}/edit'),
        ];
    }
}
