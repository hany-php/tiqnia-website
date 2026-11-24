# Security Review — tiqnia-website (2026-11-22)

- Repository: `hany-php/tiqnia-website` (private)
- Commit reviewed: `f7e23be1682c1b0932d09e66de4e875efc108f09`
  — "Complete Tiqnia Website & CMS settings", 2026-11-22T14:31:53Z, by Hany Hassan
- Reviewer: Muse, programming assistant for Hany Hassan Khalil
- Scope: docs + repository structure + the files actually read
  (`AGENTS.md`, `CLAUDE.md`, `docs/SECURITY.md`, `docs/ROADMAP.md`,
  `docs/DATA-MODEL.md`, `docs/DEPLOYMENT.md`, `docs/OPEN-QUESTIONS.md`,
  `docs/README.md`, `composer.json`, `.env.example`, `.gitignore`,
  `Dockerfile`, `docker/Caddyfile`, `compose.yml`, `routes/web.php`,
  `docs/adr/` index). 284 tracked files are recorded in `docs/FILES.md`;
  this review did NOT read all 284 files line by line.
- What was NOT done: the app was not run, `./scripts/check.sh` was not
  executed, the production `.env` and the VPS were not inspected.

## 1. Verdict in one paragraph

The project is well documented and its security design is sound for a
corporate site + CMS. Phases 0–5 are marked ✅ in `docs/ROADMAP.md`.
Nothing in the files read shows a leaked secret or an obviously
exploitable public endpoint. The store must NOT go live before Phase 6
(deployment) is finished, because the site itself is not live yet:
`tiqniacom.com` still has a redirect loop, production SMTP is undecided,
and the proxy network is unknown (see F1). The store adds new risk
(payment, customer PII, stock races) — see F5–F6 and the store plan.

## 2. Verified strengths

- **Secrets are not in git.** `.gitignore` excludes `.env`, `.env.*`
  (except `.env.example`), `database/*.sqlite`, `storage/app/*`,
  `storage/logs/*.log`. `.env.example` contains placeholders only.
- **Uploads cannot execute code.** `docker/Caddyfile` returns 403 for
  `*.php`, `*.phtml`, `*.phar` under `/storage/*`, and serves that path
  statically from `/data/storage/app/public`.
- **Security headers are set in Caddyfile:** `X-Content-Type-Options:
  nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy:
  strict-origin-when-cross-origin`, `Permissions-Policy:
  geolocation=(), microphone=(), camera=()`, and `-Server`
  (removes the Server header).
- **Public routes are tight.** `routes/web.php` constrains slugs to
  `^[a-z0-9-]+$`, and the catch-all page slug explicitly excludes
  `admin`, `up`, `livewire`, `storage`, `en`, `ar`. Legacy `.html`
  URLs return 301. `POST /contact` has `ProtectAgainstSpam`
  (honeypot) + `throttle:inquiries`.
- **Dev ports are localhost-only.** `compose.yml` binds the app and
  Mailpit to `127.0.0.1` only.
- **Production image is stripped.** `Dockerfile` prod stage removes
  `legacy`, `design`, `docs`, `tests`, sets `expose_php=Off`,
  `upload_max_filesize=10M`, `post_max_size=12M`.
- **Stack is pinned and audited.** `composer.json` pins Laravel
  `13.43.0`, Filament `5.11.4`, Livewire `4.4.9`, PHP `^8.5`
  (Docker runs PHP 8.6.0 per ADR-0007). `./scripts/check.sh` runs
  Pint, Larastan, Pest, Playwright and `composer`/`npm audit`.
- **Structure follows the docs.** `app/` has `Policies/`, `Services/`,
  `Settings/`, `Support/`, `Filament/`, `Http/`, `Mail/`, `Models/`,
  `Enums/` as described in `AGENTS.md`. No GitHub Actions, per
  ADR-0006 (owner constraint).

## 3. Findings

### F1 — HIGH — Do not launch before Phase 6 (pre-launch blocker)
Phase 6 in `docs/ROADMAP.md` is ⬜ (not started). `docs/DEPLOYMENT.md`
records, verified 2026-11-19: `https://tiqniacom.com` fails with too
many redirects; the proxy engine/network name is unknown
(`OPEN-QUESTIONS.md` Q1–Q2); production SMTP is undecided (Q3).
Action: finish the Phase 6 gate first (valid SSL, 0 redirect loops,
admin password rotated + 2FA on, backup + restore drill passed,
other VPS sites healthy). The store is Phase 7, after Phase 6.

