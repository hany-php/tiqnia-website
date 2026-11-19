# ADR-0001: Laravel 13 + Filament 5 as Unified Website & CMS Platform

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The owner requested full admin-panel control over all website content, images, colors, fonts, section visibility/ordering, new pages, portfolio samples, services, leads inbox, and editable notification emails — plus a bilingual Arabic (RTL) + English (LTR) public storefront packaged in Docker for a shared Hostinger VPS, while maintaining long-term ease of hiring or collaborating in the Egyptian market.

## Decision
Build a unified **Laravel `13.43.0` + Filament `5.11.4` + Blade + Tailwind CSS `4.3.5` + Alpine.js `3.17.5`** monolith in a single container.

## Alternatives Considered
- **Astro + Payload CMS (TypeScript):** Two separate runtimes/containers (Node API + PostgreSQL + static/SSR Astro) and requires webhook rebuilds or SSR coupling; heavier memory footprint on a shared VPS and smaller local PHP talent pool compared to Laravel in Egypt.
- **WordPress:** Large plugin/theme attack surface, slower default frontend performance without heavy caching plugins, and fragile updates when building custom clean bilingual section layouts.
- **Static HTML:** Cannot satisfy the requirement for live admin control over colors, page sections, leads storage, and email settings.

## Consequences
- **Positive:** First-class Arabic RTL admin UI out of the box in Filament 5; server-rendered Blade views achieve fast TTFB and clean SEO; single container simplifies VPS deployment and host-mounted backups.
- **Negative / risks:** Dynamic styling/rich-text features must be tightly allowlisted so admin flexibility cannot introduce XSS or CSS injection.
- **Follow-ups:** Enforce `ThemeCssGenerator` regex validation and `Policy` test coverage (`Phase 1` & `Phase 2`).
