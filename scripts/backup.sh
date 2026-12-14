#!/usr/bin/env bash
# Nightly WAL-safe SQLite + media backup script with retention rotation and
# built-in non-destructive restore drill for Tiqnia Website & CMS.
#
# Usage:
#   ./scripts/backup.sh                    # Run nightly backup + rotation
#   ./scripts/backup.sh --weekly           # Force weekly snapshot copy too
#   ./scripts/backup.sh --restore-drill    # Verify latest backup in temp dir
#
# Environment overrides (optional):
#   TIQNIA_ENV_FILE, TIQNIA_DATA_DIR, TIQNIA_BACKUP_DIR, TIQNIA_COMPOSE_FILE,
#   TIQNIA_DAILY_RETENTION (default 14), TIQNIA_WEEKLY_RETENTION (default 4).

set -euo pipefail
umask 077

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

  if [[ ! -f "${env_file}" ]]; then
    return 0
  fi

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

# Resolve docker compose arguments when running against the app container.
find_running_app_container() {
  local compose_file="$1"
  local env_file="$2"

  if ! command -v docker >/dev/null 2>&1 || [[ ! -f "${compose_file}" ]]; then
    return 0
  fi

  if [[ -f "${env_file}" ]]; then
    docker compose -f "${compose_file}" --env-file "${env_file}" ps -q --status running app 2>/dev/null || true
  else
    docker compose -f "${compose_file}" ps -q --status running app 2>/dev/null || true
  fi
}

# Run sqlite3 integrity check on a snapshot file using host sqlite3 or container.
verify_sqlite_integrity() {
  local db_file="$1"
  local compose_file="$2"
  local env_file="$3"
  local running_id="$4"
  local result=""

  if command -v sqlite3 >/dev/null 2>&1; then
    result="$(sqlite3 "${db_file}" "PRAGMA integrity_check;" 2>/dev/null || true)"
  elif [[ -n "${running_id}" ]]; then
    result="$(docker exec -i "${running_id}" sh -c 'cat > /tmp/.tiqnia-check.sqlite && sqlite3 /tmp/.tiqnia-check.sqlite "PRAGMA integrity_check;" && rm -f /tmp/.tiqnia-check.sqlite' < "${db_file}" 2>/dev/null || true)"
  else
    err "Neither host sqlite3 nor running app container is available to verify ${db_file}."
    return 1
  fi

  result="${result%$'\r'}"
  if [[ "${result}" != "ok" ]]; then
    err "SQLite integrity_check failed for ${db_file}: ${result:-empty}"
    return 1
  fi
}

# Keep only the newest N files matching a prefix/suffix inside a directory.
prune_old_files() {
  local target_dir="$1"
  local pattern="$2"
  local keep_count="$3"
  local index=0
  local file=""

  while IFS= read -r file; do
    [[ -z "${file}" ]] && continue
    index=$((index + 1))
    if (( index > keep_count )); then
      rm -f "${file}"
      echo "      Pruned expired backup: ${file}"
    fi
  done < <(find "${target_dir}" -maxdepth 1 -type f -name "${pattern}" -printf '%T@ %p\n' 2>/dev/null | sort -rn | awk '{print $2}')
}

