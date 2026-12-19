# System Architecture (`ARCHITECTURE`)

## 1. System Overview

```mermaid
flowchart LR
    V["Visitor / Admin Browser"] -->|"HTTPS 443"| CF["Optional Cloudflare<br/>(Full Strict SSL)"]
    CF --> RP["Shared VPS Reverse Proxy<br/>(Traefik / Nginx Proxy Manager)<br/>Owns host :80/:443"]
    RP -->|"Docker external proxy network -> :8080"| APP["Tiqnia Container (FrankenPHP)<br/>Caddy + PHP 8.6 + Laravel 13 + Filament 5"]
    APP -->|"Bind Mount /data"| HOST["Host Persistent Folder (/opt/tiqnia/data)<br/>SQLite WAL + Media WebP + Logs"]
    APP -->|"SMTP (587/465 or local :1025)"| MAIL["SMTP Provider / Local Mailpit"]
```

- **Public web + Admin CMS in one deployable unit:** Keeps operational complexity minimal on the shared Hostinger VPS ([`ADR-0001`](adr/0001-laravel-and-filament-cms.md)).
- **Shared proxy compatibility:** Tiqnia never binds host ports `80` or `443`; it exposes internal port `8080` to the existing proxy network and trusts reverse-proxy `X-Forwarded-*` headers cleanly so TLS terminates once ([`ADR-0005`](adr/0005-frankenphp-docker-and-host-persistent-layout.md)).

---

## 2. Rendering & Caching Strategy

- **Server-Side Rendered (SSR) Blade views:** Every public page is rendered directly from Laravel + Blade + compiled Tailwind CSS + minimal Alpine.js, ensuring fast First Contentful Paint and zero client-side hydration lag.
- **Dynamic Theme Injection:** `ThemeCssGenerator` reads `ThemeSettings`, validates every hex color and font key against an allowlist, and outputs scoped `<style>:root { ... }</style>` CSS custom properties cached under `theme.css.v1` and invalidated automatically whenever `ThemeSettings` is saved in Filament.
- **Page & Settings Caching:**
  - `GeneralSettings`, `ThemeSettings`, `NotificationSettings`, and `NavigationItem` trees are cached in file cache and flushed on model/setting `saved`/`deleted` observers.
  - Response caching uses safe cache headers for static Vite assets (`public/build/*` immutable 1 year) and `WebP` media conversions.

---

## 3. Repository Tree & Layer Boundaries

```text
app/
├── Filament/
│   ├── Pages/             # ManageGeneralSettings, ManageThemeSettings, ManageNotificationSettings
│   ├── Resources/         # PageResource, ServiceResource, ProjectResource, Category, Testimonial, Faq, NavigationItem, Inquiry, User
│   └── Blocks/            # 16 Page Builder block schemas (12 core + store_products, youtube_videos, custom_block, flexible_section)
├── Http/
│   ├── Controllers/       # Public page, service, portfolio, inquiry, sitemap, redirect controllers
│   ├── Middleware/        # LocaleDirection, SecurityHeaders, ForceHttpsIfProxied
│   └── Requests/          # StoreInquiryRequest (strict validation)
├── Mail/                  # InquiryNotificationMail, InquiryAutoReplyMail, OrderNotificationMail, BackInStockMail
├── Models/                # Page, Service, Project, Product, Order, Coupon, BlogPost, Youtube*, User, Customer
│   └── Concerns/          # FlushesContentCache trait (delegating to Support\ContentCacheRegistry)
├── Observers/             # BlogPostObserver, ProductObserver
├── Policies/              # Default-deny policies for every Filament resource
├── Providers/             # AppServiceProvider, Filament/AdminPanelProvider
├── Services/              # Business logic, ProductPresenter, PageViewDataResolver, PageBlocks/*
├── Settings/              # Spatie Settings classes (GeneralSettings, ThemeSettings, NotificationSettings, StoreSettings, etc.)
└── Support/               # Money, TiqniaConfig, ContentCacheRegistry, MaterialSymbolRegistry, SafeLogContext, SpreadsheetFileReader
resources/
├── views/
│   ├── layouts/           # app.blade.php (RTL/LTR dynamic shell, nav, footer, mobile bar, WhatsApp FAB)
│   ├── components/        # Reusable UI primitives (button, badge, card, breadcrumb, media-image, cart-stepper)
│   ├── blocks/            # 16 Blade partials matching Filament/Blocks 1-to-1
│   └── pages/             # services/, portfolio/, contact, privacy, errors/404
```

**Strict Dependency Rules (Enforced by `tests/Unit/ArchitectureTest.php`):**
- **Controllers** validate HTTP input (`FormRequest`), extract scalar parameters, delegate to **Services**, and pass plain data/DTOs/models to Blade views.
- **Services** hold business rules (CSS token generation, inquiry persistence + resilient mail dispatch, map embed URL allowlisting, SQL catalog filtering, JSON-LD construction). Services NEVER import `App\Http\Controllers\*` or `Illuminate\Http\Request`.
- **Models** declare `$translatable` fields, relations, and media conversions, using `Support` utilities and `Observers` for domain hooks — Models NEVER import `App\Services\*`.
- **Blade Views** never query Eloquent models or call `env()`.
- Authorization lives exclusively in `app/Policies/`.

---

## 4. Bilingual i18n (`ar` RTL + `en` LTR)

