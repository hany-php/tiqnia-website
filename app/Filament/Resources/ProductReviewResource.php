<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\ProductReviewResource\Pages\EditProductReview;
use App\Filament\Resources\ProductReviewResource\Pages\ListProductReviews;
use App\Models\ProductReview;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class ProductReviewResource extends Resource
{
    protected static ?string $model = ProductReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 26;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Catalog;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_reviews_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_review_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_reviews_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['product']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ui.admin_review_details_section'))
                    ->columns(2)
                    ->schema([
                        Placeholder::make('product_name')
                            ->label(__('ui.admin_order_item_product'))
                            ->content(static fn (?ProductReview $record): string => (string) ($record?->product?->getTranslation('name', app()->getLocale(), true) ?? '—')),
                        Placeholder::make('author_name_display')
                            ->label(__('ui.admin_review_author'))
                            ->content(static fn (?ProductReview $record): string => $record !== null ? $record->author_name : '—'),
                        Placeholder::make('rating_display')
                            ->label(__('ui.admin_review_rating'))
                            ->content(static fn (?ProductReview $record): string => $record !== null ? $record->rating.' / 5' : '—'),
                        Placeholder::make('verified_display')
                            ->label(__('ui.admin_review_verified'))
                            ->content(static fn (?ProductReview $record): string => $record?->is_verified_buyer ? __('ui.review_verified_buyer') : '—'),
                        Placeholder::make('title_display')
                            ->label(__('ui.review_field_title'))
                            ->content(static fn (?ProductReview $record): string => $record !== null && $record->title !== null ? $record->title : '—')
                            ->columnSpanFull(),
                        Placeholder::make('body_display')
                            ->label(__('ui.review_field_body'))
                            ->content(static fn (?ProductReview $record): string => $record !== null ? $record->body : '—')
                            ->columnSpanFull(),
                        Toggle::make('is_approved')
                            ->label(__('ui.admin_review_approved'))
                            ->helperText(__('ui.admin_review_approved_helper')),
                        Textarea::make('admin_reply')
                            ->label(__('ui.admin_review_reply'))
                            ->helperText(__('ui.admin_review_reply_helper'))
                            ->rows(3)
                            ->maxLength(1500)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label(__('ui.admin_order_item_product'))
                    ->formatStateUsing(static fn (mixed $state, ProductReview $record): string => (string) ($record->product?->getTranslation('name', app()->getLocale(), true) ?? '—'))
                    ->searchable()
                    ->limit(35),
                TextColumn::make('author_name')
                    ->label(__('ui.admin_review_author'))
                    ->searchable(),
                TextColumn::make('rating')
                    ->label(__('ui.admin_review_rating'))
                    ->formatStateUsing(static fn (int $state): string => $state.' ★')
                    ->badge()
                    ->color(static fn (int $state): string => $state >= 4 ? 'success' : ($state === 3 ? 'warning' : 'danger'))
                    ->sortable(),
                IconColumn::make('is_verified_buyer')
                    ->label(__('ui.admin_review_verified'))
                    ->boolean()
                    ->sortable(),
                ToggleColumn::make('is_approved')
                    ->label(__('ui.admin_review_approved'))
                    ->disabled(static fn (ProductReview $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                    ->sortable(),
                TextColumn::make('body')
                    ->label(__('ui.review_field_body'))
                    ->limit(45)
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('ui.admin_created_at'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label(__('ui.admin_review_approved')),
                TernaryFilter::make('is_verified_buyer')
                    ->label(__('ui.admin_review_verified')),
                SelectFilter::make('rating')
                    ->label(__('ui.admin_review_rating'))
                    ->options([
                        '5' => '5 ★',
                        '4' => '4 ★',
                        '3' => '3 ★',
                        '2' => '2 ★',
                        '1' => '1 ★',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('ui.admin_review_approve_btn'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(static fn (ProductReview $record): bool => ! $record->is_approved && (auth()->user()?->can('update', $record) ?? false))
                    ->action(static function (ProductReview $record): void {
                        abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                        $record->forceFill(['is_approved' => true])->save();
                        Notification::make()->title(__('ui.admin_review_approved_toast'))->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label(__('ui.admin_review_approve_selected'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductReviewsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductReviewsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof ProductReview) {
                                    $record->forceFill(['is_approved' => true])->save();
                                }
                            }

                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unapproveSelected')
                        ->label(__('ui.admin_review_unapprove_selected'))
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->color('gray')
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::ProductReviewsUpdate))
                        ->action(static function (Collection $records): void {
                            $user = auth()->user();
                            abort_unless($user instanceof User && $user->hasPermission(AdminPermission::ProductReviewsUpdate), 403);

                            foreach ($records as $record) {
                                if ($record instanceof ProductReview) {
                                    $record->forceFill(['is_approved' => false])->save();
                                }
                            }

                            Notification::make()->title(__('ui.admin_bulk_updated'))->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductReviews::route('/'),
            'edit' => EditProductReview::route('/{record}/edit'),
        ];
    }
}
