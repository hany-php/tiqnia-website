# Tiqnia Website & CMS (`تقنية`)

Official website and content management platform for **Tiqnia (`تقنية`)** — Integrated Technology Solutions (Hardware Sales & Maintenance, CCTV Security Systems, Fire Alarm Systems, Custom Software & Web Development, and Digital Marketing) in Tahta, Sohag, Egypt.

## Key Capabilities (Target Architecture)
- **Bilingual Public Site (`ar` RTL default + `en` LTR):** Server-rendered Blade + Tailwind CSS v4 + Alpine.js, optimized for Core Web Vitals, local SEO (`LocalBusiness` JSON-LD, bilingual sitemaps, 301 redirects), and instant WhatsApp/phone/form conversions.
- **Full Admin Control (`Filament 5`):** Manage site identity & contacts, live theme colors & typography, 12-block Section Page Builder (create pages, reorder/toggle sections), header/footer menus, services, portfolio projects & categories, testimonials, FAQs, lead inquiries inbox, and editable notification email addresses.
- **Host-Persistent Docker Deployment:** Runs on `dunglas/frankenphp` (PHP 8.4 + Caddy) with SQLite WAL, bind-mounted into a fixed host directory (`/opt/tiqnia/`) behind the shared VPS's existing Traefik or Nginx Proxy Manager, with zero GitHub Actions dependency.

## Repository Structure
```text
.
├── AGENTS.md                 # Rules & workflow for AI coding agents and developers
├── CLAUDE.md                 # Session checklist & owner communication guide
├── README.md                 # Project overview & quick start (this file)
├── .env.example              # Safe environment variable template (no real secrets)
├── .editorconfig  .nvmrc     # Shared formatting & pinned Node.js version (24.22.3)
├── .github/                  # PR template (no GitHub Actions; see ADR-0006)
├── design/brand/             # Brand logo, favicon, extracted palette & font notes
├── docs/                     # Arabic owner docs (PRD, ROADMAP) & English technical specs + ADRs
└── legacy/                   # Read-only archive of the original 5-page static HTML site
```

## Quick Start (Available After Phase 0)
1. Copy `.env.example` to `.env` and fill in `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and `ADMIN_NOTIFICATION_EMAIL`.
2. Start local Docker services (FrankenPHP app on `:8080` + Mailpit SMTP tester on `:8025`):
   ```bash
   docker compose up -d
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   ```
3. Run the unified local quality gate before any commit/push:
   ```bash
   ./scripts/check.sh
   ```

> **Note:** The original 5-page static site (`index.html`, `about.html`, `services.html`, `portfolio.html`, `contact.html`) is cleanly archived under [`legacy/`](legacy/README.md). Application scaffolding begins in **Phase 0**.

## Documentation
- **For AI agents & developers:** Read [`AGENTS.md`](AGENTS.md) and [`CLAUDE.md`](CLAUDE.md) first.
- **For the project owner (Arabic):** Start at [`docs/README.md`](docs/README.md), [`docs/PRD.md`](docs/PRD.md), and [`docs/ROADMAP.md`](docs/ROADMAP.md).
- **Technical reference:** [`docs/STACK.md`](docs/STACK.md) · [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · [`docs/DATA-MODEL.md`](docs/DATA-MODEL.md) · [`docs/DESIGN-SYSTEM.md`](docs/DESIGN-SYSTEM.md) · [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).
