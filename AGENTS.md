# AGENTS.md — Tiqnia Website & CMS

Instructions for any AI coding agent and human developer working in this repository. Read fully before changing anything.

## 1. What We Are Building
**Tiqnia (`تقنية`)** is a bilingual (**Arabic default RTL + English LTR**) corporate website and **Filament 5** CMS for Tiqnia Technology Solutions (Tahta, Sohag, Egypt). It replaces the legacy 5-page static HTML site with a fast, conversion-focused web application (WhatsApp, phone, contact form with DB inbox + editable email notification) where the owner controls site settings, theme colors/fonts, 12-section pages, services, portfolio projects, FAQs, testimonials, and SEO without code edits, deployed via Docker Compose on a shared VPS with host-persistent storage.

- Owner requirements (Arabic): [`docs/PRD.md`](docs/PRD.md)
- Phased build plan & test gates (Arabic): [`docs/ROADMAP.md`](docs/ROADMAP.md)
- Documentation index (Arabic): [`docs/README.md`](docs/README.md)

## 2. Read Before You Code
| When you are… | Read |
|---|---|
| Starting any session or task | This file (`AGENTS.md`), then the active phase in `docs/ROADMAP.md`, then `docs/OPEN-QUESTIONS.md` |
| Touching architecture, routing, i18n, or module layout | `docs/ARCHITECTURE.md`, `docs/adr/` |
| Locating a file, class, route, table, or test | `docs/FILES.md` |
| Adding, pinning, or upgrading any dependency | `docs/STACK.md` |
| Creating/modifying tables, migrations, settings, or policies | `docs/DATA-MODEL.md` |
| Building UI, Blade components, Tailwind CSS, or theme tokens | `docs/DESIGN-SYSTEM.md`, `design/brand/README.md` |
| Writing PHP/Blade/JS code | `docs/CODING-STANDARDS.md` |
| Writing or running tests or checking quality gates | `docs/TESTING.md` |
| Handling inputs, auth, uploads, theme tokens, secrets, or PII | `docs/SECURITY.md` |
| Changing public URLs, metadata, schema, or sitemaps | `docs/SEO.md` |
| Working on Docker, VPS, Traefik/NPM, backups, or deploy scripts | `docs/DEPLOYMENT.md`, `docs/DEPLOY-RUNBOOK.md` |

If any doc and the code disagree, stop and resolve the mismatch before proceeding.

## 3. Stack (Pinned — Change Only via ADR)
PHP `8.6.0` (`dunglas/frankenphp:1.14.3-php8.6-alpine`) · Laravel `13.49.0` · Filament `5.12.7` · Livewire `4.4.13` · SQLite (WAL mode) · Node `24.24.0` · Vite `8.4.6` · Tailwind CSS `4.3.5` · Alpine.js `3.17.6` · Pint `1.33.0` · Larastan `3.16.0` · Pest `5.5.0` · Playwright `1.66.1`.

Exact pinned versions, compatibility constraints (note: `composer.json` allows `"php": "^8.5"` floor while Docker pins runtime PHP `8.6.0`), and verification dates: [`docs/STACK.md`](docs/STACK.md) and [`docs/adr/0007-php-runtime-security-upgrade-nov-2026.md`](docs/adr/0007-php-runtime-security-upgrade-nov-2026.md).

## 4. Repository Layout
> **Current state:** Production Laravel `13.49.0` + Filament `5.12.7` application (Phases 0–12 complete). The original 5-page static HTML site is archived inside `legacy/` (read-only reference).

Actual layout:
```text
app/
├── Console/               # Artisan commands (discovery, docs sync, checks)
├── Enums/                 # Backed enums (ThemeFont, BorderRadiusStyle, NavigationLocation, OrderStatus, etc.)
├── Filament/              # Admin resources, Settings pages, Page Studio (+ Concerns/), Page Builder blocks
├── Http/                  # Thin controllers, FormRequests, public middleware
├── Mail/                  # Mailable classes for inquiries, orders, and stock alerts
├── Models/                # Eloquent models (+ Concerns/FlushesContentCache)
├── Observers/             # BlogPostObserver, ProductObserver
├── Policies/              # Default-deny authorization policies
├── Providers/             # AppServiceProvider & Filament AdminPanelProvider
├── Services/              # Domain services, PageBlocks/, Reports/, CustomerAccount/, StoreImport/, SectionExcel/, Youtube/
├── Settings/              # Spatie Settings classes (General, Theme, Notification, Store, Video, Blog, Pwa)
└── Support/               # Typed helpers (TiqniaConfig, Money, ContentCacheRegistry, SafeLogContext, SpreadsheetFileReader)
config/                    # Laravel & package configs (env() allowed ONLY here)
database/                  # Migrations, seeders, factories (never commit *.sqlite)
design/                    # Brand source assets & approved mockups (never serve directly)
docker/                    # FrankenPHP Caddyfile & container entrypoint script
docs/                      # Project specification, architecture, ADRs, roadmap, CHANGELOG.md
lang/                      # Localized UI strings (ar/ and en/)
legacy/                    # Archived original static HTML/CSS/JS/images (read-only)
resources/
├── css/                   # Tailwind v4 tokens & self-hosted Arabic fonts
├── js/                    # Alpine setup & minimal frontend behaviors
└── views/                 # Blade layouts, components, 12 section blocks, pages
scripts/                   # Local check gate (check.sh / check.ps1), backup & deploy scripts
tests/                     # Pest (Unit/Feature) and Playwright (e2e/) suites
.githooks/                 # Local pre-push hook running the quality gate
```

