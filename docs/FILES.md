# File & Symbol Inventory (`FILES`)

Complete, file-by-file documentation of the Tiqnia repository: what every tracked file is for, which symbols it exposes, and how the files fit together. Written for AI agents and developers who need to locate code fast without reading the whole tree.

- **Audience:** AI coding agents, developers, and the project owner (for orientation).
- **Scope:** every file tracked by Git at audit time, plus the two documents added in the same commit.
- **Maintenance rule:** whenever a file is **added, moved, renamed, or deleted**, update this document in the **same commit** (see [`AGENTS.md`](../AGENTS.md) §6 and [`CHANGELOG.md`](CHANGELOG.md)).
- **Companion docs:** [`ARCHITECTURE.md`](ARCHITECTURE.md) (how it works), [`DATA-MODEL.md`](DATA-MODEL.md) (schema & permissions), [`STACK.md`](STACK.md) (versions), [`DESIGN-SYSTEM.md`](DESIGN-SYSTEM.md) (visual rules).

---

## 1. Repository at a glance

Current tracked/workspace snapshot (**updated `2026-12-19`** after Phase 12 and Audit Remediation decomposition): **648+ tracked files** (plus newly extracted collaborators below).

| Directory | Files | Role |
|---|---|---|
| `app/` | 315 | Domain: enums, models (+ `Concerns/`), observers, policies, services (+ `PageBlocks/`, `Reports/`, `CustomerAccount/`, `StoreImport/`, `SectionExcel/`), HTTP, Filament admin (+ `Concerns/`), settings, DTOs/support |
| `resources/` | 99 | Blade views, Tailwind v4 CSS, Alpine/vanilla JS |
| `database/` | 68 | Migrations, settings migrations, seeders, factories |
| `tests/` | 55 | Pest (Unit/Feature) + Playwright/Axe (`e2e/`) |
| `docs/` | 33 | Arabic owner docs, English specs, ADRs, changelog, this inventory |
| `legacy/` | 20 | Read-only archive of the original 5-page static site |
| `config/` | 15+ | Laravel + package configs + project `tiqnia.php` |
| `lang/` | 2 | Bilingual UI dictionary (`ar/` and `en/`) |
| `scripts/` | 4 | Local quality gate (`check.sh` / `check.ps1`), Lighthouse (`lighthouse.sh`), backup & VPS update |

*(Original Phase 0 baseline was 284 files / 27,330 lines; live counts reflect Phase 12 + audit remediation as of `2026-12-19`.)*

---

## 2. How the files fit together (layer map)

```text
HTTP request
   │
   ├─ bootstrap/app.php        global middleware: NormalizeTrailingSlash (prepend) → SecurityHeaders (append)
   ├─ routes/web.php           two route sets: setLocale:ar (unprefixed) + setLocale:en (/en)
   │      └─ SetPublicLocale   sets App + LaravelLocalization locale
   │
   ├─ Controller (thin)        HomeController / PageController / ServiceController /
   │                           PortfolioController / ContactController / SitemapController / RobotsController
   │      ├─ StoreInquiryRequest   validation (+ optional Turnstile)
   │      └─ Services              ThemeCssGenerator, SiteShellData, PageViewDataResolver,
   │                               SeoMetaBuilder, JsonLdBuilder, InquirySubmissionService
   │
   ├─ ViewModels (app/Support)     SiteShellViewModel, PageViewModel, SeoViewModel (immutable DTOs)
   │
   └─ Blade                        layouts/app.blade.php + blocks/* + components/*
          └─ CSS custom properties from ThemeSettings (ThemeCssGenerator), no hardcoded hex in templates
```

Rules enforced by tests (`tests/Unit/ArchitectureTest.php`): `declare(strict_types=1)` in every `app/` file, no `env()` outside `config/`, no `dd`/`dump`/`ray`/`var_dump` left behind.

---

## 3. Repository root

| File | What it does | Key symbols / notes |
|---|---|---|
| `AGENTS.md` | Non-negotiable engineering rules: stack pins, repo layout, commands, definition of done, language policy, git workflow, prohibitions. | Read first in any session. Sections §1–§10. |
| `CLAUDE.md` | Session-start ritual, owner communication rules (Egyptian Arabic in `<div dir="rtl">`), visual/RTL verification at 375px & 1440px, ADR discipline. | Includes `@AGENTS.md`. |
| `README.md` | Owner-facing bilingual overview: project description, pinned stack, phase status, full Docker run guide, repository structure. | Arabic section first, then English. |
| `Dockerfile` | Four-stage build: `base` (FrankenPHP PHP 8.6 + extensions + tuned php.ini) → `dev` / `assets` (Node 24 + `npm ci` + `npm run build`) / `prod`. | `dunglas/frankenphp:1.14.3-php8.6-alpine`, `composer:2.11.4`, `node:24.24.0-alpine`; extensions `bcmath exif gd intl mbstring pcntl zip`; prod strips `legacy/ design/ docs/ tests/ playwright.config.ts`; opcache 192M/32531 files + JIT tracing. |
| `compose.yml` | Local dev stack: `app` (target `dev`, bind mount `.`, named `tiqnia_vendor` volume, `./docker-data:/data`, loopback `127.0.0.1:8080`), `mailpit` (`v1.34.0`, `:8025` UI, `:1025` SMTP). | Healthcheck `curl -fsS http://127.0.0.1:8080/up`. |
| `compose.prod.yml` | Production stack on the shared VPS proxy network: `prod` target, `mem_limit 512m`, `cpus 1.0`, `no-new-privileges`, `${TIQNIA_DATA_DIR:-/opt/tiqnia/data}:/data`, external `${DOCKER_PROXY_NETWORK:-proxy}`. | Never binds 80/443. |
| `composer.json` | Exact-pinned PHP dependencies (no version ranges) + dev tooling. | `laravel/framework 13.49.0`, `filament/filament 5.12.7`, `livewire/livewire 4.4.13`, `spatie/laravel-{settings,translatable,medialibrary,honeypot,sitemap}`, `lara-zeus/spatie-translatable 2.2.4`, `mcamara/laravel-localization 2.4.2`, `pestphp/pest 5.5.0`, `larastan/larastan 3.16.0`, `laravel/pint 1.33.0`. |
| `composer.lock` | Locked dependency graph (resolution of `composer.json`). | 490 KB; regenerate only with an ADR-backed dependency change. |
| `package.json` | Frontend manifest: `@fontsource` Arabic fonts, Alpine 3, Vite 8 + Tailwind 4 + Playwright/Axe. | `npm run dev`, `npm run build`, `npm run test:e2e`. |
| `package-lock.json` | Locked npm tree. | 1,514 lines. |
| `vite.config.js` | Vite build: four entries built together — `resources/css/app.css`, `resources/css/material-symbols.css` (on-demand extended Material Symbols WOFF2), `resources/css/filament-admin.css`, `resources/js/app.js`; `laravel({refresh:true})` + `tailwindcss()` plugin; ignores compiled Blade cache. | Admin CSS is loaded separately via `filament/admin-styles.blade.php`; `material-symbols.css` loads only when a page renders an extended symbol. |
| `phpstan.neon` | Larastan config: level 6 over `app`, `config`, `database`, `routes`. | Tests and `resources` are not analysed. |
| `pint.json` | Laravel Pint config: `laravel` preset only. | Runs as quality-gate step 2. |
| `phpunit.xml` | Pest/PHPUnit runner: `Unit` + `Feature` suites, fully isolated environment (`DB_DATABASE=:memory:`, array cache/mail/session, `BCRYPT_ROUNDS=4`). | Forces env via `<server>` too, to stop container-injected variables leaking into tests. |
| `playwright.config.ts` | E2E config against the running Docker app, four projects: `mobile-ar`, `mobile-en` (375×812) and `desktop-ar`, `desktop-en` (1440×900). | `baseURL` from `PLAYWRIGHT_BASE_URL`, default `http://127.0.0.1:8080`; traces on first retry. |
| `artisan` | Laravel console entry point. | `handleCommand(new ArgvInput)`. |
| `.env.example` | Documented environment template (no real secrets): Arabic-first locale, SQLite on `/data`, Mailpit SMTP, admin bootstrap values, optional Turnstile keys, Docker/proxy variables. | Copy to `.env`; `.env` is git-ignored. |
| `.editorconfig` | UTF-8, LF, final newline, 4-space PHP / 2-space Blade+JS+CSS+JSON+YAML+MD. | |
| `.gitattributes` | Forces LF for source/scripts/Docker files, CRLF for `*.ps1`, binary flags for images/fonts. | Prevents Windows line-ending churn. |
| `.gitignore` | Excludes `node_modules/`, `vendor/`, `public/build/`, Filament published assets, `public/storage`, SQLite files, `.env*`, `docker-data/`, Playwright artifacts, logs. | Keeps the placeholder `.gitignore` files inside `storage/` and `bootstrap/cache/`. |
| `.nvmrc` | Pins Node `24.24.0`. | Matches the Docker `assets` stage. |

### `.githooks/` and `.github/`

| File | What it does | Key symbols / notes |
|---|---|---|
| `.githooks/pre-push` | Runs the full local quality gate before any push: prefers `pwsh`/`powershell.exe` → `scripts/check.ps1`, otherwise `scripts/check.sh`. | Requires `git config core.hooksPath .githooks` (not set automatically on a fresh clone). |
| `.github/pull_request_template.md` | PR template: what & why, how to test, pasted local gate output, 10-item Definition-of-Done checklist (AR/EN × 375/1440, policies, validation, docs, pinned deps). | There are **no** GitHub Actions workflows, by ADR-0006. |

---

## 4. `app/` — domain layer (97 files)

### 4.1 `app/Enums/` (7 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Enums/ThemeFont.php` | Allowlisted theme font families and the CSS stack each produces. | `IbmPlexSansArabic` (`ibm_plex_sans_arabic`), `Cairo` (`cairo`); `tryFromOrDefault()`, `label()`, `cssStack()`, `options()` |
| `app/Enums/BorderRadiusStyle.php` | Allowlisted corner-radius tokens mapped to CSS length values. | `Rounded` (`1rem`), `Sharp` (`0.375rem`), `Pill` (`1.5rem`); `tryFromOrDefault()`, `label()`, `cssValue()`, `options()` |
| `app/Enums/BlockBackground.php` | Background treatment of a page-builder section + whether text must invert. | `Default`, `Muted`, `BrandGradient`, `Dark`; `isInverted()` (true for gradient/dark), `sectionClasses()`, `label()`, `options()` |
| `app/Enums/PageBlockType.php` | The 16 page-builder block types (12 core + `store_products`, `youtube_videos`, `custom_block`, `flexible_section`), each mapping to a Blade view and a translated label. | `label()`, `viewName()` → `blocks.{key}` |
| `app/Enums/NavigationLocation.php` | The three editable navigation regions. | `Header`, `FooterQuick`, `FooterServices`; `label()` (`ui.nav_location_*`), `options()` |
| `app/Enums/InquiryStatus.php` | Lead workflow states with Filament badge colours. | `New` (warning), `Contacted` (info), `Completed` (success), `Archived` (gray); `getLabel()`, `getColor()`, `options()` |
| `app/Enums/AdminNavigationGroup.php` | Sidebar grouping for the admin panel. | `Content`, `Catalog`, `Engagement`, `Settings`; `getLabel()` (`ui.admin_nav_group_*`) |
| `app/Enums/AdminPermission.php` | Closed catalog of 80 granular admin permissions across 15 module groups (CRUD, reorder, export/import, order confirm/cancel, videos, settings incl. PWA/videos/security, users) + quick role presets. | `values()`, `sanitize()`, `modules()`, `presets()`, `label()` |

