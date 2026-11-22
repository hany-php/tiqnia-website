#!/usr/bin/env bash
set -euo pipefail

echo "[1/7] Checking forbidden files (.github/workflows, tracked .env)..."
if [[ -d ".github/workflows" ]]; then
  echo "ERROR: .github/workflows/ is strictly forbidden (ADR-0006)." >&2
  exit 1
fi
if git ls-files --error-unmatch .env >/dev/null 2>&1; then
  echo "ERROR: .env must never be tracked by Git." >&2
  exit 1
fi

echo "[2/7] Running Laravel Pint style check..."
docker compose exec -T app ./vendor/bin/pint --test

echo "[3/7] Running Larastan static analysis (level 6)..."
docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=512M

echo "[4/7] Running Pest unit & feature tests..."
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app ./vendor/bin/pest

echo "[5/7] Building frontend assets (Vite + Tailwind)..."
npm run build

echo "[6/7] Running Playwright E2E + Axe accessibility tests..."
docker compose exec -T app php artisan cache:clear
npx playwright test

echo "[7/7] Running Composer & npm security audits..."
docker compose exec -T app composer audit --no-interaction
npm audit --audit-level=high

echo "All local quality gate checks passed."
