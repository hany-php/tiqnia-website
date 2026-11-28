<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('theme.color_preset', 'tiqnia_default');
        $this->migrator->add('theme.page_layout', 'full');
        $this->migrator->add('theme.body_font_size', 16);
        $this->migrator->add('theme.body_line_height', '1.6');
        $this->migrator->add('theme.heading_font_family', 'inherit');
        $this->migrator->add('theme.heading_scale', 'normal');
        $this->migrator->add('theme.button_style', 'filled');
        $this->migrator->add('theme.button_radius', '12');
        $this->migrator->add('theme.link_style', 'hover_underline');
        $this->migrator->add('theme.input_border_width', 1);
        $this->migrator->add('theme.input_radius', '10');
        $this->migrator->add('theme.success_color', '#065F46');
        $this->migrator->add('theme.error_color', '#B91C1C');
    }
};
