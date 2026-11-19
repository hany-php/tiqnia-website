# Technology Stack & Pinned Versions (`STACK`)

- **Verified on:** `2026-11-19`
- **Sources checked:** Packagist (`repo.packagist.org/p2/*.json`), npm registry (`registry.npmjs.org`), Node.js release feed (`nodejs.org/dist/index.json`), Docker Hub (`hub.docker.com/v2/repositories`).
- **Rule:** Pin exact versions in `composer.json` / `package.json` / `Dockerfile` (no loose `^` or `latest` tags on major builds), commit `composer.lock` and `package-lock.json`, and record any stack change as an ADR.

---

## 1. Local Host Machine Note

Inspection of the development workstation (`2026-11-19`) showed:
- Host PHP is `8.2.29` and global `composer.phar` is missing (`C:\ProgramData\ComposerSetup\bin\composer.phar`).
- Host `Node` (`v24.22.1`) and `Docker CLI` (`29.7.2`) exist; `Docker Engine 29.1.5` + `Docker Compose v5.0.1` run natively inside **WSL `Ubuntu-24.04`**, while Windows Docker Desktop service is stopped.

Because `spatie/laravel-translatable` (`6.15.0`), `spatie/laravel-sitemap` (`8.2.0`), and `pestphp/pest` (`5.3.7`) require **`php:^8.4`**, all PHP, Composer, Artisan, Pint, Larastan, and Pest commands **must execute inside the Docker `app` container**. In local development, `compose.yml` uses a named `tiqnia_vendor` volume for `/app/vendor` to avoid Windows NTFS symlink issues, and `./scripts/check.ps1` automatically detects whether native Windows Docker or WSL `Ubuntu-24.04` Docker is active.

---

## 2. Runtime & Container Images

| Component | Exact Image / Version | Why & Where Used | Compatibility Notes |
|---|---|---|---|
| App Runtime (PHP + HTTP) | `dunglas/frankenphp:1.13.5-php8.4-alpine` | Single-container PHP `8.4` + Caddy web server serving HTTP on internal port `8080` | Requires PHP `8.4` for Spatie Translatable 6, Sitemap 8, and Pest 5 |
| Composer (Docker build stage) | `composer:2.11.2` | Multi-stage dependency installation in `Dockerfile` | Official Composer 2 LTS-compatible release |
| Node.js (assets & E2E) | `node:24.22.3-alpine` (`.nvmrc`: `24.22.3`) | Vite asset build stage and Playwright/Axe runner | Matches Node v24 Krypton LTS (`24.22.3`) |
| Database | SQLite `3.x` (bundled in PHP 8.4 container, `WAL` mode) | Single-file relational database stored on host bind mount (`/data/database/database.sqlite`) | Backup via `sqlite3 .backup` command, never plain `cp` under writes; see [`ADR-0002`](adr/0002-sqlite-database-with-host-bind-mount.md) |
| Local Test Mailer | `axllent/mailpit:v1.34.0` | Local SMTP catch-all (`:1025`) + web inbox (`:8025`) in `compose.yml` | Used during local dev and Phase 4 integration tests |

---

## 3. Backend Packages (PHP / Composer)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `laravel/framework` | `13.43.0` | Core web framework, routing, validation, mail, policies | Requires `php:^8.3` |
| `laravel/tinker` | `3.2.0` | Artisan interactive REPL (`php artisan tinker`) | Installed in Phase 0 skeleton |
| `filament/filament` | `5.11.4` | Admin panel (`/admin`), Form Builder, Tables, 2FA, Arabic RTL UI | Bundles `livewire/livewire` (`4.4.8`) |
| `livewire/livewire` | `4.4.8` | Reactive server-driven admin components (Filament dependency) | Required by Filament `5.11.4` |
| `spatie/laravel-settings` | `3.10.2` | Strongly-typed persisted settings (General, Theme, Notification, SEO) | Supports Laravel `13` |
| `filament/spatie-laravel-settings-plugin` | `5.11.4` | Filament settings pages UI | Matches `filament/filament` `5.11.4` |
| `spatie/laravel-medialibrary` | `11.23.13` | Media uploads, responsive images, automatic `WebP` conversions | Requires `ext-exif`, `ext-fileinfo`, supports Laravel `13` |
| `filament/spatie-laravel-media-library-plugin` | `5.11.4` | Filament media picker / upload fields | Matches `filament/filament` `5.11.4` |
| `spatie/laravel-translatable` | `6.15.0` | JSON-column bilingual (`ar`/`en`) model attributes | Requires `php:^8.4` and Laravel `^12.0\|^13.0` |
| `lara-zeus/spatie-translatable` | `2.1.2` | Filament 5 locale switcher integration for `spatie/laravel-translatable` | **Critical:** Official `filament/spatie-laravel-translatable-plugin` (`3.3.57`) is still Filament 3 only; use `lara-zeus/spatie-translatable` for Filament 5 |
| `mcamara/laravel-localization` | `2.4.2` | Clean URL localization (`/` for `ar`, `/en/...` for `en`), `hreflang` helper | Supports Laravel `^13.0` |
| `spatie/laravel-sitemap` | `8.2.0` | Dynamic bilingual `sitemap.xml` generation | Requires `php:^8.4`, Laravel `^12.0\|^13.0` |
| `spatie/laravel-honeypot` | `4.7.3` | Invisible honeypot + minimum submit duration anti-spam | Supports Laravel `^13.0` |

