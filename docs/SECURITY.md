# Security & Privacy Specification (`SECURITY`)

## 1. Threat Model Summary

| Asset | Primary Threats | Controls Implemented |
|---|---|---|
| **Filament Admin (`/admin`)** | Brute-force login, credential stuffing, session hijack | Strong hashed passwords (`bcrypt`/`argon2id`), login rate limiting, optional per-admin Filament 5 TOTP 2FA + encrypted recovery codes (`/admin/profile`), HTTPS-only `Secure` + `HttpOnly` + `SameSite=Lax` cookies |
| **Customer Inquiries (`inquiries` table)** | Unauthorized read/leak, spam flood, XSS in admin preview | Default-deny `InquiryPolicy` (no public read/API), Honeypot + min-fill timer + IP rate limiting (5 req / 10 min), strict validation & Blade auto-escaping |
| **Dynamic Theme & Rich Content** | CSS injection (`</style>` breakout), stored XSS, rogue iframe phishing | Regex hex color validation (`^#[0-9A-Fa-f]{6}$`), font key enum allowlist, HTML sanitizer on rich text, strict Google Maps URL prefix allowlist |
| **Uploaded Media (`/data/storage`)** | Arbitrary PHP execution, oversized uploads, SVG XSS | Allowlist raster uploads (`jpg`, `png`, `webp`) via Spatie Media Library (`max 5 MB`), convert to `WebP`, serve static only (Caddy disables script execution in `/storage`), SVG blocked for general uploads unless sanitized |
| **SMTP & App Secrets (`.env`)** | Secret leak in git or logs | `.env` gitignored, `.env.example` contains fake placeholders only, PII masked in logs, server `.env` chmod `600` inside `/opt/tiqnia/` |
| **Shared VPS & Database** | Cross-container impact, SQLite corruption during backup | Container memory/CPU caps (`512m` / `1.0`), no host 80/443 binding, non-root execution inside container where supported, `sqlite3 .backup` atomic snapshots |

---

## 2. Authentication & Authorization

- **Admin Panel (`/admin`):** Powered by Filament 5 with `auth()` middleware, session regeneration on login, configurable session lifetime (`120` minutes), and built-in **optional per-admin TOTP 2FA** (`AppAuthentication::make()->recoverable()` via `/admin/profile`, with secrets and recovery codes encrypted at rest and hidden from model serialization).
- **Account Activation Gate:** `User::canAccessPanel()` requires `$this->exists && $this->is_active`. Deactivating a user immediately blocks panel entry and fails all authorization policies.
- **Granular Per-User Permissions (`App\Enums\AdminPermission`, [`ADR-0010`](adr/0010-user-management-and-granular-permissions.md)):**
  - Every Eloquent model has an explicit default-deny Policy checking the exact permission key (`*.view`, `*.create`, `*.update`, `*.delete`, `*.reorder`, plus `orders.confirm`, `orders.cancel`).
  - Every Settings page (`ManageGeneralSettings`, `ManageThemeSettings`, `ManageNotificationSettings`, `ManageStoreSettings`), Import/Export hub action (`products.export`, `products.import`, `product_categories.export`, `product_categories.import`), draft page preview (`?preview=1`), and dashboard KPI card in `TiqniaOverviewWidget` enforces the user's exact permissions server-side (hiding unauthorized buttons in UI AND aborting `403` on direct action invocation).
  - **Anti-Escalation & Lockout Prevention (`UserPolicy` + `UserResource`):**
    1. Only active super-admins (`is_super_admin = true`) bypass granular checks or can grant/revoke `is_super_admin`.
    2. A user can never delete or deactivate their own account.
    3. The last active super-admin can never be deleted, deactivated, or demoted.
    4. Non-super-admins with `users.update`/`users.delete` cannot view/edit/delete super-admin accounts and cannot grant permissions they do not themselves hold.
    5. Stored `permissions` JSON arrays are strictly sanitized against `AdminPermission::values()`.
