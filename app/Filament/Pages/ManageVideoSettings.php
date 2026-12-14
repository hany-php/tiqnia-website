<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\SiteShellData;
use App\Services\Youtube\YoutubeApiClient;
use App\Settings\VideoSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ManageVideoSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?int $navigationSort = 15;

    protected static string $settings = VideoSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsVideosManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_video_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_video_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        $settings = app(VideoSettings::class);
        $hasSavedKey = $settings->hasApiKey();
        $perPageOptions = [];
        foreach (VideoSettings::ALLOWED_PER_PAGE as $count) {
            $perPageOptions[$count] = (string) $count;
        }
        $syncHourOptions = [];
        foreach (VideoSettings::ALLOWED_SYNC_HOURS as $hour) {
            $syncHourOptions[$hour] = $hour;
        }
        $lastSyncLabel = $settings->last_auto_sync_at !== ''
            ? $settings->last_auto_sync_at
            : __('ui.admin_video_auto_sync_never');

        return $schema
            ->components([
                Section::make(__('ui.admin_video_api_section'))
                    ->description(__('ui.admin_video_api_section_desc'))
                    ->icon(Heroicon::OutlinedKey)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('api_mode_status')
                            ->label(__('ui.admin_video_api_mode_label'))
                            ->state($hasSavedKey
                                ? __('ui.admin_video_api_mode_connected')
                                : __('ui.admin_video_api_mode_rss'))
                            ->badge()
                            ->color($hasSavedKey ? 'success' : 'warning')
                            ->columnSpanFull(),
                        TextInput::make('youtube_api_key')
                            ->label(__('ui.admin_video_api_key'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->autocomplete('new-password')
                            ->placeholder($hasSavedKey ? '••••••••••••••••••••' : 'AIza...')
                            ->helperText($hasSavedKey
                                ? __('ui.admin_video_api_key_saved_help')
                                : __('ui.admin_video_api_key_empty_help'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_video_api_guide_title'))
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('api_setup_steps')
                            ->hiddenLabel()
                            ->state(static fn (): HtmlString => new HtmlString(
                                '<ol class="list-decimal ps-5 space-y-1 text-sm">'
                                .'<li>'.e(__('ui.admin_video_api_guide_step1')).'</li>'
                                .'<li>'.e(__('ui.admin_video_api_guide_step2')).'</li>'
                                .'<li>'.e(__('ui.admin_video_api_guide_step3')).'</li>'
                                .'<li>'.e(__('ui.admin_video_api_guide_step4')).'</li>'
                                .'<li>'.e(__('ui.admin_video_api_guide_step5')).'</li>'
                                .'</ol>',
                            )),
                    ]),
                Section::make(__('ui.admin_video_library_section'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->columns(2)
                    ->schema([
                        Select::make('per_page')
                            ->label(__('ui.admin_video_per_page'))
                            ->options($perPageOptions)
                            ->in(VideoSettings::ALLOWED_PER_PAGE)
                            ->required(),
                        Toggle::make('show_shorts')
                            ->label(__('ui.admin_video_show_shorts'))
                            ->helperText(__('ui.admin_video_show_shorts_help')),
                        Toggle::make('show_subscriber_count')
                            ->label(__('ui.admin_video_show_subscribers'))
                            ->helperText(__('ui.admin_video_show_subscribers_help'))
                            ->columnSpanFull(),
                        TextInput::make('index_seo_title.ar')
                            ->label(__('ui.admin_video_seo_title_ar'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('index_seo_title.en')
                            ->label(__('ui.admin_video_seo_title_en'))
                            ->required()
                            ->maxLength(120),
                        Textarea::make('index_seo_description.ar')
                            ->label(__('ui.admin_video_seo_desc_ar'))
                            ->rows(2)
                            ->maxLength(320),
                        Textarea::make('index_seo_description.en')
                            ->label(__('ui.admin_video_seo_desc_en'))
                            ->rows(2)
                            ->maxLength(320),
                    ]),
                Section::make(__('ui.admin_video_auto_sync_section'))
                    ->description(__('ui.admin_video_auto_sync_section_desc'))
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->columns(2)
                    ->schema([
                        Toggle::make('auto_sync_enabled')
                            ->label(__('ui.admin_video_auto_sync_enabled'))
                            ->helperText(__('ui.admin_video_auto_sync_enabled_help')),
                        Select::make('auto_sync_hour')
                            ->label(__('ui.admin_video_auto_sync_hour'))
                            ->options($syncHourOptions)
                            ->in(VideoSettings::ALLOWED_SYNC_HOURS)
                            ->required(),
                        Toggle::make('auto_sync_include_shorts')
                            ->label(__('ui.admin_video_auto_sync_include_shorts'))
                            ->helperText(__('ui.admin_video_auto_sync_include_shorts_help')),
                        TextEntry::make('last_auto_sync_status')
                            ->label(__('ui.admin_video_auto_sync_last_run'))
                            ->state($lastSyncLabel)
                            ->badge()
                            ->color($settings->last_auto_sync_at !== '' ? 'info' : 'gray'),
                    ]),
            ]);
    }

    /**
     * Never leak the decrypted API key into the Livewire browser snapshot.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['youtube_api_key'] = '';

        return $data;
    }

    /**
     * Preserve the existing encrypted API key when the field is left blank.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(VideoSettings::class);

        $incomingKey = trim((string) ($data['youtube_api_key'] ?? ''));
        $data['youtube_api_key'] = $incomingKey !== '' ? $incomingKey : $current->youtube_api_key;

        $perPage = (int) ($data['per_page'] ?? $current->per_page);
        $data['per_page'] = in_array($perPage, VideoSettings::ALLOWED_PER_PAGE, true) ? $perPage : 12;
        $data['show_shorts'] = (bool) ($data['show_shorts'] ?? false);
        $data['show_subscriber_count'] = (bool) ($data['show_subscriber_count'] ?? false);
        $data['auto_sync_enabled'] = (bool) ($data['auto_sync_enabled'] ?? false);
        $rawHour = trim((string) ($data['auto_sync_hour'] ?? $current->auto_sync_hour));
        $data['auto_sync_hour'] = in_array($rawHour, VideoSettings::ALLOWED_SYNC_HOURS, true) ? $rawHour : '05:00';
        $data['auto_sync_include_shorts'] = (bool) ($data['auto_sync_include_shorts'] ?? false);

        return $data;
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testYoutubeConnection')
                ->label(__('ui.admin_video_test_connection'))
                ->icon(Heroicon::OutlinedSignal)
                ->color('info')
                ->action(function (YoutubeApiClient $client): void {
                    $rateKey = 'youtube-api:'.(string) auth()->id();
                    if (RateLimiter::tooManyAttempts($rateKey, 20)) {
                        Notification::make()
                            ->title(__('ui.youtube_error_rate_limited'))
                            ->danger()
                            ->send();

                        return;
                    }
                    RateLimiter::hit($rateKey, 60);

                    $result = $client->testConnection();

                    if (! $result['ok']) {
                        Notification::make()
                            ->title($result['message'])
                            ->danger()
                            ->send();

                        return;
                    }

                    $notification = Notification::make()->title($result['message']);
                    if ($result['mode'] === 'api') {
                        $notification->success();
                    } else {
                        $notification->warning();
                    }
                    $notification->send();
                }),
            Action::make('clearYoutubeApiKey')
                ->label(__('ui.admin_video_clear_api_key'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading(__('ui.admin_video_clear_api_key'))
                ->modalDescription(__('ui.admin_video_clear_api_key_confirm'))
                ->visible(static fn (): bool => app(VideoSettings::class)->hasApiKey())
                ->action(function (): void {
                    $settings = app(VideoSettings::class);
                    $settings->youtube_api_key = '';
                    $settings->save();
                    SiteShellData::flushCache();

                    Notification::make()
                        ->title(__('ui.admin_video_api_key_cleared'))
                        ->success()
                        ->send();

                    $this->redirect(static::getUrl());
                }),
        ];
    }
}
