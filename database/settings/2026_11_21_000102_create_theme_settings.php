<?php

declare(strict_types=1);

use App\Enums\BorderRadiusStyle;
use App\Enums\ThemeFont;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('theme.primary_color', '#3D4199');
        $this->migrator->add('theme.secondary_color', '#1C84C3');
        $this->migrator->add('theme.accent_color', '#E8458F');
        $this->migrator->add('theme.surface_color', '#F8FAFC');
        $this->migrator->add('theme.text_color', '#0F172A');
        $this->migrator->add('theme.font_family', ThemeFont::IbmPlexSansArabic->value);
        $this->migrator->add('theme.enable_dark_mode_toggle', false);
        $this->migrator->add('theme.border_radius_style', BorderRadiusStyle::Rounded->value);
    }
};
