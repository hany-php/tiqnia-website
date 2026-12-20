# Search Engine Optimization Plan (`SEO`)

## 1. Target Search Queries

### Arabic (Primary Market: Tahta & Sohag Governorate, Upper Egypt)
- شركة تقنية طهطا / شركة تقنية سوهاج (`Tiqnia Tahta / Sohag`)
- تركيب كاميرات مراقبة طهطا / تركيب كاميرات مراقبة سوهاج
- صيانة كمبيوتر ولاب توب طهطا / بيع أجهزة كمبيوتر سوهاج
- أنظمة إنذار حريق معتمدة سوهاج
- تصميم مواقع إلكترونية سوهاج / برمجة برامج محاسبية سوهاج
- تسويق إلكتروني وإدارة سوشيال ميديا سوهاج

### English (Corporate & B2B Clients)
- `Tiqnia technology solutions Sohag Egypt`
- `CCTV installation Tahta Sohag`
- `Fire alarm systems Upper Egypt`
- `Custom accounting software & web development Egypt`

---

## 2. Bilingual URL Structure

Default locale `ar` has no URL prefix (`hideDefaultLocaleInURL = true`); English uses `/en`. Slugs stay identical across languages for clean `hreflang` mapping.

| Page | Arabic URL (Default) | English URL |
|---|---|---|
| Home | `/` | `/en` |
| About | `/about` | `/en/about` |
| Services Index | `/services` | `/en/services` |
| Single Service | `/services/{slug}` (`devices`, `cameras`, `fire-alarm`, `software`, `social-media`) | `/en/services/{slug}` |
| Portfolio Index | `/portfolio` | `/en/portfolio` |
| Project Detail | `/portfolio/{slug}` | `/en/portfolio/{slug}` |
| Contact | `/contact` | `/en/contact` |
| Privacy Policy | `/privacy` | `/en/privacy` |
| Custom Admin Pages | `/{slug}` | `/en/{slug}` |
| Videos Index | `/videos` | `/en/videos` |
| Single Video | `/videos/{slug}` | `/en/videos/{slug}` |
| YouTube Channel | `/videos/channels/{slug}` | `/en/videos/channels/{slug}` |
| Product Bundles | `/bundles`, `/bundles/{slug}` | `/en/bundles`, `/en/bundles/{slug}` |
| Product Compare (`noindex`) | `/compare` | `/en/compare` |
| Warranty Lookup (`noindex`) | `/warranty` | `/en/warranty` |

> `videos`, `bundles`, `compare`, and `warranty` are reserved in the catch-all `PageController` route regex so editor pages cannot shadow system modules.

---

## 3. Legacy Site 301 Redirects

The legacy static site used `.html` filenames and two broken anchor links (`#fire`, `#social`). Permanent `301` redirects preserve existing links and search equity:

| Legacy Path | HTTP Status | Destination | Notes |
|---|---|---|---|
| `/index.html` | `301` | `/` | Canonical root |
| `/about.html` | `301` | `/about` | |
| `/services.html` | `301` | `/services` | Fixes broken legacy anchors `#fire` -> `/services/fire-alarm`, `#social` -> `/services/social-media` where query/client or route handles; `/services.html` -> `/services` |
| `/portfolio.html` | `301` | `/portfolio` | |
| `/contact.html` | `301` | `/contact` | |
| Trailing slash normalization | `301` | No trailing slash (except `/`) | Avoids duplicate content |

*(Note: Because URL `#fragments` are not sent to servers by browsers, `/services` renders a tiny graceful scroll helper if someone visits legacy `#fire` or `#social` hashes, mapping `#fire` -> `#fire-alarm` or redirecting to `/services/fire-alarm`.)*

---

## 4. Metadata, Canonical & Open Graph Rules

