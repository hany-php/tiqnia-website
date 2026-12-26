# Data Model & Access Matrix (`DATA-MODEL`)

## 1. Conventions

- **Localized attributes:** Fields marked `(translatable)` use `spatie/laravel-translatable` JSON columns (`{"ar": "...", "en": "..."}`). Arabic (`ar`) is always required; English (`en`) falls back gracefully to `ar` only if blank during migration, and is required for published production content.
- **Slugs:** ASCII lowercase URL-safe identifiers (`^[a-z0-9-]+$`), shared cleanly across locales (`services/cameras` and `en/services/cameras`) so language switching maps 1:1 between equivalent pages.
- **Visibility & Ordering:** Content collections include `is_published` (boolean) and `sort_order` (integer ascending).
- **Media:** All uploaded images go through `spatie/laravel-medialibrary` with automatic `webp` conversions (`thumb`, `card`, `hero`).
- **Timestamps & Timezone:** Stored in UTC in SQLite; rendered in `Africa/Cairo`.

---

## 2. Settings (Spatie `settings` table)

### `GeneralSettings` (`group = 'general'`)
| Field | Type | Notes |
|---|---|---|
| `company_name` | translatable string | Default: `تقنية` / `Tiqnia` |
| `tagline` | translatable string | Hero/footer brand summary |
| `phone` | string | Default: `01055465603` |
| `whatsapp_number` | string | E.164 format without `+` for `wa.me/`, e.g. `201055465603` |
| `whatsapp_default_message` | translatable string | Pre-filled inquiry greeting |
| `address` | translatable string | `سوهاج - طهطا - خلف مستشفى دار الشفاء والمطافي` / English equivalent |
| `working_hours` | translatable string | `10:00 ص - 10:00 م (ما عدا الجمعة)` / English equivalent |
| `map_embed_url` | nullable string | Validated strictly to start with `https://www.google.com/maps/embed` |
| `social_links` | JSON array | Items `{platform, url, is_active}`; platforms with empty URL never render |
| `logo_path` / `favicon_path` | nullable string | Managed via Filament file upload; falls back to `design/brand/logo.png` |
| `show_whatsapp_fab` | boolean | Toggle floating WhatsApp button |
| `show_mobile_action_bar` | boolean | Toggle sticky mobile Call + WhatsApp bar |

### `ThemeSettings` (`group = 'theme'`)
| Field | Type | Validation / Notes |
|---|---|---|
| `primary_color` | hex string | Default `#3D4199` (Regex `^#[0-9A-Fa-f]{6}$`) |
| `secondary_color` | hex string | Default `#1C84C3` (Regex `^#[0-9A-Fa-f]{6}$`) |
| `accent_color` | hex string | Default `#E8458F` (Regex `^#[0-9A-Fa-f]{6}$`) |
| `surface_color` | hex string | Default `#F8FAFC` |
| `text_color` | hex string | Default `#0F172A` |
| `font_family` | enum | Allowlisted: `ibm_plex_sans_arabic` (default), `cairo` |
| `enable_dark_mode_toggle` | boolean | Default `false` (owner optional toggle) |
| `border_radius_style` | enum | `rounded` (default `1rem`), `sharp` (`0.375rem`), `pill` (`1.5rem`) |

### `NotificationSettings` (`group = 'notifications'`)
| Field | Type | Notes |
|---|---|---|
| `recipient_email` | email string | Editable in Filament; initial seeder reads `config('tiqnia.notification_email')` (from `.env`, never hardcoded personal email) |
| `cc_emails` | JSON array of emails | Optional extra recipients |
| `auto_reply_enabled` | boolean | Send confirmation email if visitor supplied an email |
| `auto_reply_subject` | translatable string | Confirmation email subject |
| `auto_reply_body` | translatable text | Confirmation email message |


### `StoreSettings` (`group = 'store'`)
| Field | Type | Notes |
|---|---|---|
| `tahta_delivery_fee` | int (piasters) | Default `0` (free until the owner sets a fee) |
| `low_stock_threshold` | int | Default `3` |
| `coupon_code_prefix` | string (max 12) | Default `'TQ-'`; sanitized uppercase prefix (`[A-Z0-9_-]`) used when auto-generating coupon codes |
| `enable_cart` / `enable_whatsapp_inquiry` | boolean | Defaults `true`; toggles add-to-cart flow and WhatsApp buttons |
| `show_hero_banner`, `show_hero_search`, `show_trust_badges`, `show_category_strip`, `hide_empty_categories` | boolean | Defaults `true`; controls hero banner, search bar, trust bar, and category strip |
| `hero_badge`, `hero_title`, `hero_subtitle` | bilingual array `{ar, en}` | Editable storefront hero copy |
| `trust_badges` | JSON array | Editable, reorderable `[{icon, label_ar, label_en}]` list |
| `show_filters_sidebar`, `sidebar_position` | boolean / enum string | Default `true`, `'start'` (`'start' \| 'end'`) |
| `filter_blocks` | JSON array | Reorderable, toggleable `[{type, enabled, default_open, title_ar, title_en}]` for `model`, `brand`, `category`, `price`, `availability` |
| `price_presets` | JSON array | Editable, reorderable `[{label_ar, label_en, min_egp, max_egp}]` quick price ranges |
| `products_per_page`, `desktop_columns`, `default_sort` | int / int / string | Allowlisted `12\|24\|36\|48`, `2\|3\|4`, `default\|price_asc\|price_desc\|newest\|name_asc` |
| `card_style`, `placeholder_style` | enum string | `elevated\|bordered\|compact` and `illustrated\|minimal_icon` |
| `show_card_brand_badge`, `show_card_sku`, `show_card_stock_badge`, `show_related_products` | boolean | Defaults `true`; controls product card metadata badges and product detail related grid |