**Dependency direction rules:**
- Blade views and Livewire/Filament components call Services or read prepared ViewModels; never put raw queries or business rules in Blade templates.
- Controllers handle HTTP binding, validation (`FormRequest`), and responses only; domain logic lives in `app/Services/`.
- `env()` is strictly forbidden outside `config/*.php`. Always read via `config(...)`, `TiqniaConfig`, or Settings classes.
- Never import `App\Http\Controllers\*` or `Illuminate\Http\Request` from `App\Services\*`, and never import `App\Services\*` from `App\Models\*` (enforced by `tests/Unit/ArchitectureTest.php`).
- Never serve files directly from `design/` or `legacy/` in production routes.

## 5. Commands
> **Local environment note:** The owner's Windows host has PHP 8.2 and no global Composer binary, whereas Laravel 13 + Spatie Translatable 6 + Pest 5 require PHP 8.4+ (we run PHP `8.6.0` per `ADR-0007`). **Always run PHP, Composer, Artisan, Pint, Larastan, and Pest inside the Docker `app` container** (`docker compose exec app ...`). On this workstation, Docker runs natively inside WSL `Ubuntu-24.04`; `./scripts/check.ps1` auto-detects native Windows Docker vs WSL Docker automatically. Node `24.22.1+` (`24.22.3` target) runs on the host or inside Docker.

```bash
# Dev environment (FrankenPHP app on :8080 + Mailpit SMTP/UI on :8025 + Vite dev)
docker compose up -d
docker compose exec app php artisan migrate --seed

# Frontend assets
npm install
npm run dev
npm run build

# Quality checks (inside app container)
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse
docker compose exec app ./vendor/bin/pest

# E2E & Accessibility (against running Docker app)
npx playwright test

# Unified local quality gate (runs all checks above + composer/npm audit)
./scripts/check.sh        # or powershell ./scripts/check.ps1 on Windows
```

## 6. How to Work
1. Work **one ROADMAP phase at a time**. Never start Phase N+1 until Phase N's test gate passes and the owner approves.
2. Plan first before editing anything that touches more than 2 files or introduces a schema/route change.
3. Build in small vertical slices (migration + model + policy + UI/admin + tests together).
4. Write tests as part of every task, never as an afterthought.
5. **Mandatory Documentation Rule (Owner Requirement):** Whenever any feature, file, configuration, dependency, or behavior is **added, modified, or deleted**, you MUST immediately record the change in [`docs/CHANGELOG.md`](docs/CHANGELOG.md), keep [`README.md`](README.md) (both Arabic & English sections) up to date, AND update all affected technical/owner docs (`docs/ROADMAP.md`, `docs/STACK.md`, `docs/ARCHITECTURE.md`, `docs/DATA-MODEL.md`, `AGENTS.md`, etc.) in the **same commit/PR**. Never end a task without updating documentation.
6. **Ask the owner before:** adding/removing any dependency, changing the stack or data model, deleting data/files, changing public URLs, running destructive commands, or touching the production VPS.
   - *Security Update Exception (Owner Directive, 2026-12-02):* When `composer audit` or `npm audit` discovers a security advisory with an available patch/minor fix, notify the owner explicitly (*"there is a security update — would you like to update?"*) and apply/verify it upon confirmation (or review in `/admin/manage-security-center`).

## 7. Definition of Done
- [ ] Unified local quality gate passes (`pint --test`, `phpstan`, `pest`, `npm run build`, `playwright`)
- [ ] Mandatory Pre-Push Security & Updates Scan (`/admin/manage-security-center` via `SecurityAuditService::runScan(true, true)`) executed on the same day/hour before pushing to GitHub, with any approved safe Composer/npm/Docker runtime updates applied, rebuilt, and verified
- [ ] New domain/UI/security behavior has tests; bug fixes start with a failing regression test
- [ ] UI verified in both Arabic (`ar` RTL) and English (`en` LTR) at mobile (`375px`) and desktop (`1440px`)
- [ ] Access control (`Policy`) defined and tested for every new model/resource
- [ ] Zero hard-coded secrets, raw arbitrary hex colors bypassing tokens, or untranslated UI strings
- [ ] [`docs/CHANGELOG.md`](docs/CHANGELOG.md), [`docs/ROADMAP.md`](docs/ROADMAP.md), and all affected docs updated in the same commit

