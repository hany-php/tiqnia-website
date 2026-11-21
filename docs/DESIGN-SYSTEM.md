# Design System & Brand Tokens (`DESIGN-SYSTEM`)

Visual source of truth: [`../design/brand/README.md`](../design/brand/README.md) (`design/brand/logo.png`).

---

## 1. Owner Design Decisions (Do Not Override)
1. **Dynamic Theme Control:** The admin can update brand colors, surface/text colors, corner radius style, font family (`IBM Plex Sans Arabic` or `Cairo`), and optional dark-mode toggle from Filament `ThemeSettings`.
2. **Default Brand Identity:** Defaults are derived directly from the official Tiqnia logo (`#3D4199` Indigo + `#1C84C3` Sky Blue + `#E8458F` Rose accent), replacing the generic `#0066FF` blue used in the legacy static site.
3. **Arabic-First Clarity:** Generous line-height (`1.7` for Arabic body copy), crisp hierarchy, and immediate access to Call / WhatsApp / Quote actions.
4. **No Hardcoded Colors:** Blade templates and CSS components must reference CSS custom properties (`var(--color-primary)`, etc.) mapped in Tailwind v4 `@theme`, never raw hex values.

---

## 2. Color Tokens & Contrast Standards (WCAG 2.1 AA)

| Token Name | Default Value | Role | Minimum Contrast Pair & Target |
|---|---|---|---|
| `--color-primary` | `#3D4199` | Brand Indigo (headings accent, dark hero gradients, trust bands) | With `#FFFFFF` text: `~8.7:1` (AAA) |
| `--color-primary-hover` | `#2E327A` | Darker Indigo hover state | With `#FFFFFF`: `> 10:1` |
| `--color-secondary` | `#1C84C3` | Sky Blue (primary CTA buttons, active links, icons) | With `#FFFFFF` large/bold CTA text (`>=18.6px` or bold `14px+`): `4.1:1`; use `--color-secondary-dark` `#146699` (`5.9:1`) for small text links on white |
| `--color-accent` | `#E8458F` | Rose Accent (highlights, gradient edge, optional badges — use sparingly) | Pair dark text `#0F172A` on light tint `#FDF2F8`, never white text on `#E8458F` (`3.8:1` fails normal AA) |
| `--color-surface` | `#F8FAFC` | Page canvas background | With `--color-text` `#0F172A`: `17.4:1` |
| `--color-surface-card` | `#FFFFFF` | Card and navbar surface | With `--color-text-muted` `#475569`: `7.3:1` |
| `--color-text` | `#0F172A` | Primary body & heading text | `>= 4.5:1` enforced |
| `--color-text-muted` | `#475569` | Secondary descriptions & metadata | `>= 4.5:1` enforced |
| `--color-border` | `#E2E8F0` | Subtle card & input dividers | `1px` crisp borders |
| `--color-success` | `#15803D` | Form success / WhatsApp accent (`#16A34A` button with dark/accessible contrast) | Pair with `#F0FDF4` bg + `#166534` text |
| `--color-danger` | `#B91C1C` | Form errors & required indicators | With `#FFFFFF`: `6.4:1` |

> **Admin Theme Guardrail:** Filament helper text warns the owner if a chosen color lowers contrast; `ThemeCssGenerator` automatically derives accessible hover/tint shades via `color-mix(in srgb, ...)` in CSS.

---

## 3. Typography Scale

- **Primary Font (`ar` + `en`):** `'IBM Plex Sans Arabic', system-ui, -apple-system, sans-serif` (self-hosted WOFF2 via `@fontsource/ibm-plex-sans-arabic`, weights `400`, `500`, `600`, `700`).
- **Admin Alternative:** `'Cairo Variable', 'IBM Plex Sans Arabic', sans-serif` (`@fontsource-variable/cairo`).

| Role | Mobile Size | Desktop Size | Weight | Line Height |
|---|---|---|---|---|
| Hero `H1` | `2rem` (`32px`) | `3.25rem` (`52px`) | `700` | `1.25` |
| Section `H2` | `1.625rem` (`26px`) | `2.375rem` (`38px`) | `700` | `1.35` |
| Card `H3` | `1.25rem` (`20px`) | `1.375rem` (`22px`) | `600` | `1.45` |
| Body Lead | `1.0625rem` (`17px`) | `1.25rem` (`20px`) | `400` | `1.75` |
| Body Default | `1rem` (`16px`) | `1.0625rem` (`17px`) | `400` | `1.7` |
| Caption / Badge | `0.875rem` (`14px`) | `0.875rem` (`14px`) | `500` | `1.5` |

