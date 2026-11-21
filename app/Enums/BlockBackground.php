<?php

declare(strict_types=1);

namespace App\Enums;

enum BlockBackground: string
{
    case Default = 'default';
    case Muted = 'muted';
    case BrandGradient = 'brand_gradient';
    case Dark = 'dark';

    public static function tryFromOrDefault(?string $value): self
    {
        if ($value === null) {
            return self::Default;
        }

        return self::tryFrom($value) ?? self::Default;
    }

    public function label(): string
    {
        return match ($this) {
            self::Default => __('ui.bg_default'),
            self::Muted => __('ui.bg_muted'),
            self::BrandGradient => __('ui.bg_brand_gradient'),
            self::Dark => __('ui.bg_dark'),
        };
    }

    public function isInverted(): bool
    {
        return in_array($this, [self::BrandGradient, self::Dark], true);
    }

    public function sectionClasses(): string
    {
        return match ($this) {
            self::Default => 'bg-[var(--color-surface)] text-[var(--color-text)]',
            self::Muted => 'bg-[var(--color-surface-card)] text-[var(--color-text)] border-y border-[var(--color-border)]',
            self::BrandGradient => 'tiqnia-bg-brand-gradient text-white',
            self::Dark => 'tiqnia-bg-dark-surface text-white',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Default->value => self::Default->label(),
            self::Muted->value => self::Muted->label(),
            self::BrandGradient->value => self::BrandGradient->label(),
            self::Dark->value => self::Dark->label(),
        ];
    }
}
