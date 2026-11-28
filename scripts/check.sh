#!/usr/bin/env bash
set -euo pipefail

STATE_FILE="storage/framework/testing/.check-last-failed-step"
START_STEP=1
END_STEP=7
RESUME=0
CURRENT_STEP=0

usage() {
  cat <<'EOF'
Usage: ./scripts/check.sh [OPTIONS]

Runs the local 7-step quality gate (steps 1..7 by default).

Options:
  --resume        Resume from the last failed step saved in storage/framework/testing/
  --from=N        Start from step N (1-7) and continue through step 7
  --only=N        Run only step N (1-7)
  -h, --help      Show this help message

Steps:
  1  Forbidden files check (.github/workflows, tracked .env)
  2  Laravel Pint style check
  3  Larastan static analysis (level 6)
  4  Pest unit & feature tests
  5  Frontend asset build (Vite + Tailwind)
  6  Playwright E2E + Axe accessibility tests
  7  Composer & npm security audits
EOF
}

validate_step() {
  local val="$1"
  local flag="$2"
  if [[ ! "$val" =~ ^[1-7]$ ]]; then
    echo "ERROR: $flag expects a step number between 1 and 7 (got '$val')." >&2
    exit 2
  fi
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --resume)
      RESUME=1
      shift
      ;;
    --from=*)
      START_STEP="${1#*=}"
      validate_step "$START_STEP" "--from"
      shift
      ;;
    --from)
      shift
      [[ $# -gt 0 ]] || { echo "ERROR: --from requires a step number (1-7)." >&2; exit 2; }
      START_STEP="$1"
      validate_step "$START_STEP" "--from"
      shift
      ;;
    --only=*)
      START_STEP="${1#*=}"
      validate_step "$START_STEP" "--only"
      END_STEP="$START_STEP"
      shift
      ;;
    --only)
      shift
      [[ $# -gt 0 ]] || { echo "ERROR: --only requires a step number (1-7)." >&2; exit 2; }
      START_STEP="$1"
      validate_step "$START_STEP" "--only"
      END_STEP="$START_STEP"
      shift
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "ERROR: Unknown option '$1'. Run ./scripts/check.sh --help for usage." >&2
      exit 2
      ;;
  esac
done

if [[ "$RESUME" -eq 1 ]]; then
  if [[ -f "$STATE_FILE" ]]; then
    saved_step="$(tr -d '[:space:]' < "$STATE_FILE")"
    if [[ "$saved_step" =~ ^[1-7]$ ]]; then
      START_STEP="$saved_step"
      echo "Resuming from last failed step [$START_STEP/7]..."
    else
      START_STEP=1
    fi
  else
    echo "No previous failed step recorded; starting from [1/7]."
  fi
fi

on_exit() {
  local exit_code=$?
  if [[ "$exit_code" -ne 0 && "$CURRENT_STEP" -ge 1 && "$CURRENT_STEP" -le 7 ]]; then
    mkdir -p "$(dirname "$STATE_FILE")"
    printf '%s\n' "$CURRENT_STEP" > "$STATE_FILE"
    echo "" >&2
    echo "FAILED at step [$CURRENT_STEP/7] (exit code $exit_code)." >&2
    echo "Tip: after fixing, resume from here with: ./scripts/check.sh --resume" >&2
  fi
}
trap on_exit EXIT

should_run() {
  local step="$1"
  [[ "$step" -ge "$START_STEP" && "$step" -le "$END_STEP" ]]
}

if should_run 1; then
  CURRENT_STEP=1
  echo "[1/7] Checking forbidden files (.github/workflows, tracked .env)..."
  if [[ -d ".github/workflows" ]]; then
    echo "ERROR: .github/workflows/ is strictly forbidden (ADR-0006)." >&2
    exit 1
  fi
  if git ls-files --error-unmatch .env >/dev/null 2>&1; then
    echo "ERROR: .env must never be tracked by Git." >&2
    exit 1
  fi
fi

if should_run 2; then
  CURRENT_STEP=2
  echo "[2/7] Running Laravel Pint style check..."
  docker compose exec -T app ./vendor/bin/pint --test
fi

if should_run 3; then
  CURRENT_STEP=3
  echo "[3/7] Running Larastan static analysis (level 6)..."
  docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=512M
fi

if should_run 4; then
  CURRENT_STEP=4
  echo "[4/7] Running Pest unit & feature tests..."
  docker compose exec -T app php artisan optimize:clear
  docker compose exec -T app php -d memory_limit=512M ./vendor/bin/pest
fi

if should_run 5; then
  CURRENT_STEP=5
  echo "[5/7] Building frontend assets (Vite + Tailwind)..."
  npm run build
fi

if should_run 6; then
  CURRENT_STEP=6
  echo "[6/7] Running Playwright E2E + Axe accessibility tests..."
  docker compose exec -T app php artisan cache:clear
  npx playwright test
fi

if should_run 7; then
  CURRENT_STEP=7
  echo "[7/7] Running Composer & npm security audits..."
  docker compose exec -T app composer audit --no-interaction
  npm audit --audit-level=high
fi

CURRENT_STEP=0
if [[ "$END_STEP" -eq 7 && -f "$STATE_FILE" ]]; then
  rm -f "$STATE_FILE"
fi

if [[ "$START_STEP" -eq 1 && "$END_STEP" -eq 7 ]]; then
  echo "All local quality gate checks passed."
else
  echo "Requested quality gate steps [$START_STEP..$END_STEP] passed."
fi