### 4.2 `app/Models/` (9 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Models/User.php` | Admin user for the Filament `admin` panel with activation flag, super-admin flag, granular allowlisted `permissions`, and optional TOTP 2FA + encrypted recovery codes. | `implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar`; `canAccessPanel()` (requires `exists && is_active`); `hasPermission()`, `hasAnyPermission()`, `normalizedPermissions()`, `isLastActiveSuperAdmin()` |
| `app/Models/Page.php` | CMS page whose `sections` JSON holds the ordered blocks; protects system pages and flushes the shell cache. | `$translatable` incl. `sections`; `booted()` (blocks delete when `is_system`, flushes on save/delete); `ordered()`, `published()`, `publicUrl(string $locale)` |
| `app/Models/NavigationItem.php` | Menu/footer link; location cast to enum; cache flush on save/delete. | `$translatable = ['label']`; `visible()`, `ordered()`, `forLocation(NavigationLocation)`; `casts()` |
| `app/Models/Service.php` | Service offering with cover media (WebP) and relations to projects/FAQs. | `HasMedia`; translatable title/descriptions/features/benefits/process_steps/CTA/SEO; `projects()`, `faqs()`; `published()`, `ordered()`; collections `cover`; conversions `thumb` 400×300, `card` 720×480, `hero` 1280×720 (WebP, non-queued); `coverUrl()`, `publicUrl()` |
| `app/Models/Project.php` | Portfolio case study with category/service links, cover + gallery. | `category()`, `service()`; `published()`, `featured()`, `ordered()`; collections `cover`, `gallery`; conversions `thumb` 400×300, `card` 640×420, `hero` 1200×800; `coverUrl()`, `galleryUrls()`, `publicUrl()`; `relativeMediaUrl()` strips the host |
| `app/Models/ProjectCategory.php` | Portfolio filter taxonomy. | `$translatable = ['name']`; `projects()`; `active()`, `ordered()`; cache flush |
| `app/Models/Testimonial.php` | Client testimonial with published/featured flags. | `$translatable` author_name/role/quote; `published()`, `featured()`, `ordered()`; cache flush |
| `app/Models/Faq.php` | Question/answer, optionally attached to a service; feeds the accordion block and FAQPage JSON-LD. | `service()`; `published()`, `ordered()`; cache flush |
| `app/Models/Inquiry.php` | Contact-form lead row (consent + delivery timestamps, locale, admin notes). | `casts()`: `status` → `InquiryStatus`, `email_sent_at`, `consent_accepted_at`; no relations, no media, no cache hooks (never public) |

### 4.3 `app/Policies/` (9 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Policies/Concerns/AuthorizesAdminCrud.php` | Shared default-deny granular CRUD trait: maps `viewAny`/`view`/`create`/`update`/`delete`/`deleteAny`/`reorder` to `{prefix}.{action}` via `User::hasPermission()`. | abstract `permissionPrefix()`; `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `reorder` |
| `app/Policies/PagePolicy.php` | Granular `pages.*` authorization; single delete always refused for `is_system` pages. | `use AuthorizesAdminCrud` (`pages`), `delete()` blocks `is_system` |
| `app/Policies/InquiryPolicy.php` | Granular `inquiries.*` authorization; panel create and reorder always denied. | `use AuthorizesAdminCrud` (`inquiries`); `create()` → false, `reorder()` → false |
| `app/Policies/NavigationItemPolicy.php` | Granular `navigation.*` authorization including reorder. | `use AuthorizesAdminCrud` (`navigation`) |
| `app/Policies/OrderPolicy.php` | Granular `orders.*` authorization including custom `confirm()` and `cancel()` abilities; reorder denied. | `use AuthorizesAdminCrud` (`orders`); `confirm()`, `cancel()`, `reorder()` → false |
| `app/Policies/OrderItemPolicy.php` | Granular `orders.view`/`orders.update` authorization via parent order; create/delete/reorder always denied. | `use AuthorizesAdminCrud` (`orders`) |
| `app/Policies/UserPolicy.php` | Granular `users.*` authorization with anti-escalation and lockout guards (no self-delete, no non-super-admin edits on super-admins, no deleting last active super-admin). | `viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `reorder()` → false |
| `app/Policies/ServicePolicy.php`, `ProjectPolicy.php`, `ProjectCategoryPolicy.php`, `TestimonialPolicy.php`, `FaqPolicy.php`, `ProductPolicy.php`, `ProductCategoryPolicy.php` | Granular module-scoped CRUD policies. | `use AuthorizesAdminCrud` with module `permissionPrefix()` |

### 4.4 `app/Providers/` (2 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Providers/AppServiceProvider.php` | Registers the `inquiries` rate limiter: 5 requests / 10 minutes per IP with a JSON-or-redirect 429 response. | `RateLimiter::for('inquiries')`, `Limit::perMinutes(10, 5)->by($request->ip())`, message `ui.contact_rate_limited` |
| `app/Providers/Filament/AdminPanelProvider.php` | Configures the single `admin` panel at `/admin`. | Brand `تقنية / Tiqnia`, `#3D4199` primary, `ThemeMode::Light` default, dark mode support, full content width, groups from `AdminNavigationGroup`, `SpatieTranslatablePlugin` (`ar,en`), render hooks (`STYLES_AFTER` → `filament.admin-styles`, `USER_MENU_BEFORE` → `filament.topbar-theme-switcher`), auto-discovery of resources/pages/widgets, standard middleware + `Authenticate` |

### 4.5 `app/Filament/` (37 files)

#### Blocks and support

| File | What it does | Key symbols |
|---|---|---|
| `app/Filament/Blocks/PageBuilderBlocks.php` | Factory returning the 12 `Block` definitions used by `Builder::make('sections')`. Every block starts with `commonControls()` (`is_visible`, `background`, `anchor_id`). | `all()`, `commonControls()`, `iconOptions()` (allowlisted Material Symbols keys, also used by `ServiceResource`), one private method per block |
| `app/Filament/Support/SortableColumns.php` | Shared drag-sort helper: single prominent reorder button, cache flush after reordering, reusable inline `sort_order` input/column. | `configureTable()`, `formInput()`, `tableColumn()` (disabled when `auth()->user()?->can('update', $record)` fails); `SiteShellData::flushCache()` |

#### Settings pages

| File | What it does | Key symbols |
|---|---|---|
| `app/Filament/Pages/ManageGeneralSettings.php` | Edits `GeneralSettings` in three tabs: Identity (company name/tagline/logo/favicon uploads), Contact (phone, WhatsApp, address, hours, sanitized map URL), Social CTA (FAB/mobile-bar toggles, validated social links). | `SettingsPage`; `afterSave()` → `SiteShellData::flushCache()`; `MapUrlSanitizer`, `SafeUrlValidator` |
| `app/Filament/Pages/ManageThemeSettings.php` | Edits `ThemeSettings`: five `ColorPicker`s (hex-regex required), font and radius selects, dark-mode toggle. | `afterSave()` → cache flush so CSS variables regenerate |
| `app/Filament/Pages/ManageNotificationSettings.php` | Edits `NotificationSettings`: recipient, CC tags, subject prefix, auto-reply toggle + bilingual subject/body; header action sends a test email. | `getHeaderActions()` → `sendTestEmail`; `TestNotificationMail`; `Notification::make()` |
| `app/Filament/Pages/ManageStoreSettings.php` | 4-tab Storefront Command Center editing `StoreSettings`: operations (delivery fee, low-stock threshold, cart/WhatsApp toggles), hero & categories (copy, search, trust badges, hide empty), filters & price presets (sidebar toggle/position, reorderable/toggleable `filter_blocks`, `price_presets`), and grid/cards (per-page, columns, default sort, card/placeholder styles, badges, related products). | `SettingsPage`; `canAccess()` (`settings.store.manage`); `afterSave()` → cache flush |
| `app/Filament/Pages/ManagePwaSettings.php` | Edits `PwaSettings`: master toggle, install button visibility, `/admin` PWA toggle, display mode, bilingual app/short names & descriptions, optional Hex theme/background colors. | `SettingsPage`; `canAccess()` (`settings.pwa.manage`); `afterSave()` → cache flush |
| `app/Filament/Pages/ImportStoreInventory.php` | Unified admin-only Excel/CSV Import & Export Hub for products and categories (export, blank templates, interactive diff preview, selective single-use confirm). | `canAccess()` (`ProductPolicy::viewAny`), `exportProducts`, `downloadProductsTemplate`, `exportCategories`, `downloadCategoriesTemplate`, `importProductsAction`, `importCategoriesAction`, `confirmSelected` |

#### Resources (8 resource classes + 23 page classes)

| File | What it does | Key symbols |
|---|---|---|
| `app/Filament/Resources/PageResource.php` | Page CRUD with the only `Builder`: content tab (title, slug disabled for system pages, publish controls, sort order, `Builder` with the 12 blocks, cloneable/reorderable) + SEO tab; table has a preview action. | `Translatable`; builder `Builder::make('sections')`; `preview` action opens `publicUrl(locale)?preview=1`; `DeleteAction` hidden for system pages |
| `app/Filament/Resources/ServiceResource.php` | Service CRUD: details tab (title, slug, icon, CTA label, publish, sort order, short/full description, features, benefits, process steps, cover upload) + SEO tab; sortable table with `viewPublic` action. | `SpatieMediaLibraryFileUpload` (`cover`), `SpatieMediaLibraryImageColumn` (`thumb`), `SortableColumns` |
| `app/Filament/Resources/ProjectResource.php` | Project CRUD: details (category/service selects, location, year, publish/featured/sample toggles, challenge/solution/results) + media (cover, gallery max 8, reorderable); filters by category and sample state. | `SelectFilter` (category), `TernaryFilter` (is_sample), `SpatieMediaLibraryFileUpload` (`cover`,`gallery`) |
| `app/Filament/Resources/ProjectCategoryResource.php` | Small taxonomy CRUD. | name, slug, `is_active`, sort order, `projects_count` |
| `app/Filament/Resources/TestimonialResource.php` | Testimonial CRUD. | author/role/rating (1–5)/quote, published + featured toggles, sort order |
| `app/Filament/Resources/FaqResource.php` | FAQ CRUD, optionally linked to a service. | service select, question/answer, published toggle, sort order |
| `app/Filament/Resources/NavigationItemResource.php` | Navigation CRUD with location select and URL safety validation. | `SafeUrlValidator::isSafeNavigationUrl()` closure rule; `SelectFilter` on location |
| `app/Filament/Resources/InquiryResource.php` | Read-and-triage lead inbox: read-only detail section + editable status/notes section; badge counts new leads (permission-gated). | `canCreate()` false; `getNavigationBadge()` (new count), `getNavigationBadgeColor()` = warning |
| `app/Filament/Resources/UserResource.php` | Full admin user CRUD with activation toggle, super-admin flag, quick permission presets, per-module `CheckboxList` permission matrix, and anti-escalation sanitization. | `UserResource`, `ListUsers`, `CreateUser`, `EditUser` |
| `*/Pages/List*.php`, `Create*.php`, `Edit*.php` (23 files) | Thin Filament page classes; see the per-file table below. | `ListRecords` / `CreateRecord` / `EditRecord` |

#### Resource page classes (23)

All are thin subclasses whose form/table comes from the parent resource; the only differences are the header actions and, where noted, query tabs.