### `PwaSettings` (`group = 'pwa'`)
| Field | Type | Notes |
|---|---|---|
| `enabled` | boolean | Default `true`; disabling returns 404 for manifests, omits manifest `<link>`, and unregisters Service Workers |
| `app_name` | translatable string | Default: `تقنية للحلول التقنية` / `Tiqnia Technology` |
| `short_name` | translatable string | Default: `تقنية` / `Tiqnia` (home-screen icon label) |
| `description` | translatable string | Localized manifest description |
| `display` | enum string | Allowlisted: `standalone` (default), `minimal-ui`, `browser` |
| `theme_color` | nullable hex string | Optional `#RRGGBB` override; inherits `ThemeSettings::primary_color` when null |
| `background_color` | nullable hex string | Optional `#RRGGBB` override; inherits `ThemeSettings::surface_color` when null |
| `enable_install_button` | boolean | Default `true`; controls subtle mobile-menu & footer install buttons |
| `enable_admin_pwa` | boolean | Default `true`; enables PWA manifest/SW/topbar install button on `/admin` (never caches admin HTML/Livewire) |

---

## 3. Core Tables

### `users`
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `name` | string | Admin display name |
| `email` | string unique | Login identifier |
| `password` | hashed string | Bcrypt/Argon2id hashed; optional on edit (blank preserves current hash) |
| `is_active` | boolean, default `true` | Inactive users are immediately denied `/admin` access (`canAccessPanel()` returns `false`) and all policies |
| `is_super_admin` | boolean, default `false` | Full unrestricted access; existing accounts backfilled to `true` in migration; cannot remove/deactivate the last active super-admin |
| `permissions` | json, nullable | Allowlisted array of `App\Enums\AdminPermission` string keys (ignored when `is_super_admin = true`) |
| `email_verified_at` / `remember_token` | nullable | Standard Laravel auth columns |
| `app_authentication_secret` | text, nullable | Encrypted TOTP 2FA secret (Filament 5 `HasAppAuthentication`), hidden from serialization |
| `app_authentication_recovery_codes` | text, nullable | Encrypted JSON array of single-use hashed recovery codes (`HasAppAuthenticationRecovery`), hidden from serialization |
| `created_at` / `updated_at` | timestamps | |

### `pages` (Section-Based Page Builder)
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `slug` | string unique | `home` maps to `/` and `/en`; `about`, `privacy`, `return-policy`, or custom pages map to `/{slug}` |
| `title` | translatable string | Page display title |
| `sections` | JSON (Filament `Builder`) | Ordered array of block objects `{type, is_visible, variant, background, data}` |
| `seo_title` | translatable nullable string | Overrides default `<title>` |
| `seo_description` | translatable nullable text | Meta description |
| `is_system` | boolean | Protects core pages (`home`, `about`, `privacy`, `return-policy`) from accidental deletion |
| `is_homepage` | boolean | Marks which published page serves `/` and `/en` (single active homepage) |
| `is_published` | boolean | Drafts return `404` to public visitors |
| `published_at` | nullable timestamp | |

#### Supported Page Builder Block Types (16 Blocks)
Each block shares common controls: `is_visible` (boolean), `background` (`default` | `muted` | `brand_gradient` | `dark`), and `anchor_id` (optional ASCII slug).

| # | Block Key | Fields (Translatable where textual) |
|---|---|---|
| 1 | `hero` | `badge`, `heading`, `highlight_text`, `subheading`, `primary_cta_label`, `primary_cta_url`, `secondary_cta_label`, `secondary_cta_url`, `image`, `layout` (`centered` \| `split`) |
| 2 | `about_split` | `eyebrow`, `heading`, `body` (rich text), `highlights[]`, `image`, `image_position` (`start` \| `end`) |
| 3 | `services_grid` | `heading`, `subheading`, `display_mode` (`all` \| `selected_ids`), `service_ids[]`, `show_cta` |
| 4 | `features_grid` | `heading`, `subheading`, `columns` (`2`\|`3`\|`4`), `items[]` (`icon`, `title`, `description`) |
| 5 | `process_steps` | `heading`, `subheading`, `steps[]` (`step_number`, `title`, `description`) |
| 6 | `stats_band` | `heading`, `stats[]` (`value`, `label`, `suffix`), `partner_logos[]` (media) |
| 7 | `featured_portfolio` | `heading`, `subheading`, `limit` (default `6`), `category_id` (nullable), `show_sample_notice` |
| 8 | `testimonials` | `heading`, `subheading`, `limit`, `only_featured` (auto-hides section if 0 published items exist) |
| 9 | `faq_accordion` | `heading`, `subheading`, `category_filter` (nullable), `limit` |
| 10 | `cta_banner` | `heading`, `body`, `cta_label`, `cta_url`, `show_phone_button`, `show_whatsapp_button` |
| 11 | `media_gallery` | `heading`, `subheading`, `layout` (`grid` \| `carousel`), `images[]` (captions) |
| 12 | `map_contact` | `heading`, `subheading`, `show_map`, `show_hours`, `show_contact_form` |
| 13 | `store_products` | `heading`, `subheading`, `mode` (`latest` \| `featured` \| `category` \| `selected`), `category_id`, `product_ids[]`, `limit`, `show_prices`, `show_cta` |
| 14 | `youtube_videos` | `heading`, `subheading`, `mode` (`latest` \| `featured` \| `channel` \| `channels` \| `selected`), `channel_id`, `channel_ids[]`, `video_ids[]`, `limit`, `show_cta` |
| 15 | `custom_block` | `content_block_id` (embeds reusable `content_blocks` library entry) |
| 16 | `flexible_section` | `padding`, `widgets[]` (12-column responsive grid supporting rich text, buttons, images, stats, alert banner, countdown timer, progress bars, blockquote, quick-buy product, store products, video library, safe HTML, etc.) |