# Perform a non-destructive restore drill in an isolated temporary directory.
run_restore_drill() {
  local backup_dir="$1"
  local compose_file="$2"
  local env_file="$3"
  local db_file="${4:-}"
  local media_file="${5:-}"
  local running_id=""
  local temp_dir=""
  local table_summary=""

  if [[ -z "${db_file}" ]]; then
    db_file="$(find "${backup_dir}/daily" "${backup_dir}/weekly" -maxdepth 1 -type f -name 'db-*.sqlite' -printf '%T@ %p\n' 2>/dev/null | sort -rn | head -n 1 | awk '{print $2}')"
  fi

  if [[ -z "${media_file}" ]]; then
    media_file="$(find "${backup_dir}/daily" "${backup_dir}/weekly" -maxdepth 1 -type f -name 'media-*.tar.gz' -printf '%T@ %p\n' 2>/dev/null | sort -rn | head -n 1 | awk '{print $2}')"
  fi

  if [[ -z "${db_file}" || ! -f "${db_file}" ]]; then
    err "Restore drill failed: no SQLite backup found under ${backup_dir}."
    exit 1
  fi

  temp_dir="$(mktemp -d)"
  trap 'rm -rf "${temp_dir}"' RETURN

  echo "[Restore Drill] Testing SQLite snapshot: ${db_file}"
  cp "${db_file}" "${temp_dir}/restored.sqlite"
  running_id="$(find_running_app_container "${compose_file}" "${env_file}")"
  verify_sqlite_integrity "${temp_dir}/restored.sqlite" "${compose_file}" "${env_file}" "${running_id}"

  local query="SELECT 'users=' || (SELECT count(*) FROM users) || ', pages=' || (SELECT count(*) FROM pages) || ', services=' || (SELECT count(*) FROM services) || ', products=' || (SELECT count(*) FROM products) || ', orders=' || (SELECT count(*) FROM orders) || ', inquiries=' || (SELECT count(*) FROM inquiries);"
  if command -v sqlite3 >/dev/null 2>&1; then
    table_summary="$(sqlite3 "${temp_dir}/restored.sqlite" "${query}")"
  elif [[ -n "${running_id}" ]]; then
    table_summary="$(docker exec -i "${running_id}" sh -c "cat > /tmp/.tiqnia-drill.sqlite && sqlite3 /tmp/.tiqnia-drill.sqlite \"${query}\" && rm -f /tmp/.tiqnia-drill.sqlite" < "${temp_dir}/restored.sqlite")"
  fi
  echo "      Integrity: ok | Counts: ${table_summary}"

  if [[ -n "${media_file}" && -f "${media_file}" ]]; then
    echo "[Restore Drill] Extracting media archive: ${media_file}"
    mkdir -p "${temp_dir}/media"
    tar -xzf "${media_file}" -C "${temp_dir}/media"
    local extracted_count=""
    extracted_count="$(find "${temp_dir}/media" -type f | wc -l | tr -d ' ')"
    echo "      Media archive valid (${extracted_count} files extracted cleanly)."
  else
    echo "      No media archive found to test (skipped media extraction)."
  fi

  echo "[Restore Drill] PASSED (zero changes made to live data)."
}

