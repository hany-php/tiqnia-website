#!/usr/bin/env bash
# Lighthouse Core Web Vitals, Accessibility, Best Practices, SEO, and transfer
# weight gate for Tiqnia Website & CMS (Phase 5/7a/8 verification).
#
# Usage:
#   ./scripts/lighthouse.sh                          # Audit default bilingual/store/videos URLs
#   ./scripts/lighthouse.sh / /shop /videos          # Audit specific paths
#   LH_BASE_URL=https://tiqniacom.com ./scripts/lighthouse.sh
#
# Threshold overrides (optional):
#   LH_MIN_PERF (default 90), LH_MIN_A11Y (default 95), LH_MIN_BP (default 90),
#   LH_MIN_SEO (default 95), LH_MAX_BYTES (default 1048576 = 1 MB),
#   LH_PRESET (desktop|mobile, default desktop).

set -euo pipefail

err() {
  echo "[ERROR] $*" >&2
}

resolve_chrome_path() {
  if [[ -n "${CHROME_PATH:-}" && -x "${CHROME_PATH}" ]]; then
    echo "${CHROME_PATH}"
    return 0
  fi

  local pw_chrome=""
  if command -v node >/dev/null 2>&1; then
    pw_chrome="$(node -e "try { const { chromium } = require('playwright'); console.log(chromium.executablePath()); } catch {}" 2>/dev/null || true)"
    pw_chrome="${pw_chrome%$'\r'}"
    if [[ -n "${pw_chrome}" && -f "${pw_chrome}" ]]; then
      echo "${pw_chrome}"
      return 0
    fi
  fi

  local candidate=""
  for candidate in chromium chromium-browser google-chrome google-chrome-stable; do
    if command -v "${candidate}" >/dev/null 2>&1; then
      command -v "${candidate}"
      return 0
    fi
  done

  return 1
}

main() {
  local script_dir=""
  local repo_root=""
  local base_url="${LH_BASE_URL:-http://127.0.0.1:8080}"
  local out_dir=""
  local preset="${LH_PRESET:-desktop}"
  local min_perf="${LH_MIN_PERF:-90}"
  local min_a11y="${LH_MIN_A11Y:-95}"
  local min_bp="${LH_MIN_BP:-90}"
  local min_seo="${LH_MIN_SEO:-95}"
  local max_bytes="${LH_MAX_BYTES:-1048576}"
  local chrome_bin=""
  local paths=()

  script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
  repo_root="$(cd "${script_dir}/.." && pwd)"
  out_dir="${LH_OUTPUT_DIR:-${repo_root}/storage/framework/testing/lighthouse}"

  if [[ $# -gt 0 ]]; then
    paths=("$@")
  else
    paths=("/" "/en" "/shop" "/videos" "/return-policy")
  fi

  if ! command -v npx >/dev/null 2>&1; then
    err "npx is required to run Lighthouse. Install Node.js 24+."
    exit 1
  fi

  if ! chrome_bin="$(resolve_chrome_path)"; then
    err "No Chrome/Chromium binary found. Set CHROME_PATH or install Playwright Chromium."
    exit 1
  fi

  mkdir -p "${out_dir}"
  echo "Running Lighthouse (${preset}) against ${base_url} using ${chrome_bin}"
  echo "Thresholds: Perf>=${min_perf}, A11y>=${min_a11y}, BP>=${min_bp}, SEO>=${min_seo}, Weight<=${max_bytes}B"
  echo ""

  local failed=0
  local path=""
  local slug=""
  local target_url=""
  local report_json=""
  local preset_args=()

  if [[ "${preset}" == "desktop" ]]; then
    preset_args=(--preset=desktop)
  fi

  printf "| %-24s | %5s | %5s | %5s | %5s | %9s | %-6s |\n" "Path" "Perf" "A11y" "BP" "SEO" "Bytes" "Status"
  printf "|%s|%s|%s|%s|%s|%s|%s|\n" "--------------------------" "-------" "-------" "-------" "-------" "-----------" "--------"

  for path in "${paths[@]}"; do
    slug="$(echo "${path}" | sed -E 's#^/+##; s#[^a-zA-Z0-9_-]+#_#g')"
    [[ -z "${slug}" ]] && slug="home"
    target_url="${base_url%/}/${path#/}"
    report_json="${out_dir}/${preset}-${slug}.json"

    CHROME_PATH="${chrome_bin}" npx --yes lighthouse "${target_url}" \
      "${preset_args[@]}" \
      --quiet \
      --output=json \
      --output-path="${report_json}" \
      --only-categories=performance,accessibility,best-practices,seo \
      --chrome-flags="--headless=new --no-sandbox --disable-gpu --disable-dev-shm-usage" >/dev/null 2>&1 || true

    if [[ ! -s "${report_json}" ]]; then
      printf "| %-24s | %5s | %5s | %5s | %5s | %9s | %-6s |\n" "${path}" "ERR" "ERR" "ERR" "ERR" "0" "FAIL"
      failed=1
      continue
    fi

    if ! node -e "
      const fs = require('node:fs');
      const r = JSON.parse(fs.readFileSync(process.argv[1], 'utf8'));
      const score = (k) => Math.round(((r.categories?.[k]?.score ?? 0) * 100));
      const perf = score('performance');
      const a11y = score('accessibility');
      const bp = score('best-practices');
      const seo = score('seo');
      const bytes = Math.round(r.audits?.['total-byte-weight']?.numericValue ?? 0);
      const ok = perf >= Number(process.argv[3])
        && a11y >= Number(process.argv[4])
        && bp >= Number(process.argv[5])
        && seo >= Number(process.argv[6])
        && bytes <= Number(process.argv[7]);
      const pad = (v, n) => String(v).padStart(n, ' ');
      console.log('| ' + process.argv[2].padEnd(24, ' ') + ' | ' + pad(perf, 5) + ' | ' + pad(a11y, 5) + ' | ' + pad(bp, 5) + ' | ' + pad(seo, 5) + ' | ' + pad(bytes, 9) + ' | ' + (ok ? 'PASS  ' : 'FAIL  ') + ' |');
      process.exit(ok ? 0 : 1);
    " "${report_json}" "${path}" "${min_perf}" "${min_a11y}" "${min_bp}" "${min_seo}" "${max_bytes}"; then
      failed=1
    fi
  done

  echo ""
  echo "JSON reports saved under: ${out_dir}"

  if (( failed > 0 )); then
    err "One or more Lighthouse thresholds failed."
    exit 1
  fi

  echo "All Lighthouse thresholds passed!"
}

main "$@"
