<?php

declare(strict_types=1);

use App\Enums\BorderRadiusStyle;
use App\Enums\ThemeFont;
use App\Services\ThemeCssGenerator;

test('it generates valid root CSS custom properties for allowlisted theme values', function (): void {
    $generator = new ThemeCssGenerator;

    $css = $generator->generateFromRaw(
        primaryColor: '#0f766e',
        secondaryColor: '#0284c7',
        accentColor: '#e11d48',
        surfaceColor: '#ffffff',
        textColor: '#111827',
        fontFamily: ThemeFont::Cairo->value,
        borderRadiusStyle: BorderRadiusStyle::Pill->value,
    );

    expect($css)
        ->toContain('--color-primary: #0F766E;')
        ->toContain('--color-secondary: #0284C7;')
        ->toContain('--color-accent: #E11D48;')
        ->toContain('--color-surface: #FFFFFF;')
        ->toContain('--color-text: #111827;')
        ->toContain("--font-sans: 'Cairo Variable', 'Cairo'")
        ->toContain('--radius-card: 1.5rem;');
});

test('it sanitizes malicious CSS payloads and invalid options back to Tiqnia defaults', function (): void {
    $generator = new ThemeCssGenerator;

    $css = $generator->generateFromRaw(
        primaryColor: '#3D4199; } body { display: none;',
        secondaryColor: 'rgb(0, 0, 0)',
        accentColor: 'expression(alert(1))',
        surfaceColor: '#12',
        textColor: '<script>alert(1)</script>',
        fontFamily: 'Comic Sans MS; } body { color: red',
        borderRadiusStyle: '999px; background: url(evil)',
    );

    expect($css)
        ->toContain('--color-primary: '.ThemeCssGenerator::DEFAULT_PRIMARY.';')
        ->toContain('--color-secondary: '.ThemeCssGenerator::DEFAULT_SECONDARY.';')
        ->toContain('--color-accent: '.ThemeCssGenerator::DEFAULT_ACCENT.';')
        ->toContain('--color-surface: '.ThemeCssGenerator::DEFAULT_SURFACE.';')
        ->toContain('--color-text: '.ThemeCssGenerator::DEFAULT_TEXT.';')
        ->toContain("--font-sans: 'IBM Plex Sans Arabic'")
        ->toContain('--radius-card: 1rem;')
        ->not->toContain('<script>')
        ->not->toContain('display: none')
        ->not->toContain('expression(');
});