### `navigation_items`
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `location` | enum | `header` \| `footer_quick` \| `footer_services` |
| `label` | translatable string | Link text |
| `url` | string | Internal path (`/services`) or full `https://` URL |
| `open_in_new_tab` | boolean | Default `false` |
| `is_cta` | boolean | Highlights item as primary header button |
| `is_visible` | boolean | Toggle visibility |
| `sort_order` | integer | Display order |

### `services`
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `slug` | string unique | `devices`, `cameras`, `fire-alarm`, `software`, `social-media` |
| `title` | translatable string | |
| `short_description` | translatable text | Card summary |
| `full_description` | translatable rich text | Service page intro |
| `icon` | string | Allowlisted Heroicon/Lucide SVG identifier |
| `features` | JSON array | `[{title: {ar, en}, items: [{ar, en}]}]` |
| `benefits` | JSON array | `[{ar, en}]` |
| `process_steps` | JSON array | `[{title: {ar, en}, detail: {ar, en}}]` |
| `cta_label` | translatable string | Redirects to `/contact?service={slug}` |
| `seo_title` / `seo_description` | translatable nullable | |
| `is_published` | boolean | |
| `sort_order` | integer | |

### `project_categories`
`id`, `slug` (unique), `name` (translatable), `sort_order`, `is_active`.

### `projects`
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `project_category_id` | foreign key -> `project_categories` | Cascade/restrict on delete |
| `service_id` | nullable foreign key -> `services` | |
| `slug` | string unique | |
| `title` | translatable string | |
| `summary` | translatable text | Card text |
| `challenge` | translatable nullable text | Case study problem |
| `solution` | translatable nullable text | Case study solution |
| `results` | translatable nullable text | Verified outcome |
| `location` | translatable nullable string | e.g., `طهطا - سوهاج` |
| `completed_year` | nullable smallInteger | e.g., `2024` |
| `is_sample` | boolean | Default `true` for migrated sample projects; shows transparent sample badge on frontend |
| `is_featured` | boolean | Eligible for Home featured block |
| `is_published` | boolean | |
| `sort_order` | integer | |

### `testimonials`
`id`, `author_name` (translatable), `author_role` (translatable nullable), `quote` (translatable text), `rating` (tinyInteger 1–5), `is_featured` (boolean), `is_published` (boolean), `sort_order`.

### `faqs`
`id`, `service_id` (nullable FK), `question` (translatable), `answer` (translatable text), `is_published` (boolean), `sort_order`.

### `inquiries` (Customer Leads Inbox)
| Column | Type | Notes |
|---|---|---|
| `id` | primary key | |
| `name` | string(120) | Visitor full name |
| `phone` | string(30) | Required validated phone |
| `email` | nullable string(150) | Optional visitor email |
| `service_slug` | nullable string(80) | Selected service or `consultation` / `other` |
| `message` | text | Inquiry details |
| `locale` | string(5) | `ar` or `en` |
| `status` | enum | `new` \| `contacted` \| `completed` \| `archived` |
| `admin_notes` | nullable text | Internal follow-up notes |
| `email_sent_at` | nullable timestamp | Set when notification mail dispatches cleanly |
| `consent_accepted_at` | timestamp | Records privacy notice acceptance |
| `created_at` / `updated_at` | timestamps | Retention: auto-prune/review at 24 months |

### Inquiry Status Transitions
`new` -> `contacted` -> `completed` -> `archived` (or `new` -> `archived` for spam/invalid leads).

### Store tables (Phase 7a)

#### `product_categories`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `slug` | string, unique | `^[a-z0-9-]+$` |
| `name` | json | Translatable (ar/en) |
| `sort_order` | unsigned int, default 0 | |
| `is_active` | boolean, default true | |
| `placeholder_icon` | string(40), nullable | Allowlisted Material/SVG archetype key (`cctv`, `laptop`, `desktop`, etc.); `null` = auto-detect |
| `media` | Spatie Media Library | Collection `cover` (singleFile), WebP conversions `thumb`/`card`/`hero` used as fallback cover for products without photos |
| `created_at` / `updated_at` | timestamps | |

#### `products`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `product_category_id` | FK → product_categories | restrictOnDelete |
| `slug` | string, unique | |
| `barcode` | string, nullable, unique | Nullable-safe `UNIQUE` index (`products_barcode_unique`); blank strings normalized to `NULL` on save |
| `name` | json | Translatable (ar/en) |
| `description` | json, nullable | Translatable (ar/en) |
| `sale_price` | unsigned int | **Piasters** (EGP × 100). Public. |
| `cost_price` | unsigned int, nullable | **Piasters. Admin-only — never public.** |
| `stock_quantity` | int, default 0 | Signed (file contains negatives) |
| `min_stock` | unsigned int, nullable | Per-product low-stock threshold (POS `الحد الأدنى`). Admin-only; falls back to `StoreSettings::$low_stock_threshold` when null. |
| `track_serial` | boolean, default false | POS serial-number tracking flag (`متتبع بالسيريال (0/1)`). Admin-only — never public. |
| `internal_note` | string, nullable | From Excel "ملاحظات" / "ملاحظة". Admin-only. |
| `is_featured` | boolean, default false | |
| `placeholder_icon` | string(40), nullable | Optional allowlisted Material/SVG archetype override when no product or category cover image exists |
| `is_published` | boolean, default true | |
| `sort_order` | unsigned int, default 0 | |
| `created_at` / `updated_at` | timestamps | |
| `media` | Spatie Media Library | Collection `cover` (singleFile primary photo) + `images` (multiple gallery, up to 8), WebP conversions `thumb`/`card`/`hero` |