---

## 4. Spacing, Radii, Shadows & Layout Grid

- **Container:** `max-w-7xl mx-auto px-4 sm:px-6 lg:px-8`.
- **Section rhythm:** `py-16 md:py-24` (compact, breathable vertical rhythm; avoids overly stretched `py-32` gaps).
- **Radius presets (controlled by `ThemeSettings.border_radius_style`):**
  - `rounded` (default): cards `1rem` (`16px`), buttons `0.75rem` (`12px`), inputs `0.625rem` (`10px`).
  - `sharp`: cards `0.375rem`, buttons `0.375rem`.
  - `pill`: cards `1.5rem`, buttons `9999px`.
- **Shadows:** Subtle layered elevation (`0 1px 3px rgb(15 23 42 / 0.08)`, hover `0 12px 24px -8px rgb(61 65 153 / 0.14)`). Avoid `scale-105` on large multi-column cards (causes layout jitter); use `-translate-y-1` + shadow/border shift instead.

---

## 5. Component Specifications

| Component | Rules |
|---|---|
| **Navbar** | Sticky top (`h-18`/`72px`), backdrop blur, max 5–6 top links + primary CTA + language switcher (`عربي` / `EN`), accessible mobile drawer (`aria-expanded`, Esc closes, focus trap). |
| **Mobile Sticky Bar** | Visible `< md` (`bottom-0`), two equal `min-h-[48px]` actions: Call (`tel:01055465603`) and WhatsApp (`wa.me/201055465603`). Body adds `pb-16 md:pb-0` so footer text is never covered. |
| **WhatsApp FAB** | Visible `>= md` at `bottom-6 end-6` (respects RTL/LTR automatically). |
| **Service & Project Cards** | `16:10` WebP cover image (`object-cover`, explicit `width`/`height` to prevent CLS), category/sample badge, concise 2-line description, clear single action link. |
| **Forms** | Visible `<label>` always above input (never placeholder-only), `min-h-[44px]` touch targets, `dir="ltr"` on `tel`/`email` inputs so phone numbers align cleanly even in RTL, clear inline validation errors with `aria-describedby`. |

---

## 6. Iconography & RTL Logical CSS Rules

- **Mandatory Logical CSS:** Use Tailwind v4 logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`, `text-end`, `border-s-*`, `rounded-s-*`). **Never** use `ml-*`, `mr-*`, `pl-*`, `pr-*`, `left-*`, `right-*`, `text-left`, `text-right` for directional UI.
- **Icon mirroring:** Directional icons (`arrow_forward`, `open_in_new`, chevrons, "next/back" indicators) use `rtl:-scale-x-100` (applied automatically by `<x-ui.material-icon>`). Brand logos, checkmarks, phone handsets (`call`), and clocks (`schedule`) do **not** mirror.
- **Consistent icon set (Google Material Symbols Outlined):** Public UI uses official `24px` Material Symbols SVGs (`viewBox="0 -960 960 960"`) from `google/material-design-icons` via the allowlisted [`<x-ui.material-icon>`](../resources/views/components/ui/material-icon.blade.php) Blade component (with `aria-hidden="true"` and `focusable="false"`). Filament admin continues using Filament Heroicons, and third-party brand logos (e.g., WhatsApp) remain dedicated brand SVGs per Google's Material Symbols exclusion policy. Never mix random colored emojis (`🔴`, `1️⃣`) inside production UI cards.

---

## 7. Motion & Accessibility Checklist

- Scroll reveal animations use subtle opacity + `12px` translate (`350ms ease-out`).
- Wrap transitions/animations cleanly with `@media (prefers-reduced-motion: reduce)` and Tailwind `motion-reduce:*`.
- All interactive elements retain a visible `:focus-visible` ring (`2px solid var(--color-secondary)` with `2px` offset) — never `outline: none` without a custom focus ring.
- Every `<img>` has localized `alt` text; decorative SVGs have `aria-hidden="true"`.
- Zero horizontal scroll (`document.documentElement.scrollWidth <= window.innerWidth`) at `360px`, `375px`, `768px`, and `1440px` in both `ar` and `en`.
