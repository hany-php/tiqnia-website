# ADR-0011: YouTube Video Library (Channels, Curated Video Import, Duplicate Guard)

- **Status:** Accepted — plan approved by owner (2 Dec 2026). Implementation not started; scheduled as Phase 8 after Phase 7a owner sign-off (see `docs/OPEN-QUESTIONS.md` #34).
- **Deciders:** Hany Hassan (owner)
- **Owner plan (Arabic):** [`docs/VIDEOS-PLAN.md`](../VIDEOS-PLAN.md)

## Context

The owner wants a dedicated videos section fed from YouTube:

- Paste a **channel URL** in `/admin`, fetch **all** of the channel's videos, and let the admin **pick** which ones to import (thumbnail, title, description pulled automatically).
- Full CRUD for channels and videos, per-record SEO, public pages, navigation (dropdown) integration, and a Page Builder section that can show a single video, a group of videos, a channel, or a group of channels.
- A video may exist **only once** site-wide. When an admin adds or edits a record with a URL that already exists, a warning must state the channel it already belongs to and that it can only be edited.

Constraints: no new dependencies without approval, no scraping, secrets never reach the browser, SQLite, existing CSP already allows `youtube-nocookie.com` / `youtube.com` frames.

## Options Considered

| Option | Coverage | Requirements | Verdict |
|---|---|---|---|
| **YouTube Data API v3** (`channels.list` → uploads playlist → `playlistItems.list` paged by 50 → `videos.list` for duration/full description) | All channel videos | Free API key (10,000 units/day; ~1 unit per 50 videos) | **Chosen** |
| Channel RSS feed (`/feeds/videos.xml?channel_id=`) | Latest 15 videos only | None | Fallback only when no API key is configured |
| HTML scraping / unofficial libraries | Fragile | — | Rejected (YouTube ToS, breakage, new dependency) |

## Decision

1. **Zero new packages.** Use Laravel's `Http` client, `spatie/laravel-medialibrary`, `spatie/laravel-translatable`, and `spatie/laravel-settings` already in `composer.json`.
2. **Services** (`app/Services/Youtube/`):
   - `YoutubeUrlParser` — normalizes every supported URL form to IDs. Videos: `watch?v=`, `youtu.be/`, `shorts/`, `embed/`, `live/` (strict `^[A-Za-z0-9_-]{11}$`). Channels: `@handle`, `/channel/UC…` (`^UC[A-Za-z0-9_-]{22}$`), `/c/…`, `/user/…`.
   - `YoutubeApiClient` — server-side calls to `https://www.googleapis.com/youtube/v3/*` only, with timeouts, typed DTOs, quota/invalid-key error mapping, and RSS fallback.
   - `YoutubeVideoImporter` — imports selected videos inside a transaction, skips duplicates, downloads thumbnails only from the `i.ytimg.com` allowlist into Media Library (`webp` conversions).
   - Fetched channel listings are cached for 30 minutes per channel to protect quota.
3. **Data model:** new tables `youtube_channels` and `youtube_videos` (see `docs/DATA-MODEL.md`). `youtube_videos.youtube_video_id` carries a **unique index** as the final duplicate guard. Per owner decision #29 (2 Dec 2026), deleting a channel cascades to all of its videos and cleans up every associated Spatie Media file (channel avatar/banner + every video's thumbnail) with an explicit confirmation modal stating the video count.
4. **Duplicate guard (3 layers):** live Filament field validation on URL blur (add *and* edit, ignoring the current record) → `UniqueYoutubeVideo` validation rule on save → DB unique constraint. The message names the owning channel and links to the existing record's edit page. Import picker rows for already-imported videos are disabled with an "already added in channel X" badge. Same pattern for channels (`youtube_channel_id` unique).
5. **Settings:** new `VideoSettings` (Spatie Settings) managed directly from `/admin` (`ManageVideoSettings`): masked API key stored via `encrypted()` (same as `NotificationSettings::smtp_password`) with an inline **"Test YouTube API Connection"** action, live mode badge (API v3 vs RSS fallback), and quick setup guide, plus index-page SEO, per-page size, Shorts visibility, and subscriber-count visibility.
6. **Authorization:** new `AdminPermission` cases (`videos.view|create|update|delete|import`, `settings.videos.manage`) consumed by `YoutubeChannelPolicy` / `YoutubeVideoPolicy` and the import page — default-deny per ADR-0010.
7. **Public routes** (both locales): `/videos`, `/videos/{slug}`, `/videos/channels/{slug}`; `videos` added to the reserved slug list of the catch-all `PageController` route. Click-to-load facade player (no iframe until interaction) on `youtube-nocookie.com`.
8. **SEO:** per-record `seo_title`/`seo_description`, canonical + `hreflang`, `VideoObject` + `BreadcrumbList` + `ItemList` JSON-LD, video entries in `sitemap.xml`.
9. **Integration parity (AGENTS.md §8 — mirrors the Store `store_products` pattern):** register links in `SiteLinkCatalog` (videos index, channels, videos); add Page Builder block `youtube_videos` in the "Add Section" dropdown of **Pages** (`PageResource`) so any CMS page can be linked to the Videos module just like `store_products` links pages to the Store, supporting modes `single_video | selected_videos | single_channel | selected_channels | latest_featured`; add the matching `video_library` widget in `FlexibleSectionWidgets`, `PageViewDataResolver`, and `flexible_section.blade.php`. The existing raw-URL `youtube` widget stays unchanged.

## Consequences

- **Positive:** No new dependency or audit surface; complete channel coverage; owner-controlled curation instead of auto-publishing; local `webp` thumbnails keep LCP fast and avoid third-party image requests; duplicate prevention enforced at the database level.
- **Negative:** Requires a Google Cloud API key (owner action); without it only the latest 15 videos are reachable. Imported descriptions are single-language (stored in `ar`, English falls back until translated). YouTube metadata edits after import are not reflected until the admin runs "Re-sync".
- **Follow-ups:** Owner decisions #27–#34 in `docs/OPEN-QUESTIONS.md` (API key, Shorts, channel deletion behavior, named playlists, thumbnail storage, URL prefix, optional daily new-video notification, phase ordering).