- **No public registration or passwordless admin entry.** Password reset emails only send to registered admin users via configured SMTP.

---

## 3. Input Handling, Theme CSS & Embed Sanitization

1. **Dynamic CSS Tokens (`ThemeCssGenerator`):**
   - Color fields must strictly match `/^#[0-9A-Fa-f]{6}$/`. Any invalid value falls back to the safe default token and throws a Filament validation error on save.
   - `font_family` and `border_radius_style` are validated against closed PHP `enum` cases — free-text CSS input is **forbidden**.
   - Generated CSS outputs inside `<style>:root { --color-primary: #3D4199; ... }</style>` with values strictly checked (`e()` / regex verified) so `</style>` breakout is impossible.
2. **Map Embed Allowlist (`MapUrlSanitizer`):**
   - `GeneralSettings.map_embed_url` must parse with scheme `https`, host `www.google.com` (or `maps.google.com`), and path starting with `/maps/embed`. Other URLs are rejected on save and never rendered in `<iframe src>`.
3. **Rich Text Content:**
   - Filament `RichEditor` content passed through `{!! ... !!}` must first pass Symfony `HtmlSanitizer` with a tight allowlist (`p, br, strong, em, ul, ol, li, h2, h3, h4, a[href|target|rel]`), stripping `<script>`, `<iframe>`, `on*` attributes, and `javascript:` URIs.

---

## 4. Public Contact Form Anti-Spam

1. **Honeypot + Minimum Fill Time:** `spatie/laravel-honeypot` rejects submissions with filled hidden field or submitted in `< 3` seconds.
2. **Rate Limiting:** Named Laravel `RateLimiter::for('inquiries', ...)` limits `POST /contact` and `POST /en/contact` to **5 submissions per 10 minutes per IP** (`429 Too Many Requests` with friendly localized message).
3. **Optional Cloudflare Turnstile:** When `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` are populated in `.env`, server verifies the Turnstile token via Cloudflare's `siteverify` API before persisting.
4. **Resilient Failure Handling:** If SMTP fails, the inquiry still commits to SQLite and an error without PII is logged; the visitor does not lose their request.

---

## 5. HTTP Security Headers (FrankenPHP / Caddyfile + Middleware)

Set on all public and admin responses:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`
- `Cross-Origin-Opener-Policy: same-origin`
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` (emitted on HTTPS / `X-Forwarded-Proto: https` responses across both PHP routes and static assets via `docker/Caddyfile`)
- `/storage/*` static uploads additionally emit `Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; frame-ancestors 'self'; sandbox` and return `403` for `*.php`, `*.phtml`, `*.phar`.
- `Content-Security-Policy`:
  - `default-src 'self'`
  - `script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com` on public pages (`'unsafe-eval'` added strictly on `/admin*` and `/livewire*` where Filament/Livewire evaluates dynamic expressions)
  - `style-src 'self' 'unsafe-inline'` (all fonts self-hosted — zero external `fonts.googleapis.com` calls!)
  - `img-src 'self' data: blob:` on public pages (official YouTube thumbnail/avatar hosts `i.ytimg.com`, `i1..i4.ytimg.com`, `i9.ytimg.com`, `yt3.ggpht.com`, `yt3.googleusercontent.com` added strictly on `/admin*` and `/livewire*` for YouTube channel import previews)
  - `font-src 'self' data:`
  - `connect-src 'self' https://challenges.cloudflare.com` (`blob: data:` added strictly on `/admin*` and `/livewire*` for Filament FilePond previews)
  - `frame-src 'self' https://www.google.com https://challenges.cloudflare.com https://www.youtube-nocookie.com https://www.youtube.com`
  - `frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self'`
- `X-Robots-Tag: noindex, nofollow` on `/admin*`, `/livewire*`, `?preview=1`, and `404` responses.

---

## 6. Personal Data & Privacy Compliance (Egypt PDPL — Law No. 151 of 2020)

