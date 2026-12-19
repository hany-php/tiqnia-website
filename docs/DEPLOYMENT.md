# Deployment Architecture (`DEPLOYMENT`)

## 1. Observed DNS & Hosting Facts (Verified `2026-11-19`)
- **Domain:** `tiqniacom.com`
- **Nameservers:** `ns1.dns-parking.com` (`162.159.24.201`), `ns2.dns-parking.com` (`162.159.25.42`) — Hostinger DNS.
- **A Record:** `72.61.96.141` (Owner's shared Hostinger VPS).
- **Current Live Symptom:** `https://tiqniacom.com` currently fails with `Too many automatic redirections were attempted` (likely TLS termination mismatch between reverse proxy / Hostinger / Cloudflare Flexible SSL or conflicting redirect rules).
- **VPS Sibling Services:** Other websites/services already run on this VPS behind **Docker + Traefik or Nginx Proxy Manager** owning host ports `80` and `443` (exact proxy engine & external Docker network name to be verified read-only via SSH before Phase 6 — see [`OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md)).

---

## 2. Shared VPS Integration & Host-Persistent Layout

Per owner requirement, **all project source code, configuration, database, uploads, and backups reside in a fixed host directory** (`/opt/tiqnia/`) so files can be inspected, edited, backed up, or migrated at any time even if Docker stops or breaks.

```text
/opt/tiqnia/
├── app/                     # Git working copy of the repository (editable/updatable on host)
├── .env                     # Production secrets & config (chmod 600, outside Git)
├── data/                    # Bind-mounted into container at /data
│   ├── database/
│   │   └── database.sqlite  # SQLite WAL database + -wal / -shm files
│   ├── storage/             # Laravel storage (media uploads, WebP conversions, framework cache)
│   └── logs/                # Daily application & Caddy logs
└── backups/                 # Nightly timestamped snapshots (sqlite + media)
```

### Container Design (`compose.prod.yml`)
- **Image:** Built locally on VPS (or via Dockerfile in `/opt/tiqnia/app/`) from `dunglas/frankenphp:1.14.0-php8.6-alpine` (with `APP_ENV=production` and `APP_DEBUG=false` baked into `prod`) — **never relies on GitHub Packages (GHCR)**.
- **Ports:** Container listens strictly on internal port `8080` (`HTTP` inside container); **never publishes host `80` or `443`**.
- **Networking:** Joins the existing external proxy Docker network (`${DOCKER_PROXY_NETWORK:-proxy}`), allowing Traefik or Nginx Proxy Manager to forward `https://tiqniacom.com` -> `http://tiqnia-app:8080`.
- **Resource Limits:** `mem_limit: 512m`, `cpus: '1.0'`, `restart: unless-stopped`, `HEALTHCHECK` hitting `http://127.0.0.1:8080/up`.
- **Reverse Proxy Headers:** Laravel `TrustProxies` trusts private Docker bridge/proxy subnets and reads `X-Forwarded-Proto` / `X-Forwarded-Host` so FrankenPHP does NOT trigger an internal HTTP->HTTPS redirect loop when TLS already terminated at Traefik/NPM.

---

## 3. Deployment Model (Pull-Only — No GitHub Actions)

- **Zero GitHub Actions / Zero server credentials in GitHub** ([`ADR-0006`](adr/0006-local-quality-gates-no-github-actions.md)).
- Before **every** `git push` to `main`, run the full `/admin/manage-security-center` audit (`SecurityAuditService::runScan(true, true)`) to verify zero vulnerabilities and check for any same-day/same-hour safe Composer, `npm`, or Docker runtime updates, rebuild locally if updated, and pass `./scripts/check.ps1` / `./scripts/check.sh`.
- Quality gates (`./scripts/check.sh`) run locally before pushing to GitHub `main`.
- On release, the operator (or an authorized deploy agent following [`DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md)) runs the VPS deploy script inside `/opt/tiqnia/app`, which pulls tested `main` via read-only GitHub deploy key, builds the container image on-host, runs migrations, warms caches, and verifies `/up`.

---

## 4. Environment Variables (`.env.example` Reference)

| Variable | Purpose | Production Notes |
|---|---|---|
| `APP_KEY` | Laravel encryption key | Generate once (`php artisan key:generate`) and keep safe in `/opt/tiqnia/.env` |
| `APP_ENV` / `APP_DEBUG` | Environment & debug flag | `production` / `false` |
| `APP_URL` | Canonical public base URL | `https://tiqniacom.com` |
| `SESSION_SECURE_COOKIE` | Secure session cookie flag | Defaults automatically to `true` when `APP_ENV=production` or `APP_URL` starts with `https://` (`config/session.php`). Set `SESSION_SECURE_COOKIE=true` explicitly in `/opt/tiqnia/.env` if desired; never set `false` in production. |
| `APP_TIMEZONE` | Business timezone | `Africa/Cairo` |
| `DB_DATABASE` | SQLite path inside container | `/data/database/database.sqlite` |
| `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | Production SMTP credentials | Set real SMTP creds in `/opt/tiqnia/.env` (never Git) |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | Initial admin seed only | Rotate password immediately on first `/admin` login and enable 2FA |
| `ADMIN_NOTIFICATION_EMAIL` | Initial lead recipient seed | Seeds `NotificationSettings.recipient_email`; editable anytime from `/admin` UI |
| `DOCKER_PROXY_NETWORK` | Existing VPS proxy network name | Verified in Phase 6 (`traefik_proxy`, `npm_default`, `proxy`, etc.) |
| `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` | Optional Cloudflare Turnstile | Leave blank if not enabled |

---

## 5. Email Deliverability & DNS Checklist

1. Configure verified SMTP sender (`noreply@tiqniacom.com` on Hostinger Email, or transactional provider like Resend/Brevo).
2. Set DNS records on `tiqniacom.com` in Hostinger DNS / Cloudflare:
   - **SPF (`TXT`):** authorize SMTP sender IPs (`v=spf1 include:... ~all`).
   - **DKIM (`TXT`/`CNAME`):** cryptographic signature key from mail provider.
   - **DMARC (`TXT`):** `_dmarc.tiqniacom.com` starting with `v=DMARC1; p=quarantine; rua=...`.
3. Verify test inquiry arrives in inbox (not Spam) via Filament Settings test button.

---

## 6. Backups & Restore Policy

- **Schedule (VPS host `crontab -e`):**
  ```cron
  0 3 * * * /opt/tiqnia/app/scripts/backup.sh >> /opt/tiqnia/data/logs/backup.log 2>&1
  * * * * * cd /opt/tiqnia/app && docker compose -f compose.prod.yml --env-file /opt/tiqnia/.env exec -T app php artisan schedule:run >> /dev/null 2>&1
  ```
- **Method (`scripts/backup.sh`):**
  1. Atomic WAL-safe `sqlite3 .backup` + `PRAGMA integrity_check` (`chmod 600`) saved under `backups/daily/db-YYYYMMDD-HHMMSS.sqlite`.
  2. `tar -czf` of `storage/app/public` (excluding `.env` secrets, verified with `tar -tzf`, `chmod 600`).
  3. Permissions enforced via `umask 077` and `chmod 700` on `backups/`, `backups/daily/`, `backups/weekly/`.
- **Retention:** Automatic pruning keeps **14 daily** + **4 weekly** backups (Sunday / `--weekly` copy); copy weekly archive off-server (e.g., encrypted `rclone` / SFTP sync to secondary storage) for disaster recovery against full-VPS loss.
- **Restore Drill:** Run `./scripts/backup.sh --restore-drill` (extracts latest snapshot & media into an isolated temp directory, checks `PRAGMA integrity_check` and core table row counts, cleans up without touching live data).

---

## 7. Production Launch Checklist (Phase 6 Gate — Completed `2026-12-14`)
- [x] Read-only VPS check confirmed proxy engine (Nginx Proxy Manager), external network, and free disk/RAM
- [x] `/opt/tiqnia/` (deployed at `/docker/tiqniacom`) populated with chmod `600` `.env` and valid `APP_KEY`
- [x] `https://tiqniacom.com` & `www` redirect cleanly (`0` redirect loops, valid SSL, HTTP `301` canonicalization)
- [x] `/admin` accessible, production admin password set, optional TOTP 2FA enabled inside `/admin/profile`
- [x] Legacy `.html` URLs return `301`
- [x] Backup script scheduled and restore drill verified (`Integrity: ok`, `720` media files verified)
- [x] Other sites/containers on VPS verified healthy
- [x] Google Search Console & Google Business Profile submitted (`sitemap.xml` processed cleanly)
