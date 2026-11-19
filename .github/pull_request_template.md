## What & why
<!-- One or two sentences. Reference the ROADMAP phase and task. -->
Phase:

## How to test
<!-- Exact steps a reviewer or the owner can follow locally. -->

## Local Quality Gate Output
<!-- Note: This repository uses local Docker quality gates instead of GitHub Actions (see docs/adr/0006-local-quality-gates-no-github-actions.md). Paste the passing `./scripts/check.sh` summary here. -->

## Checklist
- [ ] Full local quality gate passes (`pint --test`, `phpstan`, `pest`, `vite build`, `playwright`)
- [ ] Tests added/updated at the right layer (Pest unit/feature + Playwright E2E)
- [ ] UI verified in both Arabic (`ar` RTL) and English (`en` LTR) at mobile (`375px`) and desktop (`1440px`)
- [ ] Access control & authorization policies defined and tested for new Filament/public resources
- [ ] Inputs validated on the server; dynamic theme CSS tokens & map embed URLs strictly allowlisted
- [ ] No secrets, personal emails, customer PII, or unguarded raw colors/strings committed
- [ ] Schema changed -> migration included + `docs/DATA-MODEL.md` updated
- [ ] Public URLs changed -> 301 redirects added + `docs/SEO.md` updated
- [ ] New dependency -> justified, pinned in `docs/STACK.md`
- [ ] Docs and `docs/ROADMAP.md` checkboxes updated

## Screenshots / test results