- **Scope:** Contact form collects visitor `name`, `phone`, optional `email`, `service_slug`, and `message`. No sensitive IDs, financial data, or third-party ad tracking pixels are collected at launch.
- **Purpose & Consent:** Clear checkbox/notice next to the contact submit button linking to `/privacy` (`/en/privacy`), storing `consent_accepted_at` timestamp on each inquiry.
- **Data Minimization:** IP addresses are not displayed in the admin inbox; only masked/hashed rate-limit keys are used for abuse prevention.
- **Retention & Deletion:** Inquiries are retained for a maximum of **24 months** (`inquiries:prune` scheduled Artisan command archives/deletes older entries) unless deleted sooner upon customer request or via Filament Admin.
- **Data Residency:** Hosted on the owner's chosen VPS; privacy policy discloses email transit provider when configured.

---

## 7. Container, Supply Chain & Backup Hardening

- Pin exact image tags in `Dockerfile` and exact package versions in `composer.lock` / `package-lock.json`.
- Run `composer audit` and `npm audit` on every `./scripts/check.sh` run.
- Container resource cap in `compose.yml` (`mem_limit: 512m`, `cpus: 1.0`, `no-new-privileges: true`) isolates Tiqnia from sibling apps on the VPS.
- `Dockerfile` `prod` stage pins `ENV APP_ENV=production` and `ENV APP_DEBUG=false`, and `scripts/update.sh` aborts production deploys if `APP_DEBUG` is truthy or `APP_ENV` is not `production`.
- Backups under `/opt/tiqnia/backups/` are created by `scripts/backup.sh` with `umask 077`, `chmod 700` directories and `chmod 600` files, atomic `sqlite3 .backup` + `PRAGMA integrity_check`, 14-daily / 4-weekly rotation, and exclude `.env` secrets.

---

## 8. Incident Response & PR Security Checklist

**If a secret or credential is leaked or suspected:**
1. Immediately rotate `APP_KEY`, SMTP password, and admin passwords on the VPS.
2. Inspect `/opt/tiqnia/data/logs/` and inquiry table for anomalies.
3. Scrub leaked commits from git history if ever pushed.

**Every PR must check:**
- [ ] All inputs validated server-side; zero raw SQL or unescaped `{!! !!}` without sanitizer
- [ ] New Filament resources have explicit Policy + Pest unauthorized-access tests
- [ ] Zero real emails, tokens, passwords, or `.sqlite` files in `git diff`
- [ ] Dynamic colors/fonts/URLs strictly allowlisted

---

## 9. Store controls (Phase 7a)

1. **Never trust a price from the browser.** The cart posts product IDs and quantities only. `OrderPlacementService` re-prices every line from the `products` table inside a `DB::transaction`.
2. **Atomic stock.** Availability is re-checked with `lockForUpdate` and stock is decremented in the same transaction that creates the order. Two customers cannot both buy the last item. The deduction happens exactly once, at placement (checkout or manual panel order); admin confirm never deducts again; cancelling restores the stock exactly once, guarded by `orders.stock_restored_at`.
3. **Admin-only money.** `cost_price` (and the derived margin) are admin-only. They never appear in a public DTO, Blade view, sitemap, JSON-LD block, or API response. A Pest test asserts this.
4. **No public order list.** An order is shown only with its reference AND the matching customer phone (digits compared, session flag). A wrong phone returns 404 and reveals nothing.
5. **Checkout anti-spam.** Same as `/contact`: Spatie honeypot + 3-second minimum fill time + `throttle:store-checkout` (5 attempts / 10 minutes by IP) + optional Turnstile.
6. **Excel/CSV & Bulk ZIP media import is admin-only.** Supports `.xlsx` and `.csv` (max 5 MB, BOM/Windows-1256 safe) plus optional bulk product/category image `.zip` packages (max 50 MB, zip-slip / extension / MIME allowlist validated). Files are parsed and staged for visual review first without writing anything; only valid selected rows/images are applied inside a transaction. A row with an invalid price or bad data is reported and excluded.