Derived, never stored: margin (`sale_price − cost_price`), stock value (`sale_price × stock_quantity`).

#### `orders`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `reference` | string, unique | `TQ-XXXXXX` |
| `customer_name` | string | Redacted to `Anonymized Customer` by `orders:anonymize-old` after 36 months on closed orders |
| `customer_phone` | string | Redacted to `REDACTED` by `orders:anonymize-old` after 36 months on closed orders |
| `customer_email` | string, nullable | Optional customer email; cleared by `orders:anonymize-old` after 36 months on closed orders |
| `delivery_address` | string, nullable | Required for Tahta delivery; cleared by `orders:anonymize-old` after 36 months on closed orders |
| `fulfilment` | string | Enum `FulfilmentMethod`: pickup / tahta_delivery |
| `shipping_zone_id` | nullable FK → shipping_zones | `nullOnDelete` |
| `shipping_zone_name` | string(160), nullable | Localized zone name snapshot at order time |
| `coupon_id` | nullable FK → coupons | `nullOnDelete` |
| `coupon_code` | string(40), nullable | Applied promo code snapshot |
| `status` | string, default `new` | Enum `OrderStatus`: new → confirmed → preparing → out_for_delivery → delivered / cancelled |
| `subtotal` | unsigned int | Piasters |
| `discount_amount` | unsigned int, default 0 | Piasters deducted from merchandise subtotal |
| `delivery_fee` | unsigned int, default 0 | Piasters |
| `total` | unsigned int | Piasters |
| `admin_notes` | text, nullable | |
| `locale` | string(2), default `ar` | |
| `consent_accepted_at` | timestamp, nullable | PDPL consent |
| `stock_restored_at` | timestamp, nullable | Set once by `OrderPlacementService::cancel()` when a cancelled order's stock is restored. Null = never restored. Double-cancel guard. |
| `created_at` / `updated_at` | timestamps | |

#### `order_items` (snapshots — frozen at order time)
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `order_id` | FK → orders | cascadeOnDelete |
| `product_id` | FK → products | restrictOnDelete (history must survive) |
| `product_name` | string | Arabic name at order time |
| `product_slug` | string | |
| `quantity` | unsigned small int | |
| `unit_price` | unsigned int | Piasters, snapshot |
| `unit_cost_snapshot` | unsigned int, nullable | Cost price piasters frozen at placement (`products.cost_price`) for accurate COGS/gross profit reporting |
| `line_total` | unsigned int | Piasters, snapshot |


---

## 4. Access Matrix & Granular Permissions (Every Row Must Have Automated Policy/Feature Tests)

All admin authorization is **default-deny**. Active super-admins (`is_active = true`, `is_super_admin = true`) automatically pass every check. Non-super-admin active users (`is_active = true`, `is_super_admin = false`) pass only the exact `App\Enums\AdminPermission` keys assigned to their `permissions` JSON column. Inactive users (`is_active = false`) fail every check.

| Resource / Page | Public Visitor (Unauthenticated) | Active Admin (Required `AdminPermission` Keys) |
|---|---|---|
| `Page` | **Read only** where `is_published = true` (`404` otherwise) | `pages.view` (incl. `?preview=1`), `pages.create`, `pages.update`, `pages.delete` (never `is_system = true`), `pages.reorder` |
| `NavigationItem` | **Read only** where `is_visible = true` | `navigation.view`, `navigation.create`, `navigation.update`, `navigation.delete`, `navigation.reorder` |
| `Service` | **Read only** where `is_published = true` | `services.view`, `services.create`, `services.update`, `services.delete`, `services.reorder` |
| `ProjectCategory` | **Read only** where `is_active = true` | `project_categories.view`, `project_categories.create`, `project_categories.update`, `project_categories.delete`, `project_categories.reorder` |
| `Project` | **Read only** where `is_published = true` | `projects.view`, `projects.create`, `projects.update`, `projects.delete`, `projects.reorder` |
| `Testimonial` | **Read only** where `is_published = true` | `testimonials.view`, `testimonials.create`, `testimonials.update`, `testimonials.delete`, `testimonials.reorder` |
| `Faq` | **Read only** where `is_published = true` | `faqs.view`, `faqs.create`, `faqs.update`, `faqs.delete`, `faqs.reorder` |
| `Inquiry` | **Create only** via rate-limited public POST `/contact` (cannot read/update/delete) | `inquiries.view`, `inquiries.update`, `inquiries.delete` (panel create/reorder always denied) |
| `ProductCategory` | **Read only** where `is_active = true` (via shop filters) | `product_categories.view`, `product_categories.create`, `product_categories.update`, `product_categories.delete`, `product_categories.reorder`, `product_categories.export`, `product_categories.import` |
| `Product` | **Read only** where `is_published = true`, via `publicDto()` (no `cost_price`, `min_stock`, `track_serial`, `internal_note`) | `products.view`, `products.create`, `products.update`, `products.delete`, `products.reorder`, `products.export`, `products.import` |
| `ImportStoreInventory` (Hub) | **No access** (`302` to login) | Accessible if user has any of `products.export`, `products.import`, `product_categories.export`, `product_categories.import`; each action enforced server-side |
| `Order` | **Create only** via checkout; **Read own order only** with reference + matching phone | `orders.view`, `orders.create` (manual orders), `orders.update`, `orders.confirm`, `orders.cancel`, `orders.delete` (reorder always denied) |
| `OrderItem` | **No direct access** | `orders.view` / `orders.update` via parent order (create/delete/reorder always denied) |
| `Settings` (General / Theme / Notifications / Store) | **Indirect Read** of public fields & CSS tokens only; `recipient_email` and SMTP credentials **never** exposed | `settings.general.manage`, `settings.theme.manage`, `settings.notifications.manage`, `settings.store.manage` |
| `TiqniaOverviewWidget` | **No access** | Each KPI card renders only when the user has the corresponding module's `.view` permission |
| `User` | **No access** (`401`/`302` to login) | `users.view`, `users.create`, `users.update`, `users.delete` (cannot delete/deactivate self, cannot modify/delete super-admins unless super-admin, cannot remove last active super-admin, cannot escalate permissions beyond own set) |
| `Media` | **Read only** public collection URLs | Controlled by parent resource `create`/`update`/`delete` permissions |