| File | Behaviour |
|---|---|
| `app/Filament/Resources/PageResource/Pages/ListPages.php` | List + `LocaleSwitcher` and `CreateAction`. |
| `app/Filament/Resources/PageResource/Pages/CreatePage.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/PageResource/Pages/EditPage.php` | Edit + `LocaleSwitcher`, `preview` action (`?preview=1`), `DeleteAction` hidden for system pages; `mutateFormDataBeforeFill()` coerces `sections` to an array. |
| `app/Filament/Resources/ServiceResource/Pages/ListServices.php` | List + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/ServiceResource/Pages/CreateService.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/ServiceResource/Pages/EditService.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/ProjectResource/Pages/ListProjects.php` | List + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/ProjectResource/Pages/CreateProject.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/ProjectResource/Pages/EditProject.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/ProjectCategoryResource/Pages/ListProjectCategories.php` | List + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/ProjectCategoryResource/Pages/CreateProjectCategory.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/ProjectCategoryResource/Pages/EditProjectCategory.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/TestimonialResource/Pages/ListTestimonials.php` | List + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/TestimonialResource/Pages/CreateTestimonial.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/TestimonialResource/Pages/EditTestimonial.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/FaqResource/Pages/ListFaqs.php` | List + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/FaqResource/Pages/CreateFaq.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/FaqResource/Pages/EditFaq.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/NavigationItemResource/Pages/ListNavigationItems.php` | List + location tabs (`all`, `header`, `footer_quick`, `footer_services`) + `LocaleSwitcher` + `CreateAction`. |
| `app/Filament/Resources/NavigationItemResource/Pages/CreateNavigationItem.php` | Create + `LocaleSwitcher`. |
| `app/Filament/Resources/NavigationItemResource/Pages/EditNavigationItem.php` | Edit + `LocaleSwitcher` + `DeleteAction`. |
| `app/Filament/Resources/InquiryResource/Pages/ListInquiries.php` | List + status tabs (`all`, `new` with warning badge, `contacted`, `completed`, `archived`); no locale switcher, no create. |
| `app/Filament/Resources/InquiryResource/Pages/EditInquiry.php` | Edit + `DeleteAction` only (leads are single-locale). |

#### Widget

| File | What it does | Key symbols |
|---|---|---|
| `app/Filament/Widgets/TiqniaOverviewWidget.php` | Dashboard stats: new inquiries (warning when > 0), published vs total pages, published services, published/featured projects — each linking to its resource. | `StatsOverviewWidget::getStats()`, `Stat::make()->description()->descriptionIcon()->color()->url()` |

### 4.6 `app/Http/` (12 files)

#### Controllers

| File | What it does | Key symbols |
|---|---|---|
| `app/Http/Controllers/Controller.php` | Empty abstract base; provides the shared locale resolver. | `resolveLocale()` (validates against `TiqniaConfig::locales()`) |
| `app/Http/Controllers/HomeController.php` | Serves `/` and `/en`: cached published `home` page → `page` view; `?preview=1` requires an authorized admin; falls back to static `home` view when no page exists. | `index()`; `PageViewDataResolver::resolvePublishedBySlug()`; guards with `Schema::hasTable('pages')` |
| `app/Http/Controllers/PageController.php` | Serves `/{slug}`: `home` 301-redirects to `/`, published pages render, drafts 404 unless an authorized admin previews. | `show()`; `Page::publicUrl()` |
| `app/Http/Controllers/ServiceController.php` | Catalog and detail pages for services with 30-minute cached DTOs, related projects, FAQs and Service/Breadcrumb/FAQ JSON-LD. | `index()`, `show()`, `splitLines()`; cache keys `tiqnia.services_index_dto`, `tiqnia.service_slugs`, `tiqnia.service_show_dto` |
| `app/Http/Controllers/PortfolioController.php` | Portfolio index with `?category=` filter and project case-study pages, cached DTOs, related projects, Breadcrumb JSON-LD. | `index()`, `show()`; cache keys `tiqnia.portfolio_catalog_dto`, `tiqnia.project_slugs`, `tiqnia.project_show_dto` |
| `app/Http/Controllers/ContactController.php` | Contact page (services + FAQs, `?service=` prefill, Turnstile site key) and form submission delegating to the inquiry service. | `show()`, `store()`; flash `contact_success`; `StoreInquiryRequest` |
| `app/Http/Controllers/SitemapController.php` | Bilingual `/sitemap.xml` with `hreflang` alternates, cached 6 h and versioned by content changes. | `__invoke()`, `CACHE_VERSION_KEY`, `buildXml()`, `Spatie\Sitemap\Sitemap` |
| `app/Http/Controllers/RobotsController.php` | Dynamic `/robots.txt` disallowing `/admin` and `/livewire`, pointing at the sitemap. | `__invoke()`, `SeoMetaBuilder::resolveOrigin()` |
| `app/Http/Controllers/PwaManifestController.php` | Serves dynamic bilingual `application/manifest+json` at `/manifest.webmanifest` and `/en/manifest.webmanifest` (returns 404 when PWA disabled). | `show(string $locale)` |
| `app/Http/Controllers/OfflineController.php` | Serves bilingual `noindex` offline fallback pages (`/offline` and `/en/offline`). | `__invoke(Request)` |

#### Middleware

| File | What it does | Key symbols |
|---|---|---|
| `app/Http/Middleware/SetPublicLocale.php` | Route-group middleware (`setLocale:ar|en`) setting both the app and package locale. | `handle()` → `App::setLocale()` + `LaravelLocalization::setLocale()` |
| `app/Http/Middleware/NormalizeTrailingSlash.php` | 301-redirects non-root GET/HEAD paths ending in `/`, skipping `admin` and `livewire`. | `handle()`; global, prepended |
| `app/Http/Middleware/SecurityHeaders.php` | Adds CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS, and `X-Robots-Tag: noindex` for admin/livewire/404/preview. | `buildCsp(bool $allowUnsafeEval)`; global, appended |

#### Request

| File | What it does | Key symbols |
|---|---|---|
| `app/Http/Requests/StoreInquiryRequest.php` | Validates the public contact form (name 2–120, phone 7–25 allowed chars, optional email, service slug pattern, message 10–2000, accepted consent) and optionally verifies Turnstile. | `rules()`, `messages()`, `withValidator()` → `TurnstileVerifier::verify()`; `authorize()` always true |

### 4.7 `app/Services/` (10 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Services/ThemeCssGenerator.php` | Converts validated theme settings into `:root { --color-* , --font-sans, --radius-card }`, deriving hover/dark/tint tokens and darkening until WCAG contrast passes. | `generate()`, `generateFromRaw()`, `sanitizeHex()`; `DEFAULT_PRIMARY #3D4199`, `DEFAULT_SECONDARY #1C84C3`, `DEFAULT_ACCENT #E8458F` |
| `app/Services/MapUrlSanitizer.php` | Allowlists map embeds to `https://www.google.com/maps/embed…`. | `isValid()`, `sanitize()`; rejects scripts, quotes, control chars, other hosts |
| `app/Services/SafeUrlValidator.php` | URL-safety gate for navigation, social and CTA links. | `isSafeNavigationUrl()` (anchors + root-relative, rejects `//host`), `isSafeExternalUrl()` (http/https only) |
| `app/Services/HoneypotSpamResponder.php` | Silently discards honeypot/timer spam: 422 JSON or redirect back with errors. | `implements Spatie\Honeypot\SpamResponder`; `respond()`; wired via `config/honeypot.php` |
| `app/Services/InquirySubmissionService.php` | Single business path for a lead: persist first, then notification mail (+ optional auto-reply); mail failures are logged without PII and never lose the lead. | `submit()`, `dispatchNotification()`, `dispatchAutoReply()`; `InquiryStatus::New` |
- `app/Services/MailConfigManager.php` — Lazily applies admin-configured encrypted SMTP settings from `NotificationSettings` to Laravel runtime mail config without querying DB on public pages.
- `app/Services/SectionExcelService.php` — Independent per-section bilingual + SEO Excel (.xlsx/.csv) export and import for Services, Projects, Project Categories, Pages (metadata/SEO only), FAQs, Testimonials, and Navigation Items.
- `app/Filament/Support/SectionExcelActions.php` — Reusable Filament header actions wiring per-section Export/Import Excel buttons.
- `app/Filament/Pages/SectionExcelWorkspace.php` + `resources/views/filament/pages/section-excel-workspace.blade.php` — Full-page Export Preview & Import Diff Comparison workspace matching ImportStoreInventory across all 9 CMS & Store sections.
| `app/Services/TurnstileVerifier.php` | Optional Cloudflare Turnstile verification (fail-closed). | `isConfigured()`, `verify($token, $remoteIp)`; `challenges.cloudflare.com/turnstile/v0/siteverify`, 5 s timeout |
| `app/Services/JsonLdBuilder.php` | Builds schema.org payloads: `LocalBusiness`/`ProfessionalService`, `Service`, `BreadcrumbList`, `FAQPage`, page-level composition, XSS-safe encoding. | `localBusiness()`, `service()`, `serviceData()`, `breadcrumbList()`, `faqPage()`, `pageSchemas()`, `encode()` |
| `app/Services/PageViewDataResolver.php` | Block rendering dispatcher (`~408 lines`): normalizes translatable data, drops unknown/hidden blocks, hides empty testimonials, caches published view models, and delegates to `PageBlocks/{BlockValueSanitizer, CoreContentBlockResolver, FlexibleSectionBlockResolver, CatalogAndMediaBlockResolver}`. | `resolve()`, `resolvePublishedHomepage()`, `resolvePublishedBySlug()`, `resolveHomepageSlug()` |
| `app/Services/SeoMetaBuilder.php` | Builds titles, descriptions, canonical, ar/en/x-default alternates, Open Graph/Twitter values and JSON-LD script strings. | `build()`, `resolveOrigin()`; `DEFAULT_OG_IMAGE_PATH = /images/brand/og-default.png` (1200×630); title precedence SEO title → `page | company` → `company | tagline` |
| `app/Services/SiteShellData.php` | Builds (and caches 30 min per locale) the shared shell: nav links with `isCurrent`, locale switcher URL, `tel:`/`wa.me` hrefs, sanitized map, logo/favicon, theme CSS, social links. | `build()`, contentVersion(), flushCache(), resolvePayload(), resolveNavigationItems(); keys `tiqnia.site_shell.{locale}`, `tiqnia.content.version` |
| `app/Services/SeoMetaBuilder.php` / `SiteShellData::flushCache()` | Cache invalidation contract: `flushCache()` forgets the shell and bumps both sitemap and content versions so all downstream keys rotate. | Called by every content model `saved`/`deleted` hook and every settings `afterSave()` |
| `app/Services/StoreInventoryExcelService.php` | POS-compatible `.xlsx`/`.csv` inventory export, template download, and two-step diff review + selective transactional confirm (9 POS columns + legacy 9-column auto-detection, auto-creates missing categories). | `HEADERS`, `LEGACY_HEADERS`, `review()`, `confirm()`, `export()`, `downloadTemplate()` |
| `app/Services/ProductCategoryExcelService.php` | POS-compatible `.xlsx`/`.csv` category export, template download, and two-step diff review + selective transactional confirm (2 POS columns + legacy 5-column auto-detection, safe duplicate skipping). | `HEADERS`, `LEGACY_HEADERS`, `review()`, `confirm()`, `export()`, `downloadTemplate()` |
| `app/Services/PwaManifestBuilder.php` | Builds validated bilingual W3C Web App Manifest payloads (`id: "/"`, `scope: "/"`, sanitized Hex colors, 4 icons, 3 localized shortcuts). | `ALLOWED_DISPLAY_MODES`, `build()`, `resolveThemeColor()`, `resolveBackgroundColor()` |
| `app/Services/ProductPlaceholderResolver.php` | Resolves 17 category-aware placeholder vector archetypes, Material icons, admin `options()`, and manual product/category overrides for products without uploaded images. | `archetypeKeys()`, `sanitizeArchetype()`, `options()`, `labelFor()`, `forProduct()`, `iconForCategory()`, `resolve()` |
| `app/Services/StoreCatalogFilterService.php` | SQL-backed smart storefront filtering (`parseFilterValues()` free of HTTP `Request`, `applyFiltersToQuery()` via SQLite `json_extract` + `ESCAPE '!'`, compact `cachedFacetSummary()` via `chunkById(200)` + SQL `GROUP BY`/`MIN`/`MAX`, 32-brand detection, active filter chips). | `parseFilterValues()`, `applyFiltersToQuery()`, `detectBrandForProduct()`, `detectBrandSlug()`, `analyze()`, `buildUrl()` |
| `app/Services/StoreMediaZipService.php` | Secure bulk `.zip` import (matched by SKU/slug/name with zip-bomb, path-traversal, and real MIME `getimagesize()` checks) and `.zip` export for all product & category store images. | `importProductImages()`, `importCategoryImages()`, `exportAllImages()` |

### 4.8 `app/Settings/` (5 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Settings/GeneralSettings.php` | `general` group: company name/tagline, phone, WhatsApp, address, hours, map URL, social links, logo/favicon paths, FAB/mobile-bar toggles. | `localizedValue(array, string $locale)` fallback chain; `group()` |
| `app/Settings/ThemeSettings.php` | `theme` group: five colours, font, radius style, dark-mode toggle. | `group()`; consumed by `ThemeCssGenerator` |
| `app/Settings/NotificationSettings.php` | `notifications` group: recipient, CC list, subject prefix, auto-reply switch + bilingual copy. | `group()`; consumed by `InquirySubmissionService` and the mailables |
| `app/Settings/StoreSettings.php` | `store` group: delivery fees, `low_stock_threshold`, `coupon_code_prefix` (`resolvedCouponPrefix()`), storefront layout/hero/sidebar/filter-block controls, cart & WhatsApp toggles, and pagination defaults. | `group()`, `resolvedCouponPrefix()`, `resolvedDesktopColumns()`, `activeFilterBlocks()` |
| `app/Settings/PwaSettings.php` | `pwa` group: activation toggles (`enabled`, `enable_install_button`, `enable_admin_pwa`), `display`, bilingual `app_name`/`short_name`/`description`, optional Hex `theme_color`/`background_color`. | `group()`, `localizedValue()` |

