@AGENTS.md

# Claude Code & AI Agent Notes

Everything in `AGENTS.md` applies without exception. Additional operating instructions for AI sessions:

## Session Start Ritual
1. Read `docs/ROADMAP.md` and locate the active phase (first phase not marked `✅`).
2. Read every document listed under **«اقرأ قبل البدء»** (Read before starting) for that phase.
3. Read `docs/OPEN-QUESTIONS.md` and check if any `⬜` item blocks the task you are about to start — ask the owner before guessing.
4. Check `git status` and current branch before making changes.

## Communicating with the Owner
- The owner (**Eng. Hany Hassan / المهندس هاني حسن**) communicates in **Egyptian Arabic**.
- Reply in clear, friendly Egyptian/Modern Arabic wrapped in `<div dir="rtl" style="text-align: right; direction: rtl;">...</div>`, keeping code blocks, commands, and file paths in LTR Markdown formatting.
- Frame technical choices by their **product and business impact** (speed, safety, ease of editing, cost, SEO) rather than framework jargon.
- At every ROADMAP phase gate, report:
  1. What was built and verified.
  2. Real observed outputs and numbers from the local quality gate (`pint`, `phpstan`, `pest`, `playwright`, Lighthouse).
  3. What remains in the next phase and any decision needed from `docs/OPEN-QUESTIONS.md`.

## Working Style
- Enter planning mode before multi-file refactors, new Filament resources, new Page Builder blocks, or dependency changes.
- Keep each change focused on the active phase; avoid unrelated cleanup outside scope.
- Run the narrowest verification first (single Pest test or single Playwright spec), then run the full local quality gate (`./scripts/check.sh`) before marking a task complete.
- **Mandatory Pre-Push `/admin/manage-security-center` Check:** Before pushing any commit to GitHub, always run a full check in `/admin/manage-security-center` (`SecurityAuditService::runScan(true, true)`) for security advisories, direct Composer updates, npm updates, and Docker runtime image tags so the pushed branch always reflects the latest verified packages and security posture as of that day and hour (asking the owner first if updates are found).
- Never report a test or check as passing unless you executed it after your final edit and observed all assertions pass.
- If the same error or test failure occurs twice, stop and re-evaluate or ask the owner rather than guessing a third workaround.
- **Visual & RTL Verification:** Verify every UI change in Playwright or browser screenshots at both `375x812` (mobile) and `1440x900` (desktop) in both `ar` (`dir="rtl"`) and `en` (`dir="ltr"`). Check contrast, no horizontal overflow (`scrollWidth <= innerWidth`), and correct directional alignment.
- **ADR Discipline:** Whenever an architectural decision or tradeoff is made or revised, add a new numbered file under `docs/adr/` using `docs/adr/0000-template.md`.
- **Mandatory Change Log:** Before finishing any edit, addition, or deletion, update [`docs/CHANGELOG.md`](docs/CHANGELOG.md) and every affected doc (`docs/ROADMAP.md`, `docs/STACK.md`, `AGENTS.md`, etc.) in the same commit.
