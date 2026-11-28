<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ThemeSettings extends Settings
{
    public string $primary_color;

    public string $secondary_color;

    public string $accent_color;

    public string $surface_color;

    public string $text_color;

    public string $font_family;

    public bool $enable_dark_mode_toggle = false;

    public string $border_radius_style;

    public string $color_preset = 'tiqnia_default';

    public string $page_layout = 'full';

    public int $body_font_size = 16;

    public string $body_line_height = '1.6';

    public string $heading_font_family = 'inherit';

    public string $heading_scale = 'normal';

    public string $button_style = 'filled';

    public string $button_radius = '12';

    public string $link_style = 'hover_underline';

    public int $input_border_width = 1;

    public string $input_radius = '10';

    public string $success_color = '#065F46';

    public string $error_color = '#B91C1C';

    public static function group(): string
    {
        return 'theme';
    }
}
