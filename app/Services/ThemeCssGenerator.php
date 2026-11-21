<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BorderRadiusStyle;
use App\Enums\ThemeFont;
use App\Settings\ThemeSettings;

final class ThemeCssGenerator
{
    public const DEFAULT_PRIMARY = '#3D4199';

    public const DEFAULT_SECONDARY = '#1C84C3';

    public const DEFAULT_ACCENT = '#E8458F';

    public const DEFAULT_SURFACE = '#F8FAFC';

    public const DEFAULT_TEXT = '#0F172A';

    public function generate(ThemeSettings $settings): string
    {
        return $this->generateFromRaw(
            primaryColor: $settings->primary_color,
            secondaryColor: $settings->secondary_color,
            accentColor: $settings->accent_color,
            surfaceColor: $settings->surface_color,
            textColor: $settings->text_color,
            fontFamily: $settings->font_family,
            borderRadiusStyle: $settings->border_radius_style,
        );
    }

    public function generateFromRaw(
        ?string $primaryColor,
        ?string $secondaryColor,
        ?string $accentColor,
        ?string $surfaceColor,
        ?string $textColor,
        ?string $fontFamily,
        ?string $borderRadiusStyle,
    ): string {
        $variables = $this->resolveVariables(
            primaryColor: $primaryColor,
            secondaryColor: $secondaryColor,
            accentColor: $accentColor,
            surfaceColor: $surfaceColor,
            textColor: $textColor,
            fontFamily: $fontFamily,
            borderRadiusStyle: $borderRadiusStyle,
        );

        $declarations = [];

        foreach ($variables as $name => $value) {
            $declarations[] = "    {$name}: {$value};";
        }

        return ":root {\n".implode("\n", $declarations)."\n}";
    }

    /**
     * @return array<string, string>
     */
    public function resolveVariables(
        ?string $primaryColor,
        ?string $secondaryColor,
        ?string $accentColor,
        ?string $surfaceColor,
        ?string $textColor,
        ?string $fontFamily,
        ?string $borderRadiusStyle,
    ): array {
        $primary = $this->sanitizeHex($primaryColor, self::DEFAULT_PRIMARY);
        $secondary = $this->sanitizeHex($secondaryColor, self::DEFAULT_SECONDARY);
        $accent = $this->sanitizeHex($accentColor, self::DEFAULT_ACCENT);
        $surface = $this->sanitizeHex($surfaceColor, self::DEFAULT_SURFACE);
        $text = $this->sanitizeHex($textColor, self::DEFAULT_TEXT);

        $font = ThemeFont::tryFromOrDefault($fontFamily);
        $radius = BorderRadiusStyle::tryFromOrDefault($borderRadiusStyle);

        $primaryHover = $this->darkenHex($primary, 0.16);
        $secondaryDark = $this->ensureContrastAgainst($secondary, $surface, 4.6);
        $accentTint = $this->mixHex($accent, '#FFFFFF', 0.91);
        $accentBorder = $this->mixHex($accent, '#FFFFFF', 0.72);
        $accentText = $this->ensureContrastAgainst($accent, $accentTint, 4.8);

        return [
            '--color-primary' => $primary,
            '--color-primary-hover' => $primaryHover,
            '--color-secondary' => $secondary,
            '--color-secondary-dark' => $secondaryDark,
            '--color-accent' => $accent,
            '--color-accent-tint' => $accentTint,
            '--color-accent-border' => $accentBorder,
            '--color-accent-text' => $accentText,
            '--color-surface-light' => $surface,
            '--color-text-light' => $text,
            '--color-surface' => $surface,
            '--color-text' => $text,
            '--font-sans' => $font->cssStack(),
            '--radius-card' => $radius->cssValue(),
        ];
    }

    public function sanitizeHex(?string $color, string $fallback): string
    {
        if ($color === null) {
            return $fallback;
        }

        $trimmed = trim($color);

        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) !== 1) {
            return $fallback;
        }

        return strtoupper($trimmed);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $clean = ltrim($hex, '#');

        return [
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2)),
        ];
    }

    private function rgbToHex(int $r, int $g, int $b): string
    {
        return sprintf(
            '#%02X%02X%02X',
            max(0, min(255, $r)),
            max(0, min(255, $g)),
            max(0, min(255, $b)),
        );
    }

    private function darkenHex(string $hex, float $amount): string
    {
        return $this->mixHex($hex, '#000000', $amount);
    }

    private function mixHex(string $hexA, string $hexB, float $weightB): string
    {
        [$r1, $g1, $b1] = $this->hexToRgb($hexA);
        [$r2, $g2, $b2] = $this->hexToRgb($hexB);
        $w = max(0.0, min(1.0, $weightB));

        return $this->rgbToHex(
            (int) round($r1 * (1.0 - $w) + $r2 * $w),
            (int) round($g1 * (1.0 - $w) + $g2 * $w),
            (int) round($b1 * (1.0 - $w) + $b2 * $w),
        );
    }

    private function ensureContrastAgainst(string $foregroundHex, string $backgroundHex, float $minRatio): string
    {
        $candidate = $foregroundHex;

        for ($step = 0; $step < 20; $step++) {
            if ($this->contrastRatio($candidate, $backgroundHex) >= $minRatio) {
                return $candidate;
            }

            $candidate = $this->darkenHex($candidate, 0.10);
        }

        return $candidate;
    }

    private function contrastRatio(string $hexA, string $hexB): float
    {
        $lumA = $this->relativeLuminance($hexA);
        $lumB = $this->relativeLuminance($hexB);
        $lighter = max($lumA, $lumB);
        $darker = min($lumA, $lumB);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function relativeLuminance(string $hex): float
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $channels = [$r / 255.0, $g / 255.0, $b / 255.0];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.03928
                ? $c / 12.92
                : (($c + 0.055) / 1.055) ** 2.4,
            $channels,
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