---

## 10. TechZone-POS Unified Sync API (`/api/v1/pos/*` v1.1)

1. **Zero-Trust Guard (`VerifyPosHmacSignature`):**
   - Kill switch (`pos_sync_enabled = false`) and missing credentials return `503`.
   - Optional IP/CIDR allowlist returns `403`.
   - Bearer token is stored hashed (SHA-256) and compared with `hash_equals`; HMAC-SHA256 secret is stored via `Crypt::encryptString()`.
   - Timestamp drift strictly enforced at `±300s`, nonces (`^[A-Za-z0-9_-]{1,64}$`) claimed atomically for 10 minutes **only after** HMAC verification to prevent unauthenticated nonce poisoning (`401`).
   - Payload caps strictly enforced: `256 KB` for JSON payloads, `5 MB` for uploaded image files (`413`).
   - Optional `X-Pos-Idempotency-Key` replays cached `2xx` responses for 24 hours per `(client_id, endpoint, idempotency_key)` to prevent duplicate writes on network retries.
2. **Three Literal HMAC-SHA256 Canonical Forms (constant-time `hash_equals`):**
   - JSON `POST`: `"{timestamp}.{nonce}.{raw_json_body}"`
   - `GET` / `DELETE`: `"{timestamp}.{nonce}."`
   - Multipart `POST /media/upload`: requires `X-Pos-Content-Sha256` matching actual file SHA-256, then signs `"{timestamp}.{nonce}.{X-Pos-Content-Sha256}.{entity_type}.{entity_sync_uuid}.{role}.{sort_order}"`
3. **Media Hardening (`PosMediaSyncService`):**
   - Verifies actual Magic Bytes + `finfo` + `getimagesize` (`image/jpeg`, `image/png`, `image/webp` only; rejects `SVG`/`HTML`/`GIF`/corrupt images with `422`).
   - Re-encodes every accepted image to `WebP` via PHP GD, persisting both `source_sha256` and `stored_sha256` to match safely without infinite re-upload loops.
4. **Confidentiality & Privacy:**
   - `cost_price` (integer piasters) is admin/POS-sync only — strictly excluded from public storefront DTOs, HTML, search, and JSON-LD.
   - `GET /api/v1/pos/pending-web-deductions` exposes zero customer PII (no name, phone, email, or delivery address).
   - `products-upsert` never modifies `stock_quantity`; stock changes remain exclusively on `stock-deltas` / `stock-snapshot` / `pending-web-deductions`.
   - Hard deletes (`forceDelete`) are blocked for any product or category referenced by historical `order_items`; soft-delete (`deleted_at`) preserves accounting/order integrity.
7. **No payment data.** 7a is cash on delivery only. No card numbers, no gateway secrets, no payment fields exist anywhere in 7a.
8. **Policies.** Default-deny policies (`AuthorizesAdminCrud`) exist for `Product`, `ProductCategory`, `Order`, `OrderItem`, each with tests. `Order::create` is allowed for panel admins only (manual phone / walk-in orders); `OrderItem::create/delete` are denied in the panel. The edit form's status dropdown excludes "cancelled" so stock restore can only happen through the Cancel action.
9. **PII & Legal Policies.** Orders add customer name, phone, optional email, and delivery address to the PDPL scope (Law 151/2020), explicitly disclosed in `/privacy` (`/en/privacy`) alongside the bilingual Return, Exchange & Warranty Policy at `/return-policy` (`/en/return-policy`, linked from footer and `/checkout`). Same handling as inquiries: consent timestamp stored, zero PII in logs, admin-only access, and scheduled monthly `orders:anonymize-old` (default 36 months on closed `delivered`/`cancelled` orders) that redacts personal contact fields while preserving accounting totals.
10. **New dependency.** `phpoffice/phpspreadsheet` (approved by the owner 22 Nov 2026 18:29) is required for `.xlsx` import/export. Pin it in `composer.lock`, run `composer audit`, and record the decision in `docs/STACK.md` + ADR-0009.
11. **Stock lifecycle.** Deduct once at placement (checkout or manual panel order, same service, same transaction). Admin confirm changes status only. Cancel restores stock once, guarded by `orders.stock_restored_at`; a second cancel restores nothing.

