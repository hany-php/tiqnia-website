#!/usr/bin/env bash
set -euo pipefail

FAILED_STATE_FILE="storage/framework/testing/.check-last-failed-step"
PASSED_STATE_FILE="storage/framework/testing/.check-last-passed"
SMART_TTL_SECONDS="${CHECK_SMART_TTL:-86400}"

START_STEP=1
END_STEP=7
RESUME=0
FORCE_FULL=0
FIX_STYLE=0
MARK_PASSED=0
CURRENT_STEP=0
SMART_MODE=0
LAST_PASSED_SHA=""
LAST_PASSED_AGE=0

usage() {
  cat <<'EOF'
Usage: ./scripts/check.sh [OPTIONS]

Runs the local 7-step quality gate.
When a full check passed within the last 24 hours, Smart Incremental Mode runs
automatically and runs full Larastan + full Pest whenever application/runtime
files change (no silent Pest skips when app/ changes).

Options:
  --full          Force a full 7-step check across the entire repository
  --fix           Run Laravel Pint without --test to format PHP files before checks
  --resume        Resume from the last failed step
  --from=N        Start from step N (1-7) and continue through step 7
  --only=N        Run only step N (1-7)
  --mark-passed   Record the current Git HEAD as a passed baseline for Smart Mode
  -h, --help      Show this help message

Steps:
  1  Forbidden files check (.github/workflows, tracked .env)
  2  Laravel Pint style check (--test)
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

record_passed_baseline() {
  local sha
  sha="$(git rev-parse HEAD 2>/dev/null || true)"
  if [[ -n "$sha" ]]; then
    mkdir -p "$(dirname "$PASSED_STATE_FILE")"
    printf '%s\n%s\n' "$sha" "$(date +%s)" > "$PASSED_STATE_FILE"
  fi
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --full)
      FORCE_FULL=1
      shift
      ;;
    --fix)
      FIX_STYLE=1
      shift
      ;;
    --mark-passed)
      MARK_PASSED=1
      shift
      ;;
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

if [[ "$MARK_PASSED" -eq 1 ]]; then
  record_passed_baseline
  rm -f "$FAILED_STATE_FILE"
  echo "Recorded current Git HEAD as passed baseline. Next ./scripts/check.sh will run in Smart Incremental Mode."
  exit 0
fi

if [[ "$RESUME" -eq 1 ]]; then
  if [[ -f "$FAILED_STATE_FILE" ]]; then
    saved_step="$(tr -d '[:space:]' < "$FAILED_STATE_FILE")"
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

# Detect Smart Incremental Mode when a recent passed baseline exists and --full was not requested
if [[ "$FORCE_FULL" -eq 0 && -f "$PASSED_STATE_FILE" ]]; then
  saved_sha="$(sed -n '1p' "$PASSED_STATE_FILE" | tr -d '[:space:]')"
  saved_ts="$(sed -n '2p' "$PASSED_STATE_FILE" | tr -d '[:space:]')"
  now_ts="$(date +%s)"

  if [[ -n "$saved_sha" && "$saved_ts" =~ ^[0-9]+$ ]]; then
    age="$((now_ts - saved_ts))"
    if [[ "$age" -ge 0 && "$age" -le "$SMART_TTL_SECONDS" ]] && git cat-file -e "${saved_sha}^{commit}" >/dev/null 2>&1; then
      SMART_MODE=1
      LAST_PASSED_SHA="$saved_sha"
      LAST_PASSED_AGE="$age"
    fi
  fi
fi

CHANGED_FILES=()
CHANGED_PHP=()
CHANGED_PEST_TESTS=()
CHANGED_E2E=()
NEEDS_FULL_PHPSTAN=0
NEEDS_FULL_PEST=0
NEEDS_VITE=0
NEEDS_PLAYWRIGHT_ALL=0
NEEDS_COMPOSER_AUDIT=0
NEEDS_NPM_AUDIT=0

