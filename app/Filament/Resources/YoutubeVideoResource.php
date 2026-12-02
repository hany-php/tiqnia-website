<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\YoutubeVideoResource\Pages\CreateYoutubeVideo;
use App\Filament\Resources\YoutubeVideoResource\Pages\EditYoutubeVideo;
use App\Filament\Resources\YoutubeVideoResource\Pages\ListYoutubeVideos;
use App\Filament\Support\SortableColumns;
use App\Models\User;
use App\Models\YoutubeChannel;
use App\Models\YoutubeVideo;
use App\Rules\UniqueYoutubeVideo;
use App\Services\Youtube\YoutubeApiClient;
use App\Services\Youtube\YoutubeApiException;
use App\Services\Youtube\YoutubeUrlParser;
use App\Services\Youtube\YoutubeVideoImporter;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class YoutubeVideoResource extends Resource
{
    use Translatable;

    protected static ?string $model = YoutubeVideo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Videos;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_videos_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_video_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_videos_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'channel']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('YoutubeVideoTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_tab_project_details'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('youtube_url')
                                            ->label(__('ui.admin_video_youtube_url'))
                                            ->helperText(__('ui.admin_video_youtube_url_help'))
                                            ->placeholder('https://www.youtube.com/watch?v=...')
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (?string $state, Set $set, ?YoutubeVideo $record): void {
                                                $importer = app(YoutubeVideoImporter::class);
                                                $parser = app(YoutubeUrlParser::class);
                                                $existing = $importer->findDuplicateVideo($state, $record?->id);

                                                if ($existing !== null) {
                                                    Notification::make()
                                                        ->title($importer->duplicateVideoMessage($existing))
                                                        ->danger()
                                                        ->send();

                                                    return;
                                                }

                                                $videoId = $parser->extractVideoId($state);
                                                if ($videoId !== null) {
                                                    $set('youtube_video_id', $videoId);
                                                }
                                            })
                                            ->rule(static function (): Closure {
                                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                                    if (! is_string($value) || app(YoutubeUrlParser::class)->extractVideoId($value) === null) {
                                                        $fail(__('ui.youtube_error_invalid_url'));
                                                    }
                                                };
                                            })
                                            ->rule(static fn (?YoutubeVideo $record): UniqueYoutubeVideo => new UniqueYoutubeVideo($record?->id))
                                            ->suffixAction(
                                                Action::make('fetchVideoInfo')
                                                    ->label(__('ui.admin_video_fetch_btn'))
                                                    ->icon(Heroicon::OutlinedCloudArrowDown)
                                                    ->action(static function (?string $state, Set $set, Get $get, ?YoutubeVideo $record): void {
                                                        $importer = app(YoutubeVideoImporter::class);
                                                        $parser = app(YoutubeUrlParser::class);
                                                        $raw = trim((string) $state);
                                                        $videoId = $parser->extractVideoId($raw);

                                                        if ($videoId === null) {
                                                            Notification::make()
                                                                ->title(__('ui.youtube_error_invalid_url'))
                                                                ->warning()
                                                                ->send();

                                                            return;
                                                        }

                                                        $existing = $importer->findDuplicateVideo($videoId, $record?->id);
                                                        if ($existing !== null) {
                                                            Notification::make()
                                                                ->title($importer->duplicateVideoMessage($existing))
                                                                ->danger()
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
                                                            $dto = app(YoutubeApiClient::class)->fetchSingleVideo($videoId);
                                                        } catch (YoutubeApiException $exception) {
                                                            Notification::make()
                                                                ->title($exception->getMessage())
                                                                ->danger()
                                                                ->send();

                                                            return;
                                                        }

                                                        $set('youtube_video_id', $dto->videoId);
                                                        $set('youtube_url', $parser->canonicalVideoUrl($dto->videoId));
                                                        $set('duration_seconds', $dto->durationSeconds);
                                                        $set('is_short', $dto->isShort);
                                                        $set('fetched_thumbnail_url', $dto->thumbnailUrl);

                                                        if ($dto->publishedAt !== null) {
                                                            $set('published_at', $dto->publishedAt->format('Y-m-d H:i:s'));
                                                        }

                                                        if ($dto->channelId !== null && $get('channel_id') === null) {
                                                            $matchedChannel = YoutubeChannel::query()
                                                                ->where('youtube_channel_id', $dto->channelId)
                                                                ->first();
                                                            if ($matchedChannel !== null) {
                                                                $set('channel_id', $matchedChannel->id);
                                                            }
                                                        }

                                                        if (trim((string) $get('title')) === '') {
                                                            $set('title', $dto->title);
                                                        }
                                                        if (trim((string) $get('description')) === '' && $dto->description !== '') {
                                                            $set('description', $dto->description);
                                                        }
                                                        if (trim((string) $get('slug')) === '') {
                                                            $set('slug', $importer->uniqueVideoSlug($dto->title, $dto->videoId, $record?->id));
                                                        }

                                                        Notification::make()
                                                            ->title(__('ui.admin_video_fetched_ok'))
                                                            ->success()
                                                            ->send();
                                                    }),
                                            )
                                            ->columnSpanFull(),
                                        TextEntry::make('duplicate_warning_banner')
                                            ->hiddenLabel()
                                            ->visible(static fn (Get $get, ?YoutubeVideo $record): bool => app(YoutubeVideoImporter::class)
                                                ->findDuplicateVideo(is_string($get('youtube_url')) ? $get('youtube_url') : null, $record?->id) !== null)
                                            ->state(static function (Get $get, ?YoutubeVideo $record): HtmlString {
                                                $importer = app(YoutubeVideoImporter::class);
                                                $existing = $importer->findDuplicateVideo(
                                                    is_string($get('youtube_url')) ? $get('youtube_url') : null,
                                                    $record?->id,
                                                );

                                                if ($existing === null) {
                                                    return new HtmlString('');
                                                }

                                                $editUrl = self::getUrl('edit', ['record' => $existing->id]);

                                                return new HtmlString(
                                                    '<div class="rounded-lg border border-danger-300 bg-danger-50 p-3 text-sm text-danger-800 dark:border-danger-500/40 dark:bg-danger-500/10 dark:text-danger-200">'
                                                    .'<p class="font-semibold">'.e($importer->duplicateVideoMessage($existing)).'</p>'
                                                    .'<a href="'.e($editUrl).'" class="mt-1 inline-block font-bold underline hover:no-underline">'
                                                    .e(__('ui.admin_video_duplicate_edit_link'))
                                                    .'</a></div>',
                                                );
                                            })
                                            ->columnSpanFull(),
                                        TextInput::make('youtube_video_id')
                                            ->label(__('ui.admin_video_youtube_id'))
                                            ->required()
                                            ->regex('/^[A-Za-z0-9_-]{11}$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(11),
                                        Select::make('channel_id')
                                            ->label(__('ui.admin_video_channel'))
                                            ->placeholder(__('ui.admin_video_standalone_channel'))
                                            ->options(static fn (): array => YoutubeChannel::query()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                                                    $channel->id => $channel->localizedTitle(app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->nullable(),
                                        TextInput::make('title')
                                            ->label(__('ui.admin_item_title'))
                                            ->required()
                                            ->maxLength(200),
                                        TextInput::make('slug')
                                            ->label(__('ui.admin_page_slug'))
                                            ->required()
                                            ->regex('/^[a-z0-9-]+$/')
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(140),
                                        Textarea::make('description')
                                            ->label(__('ui.admin_video_description'))
                                            ->rows(4)
                                            ->columnSpanFull(),
                                        DateTimePicker::make('published_at')
                                            ->label(__('ui.admin_video_published_at'))
                                            ->native(false),
                                        TextInput::make('duration_seconds')
                                            ->label(__('ui.admin_video_duration_seconds'))
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->nullable(),
                                        Toggle::make('is_short')
                                            ->label(__('ui.admin_video_is_short'))
                                            ->default(false),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_is_published'))
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label(__('ui.admin_is_featured'))
                                            ->default(false),
                                        SortableColumns::formInput(),
                                        Hidden::make('fetched_thumbnail_url')->dehydrated(false),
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
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('thumbnail')
                                            ->label(__('ui.admin_video_thumbnail'))
                                            ->collection('thumbnail')
                                            ->conversion('thumb')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->imagePreviewHeight('200')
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
                SpatieMediaLibraryImageColumn::make('thumbnail')
                    ->label(__('ui.admin_video_thumbnail'))
                    ->collection('thumbnail')
                    ->conversion('thumb')
                    ->defaultImageUrl(static fn (YoutubeVideo $record): string => 'https://i.ytimg.com/vi/'.$record->youtube_video_id.'/hqdefault.jpg'),
                TextColumn::make('title')
                    ->label(__('ui.admin_item_title'))
                    ->searchable()
                    ->limit(50),
                TextColumn::make('channel.title')
                    ->label(__('ui.admin_video_channel'))
                    ->placeholder(__('ui.admin_video_standalone_channel'))
                    ->badge(),
                TextColumn::make('published_at')
                    ->label(__('ui.admin_video_published_at'))
                    ->date('Y-m-d')
                    ->placeholder('—'),
                IconColumn::make('is_short')
                    ->label(__('ui.admin_video_is_short'))
                    ->boolean(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_is_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_is_featured')),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                SelectFilter::make('channel_id')
                    ->label(__('ui.admin_video_channel'))
                    ->options(static fn (): array => YoutubeChannel::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static fn (YoutubeChannel $channel): array => [
                            $channel->id => $channel->localizedTitle(app()->getLocale()),
                        ])
                        ->all()),
                TernaryFilter::make('is_published')
                    ->label(__('ui.admin_is_published')),
                TernaryFilter::make('is_short')
                    ->label(__('ui.admin_video_is_short')),
                TernaryFilter::make('is_featured')
                    ->label(__('ui.admin_is_featured')),
            ])
            ->recordActions([
                Action::make('resync')
                    ->label(__('ui.admin_video_resync_btn'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('info')
                    ->visible(static function (): bool {
                        $user = auth()->user();

                        return $user instanceof User && $user->hasPermission(AdminPermission::VideosUpdate);
                    })
                    ->schema([
                        Toggle::make('overwrite_text')
                            ->label(__('ui.admin_video_resync_overwrite'))
                            ->helperText(__('ui.admin_video_resync_overwrite_help'))
                            ->default(false),
                    ])
                    ->action(static function (YoutubeVideo $record, array $data): void {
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
                            app(YoutubeVideoImporter::class)->resyncVideo(
                                $record,
                                (bool) ($data['overwrite_text'] ?? false),
                            );

                            Notification::make()
                                ->title(__('ui.admin_video_resync_done'))
                                ->success()
                                ->send();
                        } catch (YoutubeApiException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('viewPublic')
                    ->label(__('ui.admin_preview_item'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(static fn (YoutubeVideo $record): string => $record->publicUrl(app()->getLocale()))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkPublish')
                        ->label(__('ui.admin_video_bulk_publish'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible(static function (): bool {
                            $user = auth()->user();

                            return $user instanceof User && $user->hasPermission(AdminPermission::VideosUpdate);
                        })
                        ->action(static fn (Collection $records) => $records->each(
                            static function (Model $video): void {
                                if ($video instanceof YoutubeVideo) {
                                    $video->forceFill(['is_published' => true])->save();
                                }
                            },
                        )),
                    BulkAction::make('bulkUnpublish')
                        ->label(__('ui.admin_video_bulk_unpublish'))
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->visible(static function (): bool {
                            $user = auth()->user();

                            return $user instanceof User && $user->hasPermission(AdminPermission::VideosUpdate);
                        })
                        ->action(static fn (Collection $records) => $records->each(
                            static function (Model $video): void {
                                if ($video instanceof YoutubeVideo) {
                                    $video->forceFill(['is_published' => false])->save();
                                }
                            },
                        )),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYoutubeVideos::route('/'),
            'create' => CreateYoutubeVideo::route('/create'),
            'edit' => EditYoutubeVideo::route('/{record}/edit'),
        ];
    }
}
