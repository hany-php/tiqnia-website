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
- **Image:** Built locally on VPS (or via Dockerfile in `/opt/tiqnia/app/`) from `dunglas/frankenphp:1.13.5-php8.4-alpine` — **never relies on GitHub Packages (GHCR)**.
- **Ports:** Container listens strictly on internal port `8080` (`HTTP` inside container); **never publishes host `80` or `443`**.
- **Networking:** Joins the existing external proxy Docker network (`${DOCKER_PROXY_NETWORK:-proxy}`), allowing Traefik or Nginx Proxy Manager to forward `https://tiqniacom.com` -> `http://tiqnia-app:8080`.
- **Resource Limits:** `mem_limit: 512m`, `cpus: '1.0'`, `restart: unless-stopped`, `HEALTHCHECK` hitting `http://127.0.0.1:8080/up`.
- **Reverse Proxy Headers:** Laravel `TrustProxies` trusts private Docker bridge/proxy subnets and reads `X-Forwarded-Proto` / `X-Forwarded-Host` so FrankenPHP does NOT trigger an internal HTTP->HTTPS redirect loop when TLS already terminated at Traefik/NPM.

---

## 3. Deployment Model (Pull-Only — No GitHub Actions)

- **Zero GitHub Actions / Zero server credentials in GitHub** ([`ADR-0006`](adr/0006-local-quality-gates-no-github-actions.md)).
- Quality gates (`./scripts/check.sh`) run locally before pushing to GitHub `main`.
- On release, the operator (or an authorized deploy agent following [`DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md)) runs the VPS deploy script inside `/opt/tiqnia/app`, which pulls tested `main` via read-only GitHub deploy key, builds the container image on-host, runs migrations, warms caches, and verifies `/up`.

---

## 4. Environment Variables (`.env.example` Reference)

| Variable | Purpose | Production Notes |
|---|---|---|
| `APP_KEY` | Laravel encryption key | Generate once (`php artisan key:generate`) and keep safe in `/opt/tiqnia/.env` |
| `APP_ENV` / `APP_DEBUG` | Environment & debug flag | `production` / `false` |
| `APP_URL` | Canonical public base URL | `https://tiqniacom.com` |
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

- **Schedule:** Nightly cron on host (`03:00` Africa/Cairo) runs `/opt/tiqnia/app/scripts/backup.sh`.
- **Method:**
  1. `sqlite3 /opt/tiqnia/data/database/database.sqlite ".backup '/opt/tiqnia/backups/db-YYYYMMDD.sqlite'"` (atomic, WAL-safe).
  2. `tar -czf /opt/tiqnia/backups/media-YYYYMMDD.tar.gz -C /opt/tiqnia/data storage/app/public`.
- **Retention:** Keep 14 daily + 4 weekly backups; copy weekly archive off-server if external storage is configured.
- **Restore Drill:** Mandatory in Phase 6 gate and quarterly thereafter (extract archive to temp dir, boot test container, verify pages + media load).

---

## 7. Production Launch Checklist (Phase 6 Gate)
- [ ] Read-only VPS check confirmed proxy engine, external network, and free disk/RAM
- [ ] `/opt/tiqnia/` populated with chmod `600` `.env` and valid `APP_KEY`
- [ ] `https://tiqniacom.com` & `www` redirect cleanly (`0` redirect loops, valid SSL)
- [ ] `/admin` accessible, default password changed, TOTP 2FA enabled
- [ ] Legacy `.html` URLs return `301`
- [ ] Backup script scheduled and restore drill verified
- [ ] Other sites/containers on VPS verified healthy
- [ ] Google Search Console & Google Business Profile submitted
