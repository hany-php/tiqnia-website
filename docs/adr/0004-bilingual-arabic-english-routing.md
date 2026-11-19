# ADR-0004: Bilingual Arabic (Default RTL) + English (LTR) Routing

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The business operates primarily in Tahta and Sohag, Egypt (Arabic-first market), while serving B2B/corporate clients who also browse in English. The owner explicitly requested **Arabic + English from Day 1**.

## Decision
1. Use **`spatie/laravel-translatable` (`6.15.0`) + `lara-zeus/spatie-translatable` (`2.1.2`)** for all model & Page Builder text attributes in Filament 5. (Note: `lara-zeus/spatie-translatable` is selected because `filament/spatie-laravel-translatable-plugin` `3.3.57` only targets Filament 3.)
2. Use **`mcamara/laravel-localization` (`2.4.2`)** with `hideDefaultLocaleInURL = true`:
   - Arabic (`ar`, `dir="rtl"`) served at root (`/`, `/services`, `/contact`).
   - English (`en`, `dir="ltr"`) served under `/en` (`/en`, `/en/services`, `/en/contact`).

## Alternatives Considered
- **Separate `/ar` prefix for Arabic:** Breaks direct parity with existing `/` root links and forces unnecessary extra redirect hops on the primary market.
- **Query parameter `?lang=en`:** Poor SEO and prevents clean `hreflang` indexing.

## Consequences
- **Positive:** Clean URLs, full `hreflang` + `canonical` SEO parity, zero breaking redirect on Arabic root.
- **Negative / risks:** All UI views must use logical CSS properties (`ms-`, `me-`, `text-start`) and be Playwright-tested in both `ar` and `en`.
- **Follow-ups:** Configure `lara-zeus/spatie-translatable` in `AdminPanelProvider` (`Phase 1`).