---

## 4. Backend Quality & Testing (Composer `require-dev`)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `laravel/pint` | `1.32.3` | PHP formatting enforcement (`laravel` preset) | Requires `php:^8.3` |
| `larastan/larastan` | `3.15.0` | Static type analysis (PHPStan for Laravel, level 6+) | Supports Laravel `13`, bundles PHPStan `^2.3.5` |
| `pestphp/pest` | `5.3.7` | Unit and Feature test runner | Requires `php:^8.4` |
| `pestphp/pest-plugin-laravel` | `5.0.1` | Laravel HTTP, mail, validation, and policy assertions | Matches Laravel `13` + Pest `5` |
| `pestphp/pest-plugin-livewire` | `5.0.0` | Filament/Livewire component tests | Matches Livewire `4` + Pest `5` |
| `fakerphp/faker` | `1.24.1` | Deterministic test & seeder data generation | Installed in Phase 0 skeleton |
| `mockery/mockery` | `1.6.15` | Test doubles & mocking | Installed in Phase 0 skeleton |
| `nunomaduro/collision` | `8.9.6` | Clean Artisan/Pest CLI exception formatting | Installed in Phase 0 skeleton |

---

## 5. Frontend, Fonts & E2E Testing (npm)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `vite` | `8.3.8` | Asset bundler | Matched by `laravel-vite-plugin` `3.2.1` (`peer vite:^8.0.0`) |
| `laravel-vite-plugin` | `3.2.1` | Laravel Vite manifest & dev integration | Requires Vite `^8.0.0` |
| `tailwindcss` | `4.3.5` | Utility CSS framework with CSS-first `@theme` tokens | Logical properties (`ms-`, `me-`, `ps-`, `pe-`, `text-start`) mandatory |
| `@tailwindcss/vite` | `4.3.5` | Official Tailwind v4 Vite plugin | Matches `tailwindcss` `4.3.5` |
| `alpinejs` | `3.17.5` | Lightweight frontend interactions (mobile menu, FAQ accordion, portfolio filter, language menu) | Zero-build-conflict lightweight JS |
| `@fontsource/ibm-plex-sans-arabic` | `5.3.0` | Self-hosted primary Arabic + Latin font (`400`, `500`, `600`, `700`) | Variable package does not exist on npm; use standard weights `5.3.0` |
| `@fontsource-variable/cairo` | `5.3.0` | Self-hosted alternative Arabic font selectable in admin theme settings | Variable font WOFF2 |
| `@playwright/test` | `1.65.1` | Cross-viewport (`375px` & `1440px`) E2E journey tests in `ar` and `en` | Headless Chromium |
| `@axe-core/playwright` | `4.14.0` | Automated WCAG 2.1 AA accessibility checks inside Playwright | Runs on every public route |

---

## 6. Upgrade Policy
- **No automated GitHub Actions / Dependabot CI** ([`ADR-0006`](adr/0006-local-quality-gates-no-github-actions.md)).
- **Security patches:** Run `docker compose exec app composer audit` and `npm audit` monthly and before every production release; apply security patches within 48 hours.
- **Minor updates:** Test locally via `./scripts/check.sh`, update pinned versions here, and commit updated lockfiles.
- **Major upgrades:** Require a dedicated ADR and full ROADMAP test-gate verification.