---

## 10. Video library controls (Phase 8 — ADR-0011)

1. **API key is a secret.** `VideoSettings::youtube_api_key` is stored with Spatie `encrypted()`, is never rendered in Blade/JSON/Livewire state after save (masked input), and is never written to logs or exception messages.
2. **Outbound allowlist (SSRF).** Server-side requests go only to `https://www.googleapis.com/youtube/v3/*`, the channel RSS endpoint (`https://www.youtube.com/feeds/videos.xml`), and the oEmbed endpoint (`https://www.youtube.com/oembed`) for single-video metadata when no API key is set; images are downloaded only from `https://i.ytimg.com/`, `https://i9.ytimg.com/`, `https://yt3.ggpht.com/`, and `https://yt3.googleusercontent.com/`. Admin-supplied URLs are parsed to IDs and never fetched directly. All requests use short timeouts and a 5 MB image cap.
3. **Strict identifiers.** Video IDs `^[A-Za-z0-9_-]{11}$`, channel IDs `^UC[A-Za-z0-9_-]{22}$`; anything else is rejected before any network call or DB write.
4. **Duplicate guard.** `youtube_videos.youtube_video_id` and `youtube_channels.youtube_channel_id` are DB-unique; the `UniqueYoutubeVideo` rule (ignoring the current record on edit) runs on every create/update/import path.
5. **Output escaping.** Imported titles/descriptions are untrusted text: rendered escaped, URLs auto-linked with `rel="nofollow noopener ugc"` and `target="_blank"`; no imported HTML is ever rendered.
6. **Embeds.** Player uses the existing CSP `frame-src` allowance for `https://www.youtube-nocookie.com` and loads the iframe only after user interaction. No CSP widening is required because thumbnails are served locally.
7. **Authorization.** Default-deny policies for `YoutubeChannel` / `YoutubeVideo`, `videos.import` for the import page, `settings.videos.manage` for settings; fetch/import actions are rate-limited per admin to protect quota.

---

## 11. Automated Security Audit & Safe Update Center (`2026-12-02`)

1. **Automated 3-layer scanning:** `php artisan security:audit` runs daily via `routes/console.php` (`04:00`) and automatically on `/admin/manage-security-center` when the cached report is missing or older than 24 hours (`SecurityAuditService` + `FrontendRuntimeAuditService`), inspecting Composer (`composer audit` & `composer outdated --direct`), frontend npm (`registry.npmjs.org` bulk advisories & latest versions), and pinned `Dockerfile` runtime images (`dunglas/frankenphp`, `node`, `composer` verified against Docker Hub).
2. **Allowlisted local-only execution:** `SecurityAuditService` and `FrontendRuntimeAuditService` use Symfony/Laravel `Process` with hardcoded array arguments (never shell interpolation). Security updates (`applySecurityUpdate`), Composer safe updates (`applySafePackagesUpdate`), npm lockfile-only updates (`applySafeNpmUpdate` using `--package-lock-only` via dev-only `nodejs/npm` so Windows `node_modules` is never altered), and verified `Dockerfile`/`.nvmrc` runtime tag updates (`applySafeRuntimeUpdate`) all require active `is_super_admin = true` + `security.audit.manage` + explicit UI confirmation, strictly refuse execution when `APP_ENV === 'production'`, automatically synchronize pinned versions across `AGENTS.md`, `README.md`, `docs/STACK.md`, `docs/FILES.md`, and `docs/CHANGELOG.md` via `StackDocsVersionSyncService`, and display the exact required local rebuild command (`npm ci && npm run build` or `docker compose up -d --build`).
3. **Panel alert banner:** `resources/views/filament/security-alert-banner.blade.php` (`PanelsRenderHook::CONTENT_START`) notifies authorized admins across `/admin` whenever `advisoryCount > 0` and prompts them to review and confirm the update.