if [[ "$SMART_MODE" -eq 1 ]]; then
  mapfile -t raw_changed < <(
    {
      git diff --name-only --diff-filter=ACMRD "$LAST_PASSED_SHA" HEAD 2>/dev/null || true
      git diff --name-only --diff-filter=ACMRD HEAD 2>/dev/null || true
      git ls-files --others --exclude-standard 2>/dev/null || true
    } | awk 'NF' | sort -u
  )

  for f in "${raw_changed[@]}"; do
    CHANGED_FILES+=("$f")

    if [[ -f "$f" ]]; then
      case "$f" in
        *.php)
          CHANGED_PHP+=("$f")
          ;;
      esac

      case "$f" in
        tests/Unit/*Test.php|tests/Feature/*Test.php)
          CHANGED_PEST_TESTS+=("$f")
          ;;
      esac

      case "$f" in
        tests/e2e/*.spec.ts|tests/e2e/*.spec.js)
          CHANGED_E2E+=("$f")
          ;;
      esac
    elif [[ "$f" == tests/Unit/*.php || "$f" == tests/Feature/*.php ]]; then
      NEEDS_FULL_PEST=1
    fi

    case "$f" in
      app/*.php|config/*.php|database/*.php|routes/*.php|composer.json|composer.lock|phpstan.neon)
        NEEDS_FULL_PHPSTAN=1
        ;;
    esac

    case "$f" in
      app/*.php|config/*.php|database/*.php|routes/*.php|lang/*.php|resources/views/*|composer.json|composer.lock|phpunit.xml)
        NEEDS_FULL_PEST=1
        ;;
    esac

    case "$f" in
      resources/*|package.json|package-lock.json|vite.config.*|tailwind.config.*|postcss.config.*)
        NEEDS_VITE=1
        ;;
    esac

    case "$f" in
      resources/views/*|resources/css/*|resources/js/*|routes/*|lang/*|playwright.config.*)
        NEEDS_PLAYWRIGHT_ALL=1
        ;;
    esac

    case "$f" in
      composer.json|composer.lock)
        NEEDS_COMPOSER_AUDIT=1
        ;;
    esac

    case "$f" in
      package.json|package-lock.json)
        NEEDS_NPM_AUDIT=1
        ;;
    esac
  done

  age_mins="$((LAST_PASSED_AGE / 60))"
  echo "Smart Incremental Mode active (last full pass: ${age_mins}m ago, ${#CHANGED_FILES[@]} changed file(s); pass --full for all 7 steps)."
fi

on_exit() {
  local exit_code=$?
  if [[ "$exit_code" -ne 0 && "$CURRENT_STEP" -ge 1 && "$CURRENT_STEP" -le 7 ]]; then
    mkdir -p "$(dirname "$FAILED_STATE_FILE")"
    printf '%s\n' "$CURRENT_STEP" > "$FAILED_STATE_FILE"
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

if [[ "$SMART_MODE" -eq 1 && "${#CHANGED_FILES[@]}" -eq 0 && "$START_STEP" -eq 1 && "$END_STEP" -eq 7 ]]; then
  CURRENT_STEP=0
  rm -f "$FAILED_STATE_FILE"
  echo "No files changed since the last passed check. Nothing to re-run (use --full to force)."
  exit 0
fi

if should_run 2; then
  CURRENT_STEP=2
  PINT_FLAG="--test"
  PINT_LABEL="Checking PHP style with Laravel Pint (--test)"
  if [[ "$FIX_STYLE" -eq 1 ]]; then
    PINT_FLAG=""
    PINT_LABEL="Formatting PHP with Laravel Pint (--fix)"
  fi

  if [[ "$SMART_MODE" -eq 1 ]]; then
    if [[ "${#CHANGED_PHP[@]}" -gt 0 ]]; then
      echo "[2/7] $PINT_LABEL (${#CHANGED_PHP[@]} changed PHP file(s))..."
      if [[ -n "$PINT_FLAG" ]]; then
        docker compose exec -T app ./vendor/bin/pint --test "${CHANGED_PHP[@]}"
      else
        docker compose exec -T app ./vendor/bin/pint "${CHANGED_PHP[@]}"
      fi
    else
      echo "[2/7] Skipping Laravel Pint (no PHP files changed)."
    fi
  else
    echo "[2/7] $PINT_LABEL..."
    if [[ -n "$PINT_FLAG" ]]; then
      docker compose exec -T app ./vendor/bin/pint --test
    else
      docker compose exec -T app ./vendor/bin/pint
    fi
  fi
fi

if should_run 3; then
  CURRENT_STEP=3
  if [[ "$SMART_MODE" -eq 1 && "$NEEDS_FULL_PHPSTAN" -eq 0 ]]; then
    echo "[3/7] Skipping Larastan (no app/config/database/routes/composer/phpstan files changed)."
  else
    echo "[3/7] Running full Larastan static analysis (level 6)..."
    docker compose exec -T app ./vendor/bin/phpstan analyse --memory-limit=1G
  fi
fi

if should_run 4; then
  CURRENT_STEP=4
  if [[ "$SMART_MODE" -eq 1 ]]; then
    if [[ "$NEEDS_FULL_PEST" -eq 1 ]]; then
      echo "[4/7] Running full Pest suite (application/config/database/routes/views/lang/composer changed)..."
      docker compose exec -T app php artisan optimize:clear
      docker compose exec -T app php -d memory_limit=512M -d max_execution_time=0 ./vendor/bin/pest
    elif [[ "${#CHANGED_PEST_TESTS[@]}" -gt 0 ]]; then
      echo "[4/7] Running Pest tests (${#CHANGED_PEST_TESTS[@]} changed test file(s))..."
      docker compose exec -T app php artisan optimize:clear
      docker compose exec -T app php -d memory_limit=512M -d max_execution_time=0 ./vendor/bin/pest "${CHANGED_PEST_TESTS[@]}"
    else
      echo "[4/7] Skipping Pest (no application, config, view, lang, composer, or test files changed)."
    fi
  else
    echo "[4/7] Running Pest unit & feature tests..."
    docker compose exec -T app php artisan optimize:clear
    docker compose exec -T app php -d memory_limit=512M -d max_execution_time=0 ./vendor/bin/pest
  fi
fi

if should_run 5; then
  CURRENT_STEP=5
  if [[ "$SMART_MODE" -eq 1 && "$NEEDS_VITE" -eq 0 ]]; then
    echo "[5/7] Skipping JS check & Vite build (no frontend assets changed)."
  else
    echo "[5/7] Checking JS syntax & building frontend assets (Vite + Tailwind)..."
    npm run lint:js
    npm run build
  fi
fi

if should_run 6; then
  CURRENT_STEP=6
  if [[ "$SMART_MODE" -eq 1 ]]; then
    if [[ "$NEEDS_PLAYWRIGHT_ALL" -eq 1 ]]; then
      echo "[6/7] Running Playwright E2E + Axe accessibility tests (frontend/routes changed)..."
      docker compose exec -T app php artisan optimize:clear
      docker compose exec -T app php artisan view:cache
      npx playwright test
    elif [[ "${#CHANGED_E2E[@]}" -gt 0 ]]; then
      echo "[6/7] Running Playwright E2E (${#CHANGED_E2E[@]} changed spec file(s))..."
      docker compose exec -T app php artisan optimize:clear
      docker compose exec -T app php artisan view:cache
      npx playwright test "${CHANGED_E2E[@]}"
    else
      echo "[6/7] Skipping Playwright E2E (no views/routes/e2e specs changed)."
    fi
  else
    echo "[6/7] Running Playwright E2E + Axe accessibility tests..."
    docker compose exec -T app php artisan optimize:clear
    docker compose exec -T app php artisan view:cache
    npx playwright test
  fi
fi

if should_run 7; then
  CURRENT_STEP=7
  if [[ "$SMART_MODE" -eq 1 ]]; then
    if [[ "$NEEDS_COMPOSER_AUDIT" -eq 0 && "$NEEDS_NPM_AUDIT" -eq 0 ]]; then
      echo "[7/7] Skipping security audits (no composer/npm dependency files changed)."
    else
      echo "[7/7] Running security audits for changed dependency files..."
      if [[ "$NEEDS_COMPOSER_AUDIT" -eq 1 ]]; then
        docker compose exec -T app composer audit --no-interaction
      fi
      if [[ "$NEEDS_NPM_AUDIT" -eq 1 ]]; then
        npm audit --audit-level=high
      fi
    fi
  else
    echo "[7/7] Running Composer & npm security audits..."
    docker compose exec -T app composer audit --no-interaction
    npm audit --audit-level=high
  fi
fi

CURRENT_STEP=0
if [[ "$END_STEP" -eq 7 && -f "$FAILED_STATE_FILE" ]]; then
  rm -f "$FAILED_STATE_FILE"
fi

if [[ "$SMART_MODE" -eq 0 && "$START_STEP" -eq 1 && "$END_STEP" -eq 7 ]]; then
  record_passed_baseline
  echo "All local quality gate checks passed (baseline saved for Smart Incremental Mode)."
elif [[ "$SMART_MODE" -eq 1 ]]; then
  echo "Smart Incremental quality gate passed."
else
  echo "Requested quality gate steps [$START_STEP..$END_STEP] passed."
fi