## Dynamic Homepage & Custom Blocks (`2026-11-28`)
- **`pages.is_homepage`** (`boolean`, default `false`, indexed): Marks the single active website homepage served at `/` and `/en`. Enforced atomically via `Page::setAsHomepage()` and `Page::booted()`; active homepage is automatically published and protected from deletion.
- **`pages.is_system`**: Protected system page flag; editable exclusively by Super Admins (`users.is_super_admin = true`).
- **`content_blocks` table (`App\Models\ContentBlock`)**: Translatable reusable custom blocks (`key`, `name`, `layout`, `eyebrow`, `heading`, `subheading`, `body`, `cta_label`, `cta_url`, `secondary_cta_label`, `secondary_cta_url`, `items`, `image`, `default_background`, `is_active`, `sort_order`) managed via `ContentBlockResource` (5 `content_blocks.*` permissions) and embedded into pages via `PageBlockType::CustomBlock`.

## Extended ThemeSettings (`2026-11-28`)
- Added `color_preset`, `page_layout`, `body_font_size`, `body_line_height`, `heading_font_family`, `heading_scale`, `button_style`, `button_radius`, `link_style`, `input_border_width`, `input_radius`, `success_color`, `error_color` to `ThemeSettings` (`database/settings/2026_11_28_000107_add_odoo_theme_controls_to_theme_settings.php`).

## Video Library tables (Phase 8 — implemented `2026-12-02`)

Source: [`docs/VIDEOS-PLAN.md`](VIDEOS-PLAN.md) · [`ADR-0011`](adr/0011-youtube-video-library.md). Open owner decisions: `docs/OPEN-QUESTIONS.md` #27–#34.

### `VideoSettings` (`group = 'videos'`)
| Property | Type | Notes |
|---|---|---|
| `youtube_api_key` | string, nullable | **`encrypted()`**; server-side only, never rendered or logged. Null ⇒ RSS fallback (latest 15 videos) |
| `index_seo_title` / `index_seo_description` | array (ar/en) | SEO for `/videos` |
| `per_page` | int, default 12 | Public index pagination (allowlist 6–48) |
| `show_shorts` | bool, default true | Public visibility of `is_short` videos |
| `show_subscriber_count` | bool, default false | Channel cards/pages |
| `auto_sync_enabled` | bool, default true | Daily scheduled YouTube channel discovery (`videos:discover-new`) |
| `auto_sync_hour` | string, default `'05:00'` | Allowlisted `HH:00` daily check time |
| `auto_sync_include_shorts` | bool, default true | Whether Shorts trigger discovery alerts |
| `last_auto_sync_at` / `last_auto_sync_summary` | string / `array<string, int>` | Audit snapshot of last automated channel discovery run |

### `youtube_channels`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `youtube_channel_id` | string(24), **unique** | `^UC[A-Za-z0-9_-]{22}$` |
| `handle` | string, nullable | `@handle` |
| `url` | string | Canonical channel URL |
| `slug` | string, unique | `^[a-z0-9-]+$` |
| `title` / `description` | json | Translatable (ar/en); imported into `ar`, `en` falls back |
| `seo_title` / `seo_description` | json, nullable | Translatable |
| `uploads_playlist_id` | string(40), nullable | Cached YouTube uploads playlist ID (`UU...`) |
| `subscriber_count` / `video_count` | unsigned bigint, nullable | Snapshot from last sync |
| `last_synced_at` | timestamp, nullable | |
| `is_published` / `is_featured` | boolean | default `true` / `false` |
| `sort_order` | unsigned int, default 0 | |
| `media` | Spatie Media Library | `avatar` (singleFile), `banner` (singleFile), WebP conversions |
| `created_at` / `updated_at` | timestamps | |

