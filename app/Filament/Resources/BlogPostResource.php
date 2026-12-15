<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\BlogPostResource\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Filament\Resources\BlogPostResource\Pages\ListBlogPosts;
use App\Filament\Support\SortableColumns;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\YoutubePlaylist;
use App\Models\YoutubeVideo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

class BlogPostResource extends Resource
{
    use Translatable;

    protected static ?string $model = BlogPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Blog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_blog_posts_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_blog_post_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_blog_posts_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['media', 'category']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('BlogPostTabs')
                    ->tabs([
                        Tab::make(__('ui.admin_blog_post_content_tab'))
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')
                                            ->label(__('ui.admin_title'))
                                            ->required()
                                            ->maxLength(200)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(static function (?string $state, Set $set, Get $get): void {
                                                if (trim((string) $get('slug')) === '' && is_string($state) && trim($state) !== '') {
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
                                            ->unique(ignoreRecord: true),
                                        Select::make('blog_category_id')
                                            ->label(__('ui.admin_blog_category_singular'))
                                            ->options(static fn (): array => BlogCategory::query()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (BlogCategory $cat): array => [
                                                    $cat->id => $cat->localizedName(app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->required(),
                                        DateTimePicker::make('published_at')
                                            ->label(__('ui.admin_blog_published_at'))
                                            ->helperText(__('ui.admin_blog_published_at_help'))
                                            ->seconds(false),
                                        Textarea::make('excerpt')
                                            ->label(__('ui.admin_blog_excerpt'))
                                            ->rows(2)
                                            ->maxLength(500)
                                            ->columnSpanFull(),
                                        RichEditor::make('body')
                                            ->label(__('ui.admin_blog_body'))
                                            ->helperText(__('ui.admin_blog_body_help'))
                                            ->toolbarButtons([
                                                ['bold', 'italic', 'underline', 'link'],
                                                ['h2', 'h3', 'blockquote', 'codeBlock'],
                                                ['bulletList', 'orderedList'],
                                                ['undo', 'redo'],
                                            ])
                                            ->required()
                                            ->columnSpanFull(),
                                        TagsInput::make('tags')
                                            ->label(__('ui.admin_blog_tags'))
                                            ->placeholder(__('ui.admin_blog_tags_placeholder'))
                                            ->columnSpanFull(),
                                        Toggle::make('is_published')
                                            ->label(__('ui.admin_published'))
                                            ->default(false),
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
                        Tab::make(__('ui.admin_blog_relations_tab'))
                            ->schema([
                                Section::make(__('ui.admin_blog_relations_section'))
                                    ->description(__('ui.admin_blog_relations_help'))
                                    ->columns(2)
                                    ->schema([
                                        Select::make('products')
                                            ->label(__('ui.admin_blog_related_products'))
                                            ->relationship('products', 'slug')
                                            ->getOptionLabelFromRecordUsing(static fn (Product $product): string => (string) $product->getTranslation('name', app()->getLocale(), true))
                                            ->multiple()
                                            ->searchable()
                                            ->preload()
                                            ->columnSpanFull(),
                                        Select::make('services')
                                            ->label(__('ui.admin_blog_related_services'))
                                            ->relationship('services', 'slug')
                                            ->getOptionLabelFromRecordUsing(static fn (Service $service): string => (string) $service->getTranslation('title', app()->getLocale(), true))
                                            ->multiple()
                                            ->searchable()
                                            ->preload()
                                            ->columnSpanFull(),
                                        Select::make('featured_video_id')
                                            ->label(__('ui.admin_blog_featured_video'))
                                            ->options(static fn (): array => YoutubeVideo::query()
                                                ->published()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (YoutubeVideo $video): array => [
                                                    $video->id => $video->localizedTitle(app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->nullable(),
                                        Select::make('featured_playlist_id')
                                            ->label(__('ui.admin_blog_featured_playlist'))
                                            ->options(static fn (): array => YoutubePlaylist::query()
                                                ->published()
                                                ->ordered()
                                                ->get()
                                                ->mapWithKeys(static fn (YoutubePlaylist $playlist): array => [
                                                    $playlist->id => $playlist->localizedTitle(app()->getLocale()),
                                                ])
                                                ->all())
                                            ->searchable()
                                            ->nullable(),
                                    ]),
                            ]),
                        Tab::make(__('ui.admin_tab_media'))
                            ->schema([
                                Section::make()
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('cover')
                                            ->label(__('ui.admin_blog_cover'))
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
                    ->label(__('ui.admin_blog_cover'))
                    ->collection('cover')
                    ->conversion('thumb')
                    ->size(48),
                TextColumn::make('title')
                    ->label(__('ui.admin_title'))
                    ->searchable()
                    ->weight('semibold')
                    ->limit(60),
                TextColumn::make('category.name')
                    ->label(__('ui.admin_blog_category_singular'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('published_at')
                    ->label(__('ui.admin_blog_published_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                ToggleColumn::make('is_published')
                    ->label(__('ui.admin_published')),
                ToggleColumn::make('is_featured')
                    ->label(__('ui.admin_featured')),
                SortableColumns::tableColumn(),
            ])
            ->filters([
                SelectFilter::make('blog_category_id')
                    ->label(__('ui.admin_blog_category_singular'))
                    ->options(static fn (): array => BlogCategory::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(static fn (BlogCategory $cat): array => [
                            $cat->id => $cat->localizedName(app()->getLocale()),
                        ])
                        ->all()),
                TernaryFilter::make('is_published')
                    ->label(__('ui.admin_published')),
            ])
            ->defaultSort('published_at', 'desc')
            ->reorderable('sort_order', static function (): bool {
                $user = auth()->user();

                return $user instanceof User && $user->hasPermission(AdminPermission::BlogPostsReorder);
            })
            ->recordActions([
                Action::make('preview')
                    ->label(__('ui.admin_preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(static fn (BlogPost $record): string => $record->publicUrl('ar').'?preview=1')
                    ->extraAttributes(['target' => '_blank', 'rel' => 'opener']),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogPosts::route('/'),
            'create' => CreateBlogPost::route('/create'),
            'edit' => EditBlogPost::route('/{record}/edit'),
        ];
    }
}