- **URL structure** (`mcamara/laravel-localization`):
  - Arabic (default, `hideDefaultLocaleInURL = true`): `/`, `/about`, `/services`, `/services/{slug}`, `/portfolio`, `/shop`, `/videos`, `/contact`, `/privacy`, `/return-policy`
  - English (`en`): `/en`, `/en/about`, `/en/services`, `/en/services/{slug}`, `/en/portfolio`, `/en/shop`, `/en/videos`, `/en/contact`, `/en/privacy`, `/en/return-policy`
- **HTML attributes:** `<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">`
- **Translatable content:** Database text columns (`title`, `subtitle`, `body`, `seo_title`, etc.) store `{"ar": "...", "en": "..."}` JSON via `spatie/laravel-translatable` and are edited side-by-side in Filament via `lara-zeus/spatie-translatable`.
- **Static UI chrome:** Navigation hints, form labels, buttons, and error messages live in `lang/ar/*.php` and `lang/en/*.php`.

---

## 5. Critical Request Flow: Contact Inquiry Submission

```mermaid
sequenceDiagram
    actor Visitor
    participant Form as Contact Form + Honeypot
    participant Ctrl as InquiryController
    participant Svc as InquirySubmissionService
    participant DB as SQLite (inquiries)
    participant Settings as NotificationSettings
    participant Mail as Mailer (Mailpit/SMTP)

    Visitor->>Form: Submit name, phone, service, message, consent
    Form->>Ctrl: POST /contact (or /en/contact)
    Note over Ctrl: Check rate limit (5/10m) + Honeypot + min fill time
    Ctrl->>Ctrl: Validate via StoreInquiryRequest
    Ctrl->>Svc: submit(validated DTO, locale, IP hash/meta)
    Svc->>DB: INSERT inquiry (status = 'new') — MUST succeed first
    Svc->>Settings: Read recipient_email & auto_reply_enabled
    Svc->>Mail: Send InquiryNotificationMail to recipient_email
    alt Mail delivery succeeds
        Mail-->>Svc: OK
    else Mail server unreachable
        Mail-->>Svc: Exception caught & logged (PII masked)
    end
    Svc-->>Ctrl: Inquiry saved
    Ctrl-->>Visitor: Redirect back with confirmation flash message
```

---

## 6. Authentication & Roles Summary

- Public site requires no authentication.
- Admin panel (`/admin`) uses Filament session auth (`web` guard) with mandatory rate limiting on login and **optional per-admin TOTP 2FA + recovery codes** (`AppAuthentication::make()->recoverable()` via `/admin/profile`, `isRequired: false`).
- Only seeded/admin users (`User`) may access `/admin`. Registration is disabled publicly; new users are created strictly by an existing admin.

---

## 7. Environments

| Environment | URL | Data | Mail | Deployment |
|---|---|---|---|---|
| Local Dev | `http://localhost:8080` | Local SQLite in `./docker-data/` | Mailpit (`:8025` UI) | `docker compose up -d` |
| Automated Tests | In-process / `:8080` | Disposable SQLite (`:memory:` or temp file) + deterministic seeders | `Mail::fake()` / Mailpit | `./scripts/check.sh` |
| Production VPS | `https://tiqniacom.com` | Host bind mount `/opt/tiqnia/data/` | Configured SMTP provider | Pull-based SSH script on VPS |

---

## 8. Observability
- Health check endpoint: Laravel built-in `/up` returning `200 OK` (verified by Docker `HEALTHCHECK` and uptime monitoring; checks app boot + DB read).
- Structured application logs written to `/data/logs/` (daily rotation, PII masked).

## Flexible Section & Widget Registry Rule (`2026-11-28`)
- `PageBlockType::FlexibleSection` (`flexible_section`) hosts a 12-column responsive CSS Grid (`100%` / `50%` / `33%` / `25%` per widget) powered by `App\Filament\Blocks\FlexibleSectionWidgets`.
- **Mandatory Rule**: Every public content module added to the site MUST expose a corresponding widget inside `FlexibleSectionWidgets` (alongside `PageViewDataResolver` and `resources/views/blocks/flexible_section.blade.php`) so pages can compose any mix of design elements and live modules freely.

## Video Library Module Architecture (Phase 8 — `2026-12-02`)
- **Decision:** [`ADR-0011`](adr/0011-youtube-video-library.md) · **Owner plan:** [`docs/VIDEOS-PLAN.md`](VIDEOS-PLAN.md).
- **Layering:** All YouTube URL normalization, Data API v3 calls (with channel RSS & oEmbed fallback), thumbnail fetching (`i.ytimg.com` / `yt3.ggpht.com` / `yt3.googleusercontent.com` allowlist → Media Library WebP), public DTO/description formatting (`YoutubePublicCatalog`), and transactional duplicate-safe importing (`YoutubeVideoImporter`) live under `app/Services/Youtube/`. Filament resources/pages (`YoutubeChannelResource`, `YoutubeVideoResource`, `ImportYoutubeVideos`, `ManageVideoSettings`) and public controller (`VideoController`) stay thin.
- **Store-parity integration:** Mirrors the Store module (`ShopController` + `PageBlockType::StoreProducts`):
  - Dedicated public routes `/videos`, `/videos/{slug}`, and `/videos/channels/{slug}` (both `ar` and `en`), reserving the `videos` slug in `PageController`.
  - CMS Pages integration via `PageBlockType::YoutubeVideos` (`youtube_videos`) in the Page Builder "Add Section" dropdown (modes: single video, selected videos, single channel, selected channels, latest/featured) plus the matching `video_library` widget in `FlexibleSectionWidgets` / `PageViewDataResolver` / `flexible_section.blade.php`.
  - Navigation integration via `SiteLinkCatalog` (videos index, published channels, published videos).
