#!/usr/bin/env bash
# Production update script for the Tiqnia VPS container.
# Resolves paths relative to the cloned repository directory so it works
# under /docker/tiqniacom/app, /opt/tiqnia/app, or any custom base path.

set -euo pipefail

# Print an error message to stderr.
err() {
  echo "[ERROR] $*" >&2
}

# Read an environment variable from a dotenv file, stripping quotes and CR.
read_env_value() {
  local env_file="$1"
  local key="$2"
  local line=""
  local value=""

  line="$(grep -E "^[[:space:]]*${key}=" "${env_file}" | tail -n 1 || true)"
  if [[ -z "${line}" ]]; then
    return 0
  fi

  value="${line#*=}"
  value="${value%$'\r'}"
  value="${value#\"}"
  value="${value%\"}"
  value="${value#\'}"
  value="${value%\'}"
  echo "${value}"
}

# Execute the 5-step backup, pull, rebuild, migrate, and health verification flow.
main() {
  local script_dir=""
  local app_dir=""
  local base_dir=""
  local env_file=""
  local backup_dir=""
  local data_dir=""
  local compose_file=""
  local stamp=""
  local running_id=""
  local healthy="false"
  local attempt=0

  script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  app_dir="$(cd "${script_dir}/.." && pwd)"
  base_dir="$(cd "${app_dir}/.." && pwd)"

  env_file="${TIQNIA_ENV_FILE:-${base_dir}/.env}"
  backup_dir="${TIQNIA_BACKUP_DIR:-${base_dir}/backups}"
  compose_file="${app_dir}/compose.prod.yml"
  stamp="$(date +%F-%H%M%S)"

  if [[ ! -f "${compose_file}" ]]; then
    err "Missing compose file: ${compose_file}"
    exit 1
  fi

  if [[ ! -f "${env_file}" ]]; then
    err "Missing production .env file: ${env_file}"
    err "Create it from .env.example or set TIQNIA_ENV_FILE."
    exit 1
  fi

  data_dir="$(read_env_value "${env_file}" "TIQNIA_DATA_DIR")"
  if [[ -z "${data_dir}" ]]; then
    data_dir="${base_dir}/data"
  fi

  mkdir -p "${backup_dir}" "${data_dir}/database" "${data_dir}/storage/app/public" "${data_dir}/logs"

  echo "[1/5] Creating pre-update backup..."
  running_id="$(docker compose -f "${compose_file}" --env-file "${env_file}" ps -q --status running app 2>/dev/null || true)"
  if [[ -n "${running_id}" ]]; then
    docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app \
      sqlite3 /data/database/database.sqlite ".backup '/data/database/.pre-update.sqlite'"
    if [[ -f "${data_dir}/database/.pre-update.sqlite" ]]; then
      mv "${data_dir}/database/.pre-update.sqlite" "${backup_dir}/db-${stamp}.sqlite"
      echo "      Database backup saved: ${backup_dir}/db-${stamp}.sqlite"
    fi
  elif [[ -f "${data_dir}/database/database.sqlite" ]]; then
    cp "${data_dir}/database/database.sqlite" "${backup_dir}/db-${stamp}.sqlite"
    echo "      Offline database copy saved: ${backup_dir}/db-${stamp}.sqlite"
  fi

  if [[ -d "${data_dir}/storage/app/public" ]]; then
    tar -czf "${backup_dir}/media-${stamp}.tar.gz" -C "${data_dir}" storage/app/public
    echo "      Media backup saved: ${backup_dir}/media-${stamp}.tar.gz"
  fi

  echo "[2/5] Pulling latest tested commits from origin/main..."
  cd "${app_dir}"
  git fetch origin main
  git pull --ff-only origin main

  echo "[3/5] Rebuilding and starting container..."
  docker compose -f "${compose_file}" --env-file "${env_file}" up -d --build

  echo "[4/5] Running database migrations and refreshing caches..."
  docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan migrate --force
  docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize:clear
  docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize

  echo "[5/5] Verifying application health endpoint (/up)..."
  for attempt in 1 2 3 4 5; do
    if docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app curl -fsS http://127.0.0.1:8080/up >/dev/null 2>&1; then
      healthy="true"
      break
    fi
    sleep 2
  done

  if [[ "${healthy}" != "true" ]]; then
    err "Health check failed on http://127.0.0.1:8080/up after container restart."
    exit 1
  fi

  echo "Update completed successfully (${stamp})."
}

main "$@"
