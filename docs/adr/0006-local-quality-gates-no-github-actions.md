# ADR-0006: Local Docker Quality Gates Instead of GitHub Actions / Packages

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The owner explicitly reported account/billing issues with **GitHub Actions and GitHub Packages** (`"متعملش على جيت هب اختبار علشان عندي مشكلة فى GitHub Actions or Packages"`) and cannot rely on GitHub-hosted CI pipelines or GHCR container registries.

## Decision
1. **Strictly forbid** adding `.github/workflows/` (GitHub Actions) or pushing images to GitHub Packages (GHCR).
2. Enforce all code quality, security audits, and test gates locally inside Docker via **`./scripts/check.sh`** (`pint --test`, `phpstan`, `pest`, `npm run build`, `playwright`, `composer audit`, `npm audit`), backed by a local `.git/hooks/pre-push` hook and documented PR checklist output.
3. Build Docker images locally in dev and directly on the VPS during pull-based deploy (`docker compose -f compose.prod.yml build`), using only official public base images (`dunglas/frankenphp`, `node`, `composer`, `axllent/mailpit`).

## Alternatives Considered
- **GitHub Actions CI + GHCR:** Blocked by owner account restrictions.
- **No automated checks:** Unacceptable quality and security risk when developing with AI agents.

## Consequences
- **Positive:** Zero reliance on GitHub Actions minutes or GHCR quota; identical verification works offline or on any developer/agent workstation with Docker + Node; zero server credentials ever stored in GitHub.
- **Negative / risks:** Developers/agents must remember to run `./scripts/check.sh` and install the local git hook (no remote CI badge enforces it on GitHub web UI).
- **Follow-ups:** Scaffold `./scripts/check.sh`, `./scripts/check.ps1`, and hook installer in `Phase 0`.
