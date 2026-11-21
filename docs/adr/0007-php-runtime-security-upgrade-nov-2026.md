# ADR-0007: Security-Driven PHP 8.6.0 Runtime Upgrade (November 2026)

- **Status:** Accepted (2026-11-21)
- **Deciders:** Project Owner & Engineering Lead
- **Supersedes (Runtime Pin):** PHP `8.4` (`dunglas/frankenphp:1.13.5-php8.4-alpine`) in `docs/STACK.md`

## Context
During Phase 0 handoff on `2026-11-21`, the owner flagged security concerns around older PHP releases and mandated running the latest secure PHP runtime available on `2026-11-21` (with permission to evaluate compatibility or swap stacks if security could not be maintained).

Checking active releases on `php.net/releases/active.php` (`2026-11-21`) showed that on `19 Nov 2026`, the PHP Group released **PHP `8.6.0`** (active support branch) alongside security releases `8.5.13`, `8.4.28`, `8.3.37`, and `8.2.36` addressing critical November 2026 CVEs. Docker Hub also publishes `dunglas/frankenphp:1.14.0-php8.6-alpine`.

## Decision
Upgrade the application runtime image in `Dockerfile` to `dunglas/frankenphp:1.14.0-php8.6-alpine` (**PHP `8.6.0`**, built `Nov 19 2026`) and set `"php": "^8.5"` in `composer.json`, explicitly installing `mbstring` alongside `bcmath`, `exif`, `gd`, `intl`, `pcntl`, and `zip` (as `mbstring` is required natively by Laravel/Pint PHAR checks and Arabic string helpers, while `opcache`, `pdo_sqlite`, and `sqlite3` are pre-built into the base image).

## Verification Results on PHP 8.6.0
- `composer update --no-interaction --with-all-dependencies` installed Laravel `13.43.0`, Filament `5.11.4`, Livewire `4.4.9`, `spatie/laravel-settings` `3.10.2`, `filament/spatie-laravel-settings-plugin` `5.11.4`, `spatie/laravel-translatable` `6.15.0`, `lara-zeus/spatie-translatable` `2.1.3`, and `mcamara/laravel-localization` `2.4.2` with zero dependency conflicts and zero `composer audit` advisories.
- `./vendor/bin/pint --test`: passed cleanly across 40 files.
- `./vendor/bin/phpstan analyse --memory-limit=512M` (level 6): `[OK] No errors`.
- `./vendor/bin/pest`: passed cleanly (`14 passed`, `51 assertions`).

## Consequences
- **Positive:** Runs the newest active PHP security release (`8.6.0`) on FrankenPHP `1.14.0` while keeping the entire Laravel 13 + Filament 5 + Spatie architecture intact.
- **Constraint / Rollback Path:** Any future dependency introduced before production launch must remain tested on PHP `8.6.x` inside the Docker `app` container; `dunglas/frankenphp:1.14.0-php8.5-alpine` (`PHP 8.5.13`) remains the verified fallback if a critical vendor package regresses on `8.6.x`.
