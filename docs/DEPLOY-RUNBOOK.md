# VPS Deployment Runbook (`DEPLOY-RUNBOOK`)

Operational instructions for deploying and updating **Tiqnia** safely on the shared Hostinger VPS (`72.61.96.141`).

---

## 1. Hard Safety Rules (Shared VPS)

1. **ONLY touch `/opt/tiqnia/`** and the `tiqnia-*` container/project. Never inspect, edit, restart, or stop sibling containers or reverse-proxy globals without explicit owner approval.
2. **NEVER run** `docker system prune -a`, `docker volume prune`, `docker network prune`, or `rm -rf` outside `/opt/tiqnia/backups/` rotation.
3. **NEVER bind host ports `80` or `443`.**
4. **NEVER print `.env` contents, `APP_KEY`, SMTP passwords, or private keys** to terminal logs or chat summaries.

---

## 2. Host Directory & Read-Only GitHub Access Setup (One-Time)

1. Create host layout:
   ```bash
   sudo mkdir -p /opt/tiqnia/{app,data/database,data/storage/app/public,data/logs,backups}
   ```
2. Add a **read-only SSH Deploy Key** on the VPS (`ssh-keygen -t ed25519 -f ~/.ssh/tiqnia_deploy_key`) and register its `.pub` key in GitHub (`hany-php/tiqnia-website` -> Settings -> Deploy keys -> Allow write access **unchecked**).
3. Clone into `/opt/tiqnia/app` and copy `.env.example` to `/opt/tiqnia/.env` (`chmod 600`), filling real production credentials. Verify `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tiqniacom.com`, and `SESSION_SECURE_COOKIE=true` (auto-defaults to `true` in production/HTTPS via `config/session.php`; `http_only=true`, `same_site=lax`).

---

## 3. Reverse Proxy Configuration Templates

### Option A: If VPS uses **Traefik**
Add labels to `compose.prod.yml` (attaching to `${DOCKER_PROXY_NETWORK}` and assuming Traefik terminates TLS with `websecure` entrypoint & `letsencrypt` certresolver — verify exact resolver/entrypoint names during Phase 6 read-only check):

```yaml
labels:
  - "traefik.enable=true"
  - "traefik.http.routers.tiqnia.rule=Host(`tiqniacom.com`) || Host(`www.tiqniacom.com`)"
  - "traefik.http.routers.tiqnia.entrypoints=websecure"
  - "traefik.http.routers.tiqnia.tls.certresolver=letsencrypt"
  - "traefik.http.services.tiqnia.loadbalancer.server.port=8080"
```

### Option B: If VPS uses **Nginx Proxy Manager (NPM)**
1. Attach `tiqnia-app` to NPM's external Docker network (`${DOCKER_PROXY_NETWORK}`).
2. In NPM UI -> Proxy Hosts -> Add Host:
   - Domain Names: `tiqniacom.com`, `www.tiqniacom.com`
   - Scheme: `http` (critical — container listens plain HTTP on `8080`, NOT HTTPS!)
   - Forward Hostname / IP: `tiqnia-app`
   - Forward Port: `8080`
   - SSL tab: Request Let's Encrypt certificate + Force SSL (if Cloudflare is **off**, or Cloudflare is `Full (Strict)`).

