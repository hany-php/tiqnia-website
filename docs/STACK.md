# Technology Stack & Pinned Versions (`STACK`)

- **Verified on:** `2026-11-21`
- **Sources checked:** Packagist (`repo.packagist.org/p2/*.json`), npm registry (`registry.npmjs.org`), Node.js release feed (`nodejs.org/dist/index.json`), Docker Hub (`hub.docker.com/v2/repositories`).
- **Rule:** Pin exact versions in `composer.json` / `package.json` / `Dockerfile` (no loose `^` or `latest` tags on major builds), commit `composer.lock` and `package-lock.json`, and record any stack change as an ADR.

---

## 1. Local Host Machine Note

Inspection of the development workstation (`2026-11-19`) showed:
- Host PHP is `8.2.29` and global `composer.phar` is missing (`C:\ProgramData\ComposerSetup\bin\composer.phar`).
- Host `Node` (`v24.22.1`) and `Docker CLI` (`29.7.2`) exist; `Docker Engine 29.1.5` + `Docker Compose v5.0.1` run natively inside **WSL `Ubuntu-24.04`**, while Windows Docker Desktop service is stopped.

Because `spatie/laravel-translatable` (`6.15.2`), `spatie/laravel-sitemap` (`8.2.2`), and `pestphp/pest` (`5.5.0`) require **`php:^8.4`** — and `composer.json` specifies `"php": "^8.5"` as the minimum compatibility floor while the pinned runtime image (`Dockerfile`) executes PHP **`8.6.0`** (see [`ADR-0007`](adr/0007-php-runtime-security-upgrade-nov-2026.md)) — all PHP, Composer, Artisan, Pint, Larastan, and Pest commands **must execute inside the Docker `app` container**. In local development, `compose.yml` uses a named `tiqnia_vendor` volume for `/app/vendor` to avoid Windows NTFS symlink issues, and `./scripts/check.ps1` automatically detects whether native Windows Docker or WSL `Ubuntu-24.04` Docker is active.

---

## 2. Runtime & Container Images

| Component | Exact Image / Version | Why & Where Used | Compatibility Notes |
|---|---|---|---|
| App Runtime (PHP + HTTP) | `dunglas/frankenphp:1.14.3-php8.6-alpine` | Single-container PHP `8.6.0` (built `19 Nov 2026`) + Caddy web server serving HTTP on internal port `8080` | Upgraded via [`ADR-0007`](adr/0007-php-runtime-security-upgrade-nov-2026.md); `mbstring` explicitly installed via `install-php-extensions` |
| Composer (Docker build stage) | `composer:2.11.4` | Multi-stage dependency installation in `Dockerfile` | Official Composer 2 LTS-compatible release |
| Node.js (assets & E2E) | `node:24.24.0-alpine` (`.nvmrc`: `24.24.0`) | Vite asset build stage and Playwright/Axe runner | Matches Node v24 Krypton LTS (`24.24.0`) |
| Database | SQLite `3.x` (bundled in PHP 8.6 container, `WAL` mode) | Single-file relational database stored on host bind mount (`/data/database/database.sqlite`) | Backup via `sqlite3 .backup` command, never plain `cp` under writes; see [`ADR-0002`](adr/0002-sqlite-database-with-host-bind-mount.md) |
| Local Test Mailer | `axllent/mailpit:v1.34.0` | Local SMTP catch-all (`:1025`) + web inbox (`:8025`) in `compose.yml` | Used during local dev and Phase 4 integration tests |

---

## 3. Backend Packages (PHP / Composer)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `laravel/framework` | `13.49.0` | Core web framework, routing, validation, mail, policies | Requires `php:^8.3`; upgraded from `13.46.0` on 17 Dec 2026 after verifying upstream `13.48.0` restored `RouteCacheCommand::buildRouteCacheFile(RouteCollection $routes)` compatibility with `mcamara/laravel-localization:2.4.2` |
| `laravel/tinker` | `3.2.0` | Artisan interactive REPL (`php artisan tinker`) | Installed in Phase 0 skeleton |
| `filament/filament` | `5.12.7` | Admin panel (`/admin`), Form Builder, Tables, 2FA, Arabic RTL UI | Paired with `livewire/livewire` (`4.4.13`); upgraded from `5.11.4` on 2 Dec 2026 to resolve security advisories |
| `livewire/livewire` | `4.4.13` | Reactive server-driven admin components (Filament dependency) | Required by Filament `5.12.7` |
| `spatie/laravel-settings` | `3.10.6` | Strongly-typed persisted settings (General, Theme, Notification, SEO) | Installed & verified in Phase 1 |
| `filament/spatie-laravel-settings-plugin` | `5.12.7` | Filament settings pages UI | Installed & verified in Phase 1 |
| `spatie/laravel-medialibrary` | `11.25.3` | Media uploads, responsive images, automatic `WebP` conversions | Installed & verified in Phase 3 (`GD WebP`, sync non-queued) |
| `filament/spatie-laravel-media-library-plugin` | `5.12.7` | Filament media picker / upload fields | Installed & verified in Phase 3 (`filament/filament` `5.12.7`) |
| `spatie/laravel-translatable` | `6.15.2` | JSON-column bilingual (`ar`/`en`) model attributes | Installed & verified in Phase 1 |
| `lara-zeus/spatie-translatable` | `2.2.4` | Filament 5 locale switcher integration for `spatie/laravel-translatable` | Installed & verified in Phase 1 (`^2.1.3`) |
| `mcamara/laravel-localization` | `2.4.2` | Canonical bilingual config & route localization (`/` for `ar`, `/en/...` for `en`) | Installed & verified in Phase 1 |
| `spatie/laravel-sitemap` | `8.2.2` | Dynamic bilingual `sitemap.xml` generation | Requires `php:^8.4`, Laravel `^12.0\|^13.0` |
| `spatie/laravel-honeypot` | `4.7.3` | Invisible honeypot + minimum submit duration anti-spam | Installed & verified in Phase 4 (`>= 3s` timer, custom localized spam responder) |
| `phpoffice/phpspreadsheet` | `5.13.0` | Read/write `.xlsx` inventory files (Phase 7a store import/export) | Owner-approved 22 Nov 2026 ([`ADR-0009`](adr/0009-phpspreadsheet.md)); pinned in `composer.lock`, verified 0 advisories |

