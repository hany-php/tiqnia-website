# ADR-0009: PhpSpreadsheet for Excel inventory import/export

- Status: Accepted (22 Nov 2026 — owner approved, 18:29)
- Deciders: Hany Hassan (owner)
- Context: Phase 7a needs one-click Excel import/export of the shop
  inventory. Hany's inventory file is `.xlsx` with the 9 columns
  (name, barcode, sale price, cost, margin, POS category, quantity
  on hand, stock value, note), not CSV. `composer.json` has no
  spreadsheet package today.

## Decision

Use `phpoffice/phpspreadsheet` directly (not via `maatwebsite/excel`).
At build time: `composer require phpoffice/phpspreadsheet`, pin the
resolved version in `composer.lock` and commit it, run
`composer audit`.

## Consequences

- Positive: reads and writes real `.xlsx` files, including the exact
  file Hany already uses; no new framework, no service dependency.
- Negative: a new third-party dependency to keep updated; the Excel
  service must stay behind small interfaces so the reader/writer can
  be swapped without touching the review/confirm logic.
- Security: import is admin-only, `.xlsx` only, max 5 MB, validated
  before anything is saved (review-then-confirm, all-or-nothing).

## Alternatives considered

- CSV instead of `.xlsx`: rejected — Hany's file is `.xlsx` and the
  store must accept it as-is.
- `maatwebsite/excel` wrapper: rejected — an extra layer for a
  small, well-defined import/export job; direct PhpSpreadsheet keeps
  the dependency surface smaller.
