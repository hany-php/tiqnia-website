# Security & Privacy Specification (`SECURITY`)

## 1. Threat Model Summary

| Asset | Primary Threats | Controls Implemented |
|---|---|---|
| **Filament Admin (`/admin`)** | Brute-force login, credential stuffing, session hijack | Strong hashed passwords (`bcrypt`/`argon2id`), login rate limiting, mandatory TOTP 2FA, HTTPS-only `Secure` + `HttpOnly` + `SameSite=Lax` cookies |
| **Customer Inquiries (`inquiries` table)** | Unauthorized read/leak, spam flood, XSS in admin preview | Default-deny `InquiryPolicy` (no public read/API), Honeypot + min-fill timer + IP rate limiting (5 req / 10 min), strict validation & Blade auto-escaping |
| **Dynamic Theme & Rich Content** | CSS injection (`</style>` breakout), stored XSS, rogue iframe phishing | Regex hex color validation (`^#[0-9A-Fa-f]{6}$`), font key enum allowlist, HTML sanitizer on rich text, strict Google Maps URL prefix allowlist |
| **Uploaded Media (`/data/storage`)** | Arbitrary PHP execution, oversized uploads, SVG XSS | Allowlist raster uploads (`jpg`, `png`, `webp`) via Spatie Media Library (`max 5 MB`), convert to `WebP`, serve static only (Caddy disables script execution in `/storage`), SVG blocked for general uploads unless sanitized |
| **SMTP & App Secrets (`.env`)** | Secret leak in git or logs | `.env` gitignored, `.env.example` contains fake placeholders only, PII masked in logs, server `.env` chmod `600` inside `/opt/tiqnia/` |
| **Shared VPS & Database** | Cross-container impact, SQLite corruption during backup | Container memory/CPU caps (`512m` / `1.0`), no host 80/443 binding, non-root execution inside container where supported, `sqlite3 .backup` atomic snapshots |

---

## 2. Authentication & Authorization

- **Admin Panel (`/admin`):** Powered by Filament 5 with `auth()` middleware, session regeneration on login, and configurable session lifetime (`120` minutes).
- **Multi-Factor Authentication (2FA):** Enabled in Filament `AdminPanelProvider` using Filament 5's built-in TOTP app authentication + recovery codes.
- **No public registration or passwordless admin entry.** Password reset emails only send to registered admin users via configured SMTP.
- **Default-Deny Policies:** Every Eloquent model has an explicit Policy registered; non-admin callers receive `403` / `404` on admin operations.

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
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` (via edge proxy HTTPS)
- `Content-Security-Policy`:
  - `default-src 'self'`
  - `script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com` on public pages (`'unsafe-eval'` added strictly on `/admin*` and `/livewire*` where Filament/Livewire evaluates dynamic expressions)
  - `style-src 'self' 'unsafe-inline'` (all fonts self-hosted — zero external `fonts.googleapis.com` calls!)
  - `img-src 'self' data: blob:`
  - `font-src 'self' data:`
  - `connect-src 'self' https://challenges.cloudflare.com`
  - `frame-src 'self' https://www.google.com https://maps.google.com https://challenges.cloudflare.com`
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
- Backups under `/opt/tiqnia/backups/` have `chmod 700` permissions and exclude `.env` secrets or encrypt archives before off-server transfer.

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
