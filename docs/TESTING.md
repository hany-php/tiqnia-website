# Testing Strategy & Local Quality Gate (`TESTING`)

> **No GitHub Actions:** Per owner decision ([`ADR-0006`](adr/0006-local-quality-gates-no-github-actions.md)), all automated checks execute locally inside Docker + host Playwright via `./scripts/check.sh` and `.git/hooks/pre-push` instead of GitHub Actions runners.

---

## 1. Test Layers

| Layer | Tool | Location | Purpose |
|---|---|---|---|
| Code Style | Laravel Pint `1.33.0` | `./vendor/bin/pint --test` | Enforce consistent PSR-12 / Laravel PHP formatting |
| Static Analysis | Larastan `3.16.0` (level 6+) | `./vendor/bin/phpstan analyse` | Catch type mismatches, unsafe calls, missing properties |
| Unit Tests | Pest `5.4.0` | `tests/Unit/` | Pure logic: `ThemeCssGenerator` sanitization, `MapUrlSanitizer`, `JsonLdBuilder`, `ArchitectureTest`, DTOs |
| Feature & Auth Tests | Pest + `pest-plugin-laravel` + `pest-plugin-livewire` | `tests/Feature/` | HTTP routes, 301 redirects, Filament resources, Policies (Access Matrix), Inquiry DB + Mail fake, Honeypot & rate limits |
| E2E & Visual RTL/LTR | Playwright `1.66.0` | `tests/e2e/smoke.spec.ts` | Real browser flows: mobile menu, language switch, portfolio filter, contact form submission, zero horizontal overflow |
| Accessibility | `@axe-core/playwright` `4.14.1` | `tests/e2e/smoke.spec.ts` | Automated WCAG 2.1 AA scan (`0` critical/serious violations) |
| Performance & SEO | Lighthouse CLI (local against Docker) | [`scripts/lighthouse.sh`](../scripts/lighthouse.sh) | Verify Core Web Vitals, page weight `< 1 MB`, Performance `>= 90`, A11y `>= 95`, Best Practices `>= 90`, SEO `>= 95` (`100` target) across core, Store (`/shop`), and Videos (`/videos`) |
| Dependency Security | `composer audit` & `npm audit` | `./scripts/check.sh` | Flag known CVEs before merge/deploy |

---

## 2. Mandatory Test Coverage

Every PR adding or modifying behavior must cover:
1. **Access Matrix (`tests/Feature/AccessControlTest.php`):** Every row in [`DATA-MODEL.md`](DATA-MODEL.md#4-access-matrix-every-row-must-have-automated-policyfeature-tests) — unauthenticated users cannot access `/admin`, cannot read `inquiries` or draft pages, and cannot read `recipient_email`.
2. **Security Boundaries:** Invalid CSS colors/fonts rejected, non-Google-Maps iframe URLs rejected, honeypot/too-fast/rate-limited inquiry submissions blocked, XSS payloads escaped.
3. **Critical Lead Flow:** Contact submission writes to SQLite (`inquiries`) AND triggers mail to the configured `NotificationSettings.recipient_email` (and survives simulated mail exception gracefully without losing DB record).
4. **Bilingual & Redirect Integrity:** Both `/` (`ar` RTL) and `/en` (`en` LTR) return `200`, switch cleanly, and all 5 legacy `.html` paths return `301`.
5. **Translation Completeness & Key Parity (`tests/Unit/TranslationIntegrityTest.php`):** Scans every PHP and Blade file in `app/` and `resources/views/` to guarantee 100% of referenced `ui.*` keys exist with non-empty values in BOTH `lang/ar/ui.php` and `lang/en/ui.php` (zero raw `ui.*` leaks in any Filament column, form tab, or public page).
6. **Regression First:** Every bug discovered in staging or production gets a failing test written before the fix.

---

## 3. Commands (Inside Docker Container)

```bash
# Run individual checks
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse
docker compose exec app ./vendor/bin/pest
docker compose exec app composer audit

# Build frontend assets, verify JS syntax & audit npm
npm run lint:js
npm run build
npm audit --audit-level=high

# Run Playwright E2E + Axe against local Docker app (http://localhost:8080)
npx playwright test

# Unified local quality gate (exact execution order)
./scripts/check.sh
```

---

## 4. Test Environment Isolation

- **Database:** Pest uses a disposable SQLite test database (`DB_DATABASE=:memory:` wiped via `RefreshDatabase`) — **never** touches development or production SQLite files. [`phpunit.xml`](../phpunit.xml) MUST declare both `<server name="..." value="..."/>` and `<env name="..." value="..." force="true"/>` entries so Docker `env_file` container variables in `$_SERVER` and `$_ENV` never leak into Pest's `RefreshDatabase`.
- **Mail:** Unit/Feature tests use `Mail::fake()`; Phase 4 integration & Playwright E2E verify actual SMTP delivery into local **Mailpit** (`http://localhost:8025/api/v1/messages`), keeping test data free of real customer PII.
- **Deterministic Seeders:** `TestingSeeder` populates predictable Arabic/English services, sample projects (`is_sample = true`), FAQs, and dummy `example.com` emails.
- **Frozen Time:** Time-sensitive tests (honeypot minimum time, retention queries) use `Carbon::setTestNow(...)`.

---

## 5. Playwright Device & Locale Projects

| Project | Viewport | Locale & Direction |
|---|---|---|
| `mobile-ar` | `375 x 812` | `ar-EG` (`dir="rtl"`) |
| `mobile-en` | `375 x 812` | `en-US` (`dir="ltr"`) |
| `desktop-ar` | `1440 x 900` | `ar-EG` (`dir="rtl"`) |
| `desktop-en` | `1440 x 900` | `en-US` (`dir="ltr"`) |

Every public route test asserts:
- `<html lang>` and `<html dir>` match expected locale.
- `document.documentElement.scrollWidth <= window.innerWidth` (no horizontal overflow).
- No broken images (`naturalWidth > 0`) or uncaught console/page errors.

---

## 6. Performance & Quality Budgets

| Metric | Budget |
|---|---|
| Lighthouse Mobile Performance | `>= 90` |
| Lighthouse Accessibility | `>= 95` |
| Lighthouse Best Practices | `>= 95` |
| Lighthouse SEO | `100` |
| First-load total page weight | `< 1.0 MB` (target `< 600 KB`) |
| Server TTFB (cached settings/page) | `< 300 ms` |
| Axe critical/serious violations | `0` |

---

## 7. Local Quality Gate Pipeline Order (`./scripts/check.sh` / `.\scripts\check.ps1`)

> **Check-Only Gate Integrity:** Step 2 always runs `./vendor/bin/pint --test` (non-mutating; auto-formatting requires explicit `--fix` / `-Fix` before re-running). In Smart Incremental Mode, modifying or deleting files under `app/`, `config/`, `database/`, `routes/`, `lang/`, `resources/views/`, or `composer.*` triggers full `Larastan` and the full `Pest` suite — changing application PHP never skips tests.

1. Verify `.github/workflows/` does not exist and no `.env` is staged.
2. `docker compose exec -T app ./vendor/bin/pint --test`
3. `docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=1G`
4. `docker compose exec -T app ./vendor/bin/pest`
5. `npm run lint:js` + `npm run build`
6. `npx playwright test` (against `docker compose` local stack)
7. `docker compose exec -T app composer audit` + `npm audit --audit-level=high`

## 8. Flaky Test Policy
- Zero blind `waitForTimeout()` calls in Playwright; always wait on locators or HTTP responses.
- Any flaky test is fixed or quarantined immediately with an explicit issue note; tests are never silently deleted or `->skip()`ped to green a gate.
