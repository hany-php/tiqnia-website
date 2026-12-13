#!/usr/bin/env bash
# Production update script for the Tiqnia VPS container with automatic rollback.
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

# Poll both Laravel health (/up) and the public root (/) inside the container.
verify_container_health() {
  local compose_file="$1"
  local env_file="$2"
  local attempt=0
  local root_status=""

  for attempt in 1 2 3 4 5 6; do
    if docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app \
      curl -fsS http://127.0.0.1:8080/up >/dev/null 2>&1; then
      root_status="$(docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app \
        curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8080/ 2>/dev/null || true)"
      if [[ "${root_status}" == "200" || "${root_status}" == "301" || "${root_status}" == "302" ]]; then
        return 0
      fi
    fi
    sleep 2
  done

  return 1
}

# Roll back Git commit, pre-update SQLite snapshot, and Docker container on failure.
rollback_update() {
  local app_dir="$1"
  local compose_file="$2"
  local env_file="$3"
  local previous_sha="$4"
  local db_backup_file="$5"
  local data_dir="$6"

  err "Update failed. Printing recent container logs before rolling back..."
  docker compose -f "${compose_file}" --env-file "${env_file}" logs --tail=60 app >&2 || true

  err "Stopping app container to restore pre-update state (${previous_sha})..."
  docker compose -f "${compose_file}" --env-file "${env_file}" stop app || true

  if [[ -n "${db_backup_file}" && -f "${db_backup_file}" ]]; then
    cp "${db_backup_file}" "${data_dir}/database/database.sqlite"
    rm -f "${data_dir}/database/database.sqlite-wal" "${data_dir}/database/database.sqlite-shm"
    err "Restored pre-update SQLite backup: ${db_backup_file}"
  fi

  if [[ -n "${previous_sha}" ]]; then
    cd "${app_dir}"
    git reset --hard "${previous_sha}"
    err "Reverted repository to previous commit: ${previous_sha}"
  fi

  err "Rebuilding and starting previous working container..."
  docker compose -f "${compose_file}" --env-file "${env_file}" up -d --build || true
  docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize:clear || true
  docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize || true

  if verify_container_health "${compose_file}" "${env_file}"; then
    err "Auto-rollback succeeded: previous version (${previous_sha}) is healthy and serving traffic."
  else
    err "Auto-rollback ran, but health check still failed. Inspect logs manually."
  fi

  exit 1
}

# Execute backup, pull, rebuild, migrate, health check, and auto-rollback if needed.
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
  local previous_sha=""
  local db_backup_file=""

  script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  app_dir="$(cd "${script_dir}/.." && pwd)"
  base_dir="$(cd "${app_dir}/.." && pwd)"

  env_file="${TIQNIA_ENV_FILE:-${base_dir}/.env}"
  backup_dir="${TIQNIA_BACKUP_DIR:-${base_dir}/backups}"
  compose_file="${app_dir}/compose.prod.yml"
  stamp="$(date +%F-%H%M%S)"
  db_backup_file="${backup_dir}/db-${stamp}.sqlite"

  if [[ ! -f "${compose_file}" ]]; then
    err "Missing compose file: ${compose_file}"
    exit 1
  fi

  if [[ ! -f "${env_file}" ]]; then
    err "Missing production .env file: ${env_file}"
    err "Create it from .env.example or set TIQNIA_ENV_FILE."
    exit 1
  fi

  local app_debug=""
  app_debug="$(read_env_value "${env_file}" "APP_DEBUG" | tr '[:upper:]' '[:lower:]')"
  if [[ "${app_debug}" == "true" || "${app_debug}" == "1" || "${app_debug}" == "yes" || "${app_debug}" == "on" ]]; then
    err "Refusing to update production while APP_DEBUG=${app_debug} in ${env_file}."
    err "Set APP_DEBUG=false in ${env_file} before running update.sh."
    exit 1
  fi

  local app_env=""
  app_env="$(read_env_value "${env_file}" "APP_ENV" | tr '[:upper:]' '[:lower:]')"
  if [[ -n "${app_env}" && "${app_env}" != "production" ]]; then
    err "Refusing to update production while APP_ENV=${app_env} in ${env_file}."
    err "Set APP_ENV=production in ${env_file} before running update.sh."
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
      mv "${data_dir}/database/.pre-update.sqlite" "${db_backup_file}"
      echo "      Database backup saved: ${db_backup_file}"
    fi
  elif [[ -f "${data_dir}/database/database.sqlite" ]]; then
    cp "${data_dir}/database/database.sqlite" "${db_backup_file}"
    echo "      Offline database copy saved: ${db_backup_file}"
  fi

  if [[ -d "${data_dir}/storage/app/public" ]]; then
    tar -czf "${backup_dir}/media-${stamp}.tar.gz" -C "${data_dir}" storage/app/public
    echo "      Media backup saved: ${backup_dir}/media-${stamp}.tar.gz"
  fi

  echo "[2/5] Recording current commit and pulling latest tested commits from origin/main..."
  cd "${app_dir}"
  previous_sha="$(git rev-parse HEAD)"
  echo "      Rollback baseline commit: ${previous_sha}"
  git fetch origin main
  git pull --ff-only origin main

  echo "[3/5] Rebuilding and starting container..."
  if ! docker compose -f "${compose_file}" --env-file "${env_file}" up -d --build; then
    rollback_update "${app_dir}" "${compose_file}" "${env_file}" "${previous_sha}" "${db_backup_file}" "${data_dir}"
  fi

  echo "[4/5] Running database migrations and refreshing caches..."
  if ! (
    docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan migrate --force \
      && docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize:clear \
      && docker compose -f "${compose_file}" --env-file "${env_file}" exec -T app php artisan optimize
  ); then
    rollback_update "${app_dir}" "${compose_file}" "${env_file}" "${previous_sha}" "${db_backup_file}" "${data_dir}"
  fi

  echo "[5/5] Verifying application health endpoints (/up and /)..."
  if ! verify_container_health "${compose_file}" "${env_file}"; then
    rollback_update "${app_dir}" "${compose_file}" "${env_file}" "${previous_sha}" "${db_backup_file}" "${data_dir}"
  fi

  echo "Update completed successfully (${stamp})."
}

main "$@"