main() {
  local script_dir=""
  local app_dir=""
  local base_dir=""
  local env_file=""
  local backup_dir=""
  local data_dir=""
  local compose_file=""
  local daily_retention=""
  local weekly_retention=""
  local force_weekly="false"
  local drill_mode="false"
  local drill_db=""
  local drill_media=""

  while [[ $# -gt 0 ]]; do
    case "$1" in
      --weekly)
        force_weekly="true"
        shift
        ;;
      --restore-drill)
        drill_mode="true"
        shift
        if [[ $# -gt 0 && "${1}" != --* ]]; then
          drill_db="$1"
          shift
        fi
        if [[ $# -gt 0 && "${1}" != --* ]]; then
          drill_media="$1"
          shift
        fi
        ;;
      *)
        err "Unknown argument: $1"
        exit 1
        ;;
    esac
  done

  script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  app_dir="$(cd "${script_dir}/.." && pwd)"
  base_dir="$(cd "${app_dir}/.." && pwd)"

  env_file="${TIQNIA_ENV_FILE:-${base_dir}/.env}"
  backup_dir="${TIQNIA_BACKUP_DIR:-${base_dir}/backups}"
  compose_file="${TIQNIA_COMPOSE_FILE:-${app_dir}/compose.prod.yml}"
  daily_retention="${TIQNIA_DAILY_RETENTION:-14}"
  weekly_retention="${TIQNIA_WEEKLY_RETENTION:-4}"

  if [[ -n "${TIQNIA_DATA_DIR:-}" ]]; then
    data_dir="${TIQNIA_DATA_DIR}"
  else
    data_dir="$(read_env_value "${env_file}" "TIQNIA_DATA_DIR")"
    if [[ -z "${data_dir}" ]]; then
      data_dir="${base_dir}/data"
    fi
  fi

  mkdir -p "${backup_dir}/daily" "${backup_dir}/weekly"
  chmod 700 "${backup_dir}" "${backup_dir}/daily" "${backup_dir}/weekly"

  if [[ "${drill_mode}" == "true" ]]; then
    run_restore_drill "${backup_dir}" "${compose_file}" "${env_file}" "${drill_db}" "${drill_media}"
    exit 0
  fi

  local stamp=""
  local db_dest=""
  local media_dest=""
  local running_id=""
  local db_source="${data_dir}/database/database.sqlite"
  local media_source="${data_dir}/storage/app/public"

  stamp="$(date +%Y%m%d-%H%M%S)"
  db_dest="${backup_dir}/daily/db-${stamp}.sqlite"
  media_dest="${backup_dir}/daily/media-${stamp}.tar.gz"
  running_id="$(find_running_app_container "${compose_file}" "${env_file}")"

  echo "[1/4] Creating atomic WAL-safe SQLite backup..."
  if [[ -n "${running_id}" && -f "${compose_file}" ]]; then
    local container_db=""
    container_db="$(docker exec "${running_id}" sh -c 'if [ -f /data/database/database.sqlite ]; then echo /data/database/database.sqlite; elif [ -f /app/database/database.sqlite ]; then echo /app/database/database.sqlite; fi' || true)"
    if [[ -z "${container_db}" ]]; then
      err "No SQLite database found inside running container ${running_id}."
      exit 1
    fi
    local tmp_in_container="/tmp/.tiqnia-backup-${stamp}.sqlite"
    docker exec "${running_id}" sqlite3 "${container_db}" ".backup '${tmp_in_container}'"
    docker cp "${running_id}:${tmp_in_container}" "${db_dest}"
    docker exec "${running_id}" rm -f "${tmp_in_container}"
  elif [[ -f "${db_source}" ]] && command -v sqlite3 >/dev/null 2>&1; then
    sqlite3 "${db_source}" ".backup '${db_dest}'"
  else
    err "Cannot back up SQLite database: neither running container nor host sqlite3 with ${db_source} found."
    exit 1
  fi

  chmod 600 "${db_dest}"
  verify_sqlite_integrity "${db_dest}" "${compose_file}" "${env_file}" "${running_id}"
  echo "      Verified SQLite snapshot: ${db_dest}"

  echo "[2/4] Archiving public media uploads (excluding .env secrets)..."
  if [[ -d "${media_source}" ]]; then
    tar -czf "${media_dest}" -C "${data_dir}" storage/app/public
    chmod 600 "${media_dest}"
    tar -tzf "${media_dest}" >/dev/null
    echo "      Verified media archive: ${media_dest}"
  elif [[ -d "${app_dir}/storage/app/public" ]]; then
    tar -czf "${media_dest}" -C "${app_dir}" storage/app/public
    chmod 600 "${media_dest}"
    tar -tzf "${media_dest}" >/dev/null
    echo "      Verified media archive (app dir): ${media_dest}"
  else
    echo "      Media directory not found (${media_source}); skipping media archive."
    media_dest=""
  fi

  echo "[3/4] Updating weekly snapshot (Sundays or first weekly backup)..."
  local day_of_week=""
  local existing_weekly_count=""
  day_of_week="$(date +%u)"
  existing_weekly_count="$(find "${backup_dir}/weekly" -maxdepth 1 -type f -name 'db-*.sqlite' | wc -l | tr -d ' ')"

  if [[ "${force_weekly}" == "true" || "${day_of_week}" == "7" || "${existing_weekly_count}" == "0" ]]; then
    cp "${db_dest}" "${backup_dir}/weekly/db-${stamp}.sqlite"
    chmod 600 "${backup_dir}/weekly/db-${stamp}.sqlite"
    if [[ -n "${media_dest}" && -f "${media_dest}" ]]; then
      cp "${media_dest}" "${backup_dir}/weekly/media-${stamp}.tar.gz"
      chmod 600 "${backup_dir}/weekly/media-${stamp}.tar.gz"
    fi
    echo "      Weekly snapshot stored in ${backup_dir}/weekly/"
  else
    echo "      Not Sunday (day=${day_of_week}) and weekly snapshot exists; skipping weekly copy."
  fi

  echo "[4/4] Applying retention policy (daily=${daily_retention}, weekly=${weekly_retention})..."
  prune_old_files "${backup_dir}/daily" "db-*.sqlite" "${daily_retention}"
  prune_old_files "${backup_dir}/daily" "media-*.tar.gz" "${daily_retention}"
  prune_old_files "${backup_dir}/weekly" "db-*.sqlite" "${weekly_retention}"
  prune_old_files "${backup_dir}/weekly" "media-*.tar.gz" "${weekly_retention}"

  echo "Backup completed successfully (${stamp})."
}

main "$@"