### 4.9 `app/Support/` (4 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Support/TiqniaConfig.php` | Typed reader for every `config('tiqnia.*')` value; the only allowed access path besides `config()` itself. | `domain()`, `timezone()`, `defaultLocale()`, `locales()`, `adminName()`, `adminEmail()`, `adminPassword()`, `notificationRecipientEmail()`, `turnstileSiteKey()`, `turnstileSecretKey()` |
| `app/Support/SiteShellViewModel.php` | Immutable DTO for the layout shell (identity, contact links, social links, nav groups, theme CSS, locale switch, toggles). | 24 promoted readonly properties; built by `SiteShellData::build()` |
| `app/Support/PageViewModel.php` | Immutable DTO for one rendered page: identity, SEO overrides, preview state, normalized sections. | `slug`, `title`, `seoTitle`, `seoDescription`, `isPublished`, `isPreview`, `sections[]` (`type`, `view`, `background`, `anchorId`, `data`) |
| `app/Support/SeoViewModel.php` | Immutable DTO for all meta/OG values and pre-encoded JSON-LD scripts. | canonical/alternates/`og*` fields, `jsonLdScripts[]` |
| `app/Support/SpreadsheetFileReader.php` | Shared `.xlsx`/`.csv` reader (UTF-8 BOM stripping, Windows-1256 fallback, auto delimiter detection) and styled RTL `.xlsx` export streamer. | `assertValidFile()`, `readAllRows()`, `normalizeHeader()`, `streamXlsx()` |

### 4.10 `app/Mail/` (3 files)

| File | What it does | Key symbols |
|---|---|---|
| `app/Mail/InquiryNotificationMail.php` | Internal lead alert to the owner with a deep link to the lead in Filament. | `envelope()` (prefix fallback `[Tiqnia Lead]`), `content()` (`emails.inquiry-notification`) |
| `app/Mail/InquiryAutoReplyMail.php` | Customer acknowledgement using the editable per-locale subject/body. | `content()` (`emails.inquiry-auto-reply` with `bodyText`, `isRtl`) |
| `app/Mail/TestNotificationMail.php` | Diagnostic SMTP check triggered from the settings page. | `content()` (`emails.test-notification`, `sentAt`) |

### 4.11 `app/Console/`

| File | What it does | Key symbols |
|---|---|---|
| `app/Console/Commands/PruneOldInquiriesCommand.php` | Deletes inquiries older than N months to honour PDPL retention; `--months` clamped to `max(1, …)`. | `inquiries:prune {--months=24}`; hard bulk delete (no archive state) |
| `app/Console/Commands/AnonymizeOldOrdersCommand.php` | Redacts customer PII (`customer_name`, `customer_phone`, `customer_email`, `delivery_address`) on closed (`delivered`/`cancelled`) store orders older than N months while preserving accounting totals. | `orders:anonymize-old {--months=36} {--dry-run}`; scheduled monthly in `routes/console.php` |

---

## 5. `bootstrap/`, `routes/` (5 files)

| File | What it does | Key symbols |
|---|---|---|
| `bootstrap/app.php` | Application bootstrap: web/console routing, `/up` health check, trusted proxies (`127.0.0.1`, `::1`, `10/8`, `172.16/12`, `192.168/16`), global middleware, alias registration, JSON error rendering. | `withRouting(health: '/up')`, `trustProxies()`, `prepend(NormalizeTrailingSlash)`, `append(SecurityHeaders)`; aliases `setLocale`, `localize`, `localizationRedirect`, `localeViewPath` |
| `bootstrap/providers.php` | Provider manifest: `AppServiceProvider` + `AdminPanelProvider` only. | Everything else is package auto-discovery |
| `routes/web.php` | All public routing, hand-written: sitemap, robots, 5 legacy `.html` 301s (+ `/en` mirrors), `/ar/*` → `/` 301, then the same public set twice (unprefixed `ar`, `/en` prefix). | `public.*` and `public.en.*` names; `POST /contact` uses `ProtectAgainstSpam` + `throttle:inquiries`; `/{slug}` excludes `admin`, `up`, `livewire`, `storage`, `en`, `ar` |
| `routes/console.php` | Scheduled Artisan commands: daily PDPL `inquiries:prune` (`03:00`), monthly PDPL `orders:anonymize-old` (1st at `03:30`), and daily `security:audit` (`04:00`), all `withoutOverlapping()`. | `Schedule::command('inquiries:prune')`, `Schedule::command('orders:anonymize-old')`, `Schedule::command('security:audit')` |
| `bootstrap/cache/.gitignore` | Keeps the compiled-cache directory in Git while ignoring its contents. | — |

### Route map

| Method | Arabic URI | English URI | Name | Handler |
|---|---|---|---|---|
| GET | `/sitemap.xml` | same | `seo.sitemap` | `SitemapController::__invoke` |
| GET | `/robots.txt` | same | `seo.robots` | `RobotsController::__invoke` |
| GET | `/index.html` → 301 `/` | `/en/index.html` → 301 `/en` | — | closure |
| GET | `/about.html` → 301 `/about` | `/en/about.html` → 301 `/en/about` | — | closure |
| GET | `/services.html` → 301 `/services` | `/en/services.html` → 301 `/en/services` | — | closure |
| GET | `/portfolio.html` → 301 `/portfolio` | `/en/portfolio.html` → 301 `/en/portfolio` | — | closure |
| GET | `/contact.html` → 301 `/contact` | `/en/contact.html` → 301 `/en/contact` | — | closure |
| GET | `/ar/{any?}` → 301 `/{any}` | — | `public.ar.redirect` | closure |
| GET | `/` | `/en` | `public.home` / `public.en.home` | `HomeController@index` |
| GET | `/services` | `/en/services` | `public.services.index` / `public.en.services.index` | `ServiceController@index` |
| GET | `/services/{slug}` | `/en/services/{slug}` | `public.services.show` / `public.en.services.show` | `ServiceController@show` |
| GET | `/portfolio` | `/en/portfolio` | `public.portfolio.index` / `public.en.portfolio.index` | `PortfolioController@index` |
| GET | `/portfolio/{slug}` | `/en/portfolio/{slug}` | `public.portfolio.show` / `public.en.portfolio.show` | `PortfolioController@show` |
| GET | `/contact` | `/en/contact` | `public.contact.show` / `public.en.contact.show` | `ContactController@show` |
| POST | `/contact` | `/en/contact` | `public.contact.store` / `public.en.contact.store` | `ContactController@store` |
| GET | `/{slug}` | `/en/{slug}` | `public.page` / `public.en.page` | `PageController@show` |

Plus framework routes: `GET /up` (health) and the Filament panel under `/admin`.

---

## 6. `config/` (15 files)

| File | What it does | Project-specific changes |
|---|---|---|
| `config/tiqnia.php` | Single source of Tiqnia runtime values (domain, timezone, default locale, locales, admin bootstrap, notification recipient, Turnstile keys). | **Project file.** Read only via `TiqniaConfig`. |
| `config/database.php` | Connections, default `sqlite`. | SQLite tuned: `busy_timeout` 5000, `journal_mode` WAL, `synchronous` NORMAL, `transaction_mode` DEFERRED. |
| `config/filesystems.php` | Disks and links. | `public` root and link target driven by `TIQNIA_PUBLIC_STORAGE_PATH` so uploads survive rebuilds. |
| `config/logging.php` | Log channels. | `single`/`daily`/`monthly` paths from `TIQNIA_LOG_PATH`. |
| `config/laravellocalization.php` | `mcamara/laravel-localization` settings. | Trimmed to `ar` + `en`; `hideDefaultLocaleInURL` true; ignores `admin`, `livewire`, `up`, `skipped`. |
| `config/media-library.php` | `spatie/laravel-medialibrary`. | Disk `public`, max 8 MB, GD + WebP generator, non-queued conversions, lazy loading, responsive images on. |
| `config/honeypot.php` | `spatie/laravel-honeypot`. | Field `company_website`, 3-second minimum fill, custom `HoneypotSpamResponder`. |
| `config/settings.php` | `spatie/laravel-settings`. | Registers all settings classes; migrations in `database/settings`; cache disabled. |
| `config/livewire.php` | `livewire/livewire` runtime config. | Raises `temporary_file_upload.rules` to `['required', 'file', 'max:56320']` (55 MB) and `max_upload_time` to `10` min for 50 MB bulk store ZIP uploads. |
| `config/app.php` | Framework defaults. | **Stock** — `timezone` remains `'UTC'`, `locale` env default `en`. |
| `config/auth.php` | Guard/provider definitions. | Stock; `web` guard with `App\Models\User` (used by Filament login). |
| `config/cache.php` | Cache stores. | Stock; all 30-minute DTO caches use the configured store. |
| `config/mail.php` | Mailers. | Stock; Mailpit locally, SMTP in production. |
| `config/queue.php` | Queue connections. | Stock; nothing queued (mail is sent synchronously). |
| `config/services.php` | Third-party credentials. | Stock. Turnstile keys deliberately live in `tiqnia.php` instead. |
| `config/session.php` | Session driver/cookie. | Stock; `database` driver. |

---

## 7. `lang/` (2 files)

| File | What it does | Key symbols |
|---|---|---|
| `lang/ar/ui.php` | Arabic (default, RTL) UI dictionary — flat array, **305 keys**. Prefix families: `admin_*` (178), `contact_*` (28), `block_*` (12), `error_*` (7), `portfolio_*` (7), `service_*` (6), `carousel_*` (5), `project_*` (5), `services_*` (5), `inquiry_*` (4), `bg_*` (4), `track_*` (4), `nav_*` (3), `validation_*` (3), `toggle_*` (3), plus singletons (`site_name`, `tagline`, `call_now`, `skip_to_content`, …). | Accessed as `__('ui.*')`. |
| `lang/en/ui.php` | English (LTR) mirror with the **same 305 keys** (no missing/extra keys). | Also holds the inverse switcher labels (`switch_language` = `العربية`). |

---

## 8. `database/` (23 files)

### 8.1 Migrations (14)

| File | Table(s) and notable columns |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users` (name, email unique, password, `email_verified_at`), `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table.php` | `cache` (key, value, expiration), `cache_locks` |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` (provisioned, idle) |
| `2026_11_21_000001_create_settings_table.php` | `settings` (group, name, locked, payload json; unique group+name) — Spatie repository |
| `2026_11_21_000002_create_navigation_items_table.php` | `navigation_items` (location, label json, url, open_in_new_tab, is_cta, is_visible, sort_order; index location+is_visible+sort_order) |
| `2026_11_21_000003_create_pages_table.php` | `pages` (slug unique, title json, sections json, seo_title/seo_description json, is_system, is_published, published_at) |
| `2026_11_21_000004_create_media_table.php` | `media` (morphs, uuid, collection_name, conversions/responsive_images json, order_column) — Media Library |
| `2026_11_21_000005_add_sort_order_to_pages_table.php` | Adds `pages.sort_order` + index and backfills existing rows at 10, 20, 30… |
| `2026_11_21_000006_create_services_table.php` | `services` (slug unique, title/descriptions json, icon, features/benefits/process_steps json, cta_label, SEO, is_published, sort_order) |
| `2026_11_21_000007_create_project_categories_table.php` | `project_categories` (slug unique, name json, sort_order, is_active) |
| `2026_11_21_000008_create_projects_table.php` | `projects` (category FK restrict, service FK nullOnDelete, slug, summary, challenge/solution/results/location, completed_year, is_sample, is_featured, is_published, sort_order) |
| `2026_11_21_000009_create_testimonials_table.php` | `testimonials` (author_name/role json, quote json, rating 1–5, is_featured, is_published, sort_order) |
| `2026_11_21_000010_create_faqs_table.php` | `faqs` (service FK nullOnDelete, question/answer json, is_published, sort_order) |
| `2026_11_21_000011_create_inquiries_table.php` | `inquiries` (name 120, phone 30, email 150 null, service_slug 80 null, message, locale, status default `new`, admin_notes, email_sent_at, consent_accepted_at NOT NULL; indexes on status+created_at, created_at) |
| `2026_11_22_000001_create_product_categories_table.php` | `product_categories` (slug unique, name json, sort_order, is_active) |
| `2026_11_22_000002_create_products_table.php` | `products` (category FK restrict, slug unique, barcode indexed, name/description json, sale_price/cost_price piasters, stock_quantity signed, internal_note, is_featured, is_published, sort_order) |
| `2026_11_22_000003_create_orders_table.php` | `orders` (reference unique, customer_name/phone, delivery_address, fulfilment, status, subtotal/delivery_fee/total piasters, admin_notes, locale, consent_accepted_at, stock_restored_at) |
| `2026_11_22_000004_create_order_items_table.php` | `order_items` (order FK cascade, product FK restrict, product_name, product_slug, quantity, unit_price, line_total) |
| `2026_11_25_000001_add_pos_fields_to_products_table.php` | Adds admin-only `min_stock` (unsigned int nullable) and `track_serial` (boolean default false) to `products` for POS `.xlsx`/`.csv` round-tripping |
| `2026_11_25_000002_add_access_control_to_users_table.php` | Adds `is_active` (default `true`), `is_super_admin` (default `false`, backfills existing users to `true`), and `permissions` (JSON nullable) to `users` |

### 8.2 Settings migrations (3)