---

## 12. Store Growth & After-Sales Controls (Phase 14 — `2026-12-20`)

1. **Product reviews moderation & privacy:** `POST /shop/{slug}/reviews` is protected by `ProtectAgainstSpam` + `throttle:product-reviews` (`5 / 10 min`). Reviews always persist with `is_approved = false`, `is_verified_buyer` is computed strictly server-side from delivered customer orders (`OrderStatus::Delivered`), only an HMAC-SHA256 `ip_hash` is stored (zero raw email, phone, or IP), and user text is Blade-escaped (`{{ }}`).
2. **Product bundles atomic accounting:** `OrderPlacementService::place()` locks all distinct component `products` rows (across single-item cart AND bundle components) in ascending ID order with `lockForUpdate()`, prevents overlapping oversell, deducts each product once, and allocates `bundle_price * qty` proportionally in integer piasters (remainder on last component) so COGS, profit reports, and single-time cancellation stock restoration remain exact.
3. **Privacy-safe warranty lookup (`/warranty`):** Protected by `ProtectAgainstSpam` + `throttle:warranty-lookup` (`10 / 10 min`) and `X-Robots-Tag: noindex, nofollow` (plus excluded from `public/sw.js`). Serial lookups return only product name, masked order reference (`TQ-***XYZ`), serial, dates, and status — **never** customer name, phone, email, or address. Order lookups verify phone via `hash_equals` on normalized digits.
4. **Comparison matrix (`/compare`):** Session-only (`store.compare`, capped at `4` published products), `X-Robots-Tag: noindex, nofollow`, excluded from `public/sw.js`, with CSP-safe AJAX toggles in `resources/js/app.js`.

---

## 13. Operations, Returns, Abandoned Carts & Audit Controls (Phase 15 — `2026-12-20`)

1. **Opt-in abandoned carts (PDPL Law 151/2020):** No silent tracking or session harvesting. `POST /checkout/remind` requires `ProtectAgainstSpam`, `throttle:stock-alerts`, explicit `consent = accepted`, and at least one contact method (`phone` or `email`). Only product/bundle IDs and quantities are stored (zero prices). Matching records are deleted automatically upon order completion and expired records are purged daily by `abandoned-carts:prune` (`30` days).
2. **Waybill access & cache control:** `/admin/orders/{order}/waybill` requires `auth` and `orders.view` (`403` otherwise) and sends `Cache-Control: no-store, private` + `X-Robots-Tag: noindex, nofollow`.
3. **Returns window & accounting integrity:** Customer return requests (`POST /account/orders/{reference}/returns`) enforce owning customer scope, `OrderStatus::Delivered`, and `store.return_window_days` (`14` days default). Only `received`/`refunded` returns subtract revenue and COGS in `SalesReportBuilder`.
4. **Automated Phase 14 security regression suite:** `tests/Feature/Phase14SecurityAuditTest.php` permanently verifies guest/customer invoice IDOR protection (`404`), admin waybill RBAC (`403`), review/warranty rate limits (`429`), XSS escaping in `specs`/reviews, zero `cost_price` exposure, and absence of `'unsafe-eval'` in public CSP headers. `Product::localizedSpecs()` guards values with `is_scalar()`.
5. **Public order tracking (`/track-order`):** Protected by `ProtectAgainstSpam`, `throttle:track-order` (`10 / 10 min`), `X-Robots-Tag: noindex, nofollow`, and excluded from `public/sw.js`. Returns masked references (`TQ-***XYZ`), order status, carrier name, and dates only — zero PII (name, email, phone, address, items, or prices). Full order details and invoices remain behind phone verification (`hash_equals`) on `/order/{reference}`.