### `youtube_videos`
| Column | Type | Notes |
|---|---|---|
| `id` | bigint | PK |
| `channel_id` | FK → youtube_channels, nullable | **cascadeOnDelete** (owner decision #29, 2 Dec 2026: deleting a channel deletes all its videos & their Spatie Media files via Eloquent deleting hook); null = standalone video |
| `youtube_video_id` | string(11), **unique** | `^[A-Za-z0-9_-]{11}$` — final duplicate guard |
| `youtube_url` | string(255) | Canonical `https://www.youtube.com/watch?v={id}` |
| `slug` | string, unique | |
| `title` / `description` | json | Translatable; description rendered as escaped text with auto-linked URLs |
| `seo_title` / `seo_description` | json, nullable | Translatable; fallback = title / first 160 chars of description |
| `published_at` | timestamp, nullable | YouTube upload date (`VideoObject.uploadDate`) |
| `duration_seconds` | unsigned int, nullable | `VideoObject.duration` (ISO 8601 on output) |
| `is_short` | boolean, default false | |
| `is_published` / `is_featured` | boolean | default `true` / `false` (import may save as draft) |
| `sort_order` | unsigned int, default 0 | |
| `synced_at` | timestamp, nullable | Last metadata refresh; re-sync never overwrites edited text unless explicitly chosen |
| `media` | Spatie Media Library | `thumbnail` (singleFile, downloaded from `i.ytimg.com` only), WebP `thumb`/`card`/`hero` |
| `created_at` / `updated_at` | timestamps | Index: (`channel_id`, `is_published`, `published_at`) |

### `youtube_playlists` & `youtube_playlist_video` (Phase 8b — implemented `2026-12-14`)
- `youtube_playlists`: `id`, `slug` (`UNIQUE`), `title` (translatable), `description` (translatable nullable), `seo_title` / `seo_description` (translatable nullable), `is_published` (bool, default `true`), `is_featured` (bool, default `false`), `sort_order` (unsigned int), Spatie Media `cover` (`thumb`/`card`/`hero` WebP; falls back to first published video thumbnail).
- `youtube_playlist_video`: `id`, `playlist_id` (`FK -> youtube_playlists`, `cascadeOnDelete`), `video_id` (`FK -> youtube_videos`, `cascadeOnDelete`), `sort_order` (unsigned int), `UNIQUE(playlist_id, video_id)`. Deleting a playlist detaches pivot rows only and **never** deletes underlying `youtube_videos`.

### `youtube_discovered_videos` (Phase 8b — implemented `2026-12-14`)
- `id`, `channel_id` (`FK -> youtube_channels`, `cascadeOnDelete`), `youtube_video_id` (`string(11) UNIQUE`), `title`, `description` (nullable), `thumbnail_url` (nullable), `published_at` (nullable), `duration_seconds` (nullable), `is_short` (bool), `status` (`YoutubeDiscoveryStatus`: `pending` | `imported` | `dismissed`, indexed), `discovered_at` (timestamp).

### Video Library, Blog, POS Sync, Reports & Security Center access-matrix rows (`130` total `AdminPermission` cases)
| Resource / Page | Public Visitor | Active Admin (Required `AdminPermission` Keys) |
|---|---|---|
| `YoutubeChannel` | **Read only** where `is_published = true` | `videos.view`, `videos.create`, `videos.update`, `videos.delete`, `videos.reorder` |
| `YoutubeVideo` | **Read only** where `is_published = true` (and channel published when set) | `videos.view`, `videos.create`, `videos.update`, `videos.delete`, `videos.reorder` |
| `YoutubePlaylist` | **Read only** where `is_published = true` and has `>= 1` published visible video | `video_playlists.view`, `video_playlists.create`, `video_playlists.update`, `video_playlists.delete`, `video_playlists.reorder` |
| `ImportYoutubeVideos` (page & discovery inbox) | **No access** | `videos.import` (+ rate-limited channel fetch & discovery review actions) |
| `VideoSettings` (`ManageVideoSettings`) | Indirect read of public fields only; API key **never** exposed | `settings.videos.manage` |
| `BlogCategory` (`blog_categories`) | **Read only** where `is_active = true` | `blog_categories.view`, `blog_categories.create`, `blog_categories.update`, `blog_categories.delete`, `blog_categories.reorder` |
| `BlogPost` (`blog_posts` + `blog_post_product` + `blog_post_service`) | **Read only** where `is_published = true` and `(published_at IS NULL OR published_at <= now())` and active category; body sanitized server-side via `BlogHtmlSanitizer` | `blog_posts.view` (incl. `?preview=1`), `blog_posts.create`, `blog_posts.update`, `blog_posts.delete`, `blog_posts.reorder` |
| `BlogSettings` (`ManageBlogSettings`) | Indirect read of public display options only | `settings.blog.manage` |
| `Customer` / `CustomerAddress` (`customers`, `customer_addresses`) | Self-only via isolated `Auth::guard('customer')` (`/account/*`, `noindex`) | `customers.view`, `customers.update`, `customers.delete` |
| `PosStockMovement` / `PosSyncLog` / `PosSyncSettings` (`/api/v1/pos/*`, `ManagePosSync`) | **No public access**; `/api/v1/pos/*` requires `pos_sync_enabled` + Bearer Token + HMAC-SHA256 + Timestamp/Nonce + optional IP allowlist | `pos_sync.view` (view logs/pending count), `pos_sync.manage` (toggle/IPs/rotate/revoke keys) |
| `ManageReportsCenter` (`/admin/reports-center`) | **No access**; public telemetry only via cookie-free middleware & `POST /analytics/event` | `reports.view` (tabs/KPIs excluding cost & profit), `reports.financial.view` (COGS, Gross Profit, Margin %, Cost Inventory Valuation), `reports.export` (`.xlsx`/`.csv` respecting financial isolation) |
| `ShippingZone` (`shipping_zones`) | **Read only** where `is_active = true` (server-side checkout calculation) | `shipping_zones.view`, `shipping_zones.create`, `shipping_zones.update`, `shipping_zones.delete`, `shipping_zones.reorder` |
| `Coupon` (`coupons`) | **Evaluate only** via rate-limited `POST /cart/coupon` & server-side checkout | `coupons.view`, `coupons.create`, `coupons.update`, `coupons.delete` |
| `StockAlert` (`stock_alerts`) | **Create own** via rate-limited `POST /stock-alerts` & one-click token unsubscribe | `stock_alerts.view`, `stock_alerts.delete` |
| `CustomerWishlist` (`customer_wishlists`) | **Self-only** via `customer` guard (`/account/wishlist`) or guest session (`/wishlist`, `noindex`) | Managed strictly by owning customer |
| `ManageSecurityCenter` (page) | **No access** | `security.audit.manage` (view/scan); applying package updates requires active `is_super_admin = true` |
| `ProductReview` (`product_reviews`) | **Create pending** (`POST /shop/{slug}/reviews`, honeypot + `throttle:product-reviews`); **Read approved only** | `product_reviews.view`, `product_reviews.update` (approve/reject/reply), `product_reviews.delete` |
| `ProductBundle` (`product_bundles`, `product_bundle_items`) | **Read published only** (`/bundles`, `/bundles/{slug}`, session cart) | `product_bundles.view`, `product_bundles.create`, `product_bundles.update`, `product_bundles.delete`, `product_bundles.reorder` |
| `OrderItemSerial` (`order_item_serials`) | **Privacy-safe lookup only** (`POST /warranty` masked ref / phone verified, zero PII) | Managed inline via `OrderResource` (`orders.update`) |
| `OrderReturn` (`order_returns`, `order_return_items`) | **Customer self-only** request within `14` days of delivery (`POST /account/orders/{reference}/returns`) | `order_returns.view`, `order_returns.create`, `order_returns.update`, `order_returns.delete` |
| `AbandonedCart` (`abandoned_carts`) | **Explicit opt-in create only** (`POST /checkout/remind`, honeypot + `throttle:stock-alerts`, auto-deleted on checkout / 30 days) | `abandoned_carts.view`, `abandoned_carts.update`, `abandoned_carts.delete` |

### Privacy-First Daily Analytics Tables (Phase 11 — implemented `2026-12-15`)
Zero cookies, zero third-party scripts, and zero raw IP addresses or User-Agents stored in SQLite (24-hour salted SHA-256 uniqueness fingerprint exists ephemerally in Cache only):
- `analytics_daily_traffic`: `id`, `date`, `locale` (`ar`|`en`), `device_type` (`mobile`|`desktop`|`tablet`), `views_count`, `unique_visitors_count`; `UNIQUE(date, locale, device_type)`.
- `analytics_daily_pages`: `id`, `date`, `entity_type` (`page`|`service`|`project`|`product`|`blog_post`|`video`|`playlist`|`other`, indexed), `entity_id` (nullable), `path` (`200`), `views_count`, `unique_visitors_count`; `UNIQUE(date, path)`. Pruned after 12 months by `analytics:prune`.
- `analytics_daily_referrers`: `id`, `date`, `source_category` (`direct`|`search`|`social`|`referral`, indexed), `source_host` (`120`), `visits_count`; `UNIQUE(date, source_host)`. Pruned after 12 months by `analytics:prune`.
- `analytics_daily_events`: `id`, `date`, `event_name` (`whatsapp_click`|`phone_click`|`add_to_cart`|`video_play`), `locale`, `events_count`; `UNIQUE(date, event_name, locale)`. Traffic & events rollups pruned after 36 months by `analytics:prune`.

### Store Logistics & Conversion Tables (Phase 12 — implemented `2026-12-17`)
- `shipping_zones`: `id`, `slug` (`UNIQUE`), `name` (translatable), `estimated_delivery` (translatable nullable), `fee` (unsigned int piasters), `free_shipping_threshold` (unsigned int nullable piasters), `is_active` (bool, indexed), `sort_order` (unsigned int).
- `coupons`: `id`, `code` (`UNIQUE`, normalized uppercase), `name` (translatable), `discount_type` (`CouponDiscountType`: `percent` | `fixed`), `discount_value` (unsigned int), `max_discount` (unsigned int nullable piasters), `min_order_subtotal` (unsigned int piasters), `max_uses` (unsigned int nullable), `max_uses_per_customer` (unsigned int nullable), `used_count` (unsigned int), `applies_to_all_products` (bool default `true`), `starts_at` / `expires_at` (nullable timestamps), `is_active` (bool, indexed).
- `coupon_product`: `id`, `coupon_id` (`FK -> coupons`, `cascadeOnDelete`), `product_id` (`FK -> products`, `cascadeOnDelete`), `UNIQUE(coupon_id, product_id)`. Restricts scoped coupons (`applies_to_all_products = false`) — both discount math and `min_order_subtotal` — strictly to matching cart items.
- `customer_wishlists`: `id`, `customer_id` (`FK -> customers`, `cascadeOnDelete`), `product_id` (`FK -> products`, `cascadeOnDelete`), `created_at`, `UNIQUE(customer_id, product_id)`.
- `stock_alerts`: `id`, `product_id` (`FK -> products`, `cascadeOnDelete`), `customer_id` (`nullable FK -> customers`, `nullOnDelete`), `email` (`150`), `locale` (`ar`|`en`), `unsubscribe_token` (`64 UNIQUE`), `consent_accepted_at` (`timestamp`), `notified_at` (`nullable timestamp`, indexed), `UNIQUE(product_id, email)`.

## Performance Indexes (`2026_12_19_000001_add_audit_performance_indexes.php`)
- `orders_created_at_status_index` on `orders(created_at, status)` — converts date-range sales/report aggregations and `order_items` joins from index/table scans into covering index `SEARCH`.
- `products_published_sort_id_index` on `products(is_published, sort_order, id)` — eliminates `USE TEMP B-TREE FOR ORDER BY` on filtered `/shop` listings.

### Store Growth & After-Sales Trust Tables (Phase 14 — implemented `2026-12-20`)
- **`products` growth columns (`2026_12_20_000001`):** `compare_at_price` (nullable unsigned int piasters), `sale_ends_at` (nullable timestamp), `specs` (nullable translatable JSON `[{label, value}]`), `warranty_months` (nullable unsigned smallint), `approved_reviews_count` (unsigned int default `0`), `approved_reviews_avg` (decimal `3,2` default `0`).
- **`product_reviews` (`2026_12_20_000002`):** `id`, `product_id` (`FK -> products`, `cascadeOnDelete`), `customer_id` (`nullable FK -> customers`, `nullOnDelete`), `author_name` (`100`), `rating` (`1..5`), `title` (`nullable 120`), `body` (`text`), `is_verified_buyer` (`bool`, server-computed from `OrderStatus::Delivered`), `is_approved` (`bool`, default `false`), `admin_reply` (`nullable text`), `replied_at` (`nullable timestamp`), `ip_hash` (`nullable 64` HMAC-SHA256 — zero raw IP/email/phone); index `('product_id', 'is_approved', 'created_at')`.
- **`product_bundles` & `product_bundle_items` (`2026_12_20_000003`):** `product_bundles` (`id`, `slug UNIQUE`, translatable `name`/`description`, `bundle_price` piasters, `is_featured`, `is_published`, `sort_order`, Spatie Media `cover`); `product_bundle_items` (`product_bundle_id`, `product_id`, `quantity`, `UNIQUE(product_bundle_id, product_id)`); `order_items` adds nullable `product_bundle_id` (`nullOnDelete`) and `bundle_name` (`200`).
- **`order_item_serials` (`2026_12_20_000004`):** `id`, `order_item_id` (`FK -> order_items`, `cascadeOnDelete`), `product_id` (`nullable FK -> products`, `nullOnDelete`), `serial_number` (`100 UNIQUE`, normalized uppercase), `warranty_months` (unsigned smallint default `12`), `warranty_starts_at` (`date`), `warranty_ends_at` (`date`, indexed), `notes` (`nullable 500`).

### Shipping Tracking, Returns & Opt-in Abandoned Carts Tables (Phase 15 — implemented `2026-12-20`)
- **`orders` tracking & lifecycle columns (`2026_12_20_100001`, `100003`):** `carrier_name` (`nullable 100`), `tracking_number` (`nullable 100`), `shipped_at` (`nullable timestamp`), `delivered_at` (`nullable timestamp`, auto-stamped on `OrderStatus::Delivered`), `review_requested_at` (`nullable timestamp`).
- **`order_returns` & `order_return_items` (`2026_12_20_100003`):** `order_returns` (`id`, `order_id` `FK -> orders`, `customer_id` nullable `FK -> customers`, `reference` `UNIQUE`, `type`, `status` [`OrderReturnStatus`], `reason`, `admin_notes`, `refund_amount_piasters`, `requested_at`, `resolved_at`); `order_return_items` (`order_return_id`, `order_item_id`, `quantity`, `restock` bool, `refund_unit_piasters`).
- **`abandoned_carts` (`2026_12_20_100005`):** `id`, `customer_name` (`nullable 100`), `contact_phone` (`nullable 30`, indexed), `contact_email` (`nullable 150`, indexed), `cart_items` (JSON ID → qty, zero prices), `bundle_items` (nullable JSON ID → qty), `locale` (`ar`|`en`), `consent_accepted_at` (`timestamp`), `contacted_at` (`nullable timestamp`), `recovered_at` (`nullable timestamp`), `expires_at` (`timestamp`, indexed, 30-day auto-prune).
- **`StoreSettings` Phase 15 fields (`100002`, `100004`):** `shipping_carriers` (`string[]`), `return_window_days` (`14`), `status_emails_enabled` (`true`), `review_request_enabled` (`true`), `review_request_days` (`3`).

### Full Two-Way Unified POS Sync Schema (v1.1 — `2026_12_26_000001`)
- **`product_categories` additions:** `sync_uuid` (`string(36) UNIQUE`, backfilled UUIDv4), `version` (`unsigned int default 1`), `last_origin` (`'pos' | 'website'`, default `'website'`, indexed), `deleted_at` (`SoftDeletes`, indexed). Composite indexes: `(updated_at, id)`, `(last_origin, updated_at, id)`.
- **`products` additions:** `sync_uuid` (`string(36) UNIQUE`, backfilled UUIDv4), `sku` (`nullable 100`, indexed), `brand` (`nullable 120`, indexed), `model` (`nullable 160`), `short_description` (`nullable` translatable JSON), `version` (`unsigned int default 1`), `last_origin` (`'pos' | 'website'`, default `'website'`, indexed), `deleted_at` (`SoftDeletes`, indexed). Composite indexes: `(updated_at, id)`, `(last_origin, updated_at, id)`.
- **`pos_media_assets`:** `id`, `media_id` (`64 UNIQUE`, e.g. `med_p_*` / `med_cat_*`), `media_uuid` (`36`), `entity_type` (`'product' | 'category'`), `entity_id`, `entity_sync_uuid`, `spatie_media_id` (nullable `UNIQUE FK -> media.id nullOnDelete`), `role` (`'cover' | 'gallery' | 'category_cover'`), `sort_order`, `source_sha256` (`char(64)` indexed), `stored_sha256` (`char(64)` indexed), `mime_type` (`image/webp`), `size_bytes`, `disk`, `relative_path`, `timestamps`, `deleted_at` (`SoftDeletes`).
- **`pos_idempotency_keys`:** `id`, `client_id` (`64`), `endpoint` (`100`), `idempotency_key` (`128`), `request_hash` (`char(64)`), `response_status`, `response_body` (`longText`), `created_at`, `expires_at` (indexed, 24h TTL); `UNIQUE(client_id, endpoint, idempotency_key)`.
- **`pos_sync_clients`:** `id`, `client_id` (`64 UNIQUE`), `last_categories_cursor`, `last_products_cursor`, `last_categories_acked_at`, `last_products_acked_at`, `last_acked_category_events_count`, `last_acked_product_events_count`, `last_seen_at`, `timestamps`.