| File | Seeds |
|---|---|
| `database/settings/2026_11_21_000101_create_general_settings.php` | Real company data: `تقنية`/`Tiqnia`, phone `01055465603`, WhatsApp `201055465603`, Tahta address, 10:00–22:00 except Friday, FAB + mobile bar on. `up()` only. |
| `database/settings/2026_11_21_000102_create_theme_settings.php` | Palette `#3D4199` / `#1C84C3` / `#E8458F` / `#F8FAFC` / `#0F172A`, font enum `IbmPlexSansArabic`, radius `Rounded`, dark toggle off. |
| `database/settings/2026_11_21_000103_create_notification_settings.php` | Recipient from `TiqniaConfig`, empty CC, prefix `[Tiqnia Lead]`, auto-reply on with AR/EN subject and body. |
| `database/settings/2026_11_24_000104_create_store_settings.php` | Store defaults: `tahta_delivery_fee = 0`, `low_stock_threshold = 3`. |
| `database/settings/2026_11_25_000105_create_pwa_settings.php` | PWA defaults: enabled on site & `/admin`, `standalone`, bilingual Tiqnia app/short names & descriptions, inheriting theme colors. |
| `database/settings/2026_11_26_000106_add_storefront_controls_to_store_settings.php` | Seeds the 24 storefront customization fields on `StoreSettings` (hero, trust badges, filter blocks, price presets, layout, card/placeholder styles). |

### 8.3 Seeders and factory (5)

| File | What it does | Notes |
|---|---|---|
| `database/seeders/DatabaseSeeder.php` | Creates the first admin from `TiqniaConfig` (idempotent via `firstOrCreate` on email), then runs the three content seeders. | `WithoutModelEvents` |
| `database/seeders/PageSeeder.php` | Seeds the three system pages with full bilingual content: `home` (hero, stats, services, process, featured portfolio, FAQ, map — 7 blocks), `about` (hero, about_split, features, CTA), `privacy` (PDPL Law 151/2020). | `updateOrCreate(['slug'])`; `is_system = true`; 829 lines |
| `database/seeders/NavigationItemSeeder.php` | Seeds 15 links (5 header incl. `is_cta` contact, 5 footer quick, 5 footer services) and repairs legacy drift by matching URL or AR/EN label, deleting duplicates, and upgrading `/#contact` → `/contact`. | `sort_order` 10–50 per group |
| `database/seeders/CatalogSeeder.php` | Seeds 5 services, 5 categories, 10 sample projects (covers imported from `legacy/images/*.png` into the `cover` collection) and 6 FAQs. | Idempotent by `slug` except FAQs, keyed on `sort_order` |
| `database/factories/UserFactory.php` | Standard user factory used by tests. | Cached hashed password; `unverified()` state |

### 8.4 `database/.gitignore`

Keeps `*.sqlite*` (including WAL/SHM sidecars) out of Git.

---

## 9. `resources/` (35 files)

### 9.1 Page-builder blocks (12)

All blocks receive `data`, `background` (`BlockBackground`), `anchorId`, `shell`, `isFirstHeading` (index 0) and, where needed, `blockIndex`.

| File | Block key | Reads (from `data`) |
|---|---|---|
| `resources/views/blocks/hero.blade.php` | `hero` | badge, heading, highlight_text, subheading, primary/secondary CTA label+URL, image, layout (centered/split); CTAs fall back to WhatsApp/phone hrefs |
| `resources/views/blocks/about_split.blade.php` | `about_split` | eyebrow, heading, paragraphs (from `body`), highlights[], image, image_position (start/end) |
| `resources/views/blocks/services_grid.blade.php` | `services_grid` | heading, subheading, items[] (icon, title, description, url), show_cta, `all_services_url` (injected) |
| `resources/views/blocks/features_grid.blade.php` | `features_grid` | heading, subheading, columns (2/3/4 → grid class), items[] (icon, title, description) |
| `resources/views/blocks/process_steps.blade.php` | `process_steps` | heading, subheading, steps[] (step_number, title, description); `<ol>` semantics |
| `resources/views/blocks/stats_band.blade.php` | `stats_band` | heading, stats[] (value, suffix, label), partner_logos[].name rendered as text pills |
| `resources/views/blocks/featured_portfolio.blade.php` | `featured_portfolio` | heading, subheading, show_sample_notice, items[] (image, category, is_sample, title, url, summary), `all_portfolio_url` (injected); renders a sample badge and a "learn more" footer per card |
| `resources/views/blocks/testimonials.blade.php` | `testimonials` | heading, subheading, items[] (quote, author, role); skips section when empty |
| `resources/views/blocks/faq_accordion.blade.php` | `faq_accordion` | heading (fallback label), subheading, items[] (question, answer); native `<details>` with `aria-labelledby` |
| `resources/views/blocks/cta_banner.blade.php` | `cta_banner` | heading, body, cta_label, cta_url, show_whatsapp_button, show_phone_button |
| `resources/views/blocks/media_gallery.blade.php` | `media_gallery` | heading, subheading, layout (grid/carousel), images[] (url, caption, alt); carousel hooks `data-tiqnia-carousel` |
| `resources/views/blocks/map_contact.blade.php` | `map_contact` | heading, subheading, show_hours, show_contact_form, show_map + injected form_action, services, turnstile_site_key, locale |

### 9.2 Layout & components (6)

| File | What it does | Key symbols |
|---|---|---|
| `resources/views/layouts/app.blade.php` | The only public HTML shell: SEO head (robots, canonical, hreflang, OG/Twitter), optional dark-mode boot script, Vite CSS/JS, injected theme CSS, all JSON-LD scripts, skip link, navbar, `@yield('content')` in `<main>`, footer, floating actions. | `@props(['shell','seo','title','description'])`; `@vite(['resources/css/app.css','resources/js/app.js'])`; `<style>{!! $shell->themeCss !!}</style>`; `dir` from `$shell->isRtl` |
| `resources/views/components/layout/navbar.blade.php` | Sticky header: brand, desktop nav from `$shell->headerLinks`, optional theme toggle, language switcher, native `popover="auto"` mobile menu. | testids `brand-link`, `theme-toggle`, `lang-switch`, `mobile-menu-toggle`; `aria-current="page"`, `popovertarget`, `tiqnia-mobile-menu` |
| `resources/views/components/layout/footer.blade.php` | Four-column footer (brand + social, quick links, service links, contact) plus bottom bar with year and domain; adds `pb-24` when the mobile action bar is on. | reads `footerQuickLinks`, `footerServiceLinks`, `socialLinks`, `domain`; testid `footer-social-links` |
| `resources/views/components/layout/floating-actions.blade.php` | Desktop WhatsApp FAB (opt-in) and mobile call/WhatsApp bar (opt-in). | testids `whatsapp-fab`, `mobile-action-bar`, `mobile-call-action`, `mobile-whatsapp-action`; inline WhatsApp SVG (Material Symbols has no brand logos) |
| `resources/views/components/ui/material-icon.blade.php` | Inline Material Symbols Outlined renderer with a hardcoded allowlist of 28 icons; unknown names render nothing; directional glyphs mirror in RTL. | `$icons` map, `viewBox="0 -960 960 960"`, `aria-hidden`, `rtl:-scale-x-100` for `directional` |
| `resources/views/components/contact/form.blade.php` | Shared inquiry form (contact page + map block): CSRF, honeypot, all fields with inline errors, success/error alerts, optional Turnstile, privacy link. | props `action, services, selectedService, turnstileSiteKey, locale, headingId`; ids namespaced with `md5()`; hooks `data-tiqnia-contact-form`, `data-error`, `data-server-invalid` |

### 9.3 Pages (14)

| File | What it does | Key symbols |
|---|---|---|
| `resources/views/page.blade.php` | Generic page-builder renderer: optional preview banner, then `@include` of each section's block view. | `App\Support\PageViewModel`; `data-testid="page-preview-banner"` |
| `resources/views/home.blade.php` | Static fallback home page used only when no published `home` Page exists (or no `pages` table). Repeats about/services/portfolio/contact markup. | `@extends('layouts.app')`; `ui.phase_badge` (**stale copy**, see §12) |
| `resources/views/contact/show.blade.php` | Contact page: heading, form panel (7 cols), contact details panel (5 cols), optional map, up to 8 FAQs. | `x-contact.form`; `tiqnia-accordion-item` |
| `resources/views/services/index.blade.php` | Services catalog grid + gradient CTA band. | `<article id="{slug}">` anchors; `tiqnia-card`; `tiqnia-bg-brand-gradient` |
| `resources/views/services/show.blade.php` | Service detail: breadcrumb, description, CTA to `?service=`, hero image, features, benefits, numbered process, related projects, FAQs. | hoists `$service[...]` in `@php` before `@extends`; needs controller-provided `$features`, `$benefits`, `$processSteps`, `$contactUrl` |
| `resources/views/portfolio/index.blade.php` | Filterable portfolio grid with category pills, sample badges, empty state. | `$categories`, `$projects`, `$activeCategorySlug`; first 3 covers `fetchpriority="high"` |
| `resources/views/portfolio/show.blade.php` | Project case study: badges, disclosure for sample data, challenge/solution/results, gallery, related projects. | needs `$project[...]`, `$contactUrl`, `$relatedProjects`; testid `sample-project-badge` |
| `resources/views/errors/404.blade.php` | Self-contained bilingual 404: derives locale from path, builds the real shell when settings tables exist (any `Throwable` → hardcoded fallback shell), renders `noindex` SEO and three CTAs. | `Schema::hasTable()`, `new SiteShellViewModel(...)` fallback with literal phone/WhatsApp, `SeoMetaBuilder::build(..., noIndex: true)` |
| `resources/views/emails/inquiry-notification.blade.php` | Arabic RTL admin alert: lead table, message, button to the Filament edit URL. | standalone inline-styled HTML, hardcoded `#3d4199` |
| `resources/views/emails/inquiry-auto-reply.blade.php` | Bilingual customer acknowledgement from editable settings copy. | `$isRtl`, `$bodyText`; `white-space:pre-line` |
| `resources/views/emails/test-notification.blade.php` | Arabic RTL SMTP test email showing recipient and send time. | `$recipientEmail`, `$sentAt` |
| `resources/views/filament/admin-styles.blade.php` | Render-hook partial that loads the admin stylesheet. | `@vite(['resources/css/filament-admin.css'])` |
| `resources/views/filament/brand-logo.blade.php` | Custom Filament brand lockup (logo badge + wordmark + subtitle). | `asset('images/brand/logo.png')`; `->brandLogo()` 2.5rem |
| `resources/views/filament/topbar-theme-switcher.blade.php` | Wraps Filament's native theme switcher next to the user menu. | `x-filament-panels::theme-switcher` |
| `resources/views/filament/topbar-pwa-install.blade.php` | Compact hidden-by-default Install App icon button in Filament's topbar (`USER_MENU_BEFORE`). | `data-admin-pwa-install` |
| `resources/views/filament/tables/columns/store-visual-cell.blade.php` | Reusable Filament table cell previewing uploaded photo (green dot), inherited category cover (sky dot), or fallback Material icon tile (tooltip-only, no visible text label) for products and categories. | `ProductPlaceholderResolver`, `MaterialSymbolCatalog` |
| `resources/data/material-symbols.php` | Auto-generated allowlist of 3,945 official Google Material Symbols Outlined icon names from `material-symbols@0.49.0`. | Consumed by `App\Services\MaterialSymbolCatalog` |
| `resources/css/material-symbols.css` | Standalone self-hosted Material Symbols Outlined WOFF2 stylesheet loaded in `/admin` and strictly on-demand on public store pages using extended symbols. | `@import 'material-symbols/outlined.css'`, `.tiqnia-ms-glyph` |
| `resources/views/filament/pwa-head.blade.php` | Injects PWA manifest, `theme-color`, Apple touch icon, and Service Worker registration/install wiring into `/admin` (`HEAD_END`). | respects `PwaSettings::enabled && enable_admin_pwa` |
| `resources/views/offline.blade.php` | Bilingual offline fallback page with retry button, home link, and cached contact info. | `data-pwa-retry` |
| `resources/views/filament/pages/import-store-inventory.blade.php` | Review table for Excel store inventory imports (RTL logical classes). | `$review` |
| `resources/views/filament/pages/import-product-categories.blade.php` | Review table for Excel product-category imports (RTL logical classes). | `$review` |

### 9.4 Styles and scripts (3)

