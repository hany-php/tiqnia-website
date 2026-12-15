<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Models\User;
use App\Services\SiteShellData;
use App\Settings\BlogSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class ManageBlogSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 16;

    protected static string $settings = BlogSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsBlogManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_blog_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_blog_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        $perPageOptions = [];
        foreach (BlogSettings::ALLOWED_PER_PAGE as $count) {
            $perPageOptions[$count] = (string) $count;
        }

        return $schema
            ->components([
                Section::make(__('ui.admin_blog_settings_general_section'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->columns(2)
                    ->schema([
                        Toggle::make('enabled')
                            ->label(__('ui.admin_blog_enabled'))
                            ->helperText(__('ui.admin_blog_enabled_help')),
                        Select::make('per_page')
                            ->label(__('ui.admin_blog_per_page'))
                            ->options($perPageOptions)
                            ->in(BlogSettings::ALLOWED_PER_PAGE)
                            ->required(),
                        Toggle::make('show_author_name')
                            ->label(__('ui.admin_blog_show_author'))
                            ->helperText(__('ui.admin_blog_show_author_help')),
                        Toggle::make('show_toc')
                            ->label(__('ui.admin_blog_show_toc')),
                        Toggle::make('show_reading_time')
                            ->label(__('ui.admin_blog_show_reading_time')),
                    ]),
                Section::make(__('ui.admin_tab_seo'))
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->columns(2)
                    ->schema([
                        TextInput::make('index_seo_title.ar')
                            ->label(__('ui.admin_blog_seo_title_ar'))
                            ->required()
                            ->maxLength(140),
                        TextInput::make('index_seo_title.en')
                            ->label(__('ui.admin_blog_seo_title_en'))
                            ->required()
                            ->maxLength(140),
                        Textarea::make('index_seo_description.ar')
                            ->label(__('ui.admin_blog_seo_desc_ar'))
                            ->rows(2)
                            ->maxLength(320),
                        Textarea::make('index_seo_description.en')
                            ->label(__('ui.admin_blog_seo_desc_en'))
                            ->rows(2)
                            ->maxLength(320),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $perPage = (int) ($data['per_page'] ?? 9);
        $data['per_page'] = in_array($perPage, BlogSettings::ALLOWED_PER_PAGE, true) ? $perPage : 9;
        $data['enabled'] = (bool) ($data['enabled'] ?? false);
        $data['show_author_name'] = (bool) ($data['show_author_name'] ?? false);
        $data['show_toc'] = (bool) ($data['show_toc'] ?? false);
        $data['show_reading_time'] = (bool) ($data['show_reading_time'] ?? false);

        return $data;
    }

    protected function afterSave(): void
    {
        SiteShellData::flushCache();
    }
}