---

## 4. Backend Quality & Testing (Composer `require-dev`)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `laravel/pint` | `1.33.0` | PHP formatting enforcement (`laravel` preset) | Requires `php:^8.3` |
| `larastan/larastan` | `3.16.0` | Static type analysis (PHPStan for Laravel, level 6+) | Supports Laravel `13`, bundles PHPStan `^2.3.5` |
| `pestphp/pest` | `5.5.0` | Unit and Feature test runner | Requires `php:^8.4` |
| `pestphp/pest-plugin-laravel` | `5.0.1` | Laravel HTTP, mail, validation, and policy assertions | Matches Laravel `13` + Pest `5` |
| `pestphp/pest-plugin-livewire` | `5.0.0` | Filament/Livewire component tests | Matches Livewire `4` + Pest `5` |
| `fakerphp/faker` | `1.24.1` | Deterministic test & seeder data generation | Installed in Phase 0 skeleton |
| `mockery/mockery` | `1.6.15` | Test doubles & mocking | Installed in Phase 0 skeleton |
| `nunomaduro/collision` | `8.10.0` | Clean Artisan/Pest CLI exception formatting | Installed in Phase 0 skeleton |

---

## 5. Frontend, Fonts & E2E Testing (npm)

| Package | Exact Version | Purpose | Compatibility Notes |
|---|---|---|---|
| `vite` | `8.4.6` | Asset bundler | Matched by `laravel-vite-plugin` `3.2.2` (`peer vite:^8.0.0`) |
| `laravel-vite-plugin` | `3.2.2` | Laravel Vite manifest & dev integration | Requires Vite `^8.0.0` |
| `tailwindcss` | `4.3.5` | Utility CSS framework with CSS-first `@theme` tokens | Logical properties (`ms-`, `me-`, `ps-`, `pe-`, `text-start`) mandatory |
| `@tailwindcss/vite` | `4.3.5` | Official Tailwind v4 Vite plugin | Matches `tailwindcss` `4.3.5` |
| `alpinejs` | `3.17.6` | Lightweight frontend interactions (mobile menu, FAQ accordion, portfolio filter, language menu) | Zero-build-conflict lightweight JS |
| `@fontsource/ibm-plex-sans-arabic` | `5.3.1` | Self-hosted primary Arabic + Latin font (`400`, `500`, `600`, `700`) | Variable package does not exist on npm; use standard weights `5.3.0` |
| `@fontsource-variable/cairo` | `5.3.1` | Self-hosted alternative Arabic font selectable in admin theme settings | Variable font WOFF2 |
| `material-symbols` | `0.51.0` | Self-hosted Google Material Symbols Outlined WOFF2 + catalog of 3,945 icons | Owner-approved 26 Nov 2026; loaded in `/admin` and strictly on-demand on public store pages only when an extended symbol outside the inline SVG map is used (zero overhead on core pages); 0 npm advisories |
| `@playwright/test` | `1.66.1` | Cross-viewport (`375px` & `1440px`) E2E journey tests in `ar` and `en` | Headless Chromium |
| `@axe-core/playwright` | `4.14.1` | Automated WCAG 2.1 AA accessibility checks inside Playwright | Runs on every public route |

---

## 6. Upgrade Policy
- **No automated GitHub Actions / Dependabot CI** ([`ADR-0006`](adr/0006-local-quality-gates-no-github-actions.md)).
- **Security patches:** Run `docker compose exec app composer audit` and `npm audit` monthly and before every production release; apply security patches within 48 hours.
- **Minor updates:** Test locally via `./scripts/check.sh`, update pinned versions here, and commit updated lockfiles.
- **Major upgrades:** Require a dedicated ADR and full ROADMAP test-gate verification.