| File | What it does | Key symbols |
|---|---|---|
| `resources/css/app.css` | Tailwind v4 entry: self-hosted IBM Plex Sans Arabic (400–700) + Cairo Variable, `@theme` font, `@source` globs, the full brand token set, opt-in dark palette driven by `<meta name="color-scheme">`, and all hand-written component classes. | tokens `--color-primary/secondary/accent/surface/text/whatsapp`, `--radius-card`; classes `tiqnia-bg-brand-gradient`, `tiqnia-mobile-menu[popover]`, `tiqnia-accordion-summary`, `tiqnia-carousel-*`, `tiqnia-nav-link`, `tiqnia-card`, `tiqnia-card-link`, `tiqnia-form-control`, `visually-hidden`; `:dir(rtl)` + logical properties; reduced-motion kill switch |
| `resources/css/filament-admin.css` | Admin theme layered over Filament's compiled CSS (no Tailwind import): light/dark `--tiqnia-admin-*` tokens and restyled shell, sidebar, cards, tables, reorder handle. | `.fi-body`, `.fi-topbar`, `.fi-sidebar`, `.tiqnia-admin-brand*`, `.fi-wi-stats-overview-stat`, `.fi-ta-*`, `.tiqnia-topbar-theme-switcher`; `border-inline-start` for RTL |
| `resources/js/app.js` | Public front-end bootstrap: starts Alpine (no custom components) then wires six vanilla behaviours. | `initThemeToggle()` (`tiqnia-theme` in localStorage), `initMobileMenuPopover()`, `initCarousels()`, `initAccessibleContactForms()`, `handleLegacyServiceHashes()` (`/services#fire` → `/services/fire-alarm`), `bootTiqniaUi()` |

---

## 10. `public/`, `design/`, `legacy/` (29 files)

### 10.1 `public/`

| File | What it does |
|---|---|
| `public/index.php` | Front controller (maintenance mode, autoload, bootstrap, `handleRequest`). |
| `public/.htaccess` | Apache/LiteSpeed rewrites + trailing-slash 301s. Unused under FrankenPHP/Caddy. |
| `public/sw.js` | Zero-dependency PWA Service Worker (never caches `/admin`, `/livewire`, `/cart`, `/checkout`, `/order/*`, `/contact`, or non-GET requests; Network-First public pages + offline fallback; Cache-First `/build/*`; SWR static/brand/Filament assets). |
| `public/favicon.ico` | Multi-size ICO (`16/32/48px`) generated from `design/brand/logo.svg`. |
| `public/images/brand/logo.svg` | Served hand-crafted vector brand logo (`512×512` viewBox). |
| `public/images/brand/logo.png` | High-DPI transparent brand logo (`512×512` PNG). |
| `public/images/brand/favicon.png` | High-DPI transparent favicon (`256×256` PNG). |
| `public/images/brand/og-default.png` | Default Open Graph image (`1200×630`, ~165 KB) — fallback in `SeoMetaBuilder`. |
| `public/images/pwa/*.png` | Generated PWA icon set: `icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`, `apple-touch-icon.png` (`180×180`). |

### 10.2 `design/brand/` (4)

| File | What it does |
|---|---|
| `design/brand/README.md` | Brand baseline: approved palette (`#3D4199`, `#1C84C3`, `#E8458F`), permitted fonts, vector logo & PWA icon inventory. |
| `design/brand/logo.svg` | Master hand-crafted vector Tiqnia emblem (`512×512`). |
| `design/brand/logo.png` | High-DPI transparent logo PNG (`512×512`). |
| `design/brand/favicon.png` | High-DPI transparent favicon PNG (`256×256`). |

### 10.3 `legacy/` (20) — read-only archive

| File | What it does |
|---|---|
| `legacy/README.md` | Archive notice (Arabic + English): why the folder exists, that it is read-only, and that it must never be served in production. |
| `legacy/index.html` | Original Arabic home page (Tailwind CDN, hero, 5 service cards, features, CTA, footer). |
| `legacy/about.html` | Original "من نحن": story, vision, mission, 5 values, team, CTA. |
| `legacy/services.html` | Original services page with 5 anchored sections (`#devices`, `#cameras`, `#fire-alarm`, `#software`, `#social-media`). |
| `legacy/portfolio.html` | Original portfolio page with the 10 sample projects later migrated by `CatalogSeeder`. |
| `legacy/contact.html` | Original contact page: info cards, map iframe, non-functional form, FAQ accordion. |
| `legacy/css/styles.css` | Legacy custom stylesheet on top of the Tailwind CDN (animations, cards, focus ring, RTL helpers). |
| `legacy/js/main.js` | Legacy vanilla JS: mobile menu, smooth scroll, `IntersectionObserver` reveals, fake form submit, FAQ accordion, back-to-top. |
| `legacy/images/logo.png`, `favicon.png` | Legacy brand images (identical 220×220 copies). |
| `legacy/images/project-01-security-cameras-store.png` | Retail surveillance project screenshot (≈1.39 MB) → seeded `cover`. |
| `legacy/images/project-02-computer-maintenance.png` | Workstation maintenance project screenshot (≈1.41 MB). |
| `legacy/images/project-03-fire-alarm-system.png` | Office fire-alarm project screenshot (≈1.25 MB). |
| `legacy/images/project-04-accounting-software.png` | Custom accounting/ERP project screenshot (≈0.85 MB). |
| `legacy/images/project-05-website-development.png` | Corporate website project screenshot (≈1.22 MB). |
| `legacy/images/project-06-social-media-campaign.png` | Social-media campaign project screenshot (≈0.88 MB). |
| `legacy/images/project-07-villa-security-system.png` | Villa security system screenshot (≈1.38 MB). |
| `legacy/images/project-08-laptop-deployment.png` | Laptop deployment project screenshot (≈1.31 MB). |
| `legacy/images/project-09-factory-security.png` | Factory surveillance project screenshot (≈1.35 MB). |
| `legacy/images/project-10-ecommerce-website.png` | E-commerce storefront project screenshot (≈0.90 MB). |

---

## 11. `tests/`, `scripts/`, `docker/` (19 files)

### 11.1 Tests (14)

| File | What it does | Cases |
|---|---|---|
| `tests/Pest.php` | Binds `TestCase` + `RefreshDatabase` to `Feature`; binds the app to `Unit/TiqniaConfigTest.php` only (other unit tests are pure PHP). | — |
| `tests/TestCase.php` | Bare base test case. | — |
| `tests/Unit/ArchitectureTest.php` | Pest `arch()` guardrails: strict types in `App`, no `env()` in `App`, no debug helpers left behind. | 3 |
| `tests/Unit/MapUrlSanitizerTest.php` | Map allowlist + navigation/external URL safety, including script and protocol-relative payloads. | 2 |
| `tests/Unit/SeoAndJsonLdTest.php` | Canonical/hreflang/OG building, `noindex` suppression, JSON-LD validity and `</script>` escaping. | 3 |
| `tests/Unit/ThemeCssGeneratorTest.php` | Token generation for allowlisted values; hostile CSS payloads fall back to defaults. | 2 |
| `tests/Unit/TiqniaConfigTest.php` | Typed config reads and safe fallbacks. | 2 |
| `tests/Feature/SmokeTest.php` | RTL/LTR shell, 15 seeded nav items, `/up`, admin auth flow, seeding idempotency + nav dedupe, in-memory DB isolation, Material Symbols allowlist, trusted proxy headers. | 10 |
| `tests/Feature/SettingsAndThemeTest.php` | `/ar` → `/` redirect, guest blocking, default-deny policy, settings validation + public reflection, theme hex rejection, navigation URL safety + visibility toggle. | 6 |
| `tests/Feature/PageBuilderTest.php` | Idempotent page seeding, all 12 blocks in both locales with graceful degradation, `javascript:` CTA suppression, draft 404 + admin preview, system-page delete protection, Filament CRUD. | 5 |
| `tests/Feature/ServicesAndPortfolioTest.php` | Seed counts + WebP conversions, bilingual catalog/detail, category filtering + sample badges, default-deny policies, dashboard + drag/inline sort order. | 5 |
| `tests/Feature/ContactAndInquiriesTest.php` | Contact rendering with `?service=` prefill (no recipient leak), full inquiry + notification + auto-reply flow, SMTP-failure resilience, honeypot/timer/rate-limit/Turnstile rejection, `InquiryPolicy` + `inquiries:prune`. | 5 |
| `tests/Feature/SeoPrivacyAndSecurityTest.php` | Legacy 301s + trailing slashes, SEO/JSON-LD sweep of 16 routes, sitemap caching/invalidation, robots.txt, privacy page, bilingual 404, security headers, **zero queries on warm cache**. | 9 |
| `tests/Feature/StoreTest.php` | Storefront catalog, cart, checkout anti-spam/totals, atomic stock lifecycle, manual admin orders, policies, Product JSON-LD, sitemap, noindex headers. | 17 |
| `tests/Feature/StoreInventoryExcelServiceTest.php` | Excel inventory review/confirm, bad-row isolation, translation preservation, `.xlsx` export. | 4 |
| `tests/Feature/ProductCategoryExcelServiceTest.php` | Excel product-category review/confirm, validation/duplicate checks, optional-field preservation, `.xlsx` export round-trip, Filament actions & policy gating. | 6 |
| `tests/Feature/UserPermissionsTest.php` | Granular 67-permission catalog sanitization, default-deny enforcement, per-action isolation, Filament `UserResource` CRUD, and anti-escalation / last-super-admin guards. | 5 |
| `tests/Feature/PwaTest.php` | Dynamic bilingual manifests, color/display sanitization, public & Filament `/admin` PWA rendering + disable toggle, `noindex` offline pages, and `ManagePwaSettings` permission & save flow. | 4 |
| `tests/e2e/smoke.spec.ts` | Playwright + Axe in 4 projects (375×812 and 1440×900 × ar/en): shell rendering, mobile menu/action bar, a11y (wcag2a/aa), image weight < 1 MB, contact submission + Mailpit, 301s, sitemap/robots, CSP headers, JSON-LD, legacy hash redirect, store flows, and PWA manifest/icons/SW/offline/admin checks. | 10 |

### 11.2 Scripts (3)

| File | What it does | Key symbols |
|---|---|---|
| `scripts/check.sh` | Local quality gate (ADR-0006 substitute for CI), 7 fail-fast steps: forbidden files (`.github/workflows`, tracked `.env`) → Pint → Larastan → Pest → `npm run build` → Playwright → composer/npm audit. | `set -euo pipefail`; runs PHP steps via `docker compose exec -T app` |
| `scripts/check.ps1` | Windows mirror, auto-detecting native Docker vs Docker inside WSL (path translation + keep-alive process so the container survives between steps). | `Test-NativeDocker`, `Invoke-DockerCompose`, `$wslKeepAliveProc`, same 7 steps |
| `scripts/update.sh` | Production update on the VPS with automatic rollback: backup SQLite + media, record `HEAD`, `git pull --ff-only`, rebuild, `migrate --force`, cache refresh, poll `/up` & `/`, and auto-restore DB + previous commit + container if any step fails. | `read_env_value()`, `verify_container_health()`, `rollback_update()`, `TIQNIA_BACKUP_DIR`, `db-<stamp>.sqlite`, `media-<stamp>.tar.gz` |

### 11.3 Docker (2)

| File | What it does | Key symbols |
|---|---|---|
| `docker/Caddyfile` | FrankenPHP/Caddy on `:8080`: `auto_https off`, PHP-first routing, compression, security headers, immutable asset caching, and `/storage/*` served from `/data` with PHP execution blocked (`403`). | `order php_server before file_server`, `handle_path /storage/*`, `@blockedPhp` |
| `docker/entrypoint.sh` | Prepares the persistent `/data` volume (database dir, media, logs, SQLite file), fixes permissions, links `public/storage`, caches config in production, then `exec frankenphp run`. | `DB_DATABASE` default `/data/database/database.sqlite`, `storage:link`, `artisan optimize` when `APP_ENV=production` |

---

## 12. `docs/` (25 files)