## 8. Non-Negotiable Rules
- **Unified Frontend Link Catalog Parity:** Whenever any new public frontend route or content module is added, register it inside `app/Services/SiteLinkCatalog.php` so it is immediately selectable in Navigation menus and Page Studio links.
- **Flexible Section & Visual Page Studio Parity:** Whenever any new public content module (e.g., blog, branches, offers) is added to the website, you MUST register it across **both** the Filament Page Builder (`app/Enums/PageBlockType.php`, `app/Filament/Blocks/PageBuilderBlocks.php`, `app/Filament/Blocks/FlexibleSectionWidgets.php`, `app/Services/PageViewDataResolver.php`, `resources/views/blocks/flexible_section.blade.php`) **and** the Visual Page Studio (`PageStudio::blockCatalog()`, `PageStudio::flexWidgetCatalog()`, `PageStudio::defaultDataForBlock()`, `PageStudio::defaultDataForFlexWidget()`, and `resources/views/filament/pages/page-studio.blade.php`). Enforced permanently by `tests/Feature/PageStudioParityTest.php`.
- **Documentation Integrity:** Every completed addition, edit, or deletion MUST be logged in `docs/CHANGELOG.md` and reflected in the corresponding documentation files before finishing any task.
- **Security:** Validate all inputs server-side (`FormRequest` / Filament schemas); default-deny authorization; strictly validate dynamic theme colors/fonts against an allowlist before rendering CSS custom properties; allowlist `https://www.google.com/maps/embed` for map iframes; protect public forms with honeypot, minimum-fill timer, rate limiting, and optional Turnstile. See `docs/SECURITY.md`.
- **Code quality:** `declare(strict_types=1);` in every PHP file under `app/` and `tests/`; Larastan level 6+ clean; Pint `laravel` preset clean; keep classes and methods small and single-purpose.
- **UI, Icons & RTL:** Use Tailwind CSS logical properties (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`, `border-s-`) — NEVER physical `ml-`, `mr-`, `pl-`, `pr-`, `left-`, `right-` for directional spacing/alignment. Use `<x-ui.material-icon>` (official `google/material-design-icons` Material Symbols Outlined SVGs) for public UI icons, CSS custom properties (`--color-primary`, etc.) instead of hardcoded hex codes in templates, and follow Google HTML/CSS/JS/Shell style conventions (`google-web-standards` skill) alongside `docs/CODING-STANDARDS.md`. All public copy must go through translation keys or localized DB fields.
- **Language policy:**
  - Code, commits, PRs, code comments, and technical docs (`AGENTS.md`, `CLAUDE.md`, `README.md`, `docs/STACK.md`, `ARCHITECTURE.md`, `DATA-MODEL.md`, `DESIGN-SYSTEM.md`, `CODING-STANDARDS.md`, `TESTING.md`, `SECURITY.md`, `SEO.md`, `DEPLOYMENT.md`, `DEPLOY-RUNBOOK.md`, `docs/adr/*`): **English**.
  - Owner-facing docs (`docs/README.md`, `docs/PRD.md`, `docs/ROADMAP.md`, `docs/OPEN-QUESTIONS.md`): **Arabic**.
  - Public UI: **Arabic (`ar`) + English (`en`)**.

## 9. Git Workflow (No GitHub Actions)
- Branch naming: `phase-<n>/<short-topic>` (e.g., `phase-0/laravel-docker-setup`).
- Commits: Conventional Commits (`feat:`, `fix:`, `docs:`, `chore:`, `test:`, `refactor:`).
- Never push directly to `main` once Phase 0 branch protection is active; use branches + `.github/pull_request_template.md` and paste local `./scripts/check.sh` results.
- **Mandatory Pre-Push Security & Dependency Gate (`/admin/manage-security-center`):** Before **every** `git push` to GitHub — **automatically, without waiting for the owner to ask** — always run a full scan in `/admin/manage-security-center` (`SecurityAuditService::runScan(true, true)`) covering Composer security advisories, outdated direct Composer packages, npm packages, and Docker runtime tags (`Dockerfile` / `.nvmrc`). Verify zero advisories and ensure all safe patch/minor updates available as of that exact day and hour are applied (with owner approval when introducing major/breaking changes, new dependencies, or migrations), run `php artisan security:sync-stack-docs`, rebuild (`npm run build` / `docker compose up -d --build` when build files change), pass `./scripts/check.ps1` / `./scripts/check.sh`, and push immediately afterward.
- Pre-push hook runs the local quality gate automatically.

## 10. Never Do
- **NEVER create `.github/workflows/` (GitHub Actions) or push images to GitHub Packages (GHCR)** — explicitly prohibited by owner constraint due to GitHub Actions/Packages account issues (see [`docs/adr/0006-local-quality-gates-no-github-actions.md`](docs/adr/0006-local-quality-gates-no-github-actions.md)).
- **NEVER commit `.env`, personal emails, real customer PII, API keys, or VPS credentials.**
- **NEVER bind host ports `80` or `443` in Docker Compose** — the shared VPS already runs Traefik or Nginx Proxy Manager on 80/443.
- **NEVER run `docker system prune`, `docker volume rm`, or modify files outside `/opt/tiqnia`** on the production VPS.
- **NEVER disable lint rules, PHPStan checks, or failing tests** to force a pass.
- **NEVER change public URLs without adding HTTP 301 redirects** in `docs/SEO.md` and routes.
- **NEVER run `migrate:fresh`, `db:wipe`, or destructive DB commands** on production.