### Fixing the Existing `Too many redirects` Loop
- If Cloudflare proxy (orange cloud) is active in front of Traefik/NPM with **SSL mode = Flexible**, Cloudflare sends HTTP to VPS while VPS/Traefik redirects HTTP->HTTPS infinitely. Fix: switch Cloudflare SSL mode to **Full (Strict)** (or temporarily **DNS Only / Gray Cloud** while testing Let's Encrypt), and keep FrankenPHP Caddy listening **HTTP only on `:8080`** with `auto_https off`.

---

## 3.5 Mandatory Pre-Push Checklist (`/admin/manage-security-center`)

Before pushing commits to `origin/main` (and before running `scripts/update.sh` on the live VPS):

1. Open `/admin/manage-security-center` locally (or run `php artisan tinker --execute="echo json_encode(app(\App\Services\SecurityAuditService::class)->runScan(true, true));"`) to execute a full real-time check across:
   - Composer security advisories (`composer audit`)
   - Direct Composer updates (`composer outdated --direct`)
   - Frontend `npm` package updates (`npm outdated`)
   - Pinned Docker Hub runtime tags in `Dockerfile` & `.nvmrc` (FrankenPHP/PHP, Node.js, Composer)
2. If security patches or safe package/runtime updates are detected, confirm with the owner, apply the updates locally inside `/admin/manage-security-center`, and rebuild assets/containers if prompted (`npm run build` / `docker compose up -d --build`).
3. Run the local quality gate (`./scripts/check.ps1` / `./scripts/check.sh`) cleanly, then push `origin/main` and deploy on the VPS so every live release includes the latest verified packages as of that exact day and hour.

---

## 4. Standard Update & Deploy Procedure ([`scripts/update.sh`](../scripts/update.sh))

The repository includes an executable production updater script at [`scripts/update.sh`](../scripts/update.sh) that auto-detects the base directory (`..` relative to `app/`, supporting `/docker/tiqniacom`, `/opt/tiqnia`, or custom paths via `TIQNIA_ENV_FILE` / `TIQNIA_BACKUP_DIR`), refuses to deploy if `APP_DEBUG` is enabled or `APP_ENV` is not `production` in the production `.env`, safely backs up SQLite (`WAL`-safe `.backup`) and `storage/app/public`, records the pre-update `HEAD` commit (`previous_sha`), pulls `origin/main` fast-forward only, rebuilds `compose.prod.yml`, runs `migrate --force`, refreshes framework caches, and verifies both `/up` and `/`. **Automatic Rollback:** if the Docker rebuild, database migration/cache step, or health verification (`/up` and `/`) fails, `rollback_update()` automatically stops `app`, restores the pre-update SQLite snapshot (`db-<stamp>.sqlite`), resets Git to `previous_sha`, rebuilds the previous working container, and re-verifies health:

```bash
cd /docker/tiqniacom/app   # or /opt/tiqnia/app
git pull --ff-only origin main   # first time only to fetch scripts/update.sh
./scripts/update.sh
```

Reference manual steps implemented inside `scripts/update.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

cd /opt/tiqnia/app

echo "[1/7] Backing up SQLite and media before deploy..."
./scripts/backup.sh

echo "[2/7] Pulling latest tested main..."
git fetch origin main
git checkout main
git pull --ff-only origin main

echo "[3/7] Building Docker image locally..."
docker compose -f compose.prod.yml build --pull

echo "[4/7] Restarting application container..."
docker compose -f compose.prod.yml up -d --remove-orphans

echo "[5/7] Running database migrations & storage link..."
docker compose -f compose.prod.yml exec -T app php artisan migrate --force
docker compose -f compose.prod.yml exec -T app php artisan storage:link || true

echo "[6/7] Optimizing framework caches..."
docker compose -f compose.prod.yml exec -T app php artisan optimize

echo "[7/7] Running post-deploy smoke checks..."
sleep 2
curl -fsS http://127.0.0.1:8080/up >/dev/null || docker compose -f compose.prod.yml exec -T app curl -fsS http://127.0.0.1:8080/up
curl -fsS -I https://tiqniacom.com | grep -E "200|301|302"
echo "Deploy completed cleanly."
```

---

## 5. Rollback Procedure
If any smoke test fails after deploy:
1. Check container logs: `docker compose -f compose.prod.yml logs --tail=80 app`.
2. Check out previous good git commit: `git checkout <previous-sha>`.
3. Restore pre-deploy SQLite backup if a migration altered schema:
   `cp /opt/tiqnia/backups/db-LATEST.sqlite /opt/tiqnia/data/database/database.sqlite` (with `app` stopped briefly).
4. Rebuild and start: `docker compose -f compose.prod.yml up -d --build`.

---

## 6. Scheduled Backups, Laravel Scheduler & Restore Drill (`scripts/backup.sh`)

Add both lines to the VPS host crontab (`crontab -e`, matching the live VPS base path `/docker/tiqniacom`):

```cron
0 3 * * * /docker/tiqniacom/app/scripts/backup.sh >> /docker/tiqniacom/data/logs/backup.log 2>&1
* * * * * cd /docker/tiqniacom/app && docker compose -f compose.prod.yml --env-file /docker/tiqniacom/.env exec -T app php artisan schedule:run >> /dev/null 2>&1
```

Run a non-destructive restore drill anytime without affecting live traffic:

```bash
cd /docker/tiqniacom/app
./scripts/backup.sh --restore-drill
```

> **Verified local drill (`2026-12-20`):** `./scripts/backup.sh && ./scripts/backup.sh --restore-drill` passed cleanly with `Integrity: ok` (`users=1, pages=5, services=5, products=164, orders=1, inquiries=24`) and valid media archive extraction with zero impact on live data.

### Local / Staging Load Check (`scripts/load-test.mjs`)
Run against a **local or staging** instance only (never production — the script refuses non-local hosts unless `--allow-remote=true` is explicitly passed):

```bash
node scripts/load-test.mjs --base=http://127.0.0.1:8080 --requests=40 --concurrency=8
```

---

## 7. Direct Host Recovery (If Docker Fails Completely)
Because `/opt/tiqnia/.env`, `/opt/tiqnia/app/`, and `/opt/tiqnia/data/` live directly on the host filesystem:
- All uploaded images, database records, and source code remain 100% readable and editable directly on the VPS via SSH or SFTP even if Docker Engine stops or needs reinstallation.
- Reinstalling Docker and running `docker compose -f compose.prod.yml up -d` restores full operation immediately without data loss.