| File | Language | Contents |
|---|---|---|
| `docs/README.md` | Arabic | Index of every document and what question it answers. |
| `docs/PRD.md` | Arabic | Owner requirements, scope, deferred features. |
| `docs/ROADMAP.md` | Arabic | Phases 0–8 and Post-Launch Expansion v2.0 phases (`8ب`, `9`, `10`, `7ج`, `11` — all ✅) plus test gates. |
| `docs/EXPANSION-PLAN.md` | Arabic | Master post-launch v2.0 specification & verification plan (all 5 phases ✅: Video Playlists & Discovery `8ب`, Bilingual Tech Blog `9`, Customer Accounts `10`, `TechZone-POS` Sync API `7ج`, and Admin Reports & Privacy-First Analytics `11`). |
| `docs/FUTURE-A2UI-CHATBOT.md` | Arabic | Post-launch plan for an A2UI chatbot with a provider-agnostic LLM driver and strict abuse controls. |
| `docs/OPEN-QUESTIONS.md` | Arabic | Open decisions and the data still needed from the owner. |
| `docs/CHANGELOG.md` | Arabic | Every addition/modification/deletion, newest first. |
| `docs/ARCHITECTURE.md` | English | System diagram, rendering/caching strategy, layer boundaries, i18n, inquiry flow, environments. |
| `docs/DATA-MODEL.md` | English | Settings classes, all tables/columns, the 12 block field matrix, access matrix. |
| `docs/FILES.md` | English | This file — file-by-file inventory, route map, symbol index. |
| `docs/STACK.md` | English | Exact pinned versions and verification sources. |
| `docs/DESIGN-SYSTEM.md` | English | Brand, tokens, typography, RTL and accessibility rules. |
| `docs/CODING-STANDARDS.md` | English | PHP/Blade/Tailwind conventions and naming. |
| `docs/TESTING.md` | English | Test layers, gates, isolation rules. |
| `docs/SECURITY.md` | English | Input validation, authorization, theming/URL hardening, PDPL 151/2020 privacy. |
| `docs/SEO.md` | English | Local keywords, URL structure, legacy 301 map, structured data. |
| `docs/DEPLOYMENT.md` | English | Docker/VPS setup, `/opt/tiqnia` persistence, mail and backups. |
| `docs/DEPLOY-RUNBOOK.md` | English | Step-by-step deploy/rollback on the VPS, Traefik/NPM wiring. |
| `docs/adr/0000-template.md` | English | Blank ADR template (context, decision, consequences) for new records. |
| `docs/adr/0001-laravel-and-filament-cms.md` | English | ADR-0001: Laravel 13 + Filament 5 as one unified website & CMS platform. |
| `docs/adr/0002-sqlite-database-with-host-bind-mount.md` | English | ADR-0002: SQLite in WAL mode persisted on a host bind mount. |
| `docs/adr/0003-section-based-page-builder-and-css-token-theming.md` | English | ADR-0003: 12-block section page builder + CSS custom-property theming. |
| `docs/adr/0004-bilingual-arabic-english-routing.md` | English | ADR-0004: Arabic default RTL at `/`, English LTR under `/en`. |
| `docs/adr/0005-frankenphp-docker-and-host-persistent-layout.md` | English | ADR-0005: FrankenPHP Docker runtime and the host-persistent `/opt/tiqnia` layout. |
| `docs/adr/0006-local-quality-gates-no-github-actions.md` | English | ADR-0006: local Docker quality gates instead of GitHub Actions/Packages. |
| `docs/adr/0007-php-runtime-security-upgrade-nov-2026.md` | English | ADR-0007: security-driven upgrade to PHP 8.6.0 (Nov 2026). |

---

## 13. Verification index — where a behaviour is proven

| Behaviour | Proof |
|---|---|
| Arabic RTL / English LTR shells, nav counts | `tests/Feature/SmokeTest.php`, `tests/e2e/smoke.spec.ts` |
| Theme tokens never accept hostile CSS | `tests/Unit/ThemeCssGeneratorTest.php`, `tests/Feature/SettingsAndThemeTest.php` |
| Map allowlist, URL safety | `tests/Unit/MapUrlSanitizerTest.php` |
| All 12 blocks render and degrade safely | `tests/Feature/PageBuilderTest.php` |
| Drafts 404, system pages protected | `tests/Feature/PageBuilderTest.php`, `app/Policies/PagePolicy.php` |
| Leads persist even when SMTP fails | `tests/Feature/ContactAndInquiriesTest.php` |
| Anti-spam (honeypot, timer, throttle, Turnstile) | `tests/Feature/ContactAndInquiriesTest.php` |
| SEO/JSON-LD, sitemap, robots, 404 | `tests/Unit/SeoAndJsonLdTest.php`, `tests/Feature/SeoPrivacyAndSecurityTest.php` |
| Warm pages issue zero queries | `tests/Feature/SeoPrivacyAndSecurityTest.php` |
| No `env()` / strict types / no debug helpers | `tests/Unit/ArchitectureTest.php` |
| Accessibility and responsive overflow | `tests/e2e/smoke.spec.ts` (Axe + `scrollWidth <= innerWidth`) |

---

## 14. Observed gaps (resolved on `main` · 2026-11-24)

All 10 previously recorded gaps have been resolved:

1. **`inquiries:prune` scheduled:** `routes/console.php` now schedules `inquiries:prune` daily at `03:00` (`withoutOverlapping()`).
2. **`.dockerignore` added:** Excludes `.git`, `.env`, `node_modules`, `vendor`, `docker-data`, caches, logs, and test outputs from Docker build contexts while keeping `.env.example`.
3. **Production media persistence documented:** Production deployments preserve `/data/storage/app/public` WebP conversions via host bind mount and backups (`scripts/update.sh`), rather than re-seeding legacy PNGs.
4. **Timezone applied:** `config/app.php` now reads `env('APP_TIMEZONE', 'Africa/Cairo')`.
5. **Valid `public/favicon.ico` generated** (32×32 ICO from `public/images/brand/favicon.png`) and `design/brand/README.md` updated to reflect shipped `og-default.png` and `favicon.ico`.
6. **FAQ seeder keyed safely:** `CatalogSeeder::seedFaqs()` now matches by `question->ar` instead of `sort_order`, preventing overwrites of owner-created FAQs.
7. **Bulk delete respects `is_system`:** `PageResource` `DeleteBulkAction` explicitly skips `is_system` pages alongside the `Page::deleting` model guard.
8. **CSP `frame-src` aligned with `MapUrlSanitizer`:** Removed unused `https://maps.google.com` from `SecurityHeaders.php`, matching the strict `https://www.google.com/maps/embed` allowlist.
9. **Stale Phase 1 copy replaced:** Updated `ui.phase_badge` and `ui.services_body` in `lang/ar/ui.php` and `lang/en/ui.php`.
10. **Unused CSS removed:** Removed `.tiqnia-card-secondary` from `resources/css/app.css`.

---

## 15. How to keep this document correct

- Add or remove a row whenever a file is added, moved, or deleted — in the same commit.
- Prefer describing **what the file actually does** over what it is named.
- Keep each row to one line; put long field lists inside the same cell separated by commas.
- When a file's role changes materially (e.g. `PageViewDataResolver` gains a new block), update both this file and [`ARCHITECTURE.md`](ARCHITECTURE.md) / [`DATA-MODEL.md`](DATA-MODEL.md).
- Never document a feature that a test or the code does not prove.

## Added Files (`2026-11-28` — Homepage Control, Store Block & Custom Blocks Manager)
- `database/migrations/2026_11_28_000001_add_is_homepage_to_pages_table.php`
- `database/migrations/2026_11_28_000002_create_content_blocks_table.php`
- `app/Models/ContentBlock.php`
- `app/Policies/ContentBlockPolicy.php`
- `app/Filament/Resources/ContentBlockResource.php` (+ `Pages/ListContentBlocks.php`, `CreateContentBlock.php`, `EditContentBlock.php`)
- `resources/views/blocks/store_products.blade.php`
- `resources/views/blocks/custom_block.blade.php`
- `tests/Feature/HomepageAndCustomBlocksTest.php`

## Added Files (`2026-11-28` — Flexible Section Builder)
- `app/Filament/Blocks/FlexibleSectionWidgets.php`
- `resources/views/blocks/flexible_section.blade.php`

## Added Files (`2026-11-28` — Visual Page Studio & Theme Engine)
- `database/settings/2026_11_28_000107_add_odoo_theme_controls_to_theme_settings.php`
- `app/Http/Controllers/PageStudioPreviewController.php`
- `app/Filament/Resources/PageResource/Pages/PageStudio.php`
- `resources/views/filament/pages/page-studio.blade.php`
- `tests/Feature/PageStudioAndThemeEngineTest.php`

## Added Files (`2026-11-28` — Unified Frontend Link Catalog & Dropdown Navigation)
- `database/migrations/2026_11_28_000003_add_parent_id_to_navigation_items_table.php`
- `app/Services/SiteLinkCatalog.php`

## Added Documentation & Implementation (`2026-12-02` — Phase 8 YouTube Video Library)
- **Docs & ADR:** `docs/VIDEOS-PLAN.md`, `docs/adr/0011-youtube-video-library.md`
- **Settings & Migrations:** `app/Settings/VideoSettings.php`, `database/settings/2026_12_02_000110_create_video_settings.php`, `database/migrations/2026_12_02_000001_create_youtube_channels_table.php`, `database/migrations/2026_12_02_000002_create_youtube_videos_table.php`
- **Models, Policies & Rules:** `app/Models/YoutubeChannel.php`, `app/Models/YoutubeVideo.php`, `app/Policies/YoutubeChannelPolicy.php`, `app/Policies/YoutubeVideoPolicy.php`, `app/Rules/UniqueYoutubeChannel.php`, `app/Rules/UniqueYoutubeVideo.php`
- **YouTube Services:** `app/Services/Youtube/YoutubeUrlParser.php`, `app/Services/Youtube/YoutubeRssParser.php`, `app/Services/Youtube/YoutubeApiClient.php`, `app/Services/Youtube/YoutubeApiException.php`, `app/Services/Youtube/YoutubeVideoImporter.php`, `app/Services/Youtube/YoutubePublicCatalog.php`, `app/Services/Youtube/Data/{YoutubeChannelData,YoutubeVideoData,YoutubeChannelVideosResult}.php`
- **Admin UI:** `app/Filament/Pages/ManageVideoSettings.php`, `app/Filament/Pages/ImportYoutubeVideos.php`, `resources/views/filament/pages/import-youtube-videos.blade.php`, `app/Filament/Resources/YoutubeChannelResource.php` (+ Pages), `app/Filament/Resources/YoutubeVideoResource.php` (+ Pages)
- **Public UI, SEO & CMS Integration:** `app/Http/Controllers/VideoController.php`, `resources/views/videos/{index,channel,show}.blade.php`, `resources/views/components/videos/{player,video-card,channel-card,library-content}.blade.php`, `resources/views/blocks/youtube_videos.blade.php`, `PageBlockType::YoutubeVideos`, `FlexibleSectionWidgets::videoLibraryWidget`, `SiteLinkCatalog`, `JsonLdBuilder`, `SitemapController`
- **Tests:** `tests/Unit/YoutubeUrlParserTest.php`, `tests/Feature/{YoutubeApiClientTest,ManageVideoSettingsTest,YoutubeVideosAdminTest,PublicVideosAndSeoTest,YoutubePageBuilderAndNavigationTest}.php`, `tests/e2e/smoke.spec.ts` (Phase 8 block)

## Added Security Audit & Filament Upgrade (`2026-12-02`)
- `app/Services/SecurityAuditService.php` — Composer advisory & outdated direct dependency scanner, runtime posture checks, and super-admin-gated allowlisted live update runner.
- `app/Console/Commands/RunSecurityAuditCommand.php` — Daily scheduled `security:audit` Artisan command (`routes/console.php`).
- `app/Filament/Pages/ManageSecurityCenter.php`, `resources/views/filament/pages/manage-security-center.blade.php`, `resources/views/filament/security-alert-banner.blade.php` — Admin Security & Updates Center + panel-wide advisory alert banner (`AdminPermission::SecurityAuditManage`).
- `tests/Feature/SecurityCenterTest.php` — Permission isolation, `Process::fake()` automatic scan/alert/update flow, and live `composer audit` zero-advisory check.

## Added Production Hardening, Backups & Optional TOTP 2FA (`2026-12-13`)
- `scripts/backup.sh` — Nightly WAL-safe atomic SQLite + media backup script with `chmod 700`/`600`, 14-daily / 4-weekly retention rotation, and non-destructive `--restore-drill`.
- `database/migrations/2026_12_13_000001_add_app_authentication_columns_to_users_table.php` — Adds nullable `app_authentication_secret` and `app_authentication_recovery_codes` columns to `users`.
- `tests/Feature/AdminTwoFactorAuthTest.php` — Verifies optional per-admin Filament 5 TOTP 2FA (`/admin/profile`), encrypted-at-rest storage, hidden serialization, TOTP/recovery code checks, and inactive-user lockout.