### F2 — MEDIUM — CSP and HSTS are not in `docker/Caddyfile`
`docs/SECURITY.md` §5 lists CSP and HSTS, but the Caddyfile actually
read sets neither — it sets the other headers listed in §2 above.
They are presumably set by the `SecurityHeaders` middleware and/or
the edge proxy. Action: verify with a live response (curl the
production homepage and `/admin`) that CSP and HSTS are present on
all responses, including `/admin*` and `/livewire*`, before launch.
If they are missing anywhere, add them in the Caddyfile as the
single source of truth.

### F3 — MEDIUM — `APP_DEBUG` is not forced off in production
`.env.example` correctly has `APP_ENV=local` / `APP_DEBUG=true` for
local use. The Dockerfile prod stage sets `ENV APP_ENV=production`
but does not set `APP_DEBUG=false`. If a production `.env` is ever
copied from the example without changing that line, debug pages can
leak stack traces and config. Action: in the deploy runbook, fail
the deploy when `APP_DEBUG=true` with `APP_ENV=production`, and
consider setting `APP_DEBUG=false` in the prod image.

### F4 — MEDIUM — Admin seed password rotation is a manual step
`docs/DEPLOYMENT.md` says: rotate the seeded admin password
immediately on first `/admin` login and enable TOTP 2FA. No
automated enforcement was found in the files read. Action: do it
on launch day, verify 2FA works, and record the date in
`docs/CHANGELOG.md`. Never reuse the seed password.

### F5 — MEDIUM (store) — SQLite stock races on concurrent orders
SQLite + WAL is fine for the corporate site, but a store needs
atomic stock handling: two customers buying the last item at the
same time must not both succeed. Action for the store: decrement
stock inside a DB transaction at order confirmation (not at cart
add), re-check stock at checkout, use unique order references,
and include the orders tables in the nightly backup + restore drill.
Keep the 512 MB / 1 CPU container cap under review once the store
is live.

### F6 — MEDIUM (store) — No payment decision yet
There is no payment provider in `composer.json` and no payment
decision in `OPEN-QUESTIONS.md`. Action: decide before building
checkout — recommended v1 is catalogue + cart + order request with
cash on delivery / WhatsApp confirmation and no card handling at
all. Online card payment (Phase 7b) must use an external gateway
hosted page/redirect. Never store card numbers, CVV, or gateway
secrets in the database or in git. Add the decision to
`docs/OPEN-QUESTIONS.md` (Q11).

### F7 — LOW — Code-wide secret scan could not be completed here
GitHub code search for this private repo returned 0/incomplete
results via the API, so no claim is made that zero `env()` calls
exist outside `config/` or that zero secrets exist in history.
Action: run the local gate (`./scripts/check.sh`, which includes
`composer audit` / `npm audit`) plus a local `grep` for
`APP_KEY`, `password`, `secret`, `token` in tracked files, and
enable GitHub secret scanning if available, before launch.

### F8 — LOW — `docs/FILES.md` records 10 verified gaps
Commit `7d42316f35752b95031bfb38b0728cf063f5fc50` says 10 gaps were
recorded but not fixed. Action: re-read those 10 gaps before the
store build and either fix them or record explicitly that each one
is out of scope for the store.

## 4. Store-specific rules (must be in the store build)

- Never trust a price from the browser: re-price every order
  server-side from the products table.
- No public order list: a customer sees an order only with its
  reference + phone number; admin sees orders only via policy.
- Every new store model gets a default-deny Policy + Pest tests for
  unauthorised access, as `AGENTS.md` requires.
- Checkout gets the same anti-spam treatment as `/contact`:
  honeypot + minimum-fill timer + rate limiting.
- Customer PII (name, phone, address) extends the PDPL scope in
  `docs/SECURITY.md` §6: update the privacy page, retention and
  deletion rules for orders before launch.

## 5. How this review was done

Read-only GitHub API reads on 2026-11-22, after Hany selected
`tiqnia-website` in the Muse GitHub App installation. No file was
modified in the repository by this review. The review text itself
is a draft in the programming workspace; it is pushed to the repo
only after Hany approves, on branch `phase-7/store-plan`, following
the repo's Mandatory Documentation Rule.
