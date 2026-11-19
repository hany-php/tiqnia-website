# ADR-0003: Section-Based Page Builder (12 Blocks) & CSS Token Theming

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The owner wants to customize every page's texts, images, colors, fonts, and section layout from the admin panel without breaking responsive mobile/desktop design, accessibility contrast, or Arabic RTL/English LTR alignment.

## Decision
1. Implement pages via **Filament `Builder` with 12 predefined, responsive, RTL-safe section blocks** (`hero`, `about_split`, `services_grid`, `features_grid`, `process_steps`, `stats_band`, `featured_portfolio`, `testimonials`, `faq_accordion`, `cta_banner`, `media_gallery`, `map_contact`), where the admin adds, hides, reorders, and edits localized fields.
2. Control visual theming (colors, allowed font family, corner radius, dark mode toggle) via **`ThemeSettings` compiled into validated CSS Custom Properties** (`--color-primary`, etc.) injected cleanly into the layout.

## Alternatives Considered
- **Free-form drag-and-drop HTML/CSS editor (GrapesJS / Elementor-style):** Easily produces broken mobile grids, broken RTL spacing, low contrast, slow pages, and stored XSS risk.
- **Hardcoded templates with editable text only:** Too rigid for adding new pages or hiding/reordering sections.

## Consequences
- **Positive:** Preserves Lighthouse ≥ 90 and WCAG AA layout integrity regardless of how the owner reorders sections or adjusts brand colors.
- **Negative / risks:** Adding a brand-new section layout type requires adding a Blade block + Filament schema in code.
- **Follow-ups:** Build and test all 12 blocks in Phase 2 across `ar` and `en`.