## Added Store Compliance, Return Policy, Order PDPL Anonymization & Lighthouse Gate (`2026-12-13`)
- `database/migrations/2026_12_13_000002_seed_return_policy_page_and_nav_item.php` — Safe non-destructive production migration inserting the bilingual `/return-policy` CMS page and footer quick link if not already present.
- `app/Console/Commands/AnonymizeOldOrdersCommand.php` — Monthly scheduled PDPL `orders:anonymize-old {--months=36} {--dry-run}` command redacting PII on closed orders while keeping accounting totals intact.
- `scripts/lighthouse.sh` — Portable Lighthouse CLI gate auditing Performance, Accessibility, Best Practices, SEO, and transfer weight (`< 1 MB`) using Playwright Chromium or system Chrome.
- `tests/Feature/StoreComplianceAndPolicyTest.php` — Verifies `/return-policy` & `/en/return-policy`, `/privacy` store-order disclosure, sitemap & checkout links, `orders:anonymize-old`, and nullable-safe `products.barcode` uniqueness.
- `database/migrations/2026_12_13_000003_add_unique_index_to_products_barcode.php` — Normalizes blank barcodes to `NULL` and upgrades `products.barcode` from plain index to nullable-safe `UNIQUE`.

## Added Automated Stack Docs Version Sync (`2026-12-14`)
- `app/Services/FrontendRuntimeAuditService.php` — Scans `package.json`/`package-lock.json` against `registry.npmjs.org` (advisories + direct updates) and `Dockerfile` tags against Docker Hub (`frankenphp`, `node`, `composer`), and applies local-only `--package-lock-only` npm updates and verified `Dockerfile`/`.nvmrc` tag updates with post-update rebuild hints.
- `app/Services/StackDocsVersionSyncService.php` — Reads exact installed versions from `composer.lock`, `package-lock.json`/`package.json`, and `Dockerfile`, synchronizes pinned versions across `AGENTS.md`, `README.md`, `docs/STACK.md`, and `docs/FILES.md`, and prepends dated upgrade entries to `docs/CHANGELOG.md` automatically after local Security Center updates.
- `app/Console/Commands/SyncStackDocsCommand.php` — Standalone `php artisan security:sync-stack-docs` command to synchronize stack docs from lockfiles & `Dockerfile` anytime.
- `tests/Unit/StackDocsVersionSyncServiceTest.php` & `tests/Feature/FrontendRuntimeAuditTest.php` — Verify 3-layer scanning, local-only allowlisted updates, production lockout, multi-doc version syncing, CHANGELOG entry formatting, and idempotency.

## Added Phase 12: Store Logistics & Conversion (`2026-12-17`)
- **Migrations & Seeders:** `database/migrations/2026_12_17_000001_create_shipping_zones_table.php`, `database/migrations/2026_12_17_000002_create_coupons_table.php`, `database/migrations/2026_12_17_000003_create_wishlist_and_stock_alerts_tables.php`, `database/migrations/2026_12_17_000004_add_product_scope_to_coupons_table.php`, `database/settings/2026_12_17_000004_add_coupon_code_prefix_to_store_settings.php`, `database/seeders/ShippingZoneSeeder.php`.
- **Enums, Models & Policies:** `app/Enums/CouponDiscountType.php`, `app/Models/{ShippingZone,Coupon,CustomerWishlist,StockAlert}.php`, `app/Policies/{ShippingZonePolicy,CouponPolicy,StockAlertPolicy}.php`.
- **Services, Mail & Commands:** `app/Services/{CouponService,StoreCouponInvalidException,WishlistService,BackInStockAlertService}.php`, `app/Mail/BackInStockMail.php`, `app/Console/Commands/DispatchStockAlertsCommand.php`.
- **Controllers, Requests & Admin Resources:** `app/Http/Controllers/{AdminOrderInvoiceController,WishlistController,StockAlertController}.php`, `app/Http/Requests/StoreStockAlertRequest.php`, `app/Filament/Resources/{ShippingZoneResource,CouponResource,StockAlertResource}.php` (+ Pages).
- **Views & Tests:** `resources/views/orders/invoice.blade.php`, `resources/views/wishlist/index.blade.php`, `resources/views/account/wishlist.blade.php`, `resources/views/stock-alerts/unsubscribed.blade.php`, `resources/views/emails/back-in-stock.blade.php`, `tests/Feature/{ShippingZonesTest,CouponsTest,OrderInvoiceTest,WishlistAndStockAlertsTest}.php`.

## Added / Refactored in Cart Stepper & Audit Remediation (`2026-12-17`)
- **Support, Concerns & Observers:** `app/Support/{ContentCacheRegistry,MaterialSymbolRegistry,SafeLogContext}.php`, `app/Models/Concerns/FlushesContentCache.php`, `app/Observers/{BlogPostObserver,ProductObserver}.php`.
- **Services & Presenters:** `app/Services/ProductPresenter.php`, `app/Services/PageBlocks/{BlockValueSanitizer,CatalogAndMediaBlockResolver}.php`.
- **Views & Tests:** `resources/views/components/shop/cart-stepper.blade.php`, `tests/Feature/{QualityGateScriptsTest,SecurityLoggingAndSessionTest}.php`.

## Added / Refactored in Full Audit Remediation Completion (`2026-12-19`)
- **Report Builders:** `app/Services/Reports/{SalesReportBuilder,TrafficReportBuilder,ContentReportBuilder,CustomersInquiriesReportBuilder}.php` (extracted from `BusinessReportsService`).
- **Page Block Resolvers:** `app/Services/PageBlocks/{CoreContentBlockResolver,FlexibleSectionBlockResolver}.php` (extracted from `PageViewDataResolver`).
- **Storefront & Customer Domain Services:** `app/Services/StorefrontPageBuilder.php`, `app/Services/CustomerAccount/{CustomerAddressService,CustomerOrderService,CustomerPrivacyService}.php`.
- **Import/Export & Studio Collaborators:** `app/Services/StoreImport/{InventoryCategoryMatcher,ZipMediaExtractor}.php`, `app/Services/SectionExcel/{SectionRowExporter,SectionRowImporter}.php`, `app/Filament/Resources/PageResource/Pages/Concerns/HandlesStudioMedia.php`.
- **Database Performance Indexes:** `database/migrations/2026_12_19_000001_add_audit_performance_indexes.php` (`orders_created_at_status_index`, `products_published_sort_id_index`).
- **Pagination Localization:** `lang/ar/pagination.php`, `lang/en/pagination.php` (eliminating raw `pagination.previous` / `pagination.next` keys site-wide).
- **Phase 13 Closure (`2026-12-19`):** Dark-mode `--color-primary-text` token (`resources/css/app.css`, `stats_band.blade.php`, `features_grid.blade.php`), `WCAG 2.5.3` navbar switcher label, official Google inline SVGs (`assignment_return`, `build_circle`, `article`, `laptop_windows`), expanded `tests/e2e/smoke.spec.ts`, and full sync of `ROADMAP.md`, `STORE-PLAN.md`, `VIDEOS-PLAN.md`, `DATA-MODEL.md`, `PRD.md`, and `DEPLOYMENT.md`.

## Added Phase 14: Store Growth & After-Sales Trust (`2026-12-20`)
- **Migrations:** `database/migrations/2026_12_20_000001_add_growth_fields_to_products_table.php`, `2026_12_20_000002_create_product_reviews_table.php`, `2026_12_20_000003_create_product_bundles_table.php`, `2026_12_20_000004_create_order_item_serials_table.php`.
- **Models & Policies:** `app/Models/{ProductReview,ProductBundle,ProductBundleItem,OrderItemSerial}.php`, `app/Policies/{ProductReviewPolicy,ProductBundlePolicy}.php`.
- **Services, Requests & Controllers:** `app/Services/{CompareService,WarrantyLookupService}.php`, `app/Http/Requests/{StoreProductReviewRequest,WarrantyLookupRequest}.php`, `app/Http/Controllers/{ProductReviewController,CompareController,BundleController,WarrantyController}.php`.
- **Filament Resources:** `app/Filament/Resources/ProductReviewResource.php` (+ `Pages/{ListProductReviews,EditProductReview}.php`), `app/Filament/Resources/ProductBundleResource.php` (+ `Pages/{ListProductBundles,CreateProductBundle,EditProductBundle}.php`), inline `manageSerials` modal action in `app/Filament/Resources/OrderResource.php`, growth fields + `specs` repeater + `on_sale` filter in `app/Filament/Resources/ProductResource.php`.
- **Views & Tests:** `resources/views/components/shop/rating-stars.blade.php`, `resources/views/shop/compare.blade.php`, `resources/views/bundles/{index,show}.blade.php`, `resources/views/warranty/index.blade.php`, `tests/Feature/{ProductReviewsTest,ProductCompareTest,ProductBundlesTest,WarrantyLookupTest}.php`.

## Added Phase 15: Shipping, Returns, Emails, Abandoned Carts & Security Audit (`2026-12-20`)
- **Migrations & Settings:** `database/migrations/2026_12_20_100001_add_shipment_tracking_to_orders_table.php`, `database/migrations/2026_12_20_100003_create_order_returns_tables.php`, `database/migrations/2026_12_20_100005_create_abandoned_carts_table.php`, `database/settings/2026_12_20_100002_add_shipping_carriers_to_store_settings.php`, `database/settings/2026_12_20_100004_add_phase15_settings_to_store_settings.php`.
- **Enums, Models, Policies & Observer:** `app/Enums/OrderReturnStatus.php`, `app/Models/{OrderReturn,OrderReturnItem,AbandonedCart}.php`, `app/Policies/{OrderReturnPolicy,AbandonedCartPolicy}.php`, `app/Observers/OrderObserver.php`.
- **Services, Mailables & Commands:** `app/Services/{ShipmentService,OrderReturnService,OrderCustomerMailer}.php`, `app/Mail/{OrderStatusChangedMail,OrderReviewRequestMail}.php`, `app/Console/Commands/{SendReviewRequestsCommand,PruneAbandonedCartsCommand}.php`.
- **Filament, Controllers & Views:** `app/Filament/Support/OrderShipmentActions.php`, `app/Filament/Resources/OrderReturnResource.php` (+ `Pages/{ListOrderReturns,ViewOrderReturn,CreateOrderReturn}.php`), `app/Filament/Resources/AbandonedCartResource.php` (+ `Pages/ListAbandonedCarts.php`), `app/Http/Controllers/{AdminOrderWaybillController,AbandonedCartController}.php`, `resources/views/orders/waybill.blade.php`, `resources/views/components/store/shipment-info.blade.php`, `resources/views/emails/{order-status-changed,order-review-request}.blade.php`.
- **Scripts & Tests:** `scripts/load-test.mjs`, `tests/Feature/{ShipmentAndWaybillTest,OrderReturnsTest,OrderEmailsAndReviewsRequestTest,AbandonedCartsTest,Phase14SecurityAuditTest}.php`.

## Added Post-Phase 15 Discoverability & Parity (`2026-12-20`)
- **Public Order Tracking:** `app/Services/OrderTrackingService.php`, `app/Http/Controllers/OrderTrackingController.php`, `resources/views/orders/track.blade.php`, `resources/views/components/orders/track-widget.blade.php`, `tests/Feature/OrderTrackingTest.php`.
- **Reusable Warranty Widget & Page Builder / Studio Blocks:** `resources/views/components/warranty/lookup-widget.blade.php`, `resources/views/blocks/{product_bundles,warranty_lookup,order_tracking}.blade.php`.
- **Bundle Visual Collage & Translation Audit Guard:** `resources/views/components/bundles/cover-collage.blade.php`, `tests/Unit/TranslationIntegrityTest.php`.

## Added Full Two-Way Unified POS Sync v1.1 (`2026-12-26`)
- **Migration:** `database/migrations/2026_12_26_000001_add_pos_unified_sync_schema.php`.
- **Support & Models:** `app/Support/PosSyncContext.php`, `app/Models/{PosMediaAsset,PosIdempotencyKey,PosSyncClient}.php`; updated `app/Models/{Product,ProductCategory,OrderItem,PosStockMovement,OrderItemSerial}.php`.
- **Middleware & Services:** updated `app/Http/Middleware/VerifyPosHmacSignature.php` (v1.1 3-formula HMAC, multipart SHA-256, 5 MB media cap, `X-Pos-Idempotency-Key`), `app/Services/Pos/{PosSyncException,PosMediaSyncService,PosCatalogSyncService}.php`; updated `app/Services/Pos/PosStockSyncService.php`, `app/Services/SmartSlugGenerator.php`, `app/Services/ProductPresenter.php`, `app/Console/Commands/PrunePosSyncLogs.php`, `app/Providers/AppServiceProvider.php`.
- **Controllers, Routes & Admin UI:** `app/Http/Controllers/Api/{PosCatalogSyncController,PosMediaSyncController}.php`; updated `app/Http/Controllers/Api/PosSyncController.php`, `routes/api.php`, `app/Filament/Resources/ProductResource.php`, `resources/views/filament/pages/manage-pos-sync.blade.php`, `lang/{ar,en}/ui.php`.
- **Tests:** `tests/Feature/PosUnifiedSyncTest.php`.
