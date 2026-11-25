# Tiqnia Brand Assets

Source assets extracted from the original static site (`legacy/images/`) and used as the visual baseline for `docs/DESIGN-SYSTEM.md`.

## Files
- `logo.svg` — Master hand-crafted vector Tiqnia mark (`512×512` viewBox, transparent, exact brand gradients).
- `logo.png` — High-DPI transparent Tiqnia mark (`512×512` PNG rendered from `logo.svg`).
- `favicon.png` — High-DPI site icon (`256×256` PNG rendered from `logo.svg`).

## Extracted Brand Palette (from `logo.svg`)
| Role | Hex | Usage |
|---|---|---|
| Primary Indigo | `#3D4199` | Primary brand gradients, headings emphasis, dark anchors |
| Secondary Sky Blue | `#1C84C3` | Primary buttons, links, active nav states, icon accents |
| Accent Rose | `#E8458F` | Secondary highlight badges, subtle motion/gradient accent |

## Typography
- **Primary Arabic + Latin UI:** `IBM Plex Sans Arabic` (`@fontsource/ibm-plex-sans-arabic`)
- **Alternative (Admin-selectable):** `Cairo` (`@fontsource-variable/cairo`)

## Shipped Assets
- **Brand:** `public/images/brand/logo.svg`, `public/images/brand/logo.png` (`512×512`), `public/images/brand/favicon.png` (`256×256`), `public/favicon.ico` (multi-size `16/32/48px` ICO), and `public/images/brand/og-default.png` (`1200×630` Open Graph image).
- **PWA Icons (`public/images/pwa/`):** `icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`, and `apple-touch-icon.png` (`180×180`).