Every public page renders via `SeoMetaBuilder`:
- `<title>`: `<Page/Service Title> | تقنية` (capped ~60 chars; customizable per page/service/project in Filament).
- `<meta name="description">`: concise 140–160 char localized summary (no keyword stuffing).
- `<link rel="canonical" href="...">`: exact current localized URL.
- `<link rel="alternate" hreflang="ar" ...>`, `<link rel="alternate" hreflang="en" ...>`, `<link rel="alternate" hreflang="x-default" ...>` pointing to Arabic default URL.
- **Open Graph & Twitter Cards:** `og:title`, `og:description`, `og:type`, `og:url`, `og:locale` (`ar_EG` / `en_US`), `og:image` (`1200x630` PNG/WebP — essential for rich WhatsApp & Facebook link previews!).
- `/admin*`, `/livewire*`, and draft pages include `X-Robots-Tag: noindex, nofollow` and are excluded from `sitemap.xml`.

---

## 5. Structured Data (`JSON-LD`)

Generated cleanly by `JsonLdBuilder` and rendered as valid `<script type="application/ld+json">`:
- **All pages (Organization / LocalBusiness):** `@type: LocalBusiness` (and `ProfessionalService`), `name` ("تقنية - Tiqnia"), `telephone` (`+201055465603`), `url` (`https://tiqniacom.com`), `address` (Tahta, Sohag, EG), `openingHoursSpecification` (Sat–Thu `10:00–22:00`), `areaServed` (`Tahta`, `Sohag`, `Egypt`), and active `sameAs` social URLs.
- **Service detail pages (`/services/{slug}`):** `Service` schema + `BreadcrumbList`.
- **Pages with FAQ block / Contact page:** `FAQPage` schema generated dynamically from published `Faq` records.
- **Product pages (`/shop/{slug}` — Phase 14):** `Product` schema includes `offers` and, when approved reviews exist, `aggregateRating` (`AggregateRating`) and up to 5 latest approved `review` (`Review`) entries.
- **Sitemaps (`/sitemap.xml`):** Includes `/bundles` and published `/bundles/{slug}` when at least one published bundle exists; `/compare` and `/warranty` emit `X-Robots-Tag: noindex, nofollow` and are excluded from `sitemap.xml` and `public/sw.js`.
- **Video pages (Phase 8 — ADR-0011):** `VideoObject` (`name`, `description`, `thumbnailUrl` from the local WebP thumbnail, `uploadDate`, ISO 8601 `duration`, `embedUrl` on `youtube-nocookie.com`) + `BreadcrumbList`; channel pages and `/videos` emit `CollectionPage` + `ItemList`. Video pages also emit `og:type=video.other` and `og:video` tags. Per-record `seo_title` / `seo_description` fall back to the title and the first 160 characters of the description.

---

## 6. Sitemaps & Robots

- `/sitemap.xml`: Generated dynamically (cached 6h, invalidated on publish/save) via `spatie/laravel-sitemap`, containing all published pages, services, projects, products, and videos/channels with `<xhtml:link rel="alternate" hreflang="...">` entries and `<video:video>` entries for each published video; hidden videos/channels return `404` and are excluded.
- `/robots.txt`:
  ```text
  User-agent: *
  Disallow: /admin
  Disallow: /livewire
  Sitemap: https://tiqniacom.com/sitemap.xml
  ```

---

## 7. Local SEO & Content Guidelines

- **Google Business Profile (Phase 6):** Claim/verify Tiqnia's profile for Tahta, Sohag; ensure exact NAP consistency (**N**ame, **A**ddress, **P**hone) between the website footer/JSON-LD and Google Maps.
- **Media performance:** Self-hosted `IBM Plex Sans Arabic` WOFF2 + automatic `WebP` conversion + `loading="lazy"` below the fold (`fetchpriority="high"` on Hero image) to hit Core Web Vitals targets (`LCP < 2.5s`, `CLS < 0.05`, `INP < 200ms`).
- **One `<h1>` per page:** Always match primary local topic cleanly.

---

## 8. Automated SEO Checks (in Pest & Playwright)

- Assert `/sitemap.xml` returns `200`, valid XML, and excludes `/admin` and unpublished drafts.
- Assert `/robots.txt` blocks `/admin` and points to `/sitemap.xml`.
- Assert every public route has exactly one `<h1>`, non-empty `<title>`, `<meta name="description">`, `canonical`, `hreflang` (`ar`, `en`, `x-default`), `og:image`, and parseable `application/ld+json`.
- Assert all 5 `/*.html` legacy URLs return `301` to their clean equivalents.
- Run Lighthouse SEO check in Phase 5 gate (`target = 100`).
