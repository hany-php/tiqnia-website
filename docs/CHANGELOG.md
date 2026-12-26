# سجل التغييرات والتوثيق (CHANGELOG)

يوثّق هذا الملف **كل إضافة أو تعديل أو حذف** يتم في المشروع بشكل دائم، تنفيذاً لقاعدة صاحب المشروع الصارمة بأن يرافق كل تغيير تحديثٌ فوري للتوثيق.

---

## [2026-12-26] — Full Two-Way Unified POS Sync API (`/api/v1/pos/*` v1.1) for TechZone-POS

### Added (Zero New Dependencies)
- **Database Schema (`database/migrations/2026_12_26_000001_add_pos_unified_sync_schema.php`):** Added SQLite-safe `sync_uuid` (backfilled + unique), `version` (`DEFAULT 1`), `last_origin` (`'pos'`|`'website'`), `deleted_at` (`SoftDeletes`), and composite cursor indexes (`updated_at, id` & `last_origin, updated_at, id`) to both `product_categories` and `products`, plus `sku`, `brand`, `model`, and translatable `short_description` to `products`. Added tables `pos_media_assets` (dual-hash `source_sha256` + `stored_sha256`), `pos_idempotency_keys`, and `pos_sync_clients`.
- **Origin Tracking & Models:** Added [`app/Support/PosSyncContext.php`](../app/Support/PosSyncContext.php) (in `App\Support` to keep `App\Models` decoupled from `App\Services`), [`app/Models/PosMediaAsset.php`](../app/Models/PosMediaAsset.php), [`app/Models/PosIdempotencyKey.php`](../app/Models/PosIdempotencyKey.php), and [`app/Models/PosSyncClient.php`](../app/Models/PosSyncClient.php). Updated [`app/Models/Product.php`](../app/Models/Product.php) and [`app/Models/ProductCategory.php`](../app/Models/ProductCategory.php) with `SoftDeletes`, automatic `sync_uuid`/version/`last_origin` lifecycle hooks, soft-delete deactivation (`is_published`/`is_active = false`), and `forceDeleting` guards protecting records linked to order history. Updated `OrderItem::product()`, `PosStockMovement::product()`, `OrderItemSerial::product()`, and `Product::category()` with `withTrashed()`. Updated [`app/Services/SmartSlugGenerator.php`](../app/Services/SmartSlugGenerator.php) for soft-deleted slug uniqueness and [`app/Services/ProductPresenter.php`](../app/Services/ProductPresenter.php) to prefer `sku` (falling back to `barcode`) while keeping `cost_price` strictly excluded.
- **Zero-Trust Security Middleware & Idempotency ([`app/Http/Middleware/VerifyPosHmacSignature.php`](../app/Http/Middleware/VerifyPosHmacSignature.php)):** Upgraded to v1.1 supporting all 3 literal HMAC-SHA256 canonical formulas (JSON `POST`, `GET`/`DELETE`, and multipart `media/upload` with `X-Pos-Content-Sha256` verification), `256 KB` JSON / `5 MB` media `413` caps, constant-time compare, `±300s` timestamp window, 10-minute atomic nonce replay cache, Kill Switch (`503`), IP allowlist (`403`), and 24-hour `X-Pos-Idempotency-Key` replay caching for `POST` requests. Raised `pos-api` rate limit to `240/min` and hooked Spatie `Media::saved`/`Media::deleted` in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php).
- **Catalog, Media & Stock Sync Services:** Added [`app/Services/Pos/PosSyncException.php`](../app/Services/Pos/PosSyncException.php), [`app/Services/Pos/PosMediaSyncService.php`](../app/Services/Pos/PosMediaSyncService.php) (Magic Bytes validation rejecting SVG/HTML/GIF with `422`, GD WebP re-encoding, dual-hash storage & matching, gallery limit of 8, deduplication, and `If-None-Match` `304`), and [`app/Services/Pos/PosCatalogSyncService.php`](../app/Services/Pos/PosCatalogSyncService.php) (`health`, `categories-upsert`, `categories-changes`, `products-upsert` with `sync_uuid`-first correlation, optimistic conflict snapshots, `fields_mask`, zero `stock_quantity` mutation, echo suppression via `last_origin`, keyset cursor pagination, and `catalog-ack`). Updated [`app/Services/Pos/PosStockSyncService.php`](../app/Services/Pos/PosStockSyncService.php) to support optional `sync_uuid` and wrap stock updates in `Product::withoutTimestamps(...)`, and [`app/Console/Commands/PrunePosSyncLogs.php`](../app/Console/Commands/PrunePosSyncLogs.php) to prune expired `pos_idempotency_keys`.
- **Routes, Controllers, Admin UI & Translations:** Added [`app/Http/Controllers/Api/PosCatalogSyncController.php`](../app/Http/Controllers/Api/PosCatalogSyncController.php) and [`app/Http/Controllers/Api/PosMediaSyncController.php`](../app/Http/Controllers/Api/PosMediaSyncController.php), updated [`app/Http/Controllers/Api/PosSyncController.php`](../app/Http/Controllers/Api/PosSyncController.php) and [`routes/api.php`](../routes/api.php) (all 10 new v1.1 endpoints + 4 preserved v1.0 stock endpoints). Updated [`resources/views/filament/pages/manage-pos-sync.blade.php`](../resources/views/filament/pages/manage-pos-sync.blade.php), [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) (`sku`, `brand`, `model`, `short_description`), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).
- **Acceptance Tests ([`tests/Feature/PosUnifiedSyncTest.php`](../tests/Feature/PosUnifiedSyncTest.php)):** Covers Kill Switch (`503`), IP allowlist (`403`), invalid HMAC/expired timestamp/nonce replay (`401`), JSON `256 KB`/media `5 MB` caps (`413`), SVG rejection (`422`), `X-Pos-Idempotency-Key` replay, `cost_price` secrecy across public pages, zero PII on `pending-web-deductions`, echo suppression (`include_pos_origin=0/1`), `fields_mask`, stock-only timestamp isolation, `sync_uuid` barcode/SKU rename without duplicates, conflict snapshots, soft-delete preserving order history, dual-hash WebP upload/dedup/`media/check`/`304 Not Modified`/`DELETE`.
- **Frontend Font Upgrade (`@fontsource` `5.3.1 → 6.0.0`):** Upgraded `@fontsource-variable/cairo` and `@fontsource/ibm-plex-sans-arabic` to `6.0.0` (modern `.woff2`-only assets, smaller Arabic payloads, zero `npm outdated` warnings, zero `npm audit` vulnerabilities).
- **POS Sync Operating Guide in `README.md`:** Added bilingual Arabic (`§5`) and English (`§4`) step-by-step operating guides for enabling, configuring, signing, and maintaining the `TechZone-POS` v1.1 two-way unified sync API (`/api/v1/pos/*`).

---

## [2026-12-20] — Public Order Tracking (`/track-order`), Footer/Navbar Discoverability & Page Builder / Studio Parity

### Added (Zero New Dependencies)
- **Public Privacy-Safe Order Tracking (`/track-order` & `/en/track-order`):** Added [`app/Services/OrderTrackingService.php`](../app/Services/OrderTrackingService.php), [`app/Http/Controllers/OrderTrackingController.php`](../app/Http/Controllers/OrderTrackingController.php), [`resources/views/components/orders/track-widget.blade.php`](../resources/views/components/orders/track-widget.blade.php), [`resources/views/orders/track.blade.php`](../resources/views/orders/track.blade.php), `throttle:track-order` (`10 / 10 min`) in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php), `sw.js` exclusion (`/track-order`, `/en/track-order`), `SiteLinkCatalog` registration, and [`tests/Feature/OrderTrackingTest.php`](../tests/Feature/OrderTrackingTest.php). Accepts order ref (`TQ-XXXXXX`), mobile phone (`01xxxxxxxxx`), or courier tracking number; returns masked ref (`TQ-***XYZ`), status timeline, carrier, and dates **only** (zero PII; phone verification link for full order/invoice).
- **Public Navigation & Footer Shortcuts:** Added **"تابع طلبك"** (`local_shipping` icon) to [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) (desktop icon + mobile menu links for Track Order, Warranty Lookup, and Product Bundles) and a compact store-utility strip in [`resources/views/components/layout/footer.blade.php`](../resources/views/components/layout/footer.blade.php) linking to `/track-order`, `/warranty`, `/bundles`, and `/compare`.
- **Page Builder & Visual Page Studio Parity (`product_bundles`, `warranty_lookup`, `order_tracking`):** Added all three modules to [`app/Enums/PageBlockType.php`](../app/Enums/PageBlockType.php), [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php), [`app/Filament/Blocks/FlexibleSectionWidgets.php`](../app/Filament/Blocks/FlexibleSectionWidgets.php), [`app/Services/PageBlocks/CatalogAndMediaBlockResolver.php`](../app/Services/PageBlocks/CatalogAndMediaBlockResolver.php), [`app/Services/PageBlocks/FlexibleSectionBlockResolver.php`](../app/Services/PageBlocks/FlexibleSectionBlockResolver.php), [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), [`app/Filament/Resources/PageResource/Pages/PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) (+ `toggleProductBundleId` / `toggleFlexProductBundleId`), [`resources/views/filament/pages/page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), [`resources/views/blocks/product_bundles.blade.php`](../resources/views/blocks/product_bundles.blade.php), [`resources/views/blocks/warranty_lookup.blade.php`](../resources/views/blocks/warranty_lookup.blade.php), [`resources/views/blocks/order_tracking.blade.php`](../resources/views/blocks/order_tracking.blade.php), and [`resources/views/components/warranty/lookup-widget.blade.php`](../resources/views/components/warranty/lookup-widget.blade.php). Expanded [`tests/Feature/PageStudioParityTest.php`](../tests/Feature/PageStudioParityTest.php).
- **Bundle Multi-Image Gallery, Card Collage & Stock Explanation:** Added `galleryImages()` and `cardImages()` to [`app/Models/ProductBundle.php`](../app/Models/ProductBundle.php), reusable split/collage component [`resources/views/components/bundles/cover-collage.blade.php`](../resources/views/components/bundles/cover-collage.blade.php) across `/bundles`, `/cart`, `product_bundles`, and `flexible_section`, interactive `data-product-gallery` + component thumbnails + per-component stock/sets breakdown on [`resources/views/bundles/show.blade.php`](../resources/views/bundles/show.blade.php), explanatory tooltip on `effective_stock` in [`app/Filament/Resources/ProductBundleResource.php`](../app/Filament/Resources/ProductBundleResource.php), **promotional bundle breakdowns in `/cart` and `/checkout`** (included items with thumbnails/prices, strikethrough original total, discounted bundle price, `-%` badge, per-bundle and total bundle savings summary, RTL BiDi currency fix), and **accurate real-piece counting** for bundles in `CartService::count()` and `CartController::index()` (summing actual component quantities rather than counting each bundle as `1`). Expanded [`tests/Feature/ProductBundlesTest.php`](../tests/Feature/ProductBundlesTest.php).
- **Translation Audit Fix & Permanent Automated Guard (`tests/Unit/TranslationIntegrityTest.php`):** Fixed 3 raw translation keys discovered on [`resources/views/orders/track.blade.php`](../resources/views/orders/track.blade.php) (`shipment_carrier_label` → `admin_shipment_carrier`, `shipment_tracking_label` → `admin_shipment_tracking_number`, `shipment_shipped_at_label` → `shipment_shipped_on`). Audited all `2,064` keys in `lang/ar/ui.php` and `lang/en/ui.php` (100% parity) and added permanent Pest suite [`tests/Unit/TranslationIntegrityTest.php`](../tests/Unit/TranslationIntegrityTest.php) verifying bilingual key parity, non-empty values, and zero missing `ui.*` references across `app/`, `resources/views/`, and `routes/`.
- **RTL Metadata Alignment Fix (`/track-order` & `/warranty`):** Updated [`resources/views/orders/track.blade.php`](../resources/views/orders/track.blade.php) and [`resources/views/warranty/index.blade.php`](../resources/views/warranty/index.blade.php) to wrap each label/value pair in bordered `flex items-baseline gap-2` cards (`sm:grid-cols-2`) and apply `dir="ltr"` strictly to inline `<span dir="ltr" class="inline-block">` values so labels sit directly next to values in Arabic RTL.
- **Cache-Safe DTO Fix for `product_bundles` Block & Widget:** Converted `CatalogAndMediaBlockResolver::resolveProductBundlesBlock()` to return plain serializable DTO arrays (instead of raw `ProductBundle` Eloquent models) so cached page view-models never fail with `__PHP_Incomplete_Class` under `allowed_classes => false`. Updated [`cover-collage.blade.php`](../resources/views/components/bundles/cover-collage.blade.php), [`product_bundles.blade.php`](../resources/views/blocks/product_bundles.blade.php), and [`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), and added warm-cache assertion in [`PageBuilderTest.php`](../tests/Feature/PageBuilderTest.php).

---

## [2026-12-20] — Phase 15: Shipping, Returns, Customer Emails, Opt-in Abandoned Carts & Security Audit

### Added (Zero New Dependencies)
- **15.4 + 15.6 Shipping Tracking & Printable Waybill:** Added [`database/migrations/2026_12_20_100001_add_shipment_tracking_to_orders_table.php`](../database/migrations/2026_12_20_100001_add_shipment_tracking_to_orders_table.php), [`database/settings/2026_12_20_100002_add_shipping_carriers_to_store_settings.php`](../database/settings/2026_12_20_100002_add_shipping_carriers_to_store_settings.php) (editable `store.shipping_carriers` + `"Other"` free-text option), [`app/Services/ShipmentService.php`](../app/Services/ShipmentService.php) (stamps `shipped_at` once), [`app/Filament/Support/OrderShipmentActions.php`](../app/Filament/Support/OrderShipmentActions.php), [`app/Http/Controllers/AdminOrderWaybillController.php`](../app/Http/Controllers/AdminOrderWaybillController.php) (`/admin/orders/{order}/waybill`, `orders.view`, `no-store`/`noindex`, A6/A4 print formats), [`resources/views/orders/waybill.blade.php`](../resources/views/orders/waybill.blade.php), [`resources/views/components/store/shipment-info.blade.php`](../resources/views/components/store/shipment-info.blade.php), and [`tests/Feature/ShipmentAndWaybillTest.php`](../tests/Feature/ShipmentAndWaybillTest.php).
- **15.5 Returns & Exchanges (`14`-day Egyptian Consumer Protection Law window):** Added [`app/Enums/OrderReturnStatus.php`](../app/Enums/OrderReturnStatus.php), [`database/migrations/2026_12_20_100003_create_order_returns_tables.php`](../database/migrations/2026_12_20_100003_create_order_returns_tables.php) (`order_returns`, `order_return_items`, plus `orders.delivered_at` & `orders.review_requested_at`), [`database/settings/2026_12_20_100004_add_phase15_settings_to_store_settings.php`](../database/settings/2026_12_20_100004_add_phase15_settings_to_store_settings.php) (`return_window_days=14`, `status_emails_enabled=true`, `review_request_enabled=true`, `review_request_days=3`), [`app/Models/OrderReturn.php`](../app/Models/OrderReturn.php), [`app/Models/OrderReturnItem.php`](../app/Models/OrderReturnItem.php), [`app/Policies/OrderReturnPolicy.php`](../app/Policies/OrderReturnPolicy.php), [`app/Services/OrderReturnService.php`](../app/Services/OrderReturnService.php), [`app/Filament/Resources/OrderReturnResource.php`](../app/Filament/Resources/OrderReturnResource.php) (+ List/View/Create pages), `POST /account/orders/{reference}/returns`, net return deduction (`returned_revenue_piasters`/`returned_cogs_piasters`) in [`app/Services/Reports/SalesReportBuilder.php`](../app/Services/Reports/SalesReportBuilder.php), and [`tests/Feature/OrderReturnsTest.php`](../tests/Feature/OrderReturnsTest.php).
- **15.1 + 15.2 Automated Status Emails & Post-Delivery Review Requests (`3` days):** Added [`app/Mail/OrderStatusChangedMail.php`](../app/Mail/OrderStatusChangedMail.php), [`app/Mail/OrderReviewRequestMail.php`](../app/Mail/OrderReviewRequestMail.php), [`resources/views/emails/order-status-changed.blade.php`](../resources/views/emails/order-status-changed.blade.php), [`resources/views/emails/order-review-request.blade.php`](../resources/views/emails/order-review-request.blade.php), [`app/Services/OrderCustomerMailer.php`](../app/Services/OrderCustomerMailer.php), [`app/Observers/OrderObserver.php`](../app/Observers/OrderObserver.php) (registered in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php)), hourly [`app/Console/Commands/SendReviewRequestsCommand.php`](../app/Console/Commands/SendReviewRequestsCommand.php) (`reviews:request`), and [`tests/Feature/OrderEmailsAndReviewsRequestTest.php`](../tests/Feature/OrderEmailsAndReviewsRequestTest.php).
- **15.3 Explicit Opt-in Abandoned Carts (PDPL Compliant, 30-day Auto-Prune):** Added [`database/migrations/2026_12_20_100005_create_abandoned_carts_table.php`](../database/migrations/2026_12_20_100005_create_abandoned_carts_table.php), [`app/Models/AbandonedCart.php`](../app/Models/AbandonedCart.php) (stores product/bundle IDs & quantities only — zero prices), [`app/Policies/AbandonedCartPolicy.php`](../app/Policies/AbandonedCartPolicy.php), [`app/Filament/Resources/AbandonedCartResource.php`](../app/Filament/Resources/AbandonedCartResource.php) (+ `ListAbandonedCarts`, WhatsApp reminder link, mark contacted), [`app/Http/Controllers/AbandonedCartController.php`](../app/Http/Controllers/AbandonedCartController.php) (`POST /checkout/remind` + `/en/checkout/remind` with `ProtectAgainstSpam` + `throttle:stock-alerts`), opt-in reminder card in [`resources/views/checkout/show.blade.php`](../resources/views/checkout/show.blade.php), automatic deletion on order completion in [`app/Http/Controllers/CheckoutController.php`](../app/Http/Controllers/CheckoutController.php), daily [`app/Console/Commands/PruneAbandonedCartsCommand.php`](../app/Console/Commands/PruneAbandonedCartsCommand.php) (`abandoned-carts:prune` at `04:50`), and [`tests/Feature/AbandonedCartsTest.php`](../tests/Feature/AbandonedCartsTest.php).
- **Permissions Expansion:** Expanded [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) from `123` to **`130`** permissions (`order_returns.{view,create,update,delete}` + `abandoned_carts.{view,update,delete}`), updated [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php), and fixed Arabic spelling typo (`سلتى → سلتي`) in [`lang/ar/ui.php`](../lang/ar/ui.php).
- **15.7 Local Load Test (`scripts/load-test.mjs`):** Added zero-dependency Node load tester [`scripts/load-test.mjs`](../scripts/load-test.mjs) (refuses non-local hosts unless `--allow-remote=true`). Verified local Docker dev baseline (`40` reqs/route, concurrency `8`, `0` errors across `160` requests): `/shop` (`p50 911.8ms`, `p95 1261.9ms`, `7.9 rps`), `/bundles` (`p50 764.7ms`, `p95 943.4ms`, `10.1 rps`), `/compare` (`p50 933.3ms`, `p95 1008.8ms`, `8.4 rps`), `/warranty` (`p50 1058.6ms`, `p95 1573.1ms`, `7.0 rps`).
- **15.8 Phase 14 Security Audit Regression Tests & Spec Hardening:** Added [`tests/Feature/Phase14SecurityAuditTest.php`](../tests/Feature/Phase14SecurityAuditTest.php) verifying IDOR protection on guest/customer invoices (`404`) and admin waybills (`403`), rate limiting on `product-reviews` (`5/10min`) and `warranty-lookup` (`10/10min`), XSS escaping in product `specs` & reviews, zero `cost_price` leakage across public routes, and zero `'unsafe-eval'` in public CSP headers. Hardened `Product::localizedSpecs()` with `is_scalar()` guards against malformed JSON rows.
- **15.9 Local Backup & Restore Drill Verified (`2026-12-20`):** Executed `./scripts/backup.sh` and `./scripts/backup.sh --restore-drill` against local Docker data (`Integrity: ok | users=1, pages=5, services=5, products=164, orders=1, inquiries=24`, media archive valid, zero impact on live data) and documented procedures in [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md).

---

## [2026-12-20] — Phase 14: Store Growth, Conversions & After-Sales Trust

### Added (Zero New Dependencies)
- **14.1 Compare-at / Sale Price, Flash Offers, Specs & Warranty Fields:** Added migration [`database/migrations/2026_12_20_000001_add_growth_fields_to_products_table.php`](../database/migrations/2026_12_20_000001_add_growth_fields_to_products_table.php) adding nullable `compare_at_price`, `sale_ends_at`, translatable `specs` JSON, `warranty_months`, `approved_reviews_count`, and `approved_reviews_avg` to `products`. Updated [`app/Models/Product.php`](../app/Models/Product.php), [`app/Services/ProductPresenter.php`](../app/Services/ProductPresenter.php) (`cost_price` strictly excluded), [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) (`on_sale` filter + `specs` repeater), [`resources/views/components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php), and [`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php) (strikethrough price, `%` savings badge, CSP-safe flash offer countdown reusing `data-tiqnia-countdown`, and warranty badge).
- **14.2 Product Reviews & Ratings (`ProductReview`):** Added [`database/migrations/2026_12_20_000002_create_product_reviews_table.php`](../database/migrations/2026_12_20_000002_create_product_reviews_table.php), [`app/Models/ProductReview.php`](../app/Models/ProductReview.php) (auto-recalculates `approved_reviews_count`/`approved_reviews_avg` inside model hooks), [`app/Policies/ProductReviewPolicy.php`](../app/Policies/ProductReviewPolicy.php), [`app/Filament/Resources/ProductReviewResource.php`](../app/Filament/Resources/ProductReviewResource.php) (+ List/Edit pages), [`app/Http/Requests/StoreProductReviewRequest.php`](../app/Http/Requests/StoreProductReviewRequest.php), [`app/Http/Controllers/ProductReviewController.php`](../app/Http/Controllers/ProductReviewController.php) (`POST /shop/{slug}/reviews` + `/en/...` with `ProtectAgainstSpam` + `throttle:product-reviews`, server-computed `is_verified_buyer` from `OrderStatus::Delivered`, HMAC `ip_hash`, zero raw email/phone/IP), [`resources/views/components/shop/rating-stars.blade.php`](../resources/views/components/shop/rating-stars.blade.php), `AggregateRating` + `Review` nodes in [`app/Services/JsonLdBuilder.php`](../app/Services/JsonLdBuilder.php), and [`tests/Feature/ProductReviewsTest.php`](../tests/Feature/ProductReviewsTest.php).
- **14.3 Structured Specifications Table & Side-by-Side Comparison (`/compare`):** Added [`app/Services/CompareService.php`](../app/Services/CompareService.php) (session-backed `store.compare`, max 4 products), [`app/Http/Controllers/CompareController.php`](../app/Http/Controllers/CompareController.php), [`resources/views/shop/compare.blade.php`](../resources/views/shop/compare.blade.php) (`noindex, nofollow`, excluded from `public/sw.js`), CSP-safe `initCompareToggles()` in [`resources/js/app.js`](../resources/js/app.js), specs table on `/shop/{slug}`, and [`tests/Feature/ProductCompareTest.php`](../tests/Feature/ProductCompareTest.php).
- **14.4 Product Bundles / Kits (`ProductBundle` + `ProductBundleItem`):** Added [`database/migrations/2026_12_20_000003_create_product_bundles_table.php`](../database/migrations/2026_12_20_000003_create_product_bundles_table.php) (`product_bundles`, `product_bundle_items`, nullable `order_items.product_bundle_id` & `order_items.bundle_name`), [`app/Models/ProductBundle.php`](../app/Models/ProductBundle.php), [`app/Models/ProductBundleItem.php`](../app/Models/ProductBundleItem.php), [`app/Policies/ProductBundlePolicy.php`](../app/Policies/ProductBundlePolicy.php), [`app/Filament/Resources/ProductBundleResource.php`](../app/Filament/Resources/ProductBundleResource.php) (+ List/Create/Edit pages), [`app/Http/Controllers/BundleController.php`](../app/Http/Controllers/BundleController.php), [`resources/views/bundles/index.blade.php`](../resources/views/bundles/index.blade.php), [`resources/views/bundles/show.blade.php`](../resources/views/bundles/show.blade.php), `store.bundle_cart` + `allocateBundleTotal()` in [`app/Services/CartService.php`](../app/Services/CartService.php), atomic combined component locking & exact piaster allocation inside [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php), cart/checkout/navbar/invoice/sitemap/link-catalog integration, and [`tests/Feature/ProductBundlesTest.php`](../tests/Feature/ProductBundlesTest.php).
- **14.5 Serial Warranty Tracking & Privacy-Safe Lookup (`/warranty`):** Added [`database/migrations/2026_12_20_000004_create_order_item_serials_table.php`](../database/migrations/2026_12_20_000004_create_order_item_serials_table.php), [`app/Models/OrderItemSerial.php`](../app/Models/OrderItemSerial.php), inline `manageSerials` modal action in [`app/Filament/Resources/OrderResource.php`](../app/Filament/Resources/OrderResource.php) (reusing `orders.update`), [`app/Services/WarrantyLookupService.php`](../app/Services/WarrantyLookupService.php) (masks order ref `TQ-***XYZ` on serial lookup, `hash_equals` phone check on order lookup, zero PII leaked), [`app/Http/Requests/WarrantyLookupRequest.php`](../app/Http/Requests/WarrantyLookupRequest.php), [`app/Http/Controllers/WarrantyController.php`](../app/Http/Controllers/WarrantyController.php) (`GET/POST /warranty` + `/en/...` with `ProtectAgainstSpam` + `throttle:warranty-lookup`, `noindex, nofollow`, excluded from `public/sw.js`), [`resources/views/warranty/index.blade.php`](../resources/views/warranty/index.blade.php), invoice serial display (`items.serials` eager loaded), and [`tests/Feature/WarrantyLookupTest.php`](../tests/Feature/WarrantyLookupTest.php).
- **Official Inline Material Symbols & Permissions:** Added exact official Google Material Symbols Outlined SVG paths (`fonts.gstatic.com`) for `star_filled`, `star_half`, `compare_arrows`, `inventory`, `verified_user`, `rate_review`, `local_offer`, and `timer` (plus registered `star`) in [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) and [`app/Support/MaterialSymbolRegistry.php`](../app/Support/MaterialSymbolRegistry.php). Expanded [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) from `115` to **`123`** permissions (`product_reviews.{view,update,delete}`, `product_bundles.{view,create,update,delete,reorder}`) and updated [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php) and [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).
- **Test-Runner CLI Memory Limit:** Raised the dev-only Pest CLI `-d memory_limit` flag from `512M` to `1G` in [`scripts/check.ps1`](../scripts/check.ps1) and [`scripts/check.sh`](../scripts/check.sh) (matching Larastan's `--memory-limit=1G`) after the growing ~278-test single-process suite crossed `512M` during `zipstream-php` execution (no production runtime memory limit changed).

---

## [2026-12-19] — Phase 13: Quality, Accessibility (`100/100`), E2E Coverage & Documentation Closure

### Fixed (Accessibility & Official Inline Material Symbols)
- **Dark-Mode Primary Text Contrast (`WCAG AA/AAA`):** Added `--color-primary-text` (`#3d4199` in light mode, `#a5b4fc` in both `[content='dark']` and `@media (prefers-color-scheme: dark)` blocks) in [`resources/css/app.css`](../resources/css/app.css) and applied it to [`resources/views/blocks/stats_band.blade.php`](../resources/views/blocks/stats_band.blade.php) and [`resources/views/blocks/features_grid.blade.php`](../resources/views/blocks/features_grid.blade.php), resolving `2.05:1` / `1.72:1` dark-mode contrast failures without altering primary button backgrounds.
- **Language Switcher Accessible Name (`WCAG 2.5.3`):** Updated [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) `aria-label` to `{{ __('ui.switch_language') }} — {{ __('ui.language_switcher_label') }}` so the visible text appears inside the accessible name across Arabic and English.
- **Official Return-Policy & Blog Inline SVG Paths:** Added official Google Material Symbols Outlined paths (`fonts.gstatic.com`) for `assignment_return` (`directional: true`) and `build_circle`, and updated `article` and `laptop_windows` to exact official paths in [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) and [`app/Support/MaterialSymbolRegistry.php`](../app/Support/MaterialSymbolRegistry.php) (`0.0 KB` WOFF2 font download).
- **Verified Mobile Lighthouse Accessibility (`2026-12-19`):** `/` (`97 → 100`, `355 KB`), `/return-policy` (`96 → 100`, `perf=99`, `344 KB`).

### Added (E2E Coverage) & Docs Sync
- Expanded [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts) to verify `/return-policy` & `/en/return-policy`, zero raw `pagination.*` or icon text across bilingual pages, `WCAG 2.5.3` language-switcher accessible name matching, coupon form container bounds (no overflow), and detail navigation for published blog posts and playlists.
- Synchronized [`docs/ROADMAP.md`](ROADMAP.md) (Phase 13 + deferred plans), [`docs/STORE-PLAN.md`](STORE-PLAN.md) (§7), [`docs/VIDEOS-PLAN.md`](VIDEOS-PLAN.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md) (2026-12-19 composite indexes), [`docs/PRD.md`](PRD.md), [`docs/DEPLOYMENT.md`](DEPLOYMENT.md) (off-site backup note after reviewing [`scripts/backup.sh`](../scripts/backup.sh)), [`README.md`](../README.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-12-19] — Full Audit Remediation Completion (`AI-AUDIT-REMEDIATION-BRIEF.md`)

### Fixed (Localized Pagination & Blog Inline SVG Icons)
- **Added Missing Bilingual Pagination Translation Files:** Created [`lang/ar/pagination.php`](../lang/ar/pagination.php) and [`lang/en/pagination.php`](../lang/en/pagination.php) so Laravel's default paginator never outputs raw `pagination.previous` / `pagination.next` keys anywhere on the site.
- **Unified Custom RTL Pagination View:** Switched [`resources/views/blog/index.blade.php`](../resources/views/blog/index.blade.php), [`resources/views/videos/index.blade.php`](../resources/views/videos/index.blade.php), [`resources/views/videos/channel.blade.php`](../resources/views/videos/channel.blade.php), and [`resources/views/account/orders/index.blade.php`](../resources/views/account/orders/index.blade.php) to `$paginator->links('components.ui.pagination')` matching `/shop`.
- **Fixed Blog Extended Material Symbol Text Overlap (`article`, `calendar_today`, `laptop_windows`):** Added official Google Material Symbols Outlined inline SVG paths for `article`, `calendar_today`, and `laptop_windows` to [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) and [`app/Support/MaterialSymbolRegistry.php`](../app/Support/MaterialSymbolRegistry.php), and wired `loadMaterialSymbolsFont` through [`app/Http/Controllers/BlogController.php`](../app/Http/Controllers/BlogController.php), [`resources/views/blog/index.blade.php`](../resources/views/blog/index.blade.php), and [`resources/views/blog/show.blade.php`](../resources/views/blog/show.blade.php) as a safeguard for any future extended icon. Added regression test in [`tests/Feature/TechBlogTest.php`](../tests/Feature/TechBlogTest.php).

### Upgraded & Added (Owner-Approved Pre-Push Updates & Performance Indexes)
- **Composer Patch Upgrades (`2026-12-19`):** Upgraded `filament/filament`, `filament/spatie-laravel-media-library-plugin`, and `filament/spatie-laravel-settings-plugin` (`v5.12.6 → v5.12.7`, plus matching `filament/*` packages), `spatie/laravel-medialibrary` (`11.25.0 → 11.25.1`), `spatie/laravel-sitemap` (`8.2.1 → 8.2.2`), and transitive updates (`nesbot/carbon 3.16.0`, `league/commonmark 2.10.15`, `spatie/image 3.9.12`, `spatie/crawler 9.5.2`, `spatie/robots-txt 2.7.2`, `kirschbaum-development/eloquent-power-joins 4.3.7`).
- **npm & Docker Runtime Upgrades (`2026-12-19`):** Upgraded `@playwright/test` (`1.66.0 → 1.66.1`) and `Dockerfile` base image (`dunglas/frankenphp:1.14.1-php8.6-alpine → 1.14.2-php8.6-alpine`), rebuilt container image, and synchronized versions across `docs/STACK.md`, `AGENTS.md`, `README.md`, and `docs/FILES.md` via `php artisan security:sync-stack-docs`.
- **SQLite Composite Performance Indexes:** Added [`database/migrations/2026_12_19_000001_add_audit_performance_indexes.php`](../database/migrations/2026_12_19_000001_add_audit_performance_indexes.php) (`orders_created_at_status_index` and `products_published_sort_id_index`). Verified via `EXPLAIN QUERY PLAN`: `orders_range` & `order_items_join` upgraded from index/table scan to covering `SEARCH ... USING INDEX`, and `shop_filter` eliminated `USE TEMP B-TREE FOR ORDER BY` (`5,000`-product warm cache improved `55.22ms → 51.72ms`, `2` queries).
- **Standing Pre-Push Automation Rule:** Updated [`AGENTS.md`](../AGENTS.md) §9 to emphasize running the security/update scan automatically before every push without waiting to be asked.

### Security & Reliability
- **YouTube Auto-Discovery Safe Logging:** Hardened [`app/Services/Youtube/YoutubeDiscoveryService.php`](../app/Services/Youtube/YoutubeDiscoveryService.php) to separate curated `YoutubeApiException` errors from unexpected `Throwable` exceptions, logging structured metadata via `SafeLogContext::exception()` and returning safe localized error text (`ui.youtube_error_network`) instead of leaking raw exception strings (e.g. API keys/DSNs) to admin UI arrays.
- **Quality Gate Behavioral Test:** Expanded [`tests/Feature/QualityGateScriptsTest.php`](../tests/Feature/QualityGateScriptsTest.php) with a live immutability test proving `./vendor/bin/pint --test` exits non-zero on an unformatted temp PHP file without mutating its bytes.
- **Production Session Cookie Documentation:** Documented `SESSION_SECURE_COOKIE` safe auto-defaults (`production` / HTTPS `APP_URL`, `http_only=true`, `same_site=lax`) in [`docs/DEPLOYMENT.md`](DEPLOYMENT.md) and [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md).

### Performance, Caps & Measurements (`2026-12-19`)
- **Explicit 3-Year Report Cap UI Notice:** Added `BusinessReportsService::MAX_RANGE_DAYS` (`1096`) and `is_capped` period metadata in [`app/Services/Reports/BusinessReportsService.php`](../app/Services/Reports/BusinessReportsService.php), surfaced with bilingual hint/notice copy in [`resources/views/filament/pages/manage-reports-center.blade.php`](../resources/views/filament/pages/manage-reports-center.blade.php), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).
- **Measured `EXPLAIN QUERY PLAN` & 5,000-Product Shop Benchmark:** Verified `orders`, `order_items`, `products`, `inquiries`, `analytics_daily_traffic`, and `/shop` SQL query plans; benchmarked `/shop?q=dell+i7&in_stock=1` at **5,000 products** (`cold=291.72ms / q=57`, `warm=55.22ms / q=2`, `total=858`, `page_items=24`, `0.00KB` heap delta).
- **Measured Mobile Lighthouse Scores (`2026-12-19`, local `http://127.0.0.1:8080`):** `/` (`100/97/100/100`, `355 KB`), `/shop` (`99/100/100/100`, `526 KB`), `/videos` (`98/100/100/100`, `474 KB`), `/blog` (`100/100/100/100`, `341 KB`), `/return-policy` (`100/96/100/100`, `344 KB`).
- **Authenticated `/admin` Material Symbols WOFF2 Measurement (`2026-12-19`):** Confirmed live Chromium transfer: `/admin/login` `0.0 KB`, `/admin` dashboard `0.0 KB` (lazy CSS font fetch), `/admin/manage-security-center` `3,938.2 KB` (`4,032,676 bytes`, downloaded once and cached for `/admin/reports-center` and other admin pages using `<span class="material-symbols-outlined">`). Public routes remain at `0.0 KB`.

### Refactored (Task 5 — Large File Decomposition, Zero Behavior Change)
- **`BusinessReportsService` (`850` → `182` lines):** Extracted [`SalesReportBuilder.php`](../app/Services/Reports/SalesReportBuilder.php), [`TrafficReportBuilder.php`](../app/Services/Reports/TrafficReportBuilder.php), [`ContentReportBuilder.php`](../app/Services/Reports/ContentReportBuilder.php), and [`CustomersInquiriesReportBuilder.php`](../app/Services/Reports/CustomersInquiriesReportBuilder.php).
- **`PageViewDataResolver` (`2,043` → `1,512` → `408` lines):** Extended [`BlockValueSanitizer.php`](../app/Services/PageBlocks/BlockValueSanitizer.php) (`safeUrl`, `imageUrl`) and extracted [`CoreContentBlockResolver.php`](../app/Services/PageBlocks/CoreContentBlockResolver.php) & [`FlexibleSectionBlockResolver.php`](../app/Services/PageBlocks/FlexibleSectionBlockResolver.php), plus shared `hydrateCachedPageViewModel()`.
- **`ShopController` (`381` → `250` lines):** Extracted [`StorefrontPageBuilder.php`](../app/Services/StorefrontPageBuilder.php).
- **`CustomerAccountController` (`731` → `~390` lines):** Extracted [`CustomerAddressService.php`](../app/Services/CustomerAccount/CustomerAddressService.php), [`CustomerOrderService.php`](../app/Services/CustomerAccount/CustomerOrderService.php), and [`CustomerPrivacyService.php`](../app/Services/CustomerAccount/CustomerPrivacyService.php), preserving all IDOR/auth/session guards.
- **`StoreInventoryExcelService` (`1,441` → `~1,267` lines):** Extracted [`InventoryCategoryMatcher.php`](../app/Services/StoreImport/InventoryCategoryMatcher.php).
- **`StoreMediaZipService` (`1,058` → `838` lines):** Extracted [`ZipMediaExtractor.php`](../app/Services/StoreImport/ZipMediaExtractor.php).
- **`SectionExcelService` (`1,431` → `1,006` lines):** Extracted [`SectionRowExporter.php`](../app/Services/SectionExcel/SectionRowExporter.php) and [`SectionRowImporter.php`](../app/Services/SectionExcel/SectionRowImporter.php).
- **`PageStudio` (`1,236` → `~1,004` lines):** Extracted [`HandlesStudioMedia.php`](../app/Filament/Resources/PageResource/Pages/Concerns/HandlesStudioMedia.php) trait (removing unused imports from `PageStudio.php`).

### Docs
- Synchronized live counts and descriptions across [`docs/FILES.md`](FILES.md) (header inventory, `PageViewDataResolver`, `StoreCatalogFilterService`, `StoreSettings`), [`AGENTS.md`](../AGENTS.md) (`PHP 8.6.0` vs `^8.5` note, actual directory layout, dependency rules), [`docs/DEPLOYMENT.md`](DEPLOYMENT.md), [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md), and [`README.md`](../README.md).

---

## [2026-12-17] — Phase 12 Completion, Coupon Enhancements, Invoice Close Flow & `spatie/laravel-translatable` `6.15.2` Update

### Fixed (Audit Remediation Batch 1 & Batch 2 — Quality Gate & Log/Cookie Hardening)
- **Check-Only Pint & Reliable Smart Incremental Gate (Batch 1):** Updated [`scripts/check.ps1`](../scripts/check.ps1) and [`scripts/check.sh`](../scripts/check.sh) so Step 2 defaults to read-only `./vendor/bin/pint --test` (with opt-in `-Fix`/`--fix`), file deletion diffs use `--diff-filter=ACMRD`, and modifying/deleting `app/`, `config/`, `database/`, `routes/`, `lang/`, `resources/views/`, or `composer.*` enforces full `Larastan` (`--memory-limit=1G`) and full `Pest` execution without silently skipping tests; documented in [`docs/TESTING.md`](TESTING.md) and verified by [`tests/Feature/QualityGateScriptsTest.php`](../tests/Feature/QualityGateScriptsTest.php).
- **Mail/HTTP Log Redaction & Safe Session Cookie Defaults (Batch 2):** Added [`app/Support/SafeLogContext.php`](../app/Support/SafeLogContext.php) and replaced raw `$exception->getMessage()` logging in [`InquirySubmissionService.php`](../app/Services/InquirySubmissionService.php), [`OrderPlacementService.php`](../app/Services/OrderPlacementService.php), [`BackInStockAlertService.php`](../app/Services/BackInStockAlertService.php), and [`TurnstileVerifier.php`](../app/Services/TurnstileVerifier.php) with safe structured metadata (`exception_class`, `exception_code`, record IDs); defaulted `config/session.php` `secure` flag to `true` in `production` / `https://` `APP_URL` ([`.env.example`](../.env.example)), verified by [`tests/Feature/SecurityLoggingAndSessionTest.php`](../tests/Feature/SecurityLoggingAndSessionTest.php).
- **Bounded SQL Report Aggregations & Spreadsheet Memory Guards (Batch 3):** Moved `Order`, `Product` inventory valuation, slow-moving (`whereNotExists`), `AnalyticsDailyTraffic`, and `Inquiry` aggregations in [`BusinessReportsService.php`](../app/Services/Reports/BusinessReportsService.php) from PHP collections into SQL `GROUP BY` / `SUM` queries; replaced in-memory `Spreadsheet` allocation for CSV exports with streaming `fputcsv` in [`ReportsExcelExporter.php`](../app/Services/Reports/ReportsExcelExporter.php); added `MAX_ROWS` (`10000`) and `.xlsx` `MAX_UNCOMPRESSED_BYTES` (`25 MB`) zip-bomb protection in [`SpreadsheetFileReader.php`](../app/Support/SpreadsheetFileReader.php), verified by [`tests/Feature/ReportsAndAnalyticsTest.php`](../tests/Feature/ReportsAndAnalyticsTest.php).
- **SQL-Based Store Filtering & Facet Pagination (Batch 4):** Removed `Illuminate\Http\Request` dependency and giant `matchingIds` / `whereIn('id', ...)` lists from [`StoreCatalogFilterService.php`](../app/Services/StoreCatalogFilterService.php) and [`ShopController.php`](../app/Http/Controllers/ShopController.php) by introducing `parseFilterValues()`, `applyFiltersToQuery()`, and bounded `cachedFacetSummary()` (`chunkById(200)` + SQL `GROUP BY` / `MIN` / `MAX`), executing `/shop` pagination natively in SQLite.
- **Layer Boundary Hardening & Modular Decomposition (Batch 5):** Extracted [`ContentCacheRegistry.php`](../app/Support/ContentCacheRegistry.php), [`MaterialSymbolRegistry.php`](../app/Support/MaterialSymbolRegistry.php), [`FlushesContentCache.php`](../app/Models/Concerns/FlushesContentCache.php), [`BlogPostObserver.php`](../app/Observers/BlogPostObserver.php), [`ProductObserver.php`](../app/Observers/ProductObserver.php), [`ProductPresenter.php`](../app/Services/ProductPresenter.php), [`BlockValueSanitizer.php`](../app/Services/PageBlocks/BlockValueSanitizer.php), and [`CatalogAndMediaBlockResolver.php`](../app/Services/PageBlocks/CatalogAndMediaBlockResolver.php) so `SiteShellData` drops `SitemapController`, all Models drop `App\Services\*` dependencies (enforced permanently by [`ArchitectureTest.php`](../tests/Unit/ArchitectureTest.php)), and `PageViewDataResolver` trims ~500 lines cleanly while preserving 100% parity.
- **Asset Verification, Lighthouse Audit, JS Syntax Check & Documentation Sync (Batch 6):** Added zero-dependency `npm run lint:js` (`node --check resources/js/app.js && node --check public/sw.js`) into Step 5 of [`scripts/check.ps1`](../scripts/check.ps1) and [`scripts/check.sh`](../scripts/check.sh); verified live browser network transfers confirm `0.0 KB` Material Symbols WOFF2 transfer across public routes (`/`, `/shop`, `/videos`, `/blog`, `/admin/login`); recorded fresh Desktop Lighthouse scores (`100/100/100/100` across `/` `485 KB`, `/shop` `677 KB`, `/videos` `474 KB`); synchronized [`docs/TESTING.md`](TESTING.md), [`docs/STACK.md`](STACK.md), [`docs/ARCHITECTURE.md`](ARCHITECTURE.md), and [`docs/FILES.md`](FILES.md).

### Added & Updated (Inline Cart Quantity Stepper)
- **Added** reusable [`resources/views/components/shop/cart-stepper.blade.php`](../resources/views/components/shop/cart-stepper.blade.php) component and AJAX JSON handling in [`app/Http/Controllers/CartController.php`](../app/Http/Controllers/CartController.php) (`update()`) and [`resources/js/app.js`](../resources/js/app.js) (`initAjaxAddToCart()` / `syncCartControlsForProduct()`), replacing multi-line "Add Another" buttons with a crisp inline `- / count / +` (trash icon at `1`) stepper in [`resources/views/components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php) and [`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php) (+ bilingual `store_cart_*` keys in `lang/ar/ui.php` & `lang/en/ui.php`, verified in [`tests/Feature/StoreTest.php`](../tests/Feature/StoreTest.php)).

### Fixed
- **Tailwind `hidden` vs `inline-flex`/`flex` Toggle on Cart Stepper:** Separated `inline-flex` / `hidden` (and `flex` / `hidden`) mutually exclusive classes in [`resources/views/components/shop/cart-stepper.blade.php`](../resources/views/components/shop/cart-stepper.blade.php), [`resources/views/components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php), [`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php), and [`resources/js/app.js`](../resources/js/app.js) so the stepper (`+ / qty / -`) is strictly hidden at quantity `0` and strictly replaces the "Add to Cart" button when quantity `> 0`.
- **Coupon & Stock Alert Flex Input Overflow:** Added `min-w-0 w-full` to flex `<input>` fields and `min-w-0` to coupon forms in [`resources/views/cart/index.blade.php`](../resources/views/cart/index.blade.php), [`resources/views/checkout/show.blade.php`](../resources/views/checkout/show.blade.php), and [`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php) so the "Apply" button never overflows outside narrow summary cards.

### Upgraded
- **Upgraded** `spatie/laravel-translatable` (`6.15.1` → `6.15.2`) in [`composer.json`](../composer.json) / [`composer.lock`](../composer.lock) following the mandatory pre-push `SecurityAuditService::runScan(true, true)` scan, and synchronized [`docs/STACK.md`](STACK.md) & [`README.md`](../README.md) via `php artisan security:sync-stack-docs` (`0` security advisories, `0` outdated dependencies).

---

## [2026-12-17] — Promo Coupon Enhancements: Auto Code Generation, Configurable Prefix & Product-Scoped Eligibility

### Added & Wired
- **Configurable Auto-Generated Coupon Prefix:**
  - **Added** [`database/settings/2026_12_17_000004_add_coupon_code_prefix_to_store_settings.php`](../database/settings/2026_12_17_000004_add_coupon_code_prefix_to_store_settings.php) (`store.coupon_code_prefix`, default `TQ-`) and `resolvedCouponPrefix()` in [`app/Settings/StoreSettings.php`](../app/Settings/StoreSettings.php), exposed in [`app/Filament/Pages/ManageStoreSettings.php`](../app/Filament/Pages/ManageStoreSettings.php) under Operations settings.
  - **Added** `CouponService::generateUniqueCode()` in [`app/Services/CouponService.php`](../app/Services/CouponService.php) and wired auto-generated defaults + an inline Sparkles `generateCouponCode` suffix action in [`app/Filament/Resources/CouponResource.php`](../app/Filament/Resources/CouponResource.php).
- **Product-Scoped Coupon Eligibility (`All Products` vs `Selected Products`):**
  - **Added** [`database/migrations/2026_12_17_000004_add_product_scope_to_coupons_table.php`](../database/migrations/2026_12_17_000004_add_product_scope_to_coupons_table.php) (`coupons.applies_to_all_products` boolean default `true` + `coupon_product` pivot with `UNIQUE(coupon_id, product_id)`) and `Coupon::products()` relation in [`app/Models/Coupon.php`](../app/Models/Coupon.php).
  - **Wired** conditional multi-select `products` picker and table scope badge in [`app/Filament/Resources/CouponResource.php`](../app/Filament/Resources/CouponResource.php), cart line helper `CartService::lineAmounts()` in [`app/Services/CartService.php`](../app/Services/CartService.php), and strict eligible-item subtotal & `min_order_subtotal` enforcement across [`app/Services/CouponService.php`](../app/Services/CouponService.php), [`app/Http/Controllers/CartController.php`](../app/Http/Controllers/CartController.php), [`app/Http/Controllers/CheckoutController.php`](../app/Http/Controllers/CheckoutController.php), and [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php).
  - **Synchronized** bilingual keys in [`lang/ar/ui.php`](../lang/ar/ui.php) / [`lang/en/ui.php`](../lang/en/ui.php) and verified end-to-end in [`tests/Feature/CouponsTest.php`](../tests/Feature/CouponsTest.php).
- **Printable Invoice Close & Return Flow (like Page Studio):**
  - **Updated** [`resources/js/app.js`](../resources/js/app.js) (`returnToPreviousPage()`, `initPreviewCloseButtons()`, `initPrintButtons()`) and [`resources/views/orders/invoice.blade.php`](../resources/views/orders/invoice.blade.php) so clicking **Back to Order** or finishing/dismissing **Print** (`afterprint`) focuses `window.opener`, closes the invoice tab, or falls back to the previous same-origin/order URL cleanly, plus opened public/customer invoice links in a dedicated tab (`target="_blank" rel="opener"`) in [`resources/views/order/show.blade.php`](../resources/views/order/show.blade.php) and [`resources/views/account/orders/show.blade.php`](../resources/views/account/orders/show.blade.php) (verified in [`tests/Feature/OrderInvoiceTest.php`](../tests/Feature/OrderInvoiceTest.php)).

---

## [2026-12-17] — Phase 12: Store Logistics & Conversion Enhancements (`Shipping Zones`, `Promo Coupons`, `Printable Invoices`, `Wishlist & Back-in-Stock Alerts`)

### Added & Wired
- **Slice 12.1 (Flexible Shipping Zones):**
  - **Added** [`database/migrations/2026_12_17_000001_create_shipping_zones_table.php`](../database/migrations/2026_12_17_000001_create_shipping_zones_table.php) (`shipping_zones` table with default zones `tahta`, `sohag-centers`, `other-governorates`, plus `orders.shipping_zone_id` and `orders.shipping_zone_name`), [`database/seeders/ShippingZoneSeeder.php`](../database/seeders/ShippingZoneSeeder.php) wired into [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php), [`app/Models/ShippingZone.php`](../app/Models/ShippingZone.php), [`app/Policies/ShippingZonePolicy.php`](../app/Policies/ShippingZonePolicy.php), and [`app/Filament/Resources/ShippingZoneResource.php`](../app/Filament/Resources/ShippingZoneResource.php) (+ Pages).
  - **Wired** server-side zone fee calculation and free-shipping thresholds in [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php), [`app/Http/Requests/StoreOrderRequest.php`](../app/Http/Requests/StoreOrderRequest.php), [`app/Http/Controllers/CheckoutController.php`](../app/Http/Controllers/CheckoutController.php), [`app/Filament/Resources/OrderResource/Pages/CreateOrder.php`](../app/Filament/Resources/OrderResource/Pages/CreateOrder.php), [`resources/views/checkout/show.blade.php`](../resources/views/checkout/show.blade.php), and [`resources/js/app.js`](../resources/js/app.js) (`initCheckoutFulfilment()`).
  - **Verified** in [`tests/Feature/ShippingZonesTest.php`](../tests/Feature/ShippingZonesTest.php).
- **Slice 12.2 (Promo Coupons & Reporting Accuracy):**
  - **Added** [`database/migrations/2026_12_17_000002_create_coupons_table.php`](../database/migrations/2026_12_17_000002_create_coupons_table.php) (`coupons` table + `orders.coupon_id`, `orders.coupon_code`, `orders.discount_amount`), [`app/Enums/CouponDiscountType.php`](../app/Enums/CouponDiscountType.php), [`app/Models/Coupon.php`](../app/Models/Coupon.php), [`app/Policies/CouponPolicy.php`](../app/Policies/CouponPolicy.php), [`app/Services/CouponService.php`](../app/Services/CouponService.php), [`app/Services/StoreCouponInvalidException.php`](../app/Services/StoreCouponInvalidException.php), and [`app/Filament/Resources/CouponResource.php`](../app/Filament/Resources/CouponResource.php) (+ Pages).
  - **Wired** rate-limited (`coupon-apply`) session coupon forms on `/cart` & `/checkout`, atomic `lockForUpdate()` coupon redemption and single-use cancel restoration in [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php), and net-of-discount COGS/profit calculations in [`app/Services/Reports/BusinessReportsService.php`](../app/Services/Reports/BusinessReportsService.php) & [`app/Services/Reports/ReportsExcelExporter.php`](../app/Services/Reports/ReportsExcelExporter.php).
  - **Verified** in [`tests/Feature/CouponsTest.php`](../tests/Feature/CouponsTest.php).
- **Slice 12.3 (Printable Order Invoice / Receipt):**
  - **Added** [`app/Http/Controllers/AdminOrderInvoiceController.php`](../app/Http/Controllers/AdminOrderInvoiceController.php), [`resources/views/orders/invoice.blade.php`](../resources/views/orders/invoice.blade.php) (bilingual RTL/LTR A4 print-ready sheet with CSP-safe `initPrintButtons()` in [`resources/js/app.js`](../resources/js/app.js) and `@media print` rules in [`resources/css/app.css`](../resources/css/app.css)), plus IDOR-protected guest (`/order/{reference}/invoice`), customer (`/account/orders/{reference}/invoice`), and admin (`/admin/orders/{order}/invoice`) invoice routes and buttons in [`app/Filament/Resources/OrderResource.php`](../app/Filament/Resources/OrderResource.php) & [`app/Filament/Resources/OrderResource/Pages/ViewOrder.php`](../app/Filament/Resources/OrderResource/Pages/ViewOrder.php).
  - **Verified** in [`tests/Feature/OrderInvoiceTest.php`](../tests/Feature/OrderInvoiceTest.php).
- **Slice 12.4 (Wishlist & Back-in-Stock Alerts):**
  - **Added** [`database/migrations/2026_12_17_000003_create_wishlist_and_stock_alerts_tables.php`](../database/migrations/2026_12_17_000003_create_wishlist_and_stock_alerts_tables.php) (`customer_wishlists`, `stock_alerts`), [`app/Models/CustomerWishlist.php`](../app/Models/CustomerWishlist.php), [`app/Models/StockAlert.php`](../app/Models/StockAlert.php), [`app/Policies/StockAlertPolicy.php`](../app/Policies/StockAlertPolicy.php), [`app/Services/WishlistService.php`](../app/Services/WishlistService.php), [`app/Services/BackInStockAlertService.php`](../app/Services/BackInStockAlertService.php), [`app/Mail/BackInStockMail.php`](../app/Mail/BackInStockMail.php), [`resources/views/emails/back-in-stock.blade.php`](../resources/views/emails/back-in-stock.blade.php), [`app/Console/Commands/DispatchStockAlertsCommand.php`](../app/Console/Commands/DispatchStockAlertsCommand.php) (hourly in [`routes/console.php`](../routes/console.php)), [`app/Http/Controllers/WishlistController.php`](../app/Http/Controllers/WishlistController.php), [`app/Http/Controllers/StockAlertController.php`](../app/Http/Controllers/StockAlertController.php), [`app/Http/Requests/StoreStockAlertRequest.php`](../app/Http/Requests/StoreStockAlertRequest.php), [`app/Filament/Resources/StockAlertResource.php`](../app/Filament/Resources/StockAlertResource.php), and bilingual views (`wishlist/index`, `account/wishlist`, `stock-alerts/unsubscribed`, plus heart toggle in `navbar`, `product-card`, `shop/show`).
  - **Wired** instant restock detection in [`app/Models/Product.php`](../app/Models/Product.php) (`static::updated`), guest-to-customer wishlist merge on login/register in [`app/Http/Controllers/CustomerAuthController.php`](../app/Http/Controllers/CustomerAuthController.php), PDPL export/deletion cleanup in [`app/Http/Controllers/CustomerAccountController.php`](../app/Http/Controllers/CustomerAccountController.php), `noindex`/`Disallow`/Service-Worker exclusions in [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php), [`app/Http/Controllers/RobotsController.php`](../app/Http/Controllers/RobotsController.php), & [`public/sw.js`](../public/sw.js), and `115` total `AdminPermission` cases in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php).
  - **Verified** in [`tests/Feature/WishlistAndStockAlertsTest.php`](../tests/Feature/WishlistAndStockAlertsTest.php), [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php), [`tests/Unit/TranslationIntegrityTest.php`](../tests/Unit/TranslationIntegrityTest.php), and [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).

---

## [2026-12-17] — Upgrade `laravel/framework` to `13.48.0` (Compatibility Restored & Verified)

### Upgraded & Verified
- **Upgraded** `laravel/framework` (`13.46.0` → `13.48.0`) in [`composer.json`](../composer.json) / [`composer.lock`](../composer.lock) after local verification confirmed upstream `13.48.0` restored `RouteCacheCommand::buildRouteCacheFile(RouteCollection $routes)` compatibility with `mcamara/laravel-localization:2.4.2`.
- **Fixed** `extendExecutionTimeLimit()` in [`app/Services/StoreMediaZipService.php`](../app/Services/StoreMediaZipService.php) so ZIP batch processing never lowers CLI/test `max_execution_time=0` (unlimited) down to `300s` mid-suite.
- **Synchronized** [`AGENTS.md`](../AGENTS.md), [`README.md`](../README.md), and [`docs/STACK.md`](STACK.md) and verified `ManageSecurityCenter` reports `0` security advisories and `0` outdated direct packages prior to pushing `main`.

---

## [2026-12-17] — Pre-Push Security Update (`guzzlehttp/guzzle`, `nette/php-generator`) & `spatie/laravel-sitemap` `8.2.1`

### Upgraded & Verified
- **Upgraded** transitive security dependencies & sitemap package in [`composer.json`](../composer.json) / [`composer.lock`](../composer.lock): `guzzlehttp/guzzle` → `8.8.1` (resolves high advisory `PKSA-m2sm-vwsc-j9wy`), `nette/php-generator` → `4.2.5` (resolves medium advisory `PKSA-255c-td5d-vgjc`), and `spatie/laravel-sitemap` (`8.2.0` → `8.2.1`).
- **Synchronized** [`README.md`](../README.md) & [`docs/STACK.md`](STACK.md) and passed full local verification (`composer audit` clean: `0` advisories) prior to pushing `main`.

---

## [2026-12-17] — Phase Closure: Expansion `v2.0` Official Lighthouse Audit & Documentation Sync

### Verified & Closed
- **Executed** official Lighthouse (`scripts/lighthouse.sh`) audits across core & Expansion `v2.0` pages on both Desktop & Mobile:
  - Desktop: `/` (`100/100/100/100 · 505 KB`), `/en` (`100/97/100/100 · 297 KB`), `/shop` (`100/100/100/100 · 675 KB`), `/videos` (`100/100/100/100 · 471 KB`), `/videos/playlists` (`100/100/100/100 · 338 KB`), `/blog` (`100/100/100/100 · 338 KB`), `/return-policy` (`100/100/100/100 · 342 KB`).
  - Mobile: `/` (`99/97/100/100 · 327 KB`), `/videos/playlists` (`100/100/100/100 · 338 KB`), `/blog` (`100/100/100/100 · 338 KB`).
- **Synchronized** all remaining completion badges & test-gate checkboxes across [`docs/ROADMAP.md`](ROADMAP.md) (summary table `10`, `7ج`, `11` → `✅` + Lighthouse measurements), [`docs/EXPANSION-PLAN.md`](EXPANSION-PLAN.md) (`Test Gate 8ب/9/10/7ج/11` → `[x]`), [`docs/DEPLOYMENT.md`](DEPLOYMENT.md) (Phase 6 launch checklist → `[x]`), and [`docs/FILES.md`](FILES.md).

---

## [2026-12-16] — Verified Stack Updates (`Livewire`, `MediaLibrary`, `Translatable`, `Pint`, `Vite`, `Composer 2.11.4`) & Compatibility Pin

### Upgraded & Verified
- **Upgraded & Synced:** `livewire/livewire` (`4.4.12` → `4.4.13`), `spatie/laravel-medialibrary` (`11.23.17` → `11.25.0`), `spatie/laravel-translatable` (`6.15.0` → `6.15.1`), `lara-zeus/spatie-translatable` (`2.2.3` → `2.2.4`), `laravel/pint` (`1.32.3` → `1.33.0`), `vite` (`8.4.3` → `8.4.4`), and `composer` (`2.11.3` → `2.11.4` in [`Dockerfile`](../Dockerfile)), rebuilt local Docker image + Vite/Filament assets, and passed the full local quality gate.
- **Kept** `laravel/framework` pinned at `13.46.0` because local verification caught a FatalError in `v13.47.0` (`RouteTranslationsCacheCommand::buildRouteCacheFile()` incompatible with `AbstractRouteCollection` in `mcamara/laravel-localization:2.4.2`).

---

## [2026-12-16] — Automated Stack Package Update (Docker Runtime Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `composer` (`2.11.3` → `2.11.4`). Automatically synchronized pinned versions across `docs/STACK.md`, `docs/FILES.md`.

---
## [2026-12-16] — Automated Stack Package Update (Safe npm Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `vite` (`8.4.3` → `8.4.4`). Automatically synchronized pinned versions across `docs/STACK.md`, `AGENTS.md`, `README.md`, `docs/FILES.md`.

---
## [2026-12-16] — Mandatory Pre-Push `/admin/manage-security-center` Security & Updates Gate

### Documented
- **Updated** [`AGENTS.md`](../AGENTS.md), [`CLAUDE.md`](../CLAUDE.md), [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md), and [`docs/DEPLOYMENT.md`](DEPLOYMENT.md) to enforce running a comprehensive `/admin/manage-security-center` scan (`SecurityAuditService::runScan(true, true)` covering Composer security advisories, direct Composer packages, npm packages, and Docker Hub runtime tags) **before every `git push`**, applying owner-approved updates and rebuilding locally before pushing so every release reflects the latest verified state of that day and hour.

---

## [2026-12-16] — Automated Stack Package Update (Security Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `symfony/dom-crawler` (`8.1.10` → `8.2.2`), `symfony/error-handler` (`8.2.1` → `8.2.2`), `symfony/html-sanitizer` (`8.2.1` → `8.2.2`), `symfony/http-foundation` (`8.2.1` → `8.2.2`), `symfony/http-kernel` (`8.2.1` → `8.2.2`), `symfony/mailer` (`8.2.1` → `8.2.2`), `symfony/mime` (`8.2.1` → `8.2.2`), `symfony/routing` (`8.2.1` → `8.2.2`).

---
## [2026-12-15] — Phase 11: Privacy-First Visitor Analytics & Reports Center (`/admin/reports-center`)

### Added & Wired
- **Added** privacy-first analytics rollup schema & frozen order-item cost snapshot: [`database/migrations/2026_12_15_300001_create_analytics_and_cost_snapshot_tables.php`](../database/migrations/2026_12_15_300001_create_analytics_and_cost_snapshot_tables.php) (`order_items.unit_cost_snapshot`, `analytics_daily_traffic`, `analytics_daily_pages`, `analytics_daily_referrers`, `analytics_daily_events`), models [`app/Models/AnalyticsDailyTraffic.php`](../app/Models/AnalyticsDailyTraffic.php), [`app/Models/AnalyticsDailyPage.php`](../app/Models/AnalyticsDailyPage.php), [`app/Models/AnalyticsDailyReferrer.php`](../app/Models/AnalyticsDailyReferrer.php), and [`app/Models/AnalyticsDailyEvent.php`](../app/Models/AnalyticsDailyEvent.php), plus freezing `unit_cost_snapshot` on checkout in [`app/Models/OrderItem.php`](../app/Models/OrderItem.php) and [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php).
- **Added** cookie-free, IP-free telemetry collector & beacons: [`app/Services/Analytics/PrivacyFirstTracker.php`](../app/Services/Analytics/PrivacyFirstTracker.php) (bot/Lighthouse/prefetch/admin exclusion, 24h ephemeral cache-only uniqueness fingerprint, host-only referrer categorization), [`app/Http/Middleware/RecordPublicPageVisit.php`](../app/Http/Middleware/RecordPublicPageVisit.php) wired into `web` in [`bootstrap/app.php`](../bootstrap/app.php), [`app/Http/Controllers/AnalyticsEventController.php`](../app/Http/Controllers/AnalyticsEventController.php) on rate-limited `POST /analytics/event` (`analytics-events` `60/min` in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php) and [`routes/web.php`](../routes/web.php)), CSRF meta + beacon hooks (`whatsapp_click`, `phone_click`, `add_to_cart`, `video_play`) in [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php) & [`resources/js/app.js`](../resources/js/app.js), and exclusions in [`app/Http/Controllers/RobotsController.php`](../app/Http/Controllers/RobotsController.php) & [`public/sw.js`](../public/sw.js).
- **Added** automated retention & cleanup command [`app/Console/Commands/PruneAnalytics.php`](../app/Console/Commands/PruneAnalytics.php) (`analytics:prune` scheduled daily at `04:45` in [`routes/console.php`](../routes/console.php), pruning detailed pages/referrers > 12 months and aggregate traffic/events > 36 months).
- **Added** business reporting & financial isolation suite: [`app/Services/Reports/BusinessReportsService.php`](../app/Services/Reports/BusinessReportsService.php), [`app/Services/Reports/ReportsExcelExporter.php`](../app/Services/Reports/ReportsExcelExporter.php) (4-sheet `.xlsx` & UTF-8 BOM `.csv` with formula neutralization), [`app/Filament/Pages/ManageReportsCenter.php`](../app/Filament/Pages/ManageReportsCenter.php) (`/admin/reports-center` with 4 tabs: Sales/Profit/Slow-Stock, Traffic/Conversions, Content Performance, Customers/Inquiries), [`resources/views/filament/pages/manage-reports-center.blade.php`](../resources/views/filament/pages/manage-reports-center.blade.php), custom Light/Dark styles (`.tiqnia-rep-*`) in [`resources/css/filament-admin.css`](../resources/css/filament-admin.css), `AdminNavigationGroup::Reports` in [`app/Enums/AdminNavigationGroup.php`](../app/Enums/AdminNavigationGroup.php), and `reports.view`, `reports.financial.view`, `reports.export` in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (`104` total permissions).
- **Verified & Documented** with [`tests/Feature/ReportsAndAnalyticsTest.php`](../tests/Feature/ReportsAndAnalyticsTest.php), [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php), full Arabic/English translations in [`lang/ar/ui.php`](../lang/ar/ui.php) & [`lang/en/ui.php`](../lang/en/ui.php), and synchronized [`docs/ROADMAP.md`](ROADMAP.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), and [`README.md`](../README.md).

---

## [2026-12-15] — Phase 7c: `TechZone-POS` Quantity-Only HMAC Stock Sync (`/api/v1/pos/*`)

### Added & Wired
- **Added** POS sync schema & settings: [`database/migrations/2026_12_15_200001_create_pos_sync_tables.php`](../database/migrations/2026_12_15_200001_create_pos_sync_tables.php) (`orders.pos_deducted_at`, `pos_stock_movements`, `pos_sync_logs`), [`database/settings/2026_12_15_200002_create_pos_sync_settings.php`](../database/settings/2026_12_15_200002_create_pos_sync_settings.php), [`app/Settings/PosSyncSettings.php`](../app/Settings/PosSyncSettings.php), [`app/Models/PosStockMovement.php`](../app/Models/PosStockMovement.php), and [`app/Models/PosSyncLog.php`](../app/Models/PosSyncLog.php).
- **Added** Zero-Trust HMAC API security & routes: [`app/Http/Middleware/VerifyPosHmacSignature.php`](../app/Http/Middleware/VerifyPosHmacSignature.php) (Kill Switch `503`, `256 KB` payload cap `413`, optional IP/CIDR allowlist `403`, Bearer Token SHA-256 hash + HMAC-SHA256 signature + `±300s` drift + atomic `10-min` Nonce replay protection `401`), `pos-api` `30/min` rate limiter in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php), [`app/Http/Controllers/Api/PosSyncController.php`](../app/Http/Controllers/Api/PosSyncController.php), [`routes/api.php`](../routes/api.php), and [`bootstrap/app.php`](../bootstrap/app.php).
- **Added** quantity-only sync engine [`app/Services/Pos/PosStockSyncService.php`](../app/Services/Pos/PosStockSyncService.php): idempotent `/stock-deltas`, reserved-web-order-safe `/stock-snapshot` (`shelf_qty - active_unacknowledged_web_qty`), PII-free `/pending-web-deductions` + `/ack-web-deductions`, and automatic store cache invalidation — never altering `sale_price`, `cost_price`, `name`, or `is_published`.
- **Wired** POS reservation lifecycle & scheduled cleanup: auto-marking `orders.pos_deducted_at` when delivered in [`app/Models/Order.php`](../app/Models/Order.php), manual `markPosDeducted` action & indicator column in [`app/Filament/Resources/OrderResource.php`](../app/Filament/Resources/OrderResource.php), [`app/Filament/Pages/ManagePosSync.php`](../app/Filament/Pages/ManagePosSync.php) + [`resources/views/filament/pages/manage-pos-sync.blade.php`](../resources/views/filament/pages/manage-pos-sync.blade.php), `pos_sync.view` / `pos_sync.manage` in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (101 total permissions), and daily `pos-sync:prune` (`PrunePosSyncLogs`) scheduled in [`routes/console.php`](../routes/console.php).
- **Added** full verification in [`tests/Feature/PosStockSyncTest.php`](../tests/Feature/PosStockSyncTest.php), localized UI strings in [`lang/ar/ui.php`](../lang/ar/ui.php) & [`lang/en/ui.php`](../lang/en/ui.php), and synchronized [`docs/ROADMAP.md`](ROADMAP.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), and [`README.md`](../README.md).

---

## [2026-12-15] — Phase 10: Optional Customer Accounts (`customers` Guard, Saved Addresses, Order History & PDPL Rights)

### Added & Improved
- **Added** customer order self-cancel (`New` orders only, restoring stock atomically via `OrderPlacementService::cancel()`) and accounting-safe order archiving/restoring (`orders.customer_archived_at`) on `/account/orders` and `/account/orders/{reference}` with active vs archived tabs and full regression coverage in [`tests/Feature/CustomerAccountsTest.php`](../tests/Feature/CustomerAccountsTest.php).
- **Improved** Product SEO form UX in [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php): moved the SEO section to the bottom of the Product Details tab (below Pricing & Inventory) and wired automatic `seo_title` (`<= 70` chars) and `seo_description` (`<= 160` chars) filling from Name/Description with manual editing and 1-click Sparkles regeneration.
- **Added** automatic bilingual SEO slug generation ([`app/Services/SmartSlugGenerator.php`](../app/Services/SmartSlugGenerator.php), [`tests/Feature/SmartSlugGeneratorTest.php`](../tests/Feature/SmartSlugGeneratorTest.php)) wired into [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php): automatically translates Arabic and mixed Arabic+English product names into clean unique ASCII slugs (`^[a-z0-9-]+$`) on creation while allowing manual overrides, preserving existing product slugs on edit, and providing a 1-click Sparkles regenerate button.
- **Improved** fast stocktaking in Filament [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php): converted `stock_quantity`, `sale_price` (EGP ↔ piasters), `cost_price` (EGP ↔ piasters), `min_stock`, and `track_serial` into inline editable table columns (`TextInputColumn` / `ToggleColumn` guarded by `update` policy) and made every product column toggleable via Filament's column picker.
- **Improved** multi-product shopping UX on `/shop` and product cards ([`app/Http/Controllers/CartController.php`](../app/Http/Controllers/CartController.php), [`resources/views/components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php), [`resources/js/app.js`](../resources/js/app.js)): clicking **Add to Cart** on product cards now adds the item via AJAX (`Accept: application/json`) without leaving `/shop` or losing scroll/filters, updates the navbar cart badge live, shows instant `✓` feedback on the button, and pops a floating toast with quick **View Cart** and **Checkout** buttons (preserving full no-JS fallback).
- **Added** isolated Customer Accounts schema & settings: [`database/migrations/2026_12_15_100001_create_customer_accounts_tables.php`](../database/migrations/2026_12_15_100001_create_customer_accounts_tables.php) (`customers`, `customer_addresses`, `orders.customer_id` nullable `nullOnDelete`), [`database/settings/2026_12_15_100002_add_customer_account_flags_to_store_settings.php`](../database/settings/2026_12_15_100002_add_customer_account_flags_to_store_settings.php) (`enable_customer_accounts`, `allow_guest_checkout`), and isolated `customer` auth guard + `customers` provider & password broker in [`config/auth.php`](../config/auth.php).
- **Added** models, mail, middleware, and controllers: [`app/Models/Customer.php`](../app/Models/Customer.php), [`app/Models/CustomerAddress.php`](../app/Models/CustomerAddress.php), [`app/Mail/CustomerPasswordResetMail.php`](../app/Mail/CustomerPasswordResetMail.php), [`app/Http/Middleware/EnsureCustomerAccountsEnabled.php`](../app/Http/Middleware/EnsureCustomerAccountsEnabled.php), [`app/Http/Middleware/EnsureCustomerAuthenticated.php`](../app/Http/Middleware/EnsureCustomerAuthenticated.php), [`app/Http/Controllers/CustomerAuthController.php`](../app/Http/Controllers/CustomerAuthController.php), [`app/Http/Controllers/CustomerAccountController.php`](../app/Http/Controllers/CustomerAccountController.php), and 4 FormRequests (`CustomerRegisterRequest`, `CustomerLoginRequest`, `CustomerAddressRequest`, `CustomerProfileRequest`) with `customer-auth` rate limiting (`5/min`).
- **Added** visual 5-step Order Tracking Timeline component ([`resources/views/components/store/order-timeline.blade.php`](../resources/views/components/store/order-timeline.blade.php)) showing live progress (`New` → `Confirmed` → `Preparing` → `Out for Delivery` → `Delivered`) or a clear `Cancelled` status banner on both `/account/orders/{reference}` and `/order/{reference}`.
- **Added** bilingual strict-CSP-compliant Customer Portal views under `resources/views/account/**` (login, register, forgot/reset password, dashboard, orders & 1-click re-order at current DB prices, saved address book up to 5 addresses, profile, PDPL JSON data export, and active-order-guarded account deletion with PII redaction on closed orders).
- **Wired** Checkout autofill & order linking in [`app/Http/Controllers/CheckoutController.php`](../app/Http/Controllers/CheckoutController.php) and [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php) (guest checkout stays enabled by default), optional post-order guest account claim in [`app/Http/Controllers/OrderController.php`](../app/Http/Controllers/OrderController.php), and account icon in [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php).
- **Added** Filament [`app/Filament/Resources/CustomerResource.php`](../app/Filament/Resources/CustomerResource.php), [`app/Policies/CustomerPolicy.php`](../app/Policies/CustomerPolicy.php), 3 granular `customers.*` permissions in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (99 total), toggles in [`app/Filament/Pages/ManageStoreSettings.php`](../app/Filament/Pages/ManageStoreSettings.php), `noindex, nofollow` in [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php), `Disallow: /account` in [`app/Http/Controllers/RobotsController.php`](../app/Http/Controllers/RobotsController.php), and `NEVER_CACHE_PREFIXES` in [`public/sw.js`](../public/sw.js).
- **Added** comprehensive security/IDOR/PDPL/guard-isolation test suite [`tests/Feature/CustomerAccountsTest.php`](../tests/Feature/CustomerAccountsTest.php), Playwright E2E/Axe checks for `/account/login` & `/account/register` in [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts), and 100% Arabic/English translations in [`lang/ar/ui.php`](../lang/ar/ui.php) & [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-12-15] — Visual Page Studio Live Drop-Zone Indicator & Top/Bottom Insertion

### Added & Improved
- **Documented** permanent CSP zero-`unsafe-eval` rule for public Blade views (all public JS interactions in `resources/js/app.js`) and same-origin `rel="opener"` rule for admin Studio/Preview tabs in [`docs/CODING-STANDARDS.md`](CODING-STANDARDS.md).
- **Added** a reusable **Close Preview & Return** button ([`resources/views/components/ui/preview-close-button.blade.php`](../resources/views/components/ui/preview-close-button.blade.php)) inside both Page and Blog preview banners ([`resources/views/page.blade.php`](../resources/views/page.blade.php), [`resources/views/blog/show.blade.php`](../resources/views/blog/show.blade.php)) and switched all admin `?preview=1` actions ([`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php), [`app/Filament/Resources/PageResource/Pages/EditPage.php`](../app/Filament/Resources/PageResource/Pages/EditPage.php), [`app/Filament/Resources/BlogPostResource.php`](../app/Filament/Resources/BlogPostResource.php), [`app/Filament/Resources/BlogPostResource/Pages/EditBlogPost.php`](../app/Filament/Resources/BlogPostResource/Pages/EditBlogPost.php)) to `target="_blank" rel="opener"` so clicking the button immediately focuses the opener admin tab and closes the preview tab.
- **Improved** Visual Page Studio tab return & auto-close behavior ([`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php), [`app/Filament/Resources/PageResource/Pages/EditPage.php`](../app/Filament/Resources/PageResource/Pages/EditPage.php), [`resources/views/filament/pages/page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php)): switched same-origin Studio launch links to `target="_blank" rel="opener"` so `window.opener` stays intact; clicking **Save** now reloads & focuses the exact opener tab and closes the Studio tab, and clicking **Detailed Editor** navigates the opener tab to the detailed editor, focuses it, and closes the Studio tab.
- **Improved** drag-and-drop placement feedback in Visual Page Studio preview ([`resources/views/page.blade.php`](../resources/views/page.blade.php), [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php)): added a live glowing drop-zone insertion bar with a floating localized badge (`إفلات أعلى: ...` / `إفلات أسفل: ...` / `إفلات هنا في نهاية الصفحة`), distinct color coding for section drops (cyan) vs inner flexible widget drops (emerald), target section/widget highlight tint, dragged-item dimming (`opacity: 0.45`), smooth edge auto-scrolling near top/bottom viewport bounds, and accurate top-half (`before`) vs bottom-half (`after`) index calculation for both sidebar drops and in-page reordering.

---

## [2026-12-15] — Visual Page Studio Parity for Tech Blog (`blog_posts`) + Permanent Automated Parity Gate

### Added & Fixed
- **Added** `blog_posts` to Visual Page Studio ([`app/Filament/Resources/PageResource/Pages/PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) and [`resources/views/filament/pages/page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php)): registered in `blockCatalog()`, `flexWidgetCatalog()`, `defaultDataForFlexWidget()`, `activeBlogCategoryOptions()`, `publishedBlogPostOptions()`, `toggleBlogPostId()`, and `toggleFlexBlogPostId()`, with dedicated visual SVG palette cards and full Customize controls (`display_mode`: latest/featured/category/selected_posts, `category_id`, multi-select `post_ids`, `limit`) for both standalone section blocks and inner flexible widgets.
- **Added** permanent parity regression test [`tests/Feature/PageStudioParityTest.php`](../tests/Feature/PageStudioParityTest.php) ensuring 100% parity between `PageBlockType::cases()` ↔ `PageStudio::blockCatalog()` and `FlexibleSectionWidgets::all()` ↔ `PageStudio::flexWidgetCatalog()`, plus Livewire rendering & insertion checks for `blog_posts`.
- **Updated** [`AGENTS.md`](../AGENTS.md) §8 to mandate Visual Page Studio parity alongside Flexible Section parity for every new content module.

---

## [2026-12-15] — Phase 9: Bilingual Tech Blog (`/blog` & `/en/blog`), Server-Side HTML Sanitizer & Cross-Selling

### Added & Wired
- **Added** Blog database schema & settings: [`database/migrations/2026_12_15_000001_create_blog_tables.php`](../database/migrations/2026_12_15_000001_create_blog_tables.php) (`blog_categories`, `blog_posts`, `blog_post_product`, `blog_post_service`), [`database/settings/2026_12_15_000112_create_blog_settings.php`](../database/settings/2026_12_15_000112_create_blog_settings.php), and [`app/Settings/BlogSettings.php`](../app/Settings/BlogSettings.php).
- **Added** models, strict XSS sanitizer & policies: [`app/Models/BlogCategory.php`](../app/Models/BlogCategory.php), [`app/Models/BlogPost.php`](../app/Models/BlogPost.php) (scheduled publishing + automatic reading time + WebP cover conversions), [`app/Services/Blog/BlogHtmlSanitizer.php`](../app/Services/Blog/BlogHtmlSanitizer.php) (`DOMDocument` allowlist + deterministic `H2`/`H3` TOC anchors), [`app/Services/Blog/BlogPublicCatalog.php`](../app/Services/Blog/BlogPublicCatalog.php), [`app/Policies/BlogCategoryPolicy.php`](../app/Policies/BlogCategoryPolicy.php), [`app/Policies/BlogPostPolicy.php`](../app/Policies/BlogPostPolicy.php), and 11 new `blog_*` / `settings.blog.manage` keys in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (96 total permissions).
- **Added** Filament 5 Blog admin group (`AdminNavigationGroup::Blog`): [`app/Filament/Resources/BlogCategoryResource.php`](../app/Filament/Resources/BlogCategoryResource.php), [`app/Filament/Resources/BlogPostResource.php`](../app/Filament/Resources/BlogPostResource.php) (RichEditor, scheduled publishing, `?preview=1`, Store/Services/Video/Playlist cross-selling), and [`app/Filament/Pages/ManageBlogSettings.php`](../app/Filament/Pages/ManageBlogSettings.php).
- **Added** bilingual public pages, SEO & full parity: `/blog` and `/blog/{slug}` in [`routes/web.php`](../routes/web.php) (with `blog` reserved from catch-all pages), [`app/Http/Controllers/BlogController.php`](../app/Http/Controllers/BlogController.php), [`resources/views/blog/index.blade.php`](../resources/views/blog/index.blade.php), [`resources/views/blog/show.blade.php`](../resources/views/blog/show.blade.php), [`resources/views/components/blog/post-card.blade.php`](../resources/views/components/blog/post-card.blade.php), `TechArticle` JSON-LD in [`app/Services/JsonLdBuilder.php`](../app/Services/JsonLdBuilder.php), [`app/Http/Controllers/SitemapController.php`](../app/Http/Controllers/SitemapController.php), [`app/Services/SiteLinkCatalog.php`](../app/Services/SiteLinkCatalog.php), `PageBlockType::BlogPosts` in [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php), and `blog_posts` widget in [`app/Filament/Blocks/FlexibleSectionWidgets.php`](../app/Filament/Blocks/FlexibleSectionWidgets.php), [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), [`resources/views/blocks/blog_posts.blade.php`](../resources/views/blocks/blog_posts.blade.php), and [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php).
- **Added** full Arabic & English translations in [`lang/ar/ui.php`](../lang/ar/ui.php) & [`lang/en/ui.php`](../lang/en/ui.php), comprehensive tests in [`tests/Feature/TechBlogTest.php`](../tests/Feature/TechBlogTest.php) + [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts), and synchronized [`docs/ROADMAP.md`](ROADMAP.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md).

---

## [2026-12-14] — Fix Playlist Episodes Reordering (UUID Keys + Move Up/Down Buttons + Drag-and-Drop)

### Fixed
- **Fixed** episode reordering in [`app/Filament/Resources/YoutubePlaylistResource.php`](../app/Filament/Resources/YoutubePlaylistResource.php) and [`app/Filament/Resources/YoutubePlaylistResource/Pages/EditYoutubePlaylist.php`](../app/Filament/Resources/YoutubePlaylistResource/Pages/EditYoutubePlaylist.php): switched `playlist_items` hydration from integer keys (`0, 1, ...`, which JavaScript/Livewire JSON re-sorts back to ascending order) to non-numeric UUID keys, prevented `LaraZeus\SpatieTranslatable`'s secondary `otherLocaleData` pass from overwriting the active reordered `pendingPlaylistItems` during save, enabled explicit `reorderableWithButtons()` alongside `reorderableWithDragAndDrop()`, and added `itemNumbers()` + dynamic `itemLabel()` episode titles.
- **Added** regression test in [`tests/Feature/VideoPlaylistsAndDiscoveryTest.php`](../tests/Feature/VideoPlaylistsAndDiscoveryTest.php) verifying non-numeric UUID keys, Filament `moveUp` button action, and `reorder` drag-and-drop action persist swapped `youtube_playlist_video.sort_order` cleanly to SQLite.

---

## [2026-12-14] — Permanent Repo-Wide Translation Integrity Gate & Phase 8b Label Fixes

### Added & Fixed
- **Added** permanent architectural test [`tests/Unit/TranslationIntegrityTest.php`](../tests/Unit/TranslationIntegrityTest.php): scans every PHP and Blade file across `app/` and `resources/views/` to verify 100% `lang/ar/ui.php` ↔ `lang/en/ui.php` key parity, non-empty values, and zero missing `ui.*` references.
- **Fixed** all missing Arabic & English translation keys caught by the new gate (`admin_title`, `admin_slug`, `admin_description`, `admin_published`, `admin_featured`, `admin_tab_media`, `admin_tab_seo`, `breadcrumb_label`) and refined playlist form/table labels (`admin_video_playlist_details_tab`, `admin_video_playlist_videos_count`) across [`app/Filament/Resources/YoutubePlaylistResource.php`](../app/Filament/Resources/YoutubePlaylistResource.php), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).
- **Extended** [`tests/Feature/VideoPlaylistsAndDiscoveryTest.php`](../tests/Feature/VideoPlaylistsAndDiscoveryTest.php) with Livewire rendering assertions (`assertDontSee('ui.admin_')`) on `ListYoutubePlaylists`, `CreateYoutubePlaylist`, and `EditYoutubePlaylist`, and documented the mandatory translation gate in [`docs/TESTING.md`](TESTING.md) and [`docs/EXPANSION-PLAN.md`](EXPANSION-PLAN.md).

---

## [2026-12-14] — Phase 8b: Saved Video Playlists & Automated Daily YouTube Channel Discovery

### Added & Extended
- **Added** saved video playlists schema & models: [`database/migrations/2026_12_14_000001_create_youtube_playlists_table.php`](../database/migrations/2026_12_14_000001_create_youtube_playlists_table.php) (`youtube_playlists` + `youtube_playlist_video`), [`app/Models/YoutubePlaylist.php`](../app/Models/YoutubePlaylist.php) (deleting a playlist never deletes underlying videos), [`app/Policies/YoutubePlaylistPolicy.php`](../app/Policies/YoutubePlaylistPolicy.php), 5 new `video_playlists.*` keys in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (85 total permissions), and [`app/Filament/Resources/YoutubePlaylistResource.php`](../app/Filament/Resources/YoutubePlaylistResource.php) with drag-and-drop episode ordering.
- **Added** bilingual public playlist routes & views: `/videos/playlists`, `/videos/playlists/{slug}`, `/en/videos/playlists`, `/en/videos/playlists/{slug}` in [`routes/web.php`](../routes/web.php), [`app/Http/Controllers/VideoController.php`](../app/Http/Controllers/VideoController.php), [`app/Services/Youtube/YoutubePublicCatalog.php`](../app/Services/Youtube/YoutubePublicCatalog.php), [`resources/views/videos/playlists.blade.php`](../resources/views/videos/playlists.blade.php), [`resources/views/videos/playlist.blade.php`](../resources/views/videos/playlist.blade.php), and [`resources/views/components/videos/playlist-card.blade.php`](../resources/views/components/videos/playlist-card.blade.php), plus `ItemList` JSON-LD and [`app/Http/Controllers/SitemapController.php`](../app/Http/Controllers/SitemapController.php) integration.
- **Wired** full parity across [`app/Services/SiteLinkCatalog.php`](../app/Services/SiteLinkCatalog.php) (`youtube_playlist`), [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php), [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), and [`resources/views/components/videos/library-content.blade.php`](../resources/views/components/videos/library-content.blade.php) (`single_playlist` & `selected_playlists` modes in both Page Builder and Flexible Section `video_library`).
- **Added** automated daily YouTube channel discovery & admin alerts: [`database/migrations/2026_12_14_000002_create_youtube_discovered_videos_table.php`](../database/migrations/2026_12_14_000002_create_youtube_discovered_videos_table.php), [`database/settings/2026_12_14_000111_add_auto_sync_to_video_settings.php`](../database/settings/2026_12_14_000111_add_auto_sync_to_video_settings.php), [`app/Enums/YoutubeDiscoveryStatus.php`](../app/Enums/YoutubeDiscoveryStatus.php), [`app/Models/YoutubeDiscoveredVideo.php`](../app/Models/YoutubeDiscoveredVideo.php), [`app/Services/Youtube/YoutubeDiscoveryService.php`](../app/Services/Youtube/YoutubeDiscoveryService.php), [`app/Console/Commands/DiscoverYoutubeVideosCommand.php`](../app/Console/Commands/DiscoverYoutubeVideosCommand.php) scheduled daily in [`routes/console.php`](../routes/console.php), extended [`app/Filament/Pages/ManageVideoSettings.php`](../app/Filament/Pages/ManageVideoSettings.php), sidebar badge + review inbox in [`app/Filament/Pages/ImportYoutubeVideos.php`](../app/Filament/Pages/ImportYoutubeVideos.php), and [`resources/views/filament/video-discovery-banner.blade.php`](../resources/views/filament/video-discovery-banner.blade.php).
- **Added** comprehensive tests in [`tests/Feature/VideoPlaylistsAndDiscoveryTest.php`](../tests/Feature/VideoPlaylistsAndDiscoveryTest.php), updated [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php) and [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts), and synchronized [`docs/ROADMAP.md`](ROADMAP.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md).

---

## [2026-12-14] — Post-Launch Expansion v2.0 Master Plan (`docs/EXPANSION-PLAN.md` — Zero Code Changes)

### Planned & Documented
- **Added** [`docs/EXPANSION-PLAN.md`](EXPANSION-PLAN.md): comprehensive Arabic owner & engineering implementation plan (with schemas, routes, guard isolation, HMAC/XSS/PDPL security controls, `SiteLinkCatalog` & `FlexibleSectionWidgets` parity rules, vertical slices, and full 7-step + Lighthouse verification gates — zero application code modified) covering:
  1. **Phase `8ب`:** Saved Video Playlists (`/videos/playlists/{slug}`) + Automated Daily YouTube Channel Discovery (`videos:discover-new`) with non-intrusive in-panel badges/alerts.
  2. **Phase `9`:** Bilingual Tech Blog (`/blog`, `/en/blog`) with server-side `BlogHtmlSanitizer`, scheduled publishing, `TechArticle` JSON-LD, and product/service/video cross-selling links.
  3. **Phase `10`:** Optional Customer Accounts (`customers` table + isolated `customer` guard, saved addresses, order history & 1-click re-order, PDPL Law `151/2020` export/erasure) alongside uninterrupted Guest Checkout.
  4. **Phase `7ج`:** Quantity-only `TechZone-POS` stock sync (`/api/v1/pos/*`, `HMAC-SHA256` + nonce replay protection, idempotent deltas, and `orders.pos_deducted_at` reserved-web-order protection).
  5. **Phase `11`:** Admin Reports & Privacy-First Analytics (`/admin/reports-center` with cookie-free/IP-free daily rollups, conversion events, isolated `reports.financial.view` profit margins, and `.xlsx`/`.csv` export).
- **Updated** [`docs/ROADMAP.md`](ROADMAP.md), [`docs/README.md`](README.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md) (Arabic & English sections) to index the planned v2.0 phases.

---

## [2026-12-14] — Full Roadmap Sign-Off (Phases 0–8 ✅) & Final Closure of `OPEN-QUESTIONS.md` (`34/34` ✅)

### Closed & Approved
- **Closed** all remaining operational/owner items (`#4`, `#5`, `#8`, `#9`, `#12`, `#24`, `#27`, `#33`) in [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md) (`34/34` resolved — distinguishing live Nginx Proxy Manager `301 www` + `1-year immutable` cache, owner-managed CMS content, and formally deferred post-launch v2 features `#12` online payment & `#33` scheduled YouTube sync).
- **Approved** Phases `7أ` (Store) and `8` (YouTube Video Library) as `✅` across [`docs/ROADMAP.md`](ROADMAP.md) and [`README.md`](../README.md) (Arabic & English sections), completing all 9 phases (`0`–`8`) of the project roadmap.

---

## [2026-12-14] — PageSpeed Insights Polish (COOP Header, Logo A11y, Stateless Sitemap/Robots) & Live Phase 6 Sign-Off

### Hardened & Polished
- **Added** `Cross-Origin-Opener-Policy: same-origin` header across both [`docker/Caddyfile`](../docker/Caddyfile) and [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) (clearing Lighthouse Trust & Safety COOP check), documented in [`docs/SECURITY.md`](SECURITY.md).
- **Improved** header & footer brand logo accessibility in [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) and [`resources/views/components/layout/footer.blade.php`](../resources/views/components/layout/footer.blade.php) by marking decorative logo icons `alt="" aria-hidden="true"` next to visible company name text (clearing Lighthouse `image-redundant-alt`), and switched the default fallback logo in [`app/Services/SiteShellData.php`](../app/Services/SiteShellData.php) from `logo.png` (`74 KB`) to the crisp Vector [`public/images/brand/logo.svg`](../public/images/brand/logo.svg) (`2.9 KB`) while keeping raster `logo.png` for Schema.org `LocalBusiness.logo` inside [`app/Services/JsonLdBuilder.php`](../app/Services/JsonLdBuilder.php).
- **Optimized** `/sitemap.xml` and `/robots.txt` in [`routes/web.php`](../routes/web.php), [`app/Http/Controllers/SitemapController.php`](../app/Http/Controllers/SitemapController.php), and [`app/Http/Controllers/RobotsController.php`](../app/Http/Controllers/RobotsController.php) to bypass session/cookie middleware (`withoutMiddleware(['web'])`) and serve `Cache-Control: public, max-age=3600` with zero `Set-Cookie` headers.
- **Updated** [`tests/Feature/SeoPrivacyAndSecurityTest.php`](../tests/Feature/SeoPrivacyAndSecurityTest.php) to assert `Cross-Origin-Opener-Policy`, public cache headers, and stateless (zero-cookie) `/sitemap.xml` and `/robots.txt` responses.
- **Closed** Phase 6 production operations in [`docs/ROADMAP.md`](ROADMAP.md) and item `#3` in [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md) following live verification of `mail.tiqniacom.com` (`MX`/`SPF`/`DKIM`/`DMARC p=quarantine`/`PTR`), Google Search Console (`392` sitemap URLs processed), nightly backup `cron` + `--restore-drill`, and `100/100/100/100` live PageSpeed Insights scores (mobile & desktop).

---

## [2026-12-14] — Automated Stack Package Update (Docker Runtime Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `dunglas/frankenphp` (`1.14.0-php8.6-alpine` → `1.14.1-php8.6-alpine`), `node` (`24.22.3` → `24.24.0`), `composer` (`2.11.2` → `2.11.3`). Automatically synchronized pinned versions across `docs/STACK.md`, `AGENTS.md`, `README.md`, `docs/FILES.md`.

---
## [2026-12-14] — Automated Stack Package Update (Safe npm Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `@axe-core/playwright` (`4.14.0` → `4.14.1`), `@fontsource-variable/cairo` (`5.3.0` → `5.3.1`), `@fontsource/ibm-plex-sans-arabic` (`5.3.0` → `5.3.1`), `@playwright/test` (`1.65.1` → `1.66.0`), `alpinejs` (`3.17.5` → `3.17.6`), `material-symbols` (`0.49.0` → `0.51.0`, verified `outlined.css` & Vite build), `vite` (`8.3.8` → `8.4.3`). Automatically synchronized pinned versions across `docs/STACK.md`, `AGENTS.md`, `README.md`.

---
## [2026-12-14] — Automated Stack Package Update (Safe Maintenance Update)

### Upgraded & Synced
- **Upgraded** via Admin Security Center: `filament/filament` (`5.12.4` → `5.12.6`), `filament/spatie-laravel-media-library-plugin` (`5.12.4` → `5.12.6`), `filament/spatie-laravel-settings-plugin` (`5.12.4` → `5.12.6`), `lara-zeus/spatie-translatable` (`2.1.3` → `2.2.3`), `larastan/larastan` (`3.15.0` → `3.16.0`), `livewire/livewire` (`4.4.9` → `4.4.12`), `pestphp/pest` (`5.3.7` → `5.4.0`), `phpoffice/phpspreadsheet` (`5.12.0` → `5.13.0`), `spatie/laravel-medialibrary` (`11.23.13` → `11.23.17`), `spatie/laravel-settings` (`3.10.2` → `3.10.3`). Automatically synchronized pinned versions across `docs/STACK.md`, `AGENTS.md`, `README.md`, `docs/FILES.md`.

---
## [2026-12-14] — 3-Layer Security & Updates Center (Composer + npm + Dockerfile Runtimes)

### Added & Upgraded
- **Added** `nodejs` + `npm` strictly inside the `dev` stage of [`Dockerfile`](../Dockerfile) (zero bytes added to `prod`), enabling safe `--package-lock-only` npm updates locally without touching Windows `node_modules`.
- **Added** [`app/Services/FrontendRuntimeAuditService.php`](../app/Services/FrontendRuntimeAuditService.php) to scan `package.json`/`package-lock.json` against `registry.npmjs.org` (advisories + direct semver updates) and pinned `Dockerfile` runtime images (`frankenphp`, `node`, `composer`) against Docker Hub tags, plus local-only super-admin-gated updaters (`applySafeNpmUpdate`, `applySafeRuntimeUpdate`) returning exact post-update rebuild instructions (`npm ci && npm run build` / `docker compose up -d --build`).
- **Extended** [`app/Services/StackDocsVersionSyncService.php`](../app/Services/StackDocsVersionSyncService.php) to synchronize Composer, npm, and Dockerfile runtime versions across `AGENTS.md`, `README.md`, `docs/STACK.md`, `docs/FILES.md`, and `docs/CHANGELOG.md` automatically.
- **Upgraded** [`app/Services/SecurityAuditService.php`](../app/Services/SecurityAuditService.php), [`app/Filament/Pages/ManageSecurityCenter.php`](../app/Filament/Pages/ManageSecurityCenter.php), [`resources/views/filament/pages/manage-security-center.blade.php`](../resources/views/filament/pages/manage-security-center.blade.php), [`resources/css/filament-admin.css`](../resources/css/filament-admin.css), `lang/ar/ui.php`, and `lang/en/ui.php` with unified 3-layer KPIs, Frontend (`npm`) & Docker Runtime cards, post-update rebuild notice banner, and local-only confirmation actions.
- **Added** [`tests/Feature/FrontendRuntimeAuditTest.php`](../tests/Feature/FrontendRuntimeAuditTest.php) and updated [`docs/SECURITY.md`](SECURITY.md) and [`docs/FILES.md`](FILES.md).

---

## [2026-12-14] — Automatic Pinned Version & CHANGELOG Sync After Local Security Center Updates

### Added
- **Added** [`app/Services/StackDocsVersionSyncService.php`](../app/Services/StackDocsVersionSyncService.php) and [`app/Console/Commands/SyncStackDocsCommand.php`](../app/Console/Commands/SyncStackDocsCommand.php) (`php artisan security:sync-stack-docs`), wired automatically into both `applySecurityUpdate()` and `applySafePackagesUpdate()` in [`app/Services/SecurityAuditService.php`](../app/Services/SecurityAuditService.php): every successful local package update from `/admin/manage-security-center` now automatically updates exact installed Composer versions across `AGENTS.md`, `README.md`, `docs/STACK.md`, and `docs/FILES.md` and prepends a dated summary entry to `docs/CHANGELOG.md` (skipped automatically during `testing` environment runs).
- **Added** [`tests/Unit/StackDocsVersionSyncServiceTest.php`](../tests/Unit/StackDocsVersionSyncServiceTest.php) and updated `lang/ar/ui.php`, `lang/en/ui.php`, [`docs/SECURITY.md`](SECURITY.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-12-14] — Local-Only Safe Package Updater in Security Center, Outdated Cache Fix & Script Permissions

### Added & Fixed
- **Added** local-only maintenance package updater (`applySafePackagesUpdate`) in [`app/Services/SecurityAuditService.php`](../app/Services/SecurityAuditService.php) and [`app/Filament/Pages/ManageSecurityCenter.php`](../app/Filament/Pages/ManageSecurityCenter.php): active super-admins in non-production environments (`APP_ENV !== 'production'`) with writable Composer files now see a confirmation-gated **"Update Safe Packages (Local)"** header action that updates all `semver-safe-update` direct packages while strictly separating `require` (`composer require`) and `require-dev` (`composer require --dev`), skipping major/breaking releases (`update-possible`), refreshing caches/Filament assets, and remaining completely hidden and blocked on production.
- **Fixed** stale/empty direct-updates list locally by tracking `outdatedChecked` in cached reports so `ensureFreshAutomaticScan()` automatically re-scans whenever a cached report skipped `composer outdated`, bumped `composer outdated` timeout to `90s` with `COMPOSER_MEMORY_LIMIT=-1`, and added `dir="ltr"` on English Composer package descriptions in [`resources/views/filament/pages/manage-security-center.blade.php`](../resources/views/filament/pages/manage-security-center.blade.php).
- **Fixed** Git executable permissions (`100755`) on `scripts/backup.sh`, `scripts/lighthouse.sh`, and `scripts/check.sh`, and updated [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md) with the live VPS path `/docker/tiqniacom` and updated [`docs/SECURITY.md`](SECURITY.md), `lang/ar/ui.php`, `lang/en/ui.php`, and [`tests/Feature/SecurityCenterTest.php`](../tests/Feature/SecurityCenterTest.php).

---

## [2026-12-13] — Enforce Nullable-Safe `UNIQUE` Constraint on `products.barcode` (`#23`)

### Added & Updated
- **Added** [`database/migrations/2026_12_13_000003_add_unique_index_to_products_barcode.php`](../database/migrations/2026_12_13_000003_add_unique_index_to_products_barcode.php) normalizing blank barcodes to `NULL` and replacing the plain `barcode` index with a nullable-safe `UNIQUE` constraint (after verifying all 164 products have 0 duplicate barcodes).
- **Updated** [`app/Models/Product.php`](../app/Models/Product.php) (`saving` hook trims and converts blank `barcode` strings to `null`) and [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) (`->unique(ignoreRecord: true)` validation).
- **Added** regression tests in [`tests/Feature/StoreComplianceAndPolicyTest.php`](../tests/Feature/StoreComplianceAndPolicyTest.php) and updated [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md) (`#23` → `✅`), [`docs/DATA-MODEL.md`](DATA-MODEL.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-12-13] — Phase 3 Progress: Closed 13 Verified Decisions in `OPEN-QUESTIONS.md`

### Updated
- **Closed** 13 owner-confirmed items (`#1`, `#2`, `#6`, `#10`, `#16`, `#20`, `#21`, `#22`, `#28`, `#30`, `#31`, `#32`, `#34`) as `✅` in [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md), leaving only live production content/credentials (`#3`, `#4`, `#5`, `#8`, `#9`, `#23`, `#24`, `#27`) and optional post-launch enhancements (`#12`, `#33`).

---

## [2026-12-13] — Phase 2: Store Legal/PDPL Compliance, Return Policy, Lighthouse Gate & Full Documentation Sync

### Added, Fixed & Reconciled
- **Added** bilingual **Return, Exchange & Warranty Policy** CMS page (`/return-policy` & `/en/return-policy`, editable from Filament Page Builder, aligned with Egyptian Consumer Protection Law No. 181 of 2018) via [`database/seeders/PageSeeder.php`](../database/seeders/PageSeeder.php), [`database/seeders/NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php), and a safe non-destructive production migration [`database/migrations/2026_12_13_000002_seed_return_policy_page_and_nav_item.php`](../database/migrations/2026_12_13_000002_seed_return_policy_page_and_nav_item.php). Linked from footer quick links and [`resources/views/checkout/show.blade.php`](../resources/views/checkout/show.blade.php) (`data-testid="checkout-return-policy-link"`, bilingual keys in `lang/ar/ui.php` and `lang/en/ui.php`).
- **Updated** Privacy Policy templates in [`database/seeders/PageSeeder.php`](../database/seeders/PageSeeder.php) to explicitly cover Store order PII under Egypt PDPL Law No. 151/2020 (24-month inquiry pruning / 36-month closed-order PII anonymization), and added [`app/Console/Commands/AnonymizeOldOrdersCommand.php`](../app/Console/Commands/AnonymizeOldOrdersCommand.php) (`orders:anonymize-old {--months=36} {--dry-run}`, scheduled monthly in [`routes/console.php`](../routes/console.php)) preserving financial totals while redacting personal contact fields on old delivered/cancelled orders. Added [`tests/Feature/StoreComplianceAndPolicyTest.php`](../tests/Feature/StoreComplianceAndPolicyTest.php) and updated [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php).
- **Added** [`scripts/lighthouse.sh`](../scripts/lighthouse.sh) and ran official Lighthouse verification across `/`, `/en`, `/shop`, `/videos`, and `/return-policy`. Fixed two real findings uncovered by Lighthouse: added screen-reader/SEO descriptive titles (`<span class="sr-only">: {{ $title }}</span>`) to `"Learn More"` links in [`resources/views/blocks/services_grid.blade.php`](../resources/views/blocks/services_grid.blade.php), [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), and [`resources/views/components/videos/library-content.blade.php`](../resources/views/components/videos/library-content.blade.php) (lifting `/en` SEO from `92` to `100`), and added an `<h2 class="sr-only">` heading above the video grid in [`resources/views/videos/index.blade.php`](../resources/views/videos/index.blade.php) (lifting `/videos` Accessibility from `98` to `100`). Verified scores: `/` (`100/100/100/100`, `631 KB`), `/en` (`95/97/100/100`, `423 KB`), `/shop` (`100/100/100/100`, `806 KB`), `/videos` (`100/100/100/100`, `600 KB`), `/return-policy` (`100/100/100/100`, `469 KB`).
- **Reconciled** all remaining documentation drift across [`docs/ROADMAP.md`](ROADMAP.md), [`docs/ARCHITECTURE.md`](ARCHITECTURE.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/SECURITY.md`](SECURITY.md), [`docs/TESTING.md`](TESTING.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md) (PHP `8.6.0`, `80` permissions, `16` Page Builder blocks, `orders.customer_email`, `users` TOTP columns, `.xlsx`/`.csv`/ZIP limits, and Phase 6/7a/8 statuses).

---

## [2026-12-13] — Production Hardening: Public CSP Cleanup, Optional Admin TOTP 2FA, Caddy/Docker Guards & Nightly Backup Script

### Added, Fixed & Hardened
- **Fixed** remaining public strict-CSP issues in [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php) (`countdown_timer` widget) and [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) (`#` placeholder menu items): removed all Alpine `x-data`/`x-show`/`x-text`/`@click.prevent` directives and inline `onclick` handlers in favor of CSP-safe vanilla JS (`initNoopLinks()`, `initCountdownTimers()`) in [`resources/js/app.js`](../resources/js/app.js). Added permanent regression tests in [`tests/Feature/SeoPrivacyAndSecurityTest.php`](../tests/Feature/SeoPrivacyAndSecurityTest.php) scanning all public Blade views to guarantee zero Alpine eval directives or inline JS handlers ever regress.
- **Hardened** production container & static edge headers:
  - [`Dockerfile`](../Dockerfile): set `ENV APP_DEBUG=false` alongside `APP_ENV=production` in the `prod` stage.
  - [`scripts/update.sh`](../scripts/update.sh): added a pre-deploy safety guard that aborts immediately if `APP_DEBUG` is enabled (`true`/`1`/`yes`/`on`) or `APP_ENV` is not `production` in the production `.env` file.
  - [`docker/Caddyfile`](../docker/Caddyfile): added `@httpsForwarded` (`X-Forwarded-Proto: https`) HSTS header across all responses (including static assets) and strict sandboxed `Content-Security-Policy` on `/storage/*` uploads.
- **Added** [`scripts/backup.sh`](../scripts/backup.sh): portable, WAL-safe atomic SQLite backup (`sqlite3 .backup` + `PRAGMA integrity_check`) + media archive (`tar -czf` excluding `.env` secrets) with `umask 077` / `chmod 700` & `600`, automatic 14-daily / 4-weekly retention rotation, and a built-in non-destructive `--restore-drill` verifier.
- **Added** optional per-admin Filament 5 TOTP 2FA & recovery codes (per owner preference):
  - Migration [`database/migrations/2026_12_13_000001_add_app_authentication_columns_to_users_table.php`](../database/migrations/2026_12_13_000001_add_app_authentication_columns_to_users_table.php) adding nullable `app_authentication_secret` and `app_authentication_recovery_codes` columns.
  - [`app/Models/User.php`](../app/Models/User.php): implemented `HasAppAuthentication` & `HasAppAuthenticationRecovery` with encrypted casts and hidden serialization.
  - [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php): enabled `->profile()` and `->multiFactorAuthentication([AppAuthentication::make()->recoverable()->brandName('Tiqnia')], isRequired: false)`.
  - Added [`tests/Feature/AdminTwoFactorAuthTest.php`](../tests/Feature/AdminTwoFactorAuthTest.php) covering optional access, `/admin/profile`, encrypted-at-rest storage, hidden serialization, TOTP/recovery code verification, and inactive-user denial.
- **Synchronized** documentation across [`README.md`](../README.md), [`docs/SECURITY.md`](SECURITY.md), [`docs/DEPLOYMENT.md`](DEPLOYMENT.md), [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-12-13] — Security Center Audit, Redesign & Laravel `13.46.0` Security Upgrade

### Upgraded, Hardened & Redesigned
- **Upgraded** `laravel/framework` from `13.43.0` to `13.46.0` (and transitive dependencies including `guzzlehttp/guzzle` via `--with-all-dependencies`) through `/admin/manage-security-center`, resolving all 20 reported advisories (`composer audit` and `php artisan security:audit` now report `0` advisories). Synchronized pinned versions across [`AGENTS.md`](../AGENTS.md), [`README.md`](../README.md), [`docs/STACK.md`](STACK.md), and [`docs/FILES.md`](FILES.md).
- **Hardened** [`app/Services/SecurityAuditService.php`](../app/Services/SecurityAuditService.php) and [`app/Filament/Pages/ManageSecurityCenter.php`](../app/Filament/Pages/ManageSecurityCenter.php): added advisory `severity` normalization, safe transitive-only vulnerability update support (`composer update <allowlisted-pkg> --with-dependencies`) when no direct package bump covers an advisory, automatic cache invalidation whenever `composer.lock` mtime changes on disk, live `posture` & `canApplyLiveUpdate` refresh on cached reads, resilient JSON extraction, and unified `manualUpdateCommand()` formatting.
- **Redesigned** [`resources/views/filament/pages/manage-security-center.blade.php`](../resources/views/filament/pages/manage-security-center.blade.php), [`resources/views/filament/security-alert-banner.blade.php`](../resources/views/filament/security-alert-banner.blade.php), and [`resources/css/filament-admin.css`](../resources/css/filament-admin.css) (`.tiqnia-sec-*` styles) to replace uncompiled Tailwind utility classes with a structured, responsive, RTL/LTR & dark/light-mode dashboard (status hero card with timestamp in both clean and alert states, 4 KPI summary cards, severity-badged advisories table, scrollable terminal log, runtime posture checks, and direct package updates list). Added bilingual strings in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php), and expanded [`tests/Feature/SecurityCenterTest.php`](../tests/Feature/SecurityCenterTest.php).

---

## [2026-12-13] — Fix CSP-Blocked Public Video Player & Redesign Admin YouTube Channel Importer

### Fixed & Upgraded
- **Fixed** public video playback on `/videos/{slug}` and inline-play video cards ([`resources/views/components/videos/player.blade.php`](../resources/views/components/videos/player.blade.php), [`resources/views/components/videos/video-card.blade.php`](../resources/views/components/videos/video-card.blade.php), [`resources/js/app.js`](../resources/js/app.js)): replaced Alpine `x-data`/`<template x-if>` expressions (which threw `EvalError` under strict public CSP without `'unsafe-eval'`, leaving an empty black box) with standard HTML poster/play-button markup and a CSP-safe vanilla JS `initVideoFacades()` handler that validates the allowlisted `https://www.youtube-nocookie.com/embed/{id}` URL and creates the `<iframe>` programmatically via `document.createElement('iframe')` on click. Also aligned card thumbnail fallback in [`app/Services/Youtube/YoutubePublicCatalog.php`](../app/Services/Youtube/YoutubePublicCatalog.php) to local `SeoMetaBuilder::DEFAULT_OG_IMAGE_PATH`.
- **Redesigned** [`resources/views/filament/pages/import-youtube-videos.blade.php`](../resources/views/filament/pages/import-youtube-videos.blade.php), [`app/Filament/Pages/ImportYoutubeVideos.php`](../app/Filament/Pages/ImportYoutubeVideos.php), and [`resources/css/filament-admin.css`](../resources/css/filament-admin.css) (`.tiqnia-yt-*` styles) to replace uncompiled Tailwind classes in Filament 5 admin with a structured, responsive, RTL/LTR & light/dark-mode workspace (2-column source picker, summary stats chips, filter pills with live counts, search & bulk actions toolbar, 16:9 thumbnail rows with duration/Short badges, status/date column, external YouTube preview links, and sticky footer bar). Added bilingual UI keys in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).
- **Updated** [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) and [`app/Services/Youtube/YoutubeUrlParser.php`](../app/Services/Youtube/YoutubeUrlParser.php) to allow official YouTube thumbnail/avatar hosts (`i.ytimg.com`, `i1..i4.ytimg.com`, `i9.ytimg.com`, `yt3.ggpht.com`, `yt3.googleusercontent.com`) strictly on admin/Livewire CSP `img-src` while keeping public `img-src 'self' data: blob:` unchanged.
- **Updated** tests in [`tests/Feature/PublicVideosAndSeoTest.php`](../tests/Feature/PublicVideosAndSeoTest.php), [`tests/Feature/YoutubeVideosAdminTest.php`](../tests/Feature/YoutubeVideosAdminTest.php), [`tests/Unit/YoutubeUrlParserTest.php`](../tests/Unit/YoutubeUrlParserTest.php), and [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts), plus [`docs/SECURITY.md`](SECURITY.md).

---

## [2026-12-02] — Automatic Rollback Added to Production Updater (`scripts/update.sh`)

### Improved & Documented
- **Upgraded** [`scripts/update.sh`](../scripts/update.sh) with automatic rollback (`rollback_update()` + `verify_container_health()`): records `previous_sha` before pulling `origin/main`, verifies both `/up` and `/` (`200|301|302`) after rebuild/migrate/optimize, and if any step fails, prints container logs, stops `app`, restores the pre-update SQLite snapshot (`db-<stamp>.sqlite` + clears WAL/SHM), resets Git to `previous_sha`, rebuilds the previous container, and verifies health.
- **Updated** [`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md) (Arabic & English) to document the automatic rollback workflow.

---

## [2026-12-02] — Filament Security Upgrade (`5.12.4`) & Admin Security Audit / Update Center

### Upgraded & Added
- **Upgraded** `filament/filament`, `filament/spatie-laravel-media-library-plugin`, and `filament/spatie-laravel-settings-plugin` from `5.11.4` to `5.12.4` (owner-approved) — resolved all `2026-11-28` Filament advisories; `composer audit` now passes with 0 advisories. Updated pinned versions in `composer.json`, `composer.lock`, [`docs/STACK.md`](STACK.md), [`AGENTS.md`](../AGENTS.md), and [`README.md`](../README.md).
- **Added** [`SecurityAuditService.php`](../app/Services/SecurityAuditService.php), [`RunSecurityAuditCommand.php`](../app/Console/Commands/RunSecurityAuditCommand.php) (`security:audit` scheduled daily in [`routes/console.php`](../routes/console.php)), [`ManageSecurityCenter.php`](../app/Filament/Pages/ManageSecurityCenter.php), [`manage-security-center.blade.php`](../resources/views/filament/pages/manage-security-center.blade.php), [`security-alert-banner.blade.php`](../resources/views/filament/security-alert-banner.blade.php) (`PanelsRenderHook::CONTENT_START`), and `AdminPermission::SecurityAuditManage` (`security.audit.manage`, 80 total permissions).
- **Added** [`tests/Feature/SecurityCenterTest.php`](../tests/Feature/SecurityCenterTest.php) and updated [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php).

---

## [2026-12-02] — Phase 8 Implemented: YouTube Video Library (Channels, Curated Importer, 3-Layer Duplicate Guard, Public `/videos`, SEO, CMS & Dropdown Integration)

### Added & Updated
- **Settings & API Control (8.1):** Added [`VideoSettings.php`](../app/Settings/VideoSettings.php) (with `youtube_api_key` encrypted via Spatie `encrypted()`), [`2026_12_02_000110_create_video_settings.php`](../database/settings/2026_12_02_000110_create_video_settings.php), [`ManageVideoSettings.php`](../app/Filament/Pages/ManageVideoSettings.php) (masked key save/preserve/clear, Test YouTube Connection button, live API vs RSS mode badge, 5-step inline guide, public library & SEO settings), `AdminNavigationGroup::Videos`, 7 granular permissions (`videos.view|create|update|delete|reorder|import`, `settings.videos.manage`) in [`AdminPermission.php`](../app/Enums/AdminPermission.php), and `youtube-api` rate limiter in [`AppServiceProvider.php`](../app/Providers/AppServiceProvider.php).
- **YouTube Services:** Added [`YoutubeUrlParser.php`](../app/Services/Youtube/YoutubeUrlParser.php), [`YoutubeRssParser.php`](../app/Services/Youtube/YoutubeRssParser.php), [`YoutubeApiClient.php`](../app/Services/Youtube/YoutubeApiClient.php) (YouTube Data API v3 paginated fetch + 30-min cache + RSS & oEmbed fallback), [`YoutubeVideoImporter.php`](../app/Services/Youtube/YoutubeVideoImporter.php) (SSRF-allowlisted local WebP downloads + duplicate-safe import & non-destructive re-sync), and [`YoutubePublicCatalog.php`](../app/Services/Youtube/YoutubePublicCatalog.php).
- **Channels, Videos, Importer & Duplicate Guard (8.2–8.4):** Added migrations & models [`YoutubeChannel.php`](../app/Models/YoutubeChannel.php) (cascade delete of child videos & all Spatie media files per owner decision #29) and [`YoutubeVideo.php`](../app/Models/YoutubeVideo.php), default-deny policies [`YoutubeChannelPolicy.php`](../app/Policies/YoutubeChannelPolicy.php) / [`YoutubeVideoPolicy.php`](../app/Policies/YoutubeVideoPolicy.php), validation rules [`UniqueYoutubeVideo.php`](../app/Rules/UniqueYoutubeVideo.php) / [`UniqueYoutubeChannel.php`](../app/Rules/UniqueYoutubeChannel.php), Filament resources [`YoutubeChannelResource.php`](../app/Filament/Resources/YoutubeChannelResource.php) / [`YoutubeVideoResource.php`](../app/Filament/Resources/YoutubeVideoResource.php) (3-layer duplicate guard with instant channel warning + edit link), and [`ImportYoutubeVideos.php`](../app/Filament/Pages/ImportYoutubeVideos.php).
- **Public Library, SEO & CMS Integration (8.5–8.7):** Added [`VideoController.php`](../app/Http/Controllers/VideoController.php) (`/videos`, `/videos/{slug}`, `/videos/channels/{slug}` in `ar`/`en`, reserving `videos` in [`routes/web.php`](../routes/web.php)), click-to-load lightweight facade player [`player.blade.php`](../resources/views/components/videos/player.blade.php), `VideoObject` & `CollectionPage` JSON-LD in [`JsonLdBuilder.php`](../app/Services/JsonLdBuilder.php), `og:video` in [`SeoMetaBuilder.php`](../app/Services/SeoMetaBuilder.php), `<video:video>` entries in [`SitemapController.php`](../app/Http/Controllers/SitemapController.php), `SiteLinkCatalog` dropdown links, Page Builder block `youtube_videos` (`PageBlockType::YoutubeVideos`), Flexible Section widget `video_library`, and [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) support.
- **Verification (8.8):** Added Pest unit/feature suites (`YoutubeUrlParserTest`, `YoutubeApiClientTest`, `ManageVideoSettingsTest`, `YoutubeVideosAdminTest`, `PublicVideosAndSeoTest`, `YoutubePageBuilderAndNavigationTest`), updated `UserPermissionsTest` & `PageBuilderTest`, and added Playwright + Axe tests for `/videos` & `/en/videos` in [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).

---

## [2026-12-02] — Phase 8 Plan Approved & Documented: YouTube Video Library (`VIDEOS-PLAN` + `ADR-0011`)

### Added & Documented
- **Added** [`docs/VIDEOS-PLAN.md`](VIDEOS-PLAN.md): Approved Arabic owner plan for Phase 8 (YouTube channel URL import fetching all videos via YouTube Data API v3 with RSS fallback, admin curation table with thumbnail/title/description import, full CRUD, 3-layer duplicate-video guard naming the owning channel and linking to edit, public `/videos`, `/videos/{slug}`, and `/videos/channels/{slug}` pages mirroring the Store pattern, CMS Pages linking via `youtube_videos` Page Builder block and `video_library` Flexible Section widget, Navigation dropdown support via `SiteLinkCatalog`, full `VideoObject` SEO & sitemap, and test gate).
- **Added** [`docs/adr/0011-youtube-video-library.md`](adr/0011-youtube-video-library.md): Architecture Decision Record for zero-dependency YouTube Data API v3 integration, encrypted API key storage in `VideoSettings`, `i.ytimg.com` thumbnail allowlist → local WebP conversions, default-deny `AdminPermission` keys, and Store-parity CMS/Navigation integration.
- **Updated** [`docs/ROADMAP.md`](ROADMAP.md) (added Phase 8 tasks 8.1–8.8 and Test Gate), [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md) (added open owner decisions #27–#34), [`docs/DATA-MODEL.md`](DATA-MODEL.md) (planned `VideoSettings`, `youtube_channels`, `youtube_videos`, and access-matrix rows), [`docs/ARCHITECTURE.md`](ARCHITECTURE.md), [`docs/SEO.md`](SEO.md), [`docs/SECURITY.md`](SECURITY.md), [`docs/FILES.md`](FILES.md), [`docs/README.md`](README.md), and [`README.md`](../README.md).
- **Recorded owner decisions (`2026-12-02`):** Full cascade deletion when deleting a channel (deletes channel + all its videos + all associated media files after confirmation), full YouTube API key management from `/admin` (`ManageVideoSettings` with encrypted save, Test Connection button, status badge, and inline guide), and working directly on `main` for Phase 8.
- *Note:* Documentation-only change per owner approval — no application code or migrations written yet.

---

## [2026-11-29] — Group 2 QA Fixes: Filament FilePond Previews, Service/Project Image Fallbacks, Inquiry Labels & Eager First-Paint Images

### Fixed & Improved
- **Fixed** Filament `FileUpload` / `SpatieMediaLibraryFileUpload` previews hanging on "Waiting / Waiting for size" by allowing `blob: data:` in `connect-src` and `blob:` in `worker-src` strictly on admin/Livewire routes inside [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) while keeping public CSP unchanged.
- **Fixed** broken image icons in [`ServiceResource.php`](../app/Filament/Resources/ServiceResource.php) and [`ProjectResource.php`](../app/Filament/Resources/ProjectResource.php) tables by adding `defaultImageUrl(asset('images/brand/logo.png'))` to `SpatieMediaLibraryImageColumn`.
- **Fixed** raw codes (`consultation`, `ar`) and `0/0/0 --:--:--` empty timestamps in [`InquiryResource.php`](../app/Filament/Resources/InquiryResource.php) with clean localized service names, Arabic/English locale labels, and formatted timestamps (`—` when unset).
- **Improved** above-the-fold first-paint image loading (`loading="eager"` + `fetchpriority="high"`) on [`shop/index.blade.php`](../resources/views/shop/index.blade.php), [`shop/show.blade.php`](../resources/views/shop/show.blade.php), [`components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php), [`components/shop/product-visual.blade.php`](../resources/views/components/shop/product-visual.blade.php), [`services/index.blade.php`](../resources/views/services/index.blade.php), and [`portfolio/index.blade.php`](../resources/views/portfolio/index.blade.php).
- **Added** feature tests in [`tests/Feature/Group2AdminAndMediaFixesTest.php`](../tests/Feature/Group2AdminAndMediaFixesTest.php).

---

## [2026-11-29] — Group 1 QA Fixes: Store Sorting, Cart Summary, Reactive Checkout, Order Tracking & Admin Order Details

### Fixed & Added
- **Fixed** `/shop?sort=price_asc` in [`ShopController.php`](../app/Http/Controllers/ShopController.php) so zero-price ("Contact for price") products appear at the end rather than ahead of the cheapest priced products.
- **Fixed** `/cart` in [`resources/views/cart/index.blade.php`](../resources/views/cart/index.blade.php) to show the accurate subtotal without prematurely adding the 15 EGP Tahta delivery fee before fulfilment selection.
- **Upgraded** `/checkout` in [`resources/views/checkout/show.blade.php`](../resources/views/checkout/show.blade.php) with reactive Alpine.js Subtotal + Delivery Fee + Total calculation when toggling Pickup vs Tahta Delivery, dynamic `:required="fulfilment === 'tahta_delivery'"` validation on the delivery address (fixing green-border false-valid state), and an optional `email` input persisted to `orders.customer_email` ([`2026_11_29_000007_add_customer_email_to_orders_table.php`](../database/migrations/2026_11_29_000007_add_customer_email_to_orders_table.php), [`Order.php`](../app/Models/Order.php), [`StoreOrderRequest.php`](../app/Http/Requests/StoreOrderRequest.php), [`CheckoutController.php`](../app/Http/Controllers/CheckoutController.php), [`OrderPlacementService.php`](../app/Services/OrderPlacementService.php)).
- **Upgraded** `/order/{reference}` in [`OrderController.php`](../app/Http/Controllers/OrderController.php) and [`resources/views/order/show.blade.php`](../resources/views/order/show.blade.php) to display customer notes and a direct pre-filled **Confirm Order via WhatsApp** button.
- **Upgraded** [`OrderResource.php`](../app/Filament/Resources/OrderResource.php) infolist to display `customer_email`, `created_at` date/time, and payment method (`Cash on Delivery`), and added regression tests in [`tests/Feature/Group1StoreCheckoutFixesTest.php`](../tests/Feature/Group1StoreCheckoutFixesTest.php).

---

## [2026-11-29] — Column-Selective Export, Table Bulk Export & Direct Popup-to-Review Import Flow

### Upgraded
- **Upgraded** [`SectionExcelService.php`](../app/Services/SectionExcelService.php) to support column-selective Excel export (`export($section, $selectedIds, $selectedColumns)`) and dynamic partial-column Excel import (`review()` / `confirm()` updating only columns present in the uploaded file without touching omitted columns).
- **Upgraded** [`SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php) and [`SectionExcelWorkspace.php`](../app/Filament/Pages/SectionExcelWorkspace.php): Export opens an instant column-picker modal (both as a header action and as a table `BulkAction` for exporting only checked rows directly from the section table), while Import opens the file-upload modal directly on the section page and redirects straight into the full-page `tiqnia-diff-shell` review workspace.
- **Wired** `SectionExcelActions::bulkExportAction()` into all 9 Filament resource tables and added partial-column export/re-import tests in [`tests/Feature/SectionExcelServiceTest.php`](../tests/Feature/SectionExcelServiceTest.php).

---

## [2026-11-29] — Full-Page Export Preview & Import Diff Comparison Workspace Across All 9 Sections

### Added & Upgraded
- **Added** dedicated full-page Filament workspace [`app/Filament/Pages/SectionExcelWorkspace.php`](../app/Filament/Pages/SectionExcelWorkspace.php) + [`resources/views/filament/pages/section-excel-workspace.blade.php`](../resources/views/filament/pages/section-excel-workspace.blade.php) matching the `ImportStoreInventory` comparison UI (filter pills `All` / `New` / `Modified` / `Unchanged` / `Errors`, instant search, bulk selection buttons, full tabular preview, field-level `Current → New` diffs, and selective confirmation).
- **Upgraded** [`app/Services/SectionExcelService.php`](../app/Services/SectionExcelService.php) with `exportPreview()` across all 9 sections (Products, Product Categories, Services, Projects, Project Categories, Pages, FAQs, Testimonials, Navigation Items) and full field-level diff & `unchanged` classification in `review()`.
- **Routed** [`SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php) and the Products/Categories export buttons in [`import-store-inventory.blade.php`](../resources/views/filament/pages/import-store-inventory.blade.php) directly to the full-page Export Preview and Import Comparison workspace.
- **Updated** [`tests/Feature/SectionExcelServiceTest.php`](../tests/Feature/SectionExcelServiceTest.php), [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-29] — Fix Import Wizard `TemporaryUploadedFile` Step Transition & Add Export Preview Modals to Store Import Hub

### Fixed
- **Fixed** 2-step section import wizard stalling between Step 1 and Step 2 in [`SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php) by reading `TemporaryUploadedFile` directly with `storeFiles(false)` and surfacing validation/parse errors via Filament notifications.
- **Wired** pre-export item preview & selection modals (`exportProductsPreview`, `exportCategoriesPreview`) into [`ImportStoreInventory.php`](../app/Filament/Pages/ImportStoreInventory.php) and [`import-store-inventory.blade.php`](../resources/views/filament/pages/import-store-inventory.blade.php).

---

## [2026-11-29] — Pre-Export & Pre-Import Selective Preview Checklists Across All Sections

### Added & Upgraded
- **Added** pre-export item preview & selective checklist modal (`searchable` + `bulkToggleable`) across **all 9 sections** (Services, Projects, Project Categories, Pages, FAQs, Testimonials, Navigation Items, Products, and Product Categories) via [`SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php), [`SectionExcelService.php`](../app/Services/SectionExcelService.php), [`StoreInventoryExcelService.php`](../app/Services/StoreInventoryExcelService.php), [`ProductCategoryExcelService.php`](../app/Services/ProductCategoryExcelService.php), [`ListProducts.php`](../app/Filament/Resources/ProductResource/Pages/ListProducts.php), and [`ListProductCategories.php`](../app/Filament/Resources/ProductCategoryResource/Pages/ListProductCategories.php).
- **Upgraded** per-section Excel import in [`SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php) and [`SectionExcelService.php`](../app/Services/SectionExcelService.php) to a 2-step Wizard (`review()` → `confirm($selectedRows)`) so admins inspect every parsed row (`New` / `Modified` / `Error`) and check/uncheck individual rows before writing to the database.
- **Added** selective export & 2-step selective import tests in [`tests/Feature/SectionExcelServiceTest.php`](../tests/Feature/SectionExcelServiceTest.php) and bilingual labels in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-29] — Phase 2 Independent Per-Section Excel Export/Import & Project SEO

### Added & Changed
- **Added** migration [`database/migrations/2026_11_29_000006_add_seo_fields_to_projects_table.php`](../database/migrations/2026_11_29_000006_add_seo_fields_to_projects_table.php) adding translatable `seo_title` and `seo_description` JSON columns to `projects` ([`app/Models/Project.php`](../app/Models/Project.php)) and wired them into [`app/Http/Controllers/PortfolioController.php`](../app/Http/Controllers/PortfolioController.php).
- **Added** [`app/Services/SectionExcelService.php`](../app/Services/SectionExcelService.php) and [`app/Filament/Support/SectionExcelActions.php`](../app/Filament/Support/SectionExcelActions.php) providing completely independent Export (`.xlsx`) and Import (`.xlsx`/`.csv`) actions with strict header validation and bilingual + SEO columns for each section: `ListServices`, `ListProjects`, `ListProjectCategories`, `ListPages` (preserves page builder blocks untouched), `ListFaqs`, `ListTestimonials`, and `ListNavigationItems`.
- **Added** feature tests in [`tests/Feature/SectionExcelServiceTest.php`](../tests/Feature/SectionExcelServiceTest.php) and updated [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-29] — Phase 1 Bulk Translation & SEO Excel for Products and Product Categories

### Added & Changed
- **Added** migration [`database/migrations/2026_11_29_000005_add_seo_fields_to_products_table.php`](../database/migrations/2026_11_29_000005_add_seo_fields_to_products_table.php) adding translatable `seo_title` and `seo_description` JSON columns to `products` ([`app/Models/Product.php`](../app/Models/Product.php)), wired into [`app/Http/Controllers/ShopController.php`](../app/Http/Controllers/ShopController.php) for Google metadata and exposed in [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php).
- **Upgraded** [`app/Services/StoreInventoryExcelService.php`](../app/Services/StoreInventoryExcelService.php) to export and import optional bilingual & SEO columns (`الاسم بالإنجليزية`, `الوصف بالعربية`, `الوصف بالإنجليزية`, `عنوان SEO بالعربية/بالإنجليزية`, `وصف SEO بالعربية/بالإنجليزية`) after the 9 POS columns, while preserving existing translations/SEO untouched when importing classic 9-column POS files.
- **Upgraded** [`app/Services/ProductCategoryExcelService.php`](../app/Services/ProductCategoryExcelService.php) to export and import `الاسم بالإنجليزية` (and optional `Slug`) alongside POS columns.
- **Added** [`tests/Feature/ProductTranslationAndSeoExcelTest.php`](../tests/Feature/ProductTranslationAndSeoExcelTest.php) and updated [`tests/Feature/StoreInventoryExcelServiceTest.php`](../tests/Feature/StoreInventoryExcelServiceTest.php), [`tests/Feature/ProductCategoryExcelServiceTest.php`](../tests/Feature/ProductCategoryExcelServiceTest.php), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-29] — Group 3 QA Fixes: Bilingual i18n, Privacy Policy, Category Labels, Stats/Footer Spacing & Public Email

### Fixed & Added
- **Added** idempotent data migration [`database/migrations/2026_11_29_000004_fix_bilingual_i18n_polish.php`](../database/migrations/2026_11_29_000004_fix_bilingual_i18n_polish.php) restoring English `/en/privacy` content when missing/Arabic, capitalizing lowercase `shop` navigation labels to `Shop`, and populating clean English display names for raw/Arabic product category slugs.
- **Added** `ProductCategory::displayName()` & `ProductCategory::humanizeEnglishName()` in [`app/Models/ProductCategory.php`](../app/Models/ProductCategory.php) and wired it into [`app/Services/StoreCatalogFilterService.php`](../app/Services/StoreCatalogFilterService.php) so `/en/shop` never displays raw category slugs.
- **Fixed** missing spacing between numeric stats and word suffixes (`6 أيام`, `24 ساعة`, `6 Days`) in [`resources/views/blocks/stats_band.blade.php`](../resources/views/blocks/stats_band.blade.php), missing space after `Working Hours:` / `ساعات العمل:` in [`resources/views/components/layout/footer.blade.php`](../resources/views/components/layout/footer.blade.php), and clipped English service select text in [`resources/views/components/contact/form.blade.php`](../resources/views/components/contact/form.blade.php).
- **Added** optional `public_email` setting ([`database/settings/2026_11_29_000109_add_public_email_to_general_settings.php`](../database/settings/2026_11_29_000109_add_public_email_to_general_settings.php), [`GeneralSettings.php`](../app/Settings/GeneralSettings.php), [`ManageGeneralSettings.php`](../app/Filament/Pages/ManageGeneralSettings.php), [`SiteShellViewModel.php`](../app/Support/SiteShellViewModel.php), [`SiteShellData.php`](../app/Services/SiteShellData.php), [`footer.blade.php`](../resources/views/components/layout/footer.blade.php)) and feature tests in [`tests/Feature/Group3I18nPolishTest.php`](../tests/Feature/Group3I18nPolishTest.php).

---

## [2026-11-29] — Map `mail.${TIQNIA_DOMAIN}` to `host-gateway` in Production Docker Compose

### Fixed
- **Fixed** `Connection refused` on production VPS when `tiqnia-app` and Mailcow share the same host (causing `mail.tiqniacom.com` to resolve to `127.0.1.1` inside the container) by adding `extra_hosts: ["mail.${TIQNIA_DOMAIN:-tiqniacom.com}:host-gateway"]` in [`compose.prod.yml`](../compose.prod.yml).

---

## [2026-11-29] — Fix PowerShell `git` CRLF Warning Terminating `scripts/check.ps1`

### Fixed
- **Fixed** `scripts/check.ps1` crashing on Windows PowerShell 5.1 with `NativeCommandError` when `git` emits `LF will be replaced by CRLF` warnings to stderr during Smart Incremental Mode / pre-push hooks by wrapping `git` calls with `-c core.autocrlf=false` and `ErrorActionPreference = 'Continue'`.
- **Fixed** `scripts/check.ps1` passing `php -d memory_limit=512M ./vendor/bin/pest` as a single quoted string to `docker compose exec` (causing `exit code 127` / `no such file or directory`); split into separate array arguments in both Smart Incremental and Full modes.

---

## [2026-11-29] — Custom Test Recipient Input & Configurable Playwright Visitor Email

### Added & Fixed
- **Added** a `test_recipient_email` modal input (pre-filled with `recipient_email`) to the `sendTestEmail` action in [`app/Filament/Pages/ManageNotificationSettings.php`](../app/Filament/Pages/ManageNotificationSettings.php) so admins can enter any real destination email when testing SMTP delivery.
- **Updated** [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts) and [`.env.example`](../.env.example) to read `E2E_VISITOR_EMAIL` (falling back to `e2e-visitor@example.com` only when unset), preventing real-SMTP `554 nullMX` bounces when Playwright runs with live SMTP enabled.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`tests/Feature/MailSettingsTest.php`](../tests/Feature/MailSettingsTest.php).

---

## [2026-11-29] — Automatic Smart Incremental Quality Gate (`scripts/check.sh` & `scripts/check.ps1`)

### Added
- **Added** automatic Smart Incremental Mode to [`scripts/check.sh`](../scripts/check.sh) and [`scripts/check.ps1`](../scripts/check.ps1): records a passed baseline (`HEAD` SHA + timestamp) in gitignored `storage/framework/testing/.check-last-passed`, and for the next 24 hours automatically scopes Pint, Larastan, Pest, Vite, Playwright, and security audits to only the files added or modified since that baseline.
- **Added** `--full` (`-Full`) to force a full 7-step repository check and `--mark-passed` (`-MarkPassed`) to record the current `HEAD` as a passed baseline immediately.

---

## [2026-11-29] — Admin Panel SMTP Email Configuration (`NotificationSettings` & `MailConfigManager`)

### Added & Changed
- **Added** settings migration [`database/settings/2026_11_29_000108_add_smtp_settings_to_notification_settings.php`](../database/settings/2026_11_29_000108_add_smtp_settings_to_notification_settings.php) and encrypted SMTP fields (`smtp_enabled`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_username`, encrypted `smtp_password`, `mail_from_address`, `mail_from_name`) to [`app/Settings/NotificationSettings.php`](../app/Settings/NotificationSettings.php).
- **Added** [`app/Services/MailConfigManager.php`](../app/Services/MailConfigManager.php) wired lazily on `mail.manager` resolution in [`app/Providers/AppServiceProvider.php`](../app/Providers/AppServiceProvider.php) (preserving 0-query warm public page hits) and invoked before sending in [`app/Services/InquirySubmissionService.php`](../app/Services/InquirySubmissionService.php), [`app/Services/OrderPlacementService.php`](../app/Services/OrderPlacementService.php), and [`app/Filament/Pages/ManageNotificationSettings.php`](../app/Filament/Pages/ManageNotificationSettings.php).
- **Upgraded** [`app/Filament/Pages/ManageNotificationSettings.php`](../app/Filament/Pages/ManageNotificationSettings.php) with a dedicated Outgoing Mail Server (SMTP) section, masked password handling (never leaked in Livewire snapshots; blank re-save preserves existing encrypted password), and immediate test email verification.
- **Added** feature tests in [`tests/Feature/MailSettingsTest.php`](../tests/Feature/MailSettingsTest.php) and bilingual labels in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php), plus updated [`docs/FILES.md`](FILES.md).

---

## [2026-11-28] — Add Resume & Step-Selection Flags to Quality Gate Scripts

### Added
- **Added** `--resume`, `--from=N`, `--only=N`, and `--help` flags to [`scripts/check.sh`](../scripts/check.sh) (plus `-Resume`, `-From`, `-Only`, `-Help` parity in [`scripts/check.ps1`](../scripts/check.ps1)) with automatic failed-step checkpointing in gitignored `storage/framework/testing/.check-last-failed-step` while keeping full 7-step execution as the safe default.

---

## [2026-11-28] — Fix Playwright Site Footer Locator for Store Blocks on Homepage

### Fixed
- **Fixed** strict-mode Playwright locator collision in [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts) (`page.locator('footer')` → `page.getByRole('contentinfo')`) when the homepage includes `<x-shop.product-card>` elements containing semantic `<article><footer>` blocks.

---

## [2026-11-28] — Raise Pest Test Runner Memory Limit to 512M

### Fixed
- **Fixed** PHP 256MB memory exhaustion during full 135+ test Pest runs (PhpSpreadsheet + Livewire suites) by invoking `php -d memory_limit=512M ./vendor/bin/pest` in [`scripts/check.sh`](../scripts/check.sh) and [`scripts/check.ps1`](../scripts/check.ps1), matching Larastan's `512M` limit.

---

## [2026-11-28] — Unified Frontend Link Catalog (`SiteLinkCatalog`), Dropdown Sub-Menus & `#` Empty Links

### Added & Changed
- **Added** [`app/Services/SiteLinkCatalog.php`](../app/Services/SiteLinkCatalog.php) indexing every public frontend destination (`core`, `page`, `product_category`, `product`, `service`, `project_category`, `project`, `anchor`, `external`, `empty`) and codified registration parity in [`AGENTS.md`](../AGENTS.md).
- **Added** migration [`database/migrations/2026_11_28_000003_add_parent_id_to_navigation_items_table.php`](../database/migrations/2026_11_28_000003_add_parent_id_to_navigation_items_table.php) and dropdown sub-menu support across [`NavigationItem.php`](../app/Models/NavigationItem.php), [`SiteShellData.php`](../app/Services/SiteShellData.php), [`SiteShellViewModel.php`](../app/Support/SiteShellViewModel.php), and [`navbar.blade.php`](../resources/views/components/layout/navbar.blade.php).
- **Upgraded** [`NavigationItemResource.php`](../app/Filament/Resources/NavigationItemResource.php) and [`ListNavigationItems.php`](../app/Filament/Resources/NavigationItemResource/Pages/ListNavigationItems.php) with Proposal B (Link Type → Site Destination picker), parent dropdown selector, location tabs, and bulk Show/Hide actions.
- **Updated** [`SafeUrlValidator.php`](../app/Services/SafeUrlValidator.php) to allow bare `#` no-navigation links, wired `SiteLinkCatalog` into [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) / [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), and updated [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-28] — Zero-Flash Soft-Refresh Studio Preview, Sidebar-to-Preview Drag & Drop & Multi-Image Media Picker

### Improved & Added
- **Accelerated** Visual Page Studio responsiveness ([`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`page.blade.php`](../resources/views/page.blade.php)): eliminated duplicate Livewire requests and replaced full iframe reloads with zero-flash `fetch()` soft-swapping of `#main-content` (preserving scroll, CSS, and fonts).
- **Added** Sidebar-to-Preview Drag & Drop (`insertBlockAt`, `insertInnerElementAt`) allowing editors to drag any block or inner widget card from the sidebar directly into the desired spot on the live preview.
- **Added** single-click OR multi-select (`Shift+Click` / `+` badge) inside the Site Media Library modal (`toggleMediaSelection`, `confirmSelectedMedia`).
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Persistent Studio Focus/Scroll & In-Preview Drag-and-Drop / Hover Controls

### Added & Fixed
- **Fixed** Visual Page Studio losing scroll position, selected widget focus, and open style panel on live updates ([`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`page.blade.php`](../resources/views/page.blade.php)): added Livewire-persisted `selectedWidgetIndex` & `openStyleWidgetIndex` state, `wire:key` stability, and `sessionStorage` scroll restoration.
- **Added** interactive in-preview floating hover toolbars (`⋮⋮` drag handle, `↑`, `↓`, `🗑` delete) and native HTML5 Drag-and-Drop reordering directly inside the preview canvas for both page sections and inner `flexible_section` widgets ([`page.blade.php`](../resources/views/page.blade.php), [`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php)).

---

## [2026-11-28] — Context-Aware Per-Element Styling Controls in Visual Page Studio

### Changed
- **Upgraded** [`PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), [`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), and [`app.css`](../resources/css/app.css) so each widget type renders only its relevant styling controls (e.g., independent Main Heading vs Eyebrow color/size for `heading`; Radius/Shadow/Padding for `image`/`youtube`; Divider color for `spacer`; Accent color for `icon_box`/`blockquote`/`progress_bars`).
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Fix Per-Element Color & Font Size Cascade Inside FlexibleSection

### Fixed
- **Fixed** per-widget custom text color and font size not overriding nested heading/paragraph utility classes in [`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php) and [`resources/css/app.css`](../resources/css/app.css) via `--w-color` / `--w-font-size` custom properties and `data-has-custom-*` cascade rules.
- **Added** `updatedSections()` live hook in [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) so color picker changes refresh the preview iframe immediately.

---

## [2026-11-28] — Per-Element Style Controls (Size, Colors, Alignment, Padding, Radius) in Visual Studio

### Added
- **Added** sanitized per-widget styling controls (`style_text_color`, `style_bg_color`, `style_font_size`, `style_align`, `style_padding`, `style_radius` + one-click `resetFlexWidgetStyle()`) across [`PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), [`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), and [`filament-admin.css`](../resources/css/filament-admin.css).
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Full Site Media Library Modal in Visual Page Studio

### Changed
- **Upgraded** [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), and [`filament-admin.css`](../resources/css/filament-admin.css): replaced the 24-item thumbnail preview with a full **Site Media Library Modal** showing all saved images across Products, Pages, and Projects/Services with live search, category filter tabs, and direct upload.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Products Table Inline Featured Toggle & Bulk Publish/Feature Actions

### Changed
- **Upgraded** [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php): converted `is_featured` («منتج مميز») into a permission-gated `ToggleColumn` alongside `is_published` («منشورة للزوار»), and added 4 bulk actions (`publishSelected`, `unpublishSelected`, `featureSelected`, `unfeatureSelected`) inside `BulkActionGroup`.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`tests/Feature/HomepageAndCustomBlocksTest.php`](../tests/Feature/HomepageAndCustomBlocksTest.php).

---

## [2026-11-28] — Studio Direct Image Uploads, Site Media Library Picker, Gallery Editor, Store Category/Product Pickers & Dark Select Contrast Fix

### Fixed & Added
- **Added** direct image upload (`WithFileUploads`) and a visual **Site Media Library** thumbnail picker (`siteMediaLibrary()`) inside [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) and [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php) for both `media_gallery` blocks and `flexible_section` `image` widgets.
- **Added** missing `category_id` dropdown and multi-product checkbox picker (`selected_ids`) inside `store_products` and `store_widget` in [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), and changed default store block mode to `all` so all published products display immediately.
- **Fixed** dark `<select>` / `<option>` contrast in [`filament-admin.css`](../resources/css/filament-admin.css) via explicit `color-scheme: dark` and dark option background/foreground rules.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Complete Inline Content Editors for All 19 Flexible Section Widgets Inside PageStudio

### Added & Changed
- **Expanded** [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php) and [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php) so all **19** inner content widgets (Heading, Rich Text, Image, YouTube Video, CTA Buttons with Add/Remove, Icon Box, Alert Banner, Countdown Timer, Progress Bars with Add/Remove, Blockquote, Quick-Buy Product selector, Divider/Spacer, Store Products with category/limit, Services, Portfolio, Testimonials, FAQs, Map & Contact, and Custom Library Block) can be inserted from the **Blocks → Inner Content** grid and fully edited live inside the **Customize** tab.

---

## [2026-11-28] — Odoo-Faithful Dark 3-Column Visual Studio UI

### Changed
- **Redesigned** [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), and [`filament-admin.css`](../resources/css/filament-admin.css) to match Odoo's full-height (`100vh`) dark edge-to-edge sidebar (`#23262b`), top action bar (`Save`/`Discard`/mobile/undo/redo), 3-column SVG thumbnail cards grouped into **Categories (Sections)** and **Inner Content** (clicking any inner element inserts directly into the active Flexible Section), and dark compact **Theme** controls.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-28] — Dedicated Full-Screen Visual Page Studio Tab & Navigation Lock

### Changed
- **Upgraded** [`PageResource.php`](../app/Filament/Resources/PageResource.php), [`EditPage.php`](../app/Filament/Resources/PageResource/Pages/EditPage.php), [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`page.blade.php`](../resources/views/page.blade.php), and [`filament-admin.css`](../resources/css/filament-admin.css):
  - Visual Page Studio now opens in a dedicated new browser tab in full-screen distraction-free mode (Filament sidebar/topbar/header hidden).
  - Preview iframe locks all link clicks and form submissions so editors stay strictly on the selected page.
  - Clicking **Save Page** saves changes and automatically closes the studio tab (with fallback redirect to `EditPage?tab=builder`).
  - Clicking **Detailed Editor** navigates directly to `EditPage` on the **Page Builder** tab (`?tab=builder`).

---

## [2026-11-28] — Interactive Flexible Section Widget Controls Inside Visual Page Studio

### Fixed & Improved
- **Fixed** newly added `flexible_section` blocks appearing empty in [`PageStudio`](../app/Filament/Resources/PageResource/Pages/PageStudio.php): new flexible sections now seed a starter `heading` widget immediately, and empty flexible sections show a clear dashed placeholder inside studio preview mode ([`flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php), [`page.blade.php`](../resources/views/page.blade.php)).
- **Added** inline inner-widget controls inside the Page Studio **Customize** tab ([`page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), [`PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php)): add 12 widget types directly inside the studio, switch element widths (`100%` / `50%` / `33%` / `25%`), reorder, delete, and live-edit text/URLs with instant preview refresh.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), and [`tests/Feature/PageStudioAndThemeEngineTest.php`](../tests/Feature/PageStudioAndThemeEngineTest.php).

---

## [2026-11-28] — Phase 3 Extra Atomic Widgets in FlexibleSection

### Added
- **Added** 5 additional Odoo-inspired atomic widgets to [`app/Filament/Blocks/FlexibleSectionWidgets.php`](../app/Filament/Blocks/FlexibleSectionWidgets.php), [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), and [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php):
  - `alert_banner` (`info` / `success` / `warning` / `promo`)
  - `countdown_timer` (Alpine.js live countdown timer with `Days / Hours / Mins / Secs`)
  - `progress_bars` (percentage bars with clamped `0–100%` width)
  - `blockquote` (styled RTL/LTR logical border quote)
  - `quick_buy_product` (single-product quick-buy card with Add-to-Cart + WhatsApp)
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), [`tests/Feature/HomepageAndCustomBlocksTest.php`](../tests/Feature/HomepageAndCustomBlocksTest.php), and [`README.md`](../README.md).

---

## [2026-11-28] — Odoo-Style Theme Engine & Visual Page Studio (Phases 1 & 2)

### Added
- **Added** settings migration [`database/settings/2026_11_28_000107_add_odoo_theme_controls_to_theme_settings.php`](../database/settings/2026_11_28_000107_add_odoo_theme_controls_to_theme_settings.php) expanding [`app/Settings/ThemeSettings.php`](../app/Settings/ThemeSettings.php) and [`app/Services/ThemeCssGenerator.php`](../app/Services/ThemeCssGenerator.php) with 5 one-click color presets (`presets()`), `page_layout` (`full`/`boxed`), `body_font_size`, `body_line_height`, `heading_font_family`, `heading_scale`, `button_style`, `button_radius`, `link_style`, `input_border_width`, `input_radius`, `success_color`, and `error_color`.
- **Added** Visual Page Studio ([`app/Filament/Resources/PageResource/Pages/PageStudio.php`](../app/Filament/Resources/PageResource/Pages/PageStudio.php), [`resources/views/filament/pages/page-studio.blade.php`](../resources/views/filament/pages/page-studio.blade.php), and [`app/Http/Controllers/PageStudioPreviewController.php`](../app/Http/Controllers/PageStudioPreviewController.php)): split-screen live preview (`1440px` Desktop / `390px` Mobile), click-to-select sections inside the preview iframe, 3 Odoo-style sidebar tabs (`Blocks`, `Customize`, `Theme`), `Undo`/`Redo` history stack, `Discard`/`Save`, and bilingual (`ar`/`en`) switching.
- **Added** Pest tests in [`tests/Feature/PageStudioAndThemeEngineTest.php`](../tests/Feature/PageStudioAndThemeEngineTest.php).

### Changed
- **Upgraded** [`app/Filament/Pages/ManageThemeSettings.php`](../app/Filament/Pages/ManageThemeSettings.php), [`resources/css/app.css`](../resources/css/app.css), [`resources/css/filament-admin.css`](../resources/css/filament-admin.css), [`resources/views/page.blade.php`](../resources/views/page.blade.php), [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php), [`app/Filament/Resources/PageResource/Pages/EditPage.php`](../app/Filament/Resources/PageResource/Pages/EditPage.php), and [`routes/web.php`](../routes/web.php).
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md).
- **Pending (Phase 3)**: Optional extra atomic widgets inside `FlexibleSectionWidgets` (Alert banner, Countdown timer, Progress bar, Blockquote, Quick Add-to-Cart button).

---

## [2026-11-28] — Flexible Section Builder (`flexible_section`) & Clean 3-Tab Page Editor

### Added
- **Added** [`app/Filament/Blocks/FlexibleSectionWidgets.php`](../app/Filament/Blocks/FlexibleSectionWidgets.php), `PageBlockType::FlexibleSection` in [`app/Enums/PageBlockType.php`](../app/Enums/PageBlockType.php), and [`resources/views/blocks/flexible_section.blade.php`](../resources/views/blocks/flexible_section.blade.php): a 12-column responsive WordPress-style free element builder (`100%` / `50%` / `33%` / `25%` per element) containing 8 design widgets (`heading`, `rich_text`, `image`, `youtube` via `youtube-nocookie.com`, `buttons`, `icon_box`, `spacer`, and Super-Admin `safe_html` sanitized with `Str::sanitizeHtml()`) plus 7 live site-module widgets (`store_widget`, `services_widget`, `portfolio_widget`, `testimonials_widget`, `faqs_widget`, `map_contact_widget`, `custom_library_block`).
- **Added** CSP `frame-src` allowance for `https://www.youtube-nocookie.com` and `https://www.youtube.com` in [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php).
- **Added** mandatory architectural rule in [`AGENTS.md`](../AGENTS.md) and [`docs/ARCHITECTURE.md`](ARCHITECTURE.md): any new public site module must register a widget inside `FlexibleSectionWidgets`.

### Changed
- **Redesigned** [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php) and [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php) into 3 clean, low-clutter tabs (`Page Settings`, `Page Builder`, `SEO`) with 2-column icon block pickers, collapsed-by-default blocks, and live dynamic section summary labels.
- **Updated** [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php), [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), [`tests/Feature/PageBuilderTest.php`](../tests/Feature/PageBuilderTest.php), [`tests/Feature/HomepageAndCustomBlocksTest.php`](../tests/Feature/HomepageAndCustomBlocksTest.php), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-28] — Inline Table Column Toggles (`is_homepage`, `is_system`) & Flexible Manual Selection Across Page Builder Blocks

### Changed
- **Upgraded** [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php): replaced the separate `set_as_homepage` row action button with a direct clickable `is_homepage` icon column in the Pages table, and made the `is_system` («صفحة أساسية») icon column directly clickable in the table for Super Admins (`is_super_admin`) only.
- **Enhanced** [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php) and [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php) to support manual multi-select item picking (`selected_ids`) across `store_products` (`product_ids`), `services_grid` (`service_ids`), `featured_portfolio` (`project_ids` + `category_id`), `testimonials` (`testimonial_ids`), and `faq_accordion` (`faq_ids`), preserving selected order.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), [`tests/Feature/HomepageAndCustomBlocksTest.php`](../tests/Feature/HomepageAndCustomBlocksTest.php), [`docs/DATA-MODEL.md`](DATA-MODEL.md), and [`README.md`](../README.md).

---

## [2026-11-28] — Dynamic Homepage Selection, Super-Admin System Page Control, Store Products Block & Custom Blocks Manager

### Added
- **Added** migration [`database/migrations/2026_11_28_000001_add_is_homepage_to_pages_table.php`](../database/migrations/2026_11_28_000001_add_is_homepage_to_pages_table.php) adding indexed `is_homepage` boolean to `pages` (backfilling `slug = 'home'` to `true`).
- **Added** migration [`database/migrations/2026_11_28_000002_create_content_blocks_table.php`](../database/migrations/2026_11_28_000002_create_content_blocks_table.php), translatable model [`app/Models/ContentBlock.php`](../app/Models/ContentBlock.php), policy [`app/Policies/ContentBlockPolicy.php`](../app/Policies/ContentBlockPolicy.php), 5 granular RBAC permissions in [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (`content_blocks.*`, bringing total permissions to 72), and Filament resource [`app/Filament/Resources/ContentBlockResource.php`](../app/Filament/Resources/ContentBlockResource.php) (`ListContentBlocks`, `CreateContentBlock`, `EditContentBlock`) for creating, editing, disabling (`is_active`), sorting, and deleting reusable custom blocks.
- **Added** two new Page Builder block types in [`app/Enums/PageBlockType.php`](../app/Enums/PageBlockType.php), [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php), and [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php):
  - `store_products` ([`resources/views/blocks/store_products.blade.php`](../resources/views/blocks/store_products.blade.php)): embeds live published store products (`featured`, `all`, or specific `category`) reusing `<x-shop.product-card>`, optional quick category bar, and full-store link.
  - `custom_block` ([`resources/views/blocks/custom_block.blade.php`](../resources/views/blocks/custom_block.blade.php)): references any active `ContentBlock` from the Custom Blocks library with 5 responsive RTL/LTR layouts (`text_only`, `split_start`, `split_end`, `centered_banner`, `cards_grid`); disabling or deleting a block in the library automatically hides it from all pages without errors.
- **Added** Pest feature test suite [`tests/Feature/HomepageAndCustomBlocksTest.php`](../tests/Feature/HomepageAndCustomBlocksTest.php).

### Changed
- **Upgraded** [`app/Models/Page.php`](../app/Models/Page.php), [`app/Policies/PagePolicy.php`](../app/Policies/PagePolicy.php), [`app/Http/Controllers/HomeController.php`](../app/Http/Controllers/HomeController.php), [`app/Http/Controllers/PageController.php`](../app/Http/Controllers/PageController.php), [`app/Http/Controllers/SitemapController.php`](../app/Http/Controllers/SitemapController.php), [`database/seeders/PageSeeder.php`](../database/seeders/PageSeeder.php), and [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php) (`CreatePage`, `EditPage`):
  - Admins can designate any page in the Pages section as the website homepage (`/` and `/en`) via table action or form toggle; only one page can be homepage at a time, it is automatically published, protected from deletion/unpublishing, and its `/{slug}` URL issues a 301 redirect to `/`.
  - Protected `is_system` («صفحة أساسية») flag can now be toggled **exclusively by Super Admins** (`is_super_admin`), with both UI gating and server-side stripping for non-super-admins.
- **Updated** [`lang/ar/ui.php`](../lang/ar/ui.php), [`lang/en/ui.php`](../lang/en/ui.php), [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php), [`README.md`](../README.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-26] — Storefront Redesign, Smart Faceted Filters, Storefront Command Center, Visual Admin Tables & Cart Redesign

### Added
- **Added** interactive in-page product image gallery & native `<dialog closedby="any">` fullscreen lightbox on `/shop/{slug}` ([`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php), [`app/Http/Controllers/ShopController.php`](../app/Http/Controllers/ShopController.php), [`resources/js/app.js`](../resources/js/app.js), [`resources/css/app.css`](../resources/css/app.css)): clicking any gallery thumbnail swaps the main hero photo right in place (zero new browser tabs), with inline Prev/Next buttons, slide counter, keyboard arrow navigation (RTL/LTR aware), touch swipe, and fullscreen zoom modal.
- **Added** interactive side-by-side **ZIP Image Import Preview & Diff Comparison** in [`app/Services/StoreMediaZipService.php`](../app/Services/StoreMediaZipService.php), [`app/Filament/Pages/ImportStoreInventory.php`](../app/Filament/Pages/ImportStoreInventory.php), and [`resources/views/filament/pages/import-store-inventory.blade.php`](../resources/views/filament/pages/import-store-inventory.blade.php): when importing product or category ZIP archives without "replace immediately", stages images privately and opens a filterable/searchable visual diff table comparing Current Photo vs New ZIP Photo (`بدون صورة` / `موجود مسبقاً` / `أخطاء`) with row checkboxes, Select New Only / Select All Valid / Clear Selection, optional replace toggle, single-use confirmation token, and automatic staging cleanup.
- **Added** self-hosted full **Google Material Symbols Outlined** library (`material-symbols@0.49.0`, 3,945 verified icons, owner-approved 26 Nov 2026) via [`resources/data/material-symbols.php`](../resources/data/material-symbols.php), [`app/Services/MaterialSymbolCatalog.php`](../app/Services/MaterialSymbolCatalog.php), and standalone Vite stylesheet [`resources/css/material-symbols.css`](../resources/css/material-symbols.css). Admin pickers in [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php), [`app/Filament/Resources/ProductCategoryResource.php`](../app/Filament/Resources/ProductCategoryResource.php), and [`app/Filament/Pages/ManageStoreSettings.php`](../app/Filament/Pages/ManageStoreSettings.php) search all 3,945+ icons live with visual previews, while public pages load `material-symbols.css` strictly **on-demand** only when a rendered product, category, or trust badge uses an extended symbol beyond the built-in inline SVGs (zero extra payload on core pages).
- **Added** [`app/Services/ProductPlaceholderResolver.php`](../app/Services/ProductPlaceholderResolver.php) and [`resources/views/components/shop/product-visual.blade.php`](../resources/views/components/shop/product-visual.blade.php) providing 37 curated category/device archetypes (17 bespoke multi-layer vector illustrations + 20 tech icons) plus full fallback support for all 3,945+ verified Google Material Symbols (`illustrated` vs `minimal_icon` styles and `thumb` cart variant) shown automatically on `/shop` cards, `/shop/{slug}`, and `/cart` whenever a product has no uploaded cover photo yet.
- **Added** [`app/Services/StoreCatalogFilterService.php`](../app/Services/StoreCatalogFilterService.php) providing smart multi-word bilingual search (covering `name`, `description`, `barcode`/SKU, and category names with cross-language brand & spec aliases), automatic brand/company detection across 32 hardware/CCTV brands (including real POS Arabic/English spelling variants), dynamic category-scoped brand counts, model/specification filtering (`?model=`) with quick-spec chips, EGP price range filtering (`?min_price=`/`?max_price=`) with customizable presets, availability & featured toggles (`?in_stock=1`, `?featured=1`), and one-click removable active filter chips.
- **Added** reusable storefront Blade components [`resources/views/components/shop/product-card.blade.php`](../resources/views/components/shop/product-card.blade.php) (stretched-link interactive card supporting `elevated`, `bordered`, and `compact` card styles and configurable badges) and [`resources/views/components/shop/filter-form.blade.php`](../resources/views/components/shop/filter-form.blade.php) (dynamically ordered, toggleable, collapsible native `<details>` filter accordions driven by `StoreSettings`).
- **Added** migration [`database/migrations/2026_11_26_000001_add_placeholder_icon_to_store_tables.php`](../database/migrations/2026_11_26_000001_add_placeholder_icon_to_store_tables.php) adding nullable `placeholder_icon` to `product_categories` and `products`, plus `Spatie Media Library` default `cover` image support (`WebP` conversions) on [`app/Models/ProductCategory.php`](../app/Models/ProductCategory.php) with priority fallback (`Product cover/gallery → Category cover → Product Material icon → Category Material icon → Auto-detect`).
- **Added** settings migration [`database/settings/2026_11_26_000106_add_storefront_controls_to_store_settings.php`](../database/settings/2026_11_26_000106_add_storefront_controls_to_store_settings.php) extending [`app/Settings/StoreSettings.php`](../app/Settings/StoreSettings.php) with 24 storefront customization properties (cart & WhatsApp toggles, hero banner/title/subtitle/badge/search/category strip/hide-empty-categories, editable/reorderable trust badges, filter sidebar toggle & logical `start`/`end` position, reorderable/toggleable/renamable `filter_blocks`, customizable `price_presets`, pagination `12|24|36|48`, desktop columns `2|3|4`, default sort, card style `elevated|bordered|compact`, placeholder style `illustrated|minimal_icon`, card badge visibility, and related products toggle).
- **Added** Filament table visual preview cell [`resources/views/filament/tables/columns/store-visual-cell.blade.php`](../resources/views/filament/tables/columns/store-visual-cell.blade.php) displaying each product's and category's resolved visual (uploaded photo thumbnail with green badge, inherited category cover with sky badge, or dashed Material icon tile) plus a `has_image` `TernaryFilter` in both [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) and [`app/Filament/Resources/ProductCategoryResource.php`](../app/Filament/Resources/ProductCategoryResource.php).
- **Added** `POST /cart/clear` & `POST /en/cart/clear` routes (`CartController::clear()`) and an accessible native `<dialog closedby="any">` confirmation modal (`#cart-clear-dialog`, safe Cancel button focused by default) to clear the entire shopping cart safely.
- **Added** [`app/Services/StoreMediaZipService.php`](../app/Services/StoreMediaZipService.php) and Card 3 in [`app/Filament/Pages/ImportStoreInventory.php`](../app/Filament/Pages/ImportStoreInventory.php) / [`resources/views/filament/pages/import-store-inventory.blade.php`](../resources/views/filament/pages/import-store-inventory.blade.php) for secure bulk `.zip` image import (matching product SKU/slug including `_1`/`_2` gallery suffixes — first image into `cover`, extra images into `images` — and category slug/name, with zip-bomb, path-traversal, and real MIME checks) and full store image `.zip` export.
- **Added** unit, feature, and Playwright/Axe test coverage in [`tests/Unit/StoreCatalogFilterAndPlaceholderTest.php`](../tests/Unit/StoreCatalogFilterAndPlaceholderTest.php), [`tests/Feature/StoreTest.php`](../tests/Feature/StoreTest.php), [`tests/Feature/StoreMediaAndPlaceholderTest.php`](../tests/Feature/StoreMediaAndPlaceholderTest.php), and [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).

### Fixed
- **Fixed** Material icons not appearing in Filament Products & Product Categories tables ([`store-visual-cell.blade.php`](../resources/views/filament/tables/columns/store-visual-cell.blade.php), [`filament-admin.css`](../resources/css/filament-admin.css), [`material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php)): replaced uncompiled Tailwind classes with dedicated `.tiqnia-admin-visual-*` admin CSS classes and explicit `width="20" height="20"` SVG attributes so both inline SVGs and extended Material Symbols render crisply in light & dark modes.
- **Fixed** bulk store image `.zip` uploads larger than 10–12 MB hanging at 100% in Livewire/FilePond: raised PHP `upload_max_filesize=55M`, `post_max_size=64M`, and `max_execution_time=180` in [`Dockerfile`](../Dockerfile), published [`config/livewire.php`](../config/livewire.php) with `temporary_file_upload.rules => ['required', 'file', 'max:56320']` and `max_upload_time => 10`, added `application/x-zip` MIME support in [`ImportStoreInventory.php`](../app/Filament/Pages/ImportStoreInventory.php), and enhanced [`StoreMediaZipService.php`](../app/Services/StoreMediaZipService.php) to respect `products/` vs `categories/` folders cleanly when re-importing exported store image archives.

### Security
- **Patched** transitive Symfony packages in [`composer.lock`](../composer.lock) (`symfony/mailer` `8.1.10 → 8.1.12`, `symfony/routing` `8.1.11 → 8.1.12`, `symfony/html-sanitizer` `8.1.11 → 8.1.12`, `symfony/http-kernel` `8.1.11 → 8.1.12`, `symfony/http-foundation` `8.1.11 → 8.1.12`), resolving `CVE-2026-133755`, `CVE-2026-133746`, `CVE-2026-133754`, `CVE-2026-133756`, and `CVE-2026-133743` (`composer audit` and `npm audit` both report `0` vulnerabilities).

### Changed
- **Split** product media in [`app/Models/Product.php`](../app/Models/Product.php) and [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) into a dedicated **Primary Cover (`cover`, `singleFile`)** field and a separate reorderable **Additional Gallery (`images`, up to 8)** field, with `galleryImages()` avoiding cover duplication on `/shop/{slug}` while maintaining seamless fallback to legacy `images` uploads.
- **Upgraded** [`app/Filament/Pages/ManageStoreSettings.php`](../app/Filament/Pages/ManageStoreSettings.php) into a 4-tab Storefront Command Center (Operations, Hero & Categories, Filters & Price Presets, Grid & Card Style) with visible Up/Down reorder buttons (`reorderableWithButtons()`), drag-and-drop handles, dynamic item labels, and live 3,945-icon Material Symbols search for trust badges.
- **Wired** `StoreSettings::$enable_cart` into [`app/Support/SiteShellViewModel.php`](../app/Support/SiteShellViewModel.php), [`app/Services/SiteShellData.php`](../app/Services/SiteShellData.php), and [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) so disabling the shopping cart hides the top navigation bar cart icon site-wide alongside product Add-to-Cart buttons.
- **Refined** [`resources/views/filament/tables/columns/store-visual-cell.blade.php`](../resources/views/filament/tables/columns/store-visual-cell.blade.php) to show only the clean visual thumbnail / Material icon tile with hover tooltip (no text labels under or beside the image).
- **Redesigned** [`resources/views/cart/index.blade.php`](../resources/views/cart/index.blade.php), [`app/Http/Controllers/CartController.php`](../app/Http/Controllers/CartController.php), and [`app/Services/CartService.php`](../app/Services/CartService.php) into an attractive two-column cart layout with resolved product/placeholder thumbnails, `+/-` quantity steppers, sticky order summary (item count, subtotal, Tahta delivery fee, estimated total, checkout & WhatsApp CTAs, trust highlights), per-item delete button, clear-entire-cart modal confirmation, and rich empty state.
- **Redesigned** [`resources/views/shop/index.blade.php`](../resources/views/shop/index.blade.php) with a configurable brand-gradient hero, live search bar, editable trust badges, icon-enriched category discovery bar with live product counts, sticky desktop filter sidebar (`start` or `end`), native `<dialog closedby="any">` mobile filter drawer (with Safari pointer-outside fallback and `overscroll-behavior: contain`), instant zero-button live filtering (`fetch()` + `history.pushState` + `popstate` + debounced inputs + live mobile result counter), active filter chips, auto-submitting sort dropdown, and friendly empty state.
- **Upgraded** [`resources/views/shop/show.blade.php`](../resources/views/shop/show.blade.php) and [`app/Http/Controllers/ShopController.php`](../app/Http/Controllers/ShopController.php) to render category-aware hero placeholders when no cover image exists, non-duplicated gallery images, clickable brand and category filter badges, SKU pill, trust highlights, and a configurable 4-card related products section.
- **Extended** [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) (+24 additional verified self-hosted Google Material Symbols Outlined paths), [`resources/css/app.css`](../resources/css/app.css) (`.tiqnia-confirm-dialog` & `.tiqnia-filter-drawer`), [`resources/js/app.js`](../resources/js/app.js) (`initShopStorefront()` & `initCartInteractions()`), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).
- **Updated** [`README.md`](../README.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/ROADMAP.md`](ROADMAP.md), and [`docs/FILES.md`](FILES.md).

---

## [2026-11-25] — Progressive Web App (PWA) Support & Hand-Crafted Vector Logo

### Added
- **Crafted** master vector logo [`design/brand/logo.svg`](../design/brand/logo.svg) (copied to [`public/images/brand/logo.svg`](../public/images/brand/logo.svg)) matching the exact Tiqnia emblem curves and brand gradients (`#3E4094 → #1387C1` & `#E61C74 → #F6B2D2`), and regenerated high-DPI transparent [`public/images/brand/logo.png`](../public/images/brand/logo.png) (`512×512`), [`public/images/brand/favicon.png`](../public/images/brand/favicon.png) (`256×256`), multi-size [`public/favicon.ico`](../public/favicon.ico) (`16/32/48px`), and dedicated PWA icons under `public/images/pwa/` (`icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`, `apple-touch-icon.png`).
- **Added** Spatie settings class [`app/Settings/PwaSettings.php`](../app/Settings/PwaSettings.php), migration [`database/settings/2026_11_25_000105_create_pwa_settings.php`](../database/settings/2026_11_25_000105_create_pwa_settings.php), permission `AdminPermission::SettingsPwaManage` (`settings.pwa.manage`, bringing total granular permissions to 67), and Filament settings page [`app/Filament/Pages/ManagePwaSettings.php`](../app/Filament/Pages/ManagePwaSettings.php) to toggle PWA, install button visibility, `/admin` PWA support, display mode, localized app/short names, descriptions, and optional Hex theme/background colors.
- **Added** [`app/Services/PwaManifestBuilder.php`](../app/Services/PwaManifestBuilder.php) and [`app/Http/Controllers/PwaManifestController.php`](../app/Http/Controllers/PwaManifestController.php) serving bilingual dynamic manifests at `/manifest.webmanifest` (`ar` RTL) and `/en/manifest.webmanifest` (`en` LTR) with stable `id: "/"`, `scope: "/"`, validated Hex colors, icons, and 3 localized app shortcuts.
- **Added** [`app/Http/Controllers/OfflineController.php`](../app/Http/Controllers/OfflineController.php) and [`resources/views/offline.blade.php`](../resources/views/offline.blade.php) serving bilingual `noindex` offline fallback pages (`/offline`, `/en/offline`) with direct phone/address details and retry button.
- **Added** zero-dependency Service Worker [`public/sw.js`](../public/sw.js) with strict safety boundaries (never caches non-GET requests, `/admin`, `/livewire`, `/cart`, `/checkout`, `/order/*`, or `/contact`; Network-Only + offline fallback for admin & sensitive routes; Network-First for public read-only pages; Cache-First for immutable `/build/*` assets; Stale-While-Revalidate for brand/PWA/Filament static assets).
- **Added** Filament admin panel PWA integration via [`resources/views/filament/pwa-head.blade.php`](../resources/views/filament/pwa-head.blade.php) and [`resources/views/filament/topbar-pwa-install.blade.php`](../resources/views/filament/topbar-pwa-install.blade.php) hooked in [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php).
- **Added** Pest feature & permission tests in [`tests/Feature/PwaTest.php`](../tests/Feature/PwaTest.php) and Playwright/Axe PWA E2E checks in [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).

### Changed
- **Updated** [`app/Support/SiteShellViewModel.php`](../app/Support/SiteShellViewModel.php), [`app/Services/SiteShellData.php`](../app/Services/SiteShellData.php), [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php), [`resources/views/components/layout/navbar.blade.php`](../resources/views/components/layout/navbar.blade.php), [`resources/views/components/layout/footer.blade.php`](../resources/views/components/layout/footer.blade.php), [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) (`download`, `refresh`, `wifi_off`), and [`resources/js/app.js`](../resources/js/app.js) (`initPwa()` using Web Install API `navigator.install()` with single-use `beforeinstallprompt` fallback and `aria-disabled` focus preservation).
- **Updated** [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) (`worker-src 'self'`, `manifest-src 'self'`, and `noindex` on `/offline` & `/en/offline`), [`docker/Caddyfile`](../docker/Caddyfile) (`Cache-Control: no-cache` & `Service-Worker-Allowed: /` on `/sw.js`), [`routes/web.php`](../routes/web.php), [`config/settings.php`](../config/settings.php), [`lang/ar/ui.php`](../lang/ar/ui.php), and [`lang/en/ui.php`](../lang/en/ui.php).
- **Resolved** open question #7 in [`docs/OPEN-QUESTIONS.md`](OPEN-QUESTIONS.md) (vector `.svg` logo created) and updated [`design/brand/README.md`](../design/brand/README.md), [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/FILES.md`](FILES.md), [`docs/ROADMAP.md`](ROADMAP.md), and [`README.md`](../README.md).

---

## [2026-11-25] — Admin User Management & Granular Per-User Permissions (RBAC)

### Added
- **Documented** architectural decision in [`docs/adr/0010-user-management-and-granular-permissions.md`](adr/0010-user-management-and-granular-permissions.md) and updated [`docs/DATA-MODEL.md`](DATA-MODEL.md), [`docs/SECURITY.md`](SECURITY.md), [`docs/ROADMAP.md`](ROADMAP.md), [`docs/FILES.md`](FILES.md), and [`README.md`](../README.md) prior to implementation.
- **Added** migration [`database/migrations/2026_11_25_000002_add_access_control_to_users_table.php`](../database/migrations/2026_11_25_000002_add_access_control_to_users_table.php) adding `is_active`, `is_super_admin` (backfilling existing accounts to `true`), and `permissions` (JSON) to `users`.
- **Added** closed permission catalog [`app/Enums/AdminPermission.php`](../app/Enums/AdminPermission.php) (66 granular permissions across 13 module groups + 4 quick role presets) and permission helpers on [`app/Models/User.php`](../app/Models/User.php).
- **Added** [`app/Policies/UserPolicy.php`](../app/Policies/UserPolicy.php) and Filament [`app/Filament/Resources/UserResource.php`](../app/Filament/Resources/UserResource.php) (`ListUsers`, `CreateUser`, `EditUser`) with grouped per-module permission checkboxes, bulk module toggles, quick presets, optional password rotation, self-protection, last-super-admin protection, and anti-escalation guards.
- **Added** comprehensive Pest authorization and UI tests in [`tests/Feature/UserPermissionsTest.php`](../tests/Feature/UserPermissionsTest.php).

### Changed
- **Upgraded** [`app/Policies/Concerns/AuthorizesAdminCrud.php`](../app/Policies/Concerns/AuthorizesAdminCrud.php) and all 12 existing Eloquent policies (`PagePolicy`, `NavigationItemPolicy`, `ServicePolicy`, `ProjectPolicy`, `ProjectCategoryPolicy`, `TestimonialPolicy`, `FaqPolicy`, `InquiryPolicy`, `ProductPolicy`, `ProductCategoryPolicy`, `OrderPolicy`, `OrderItemPolicy`) to enforce granular `AdminPermission` keys per action.
- **Enforced** granular permissions across all Filament settings pages (`ManageGeneralSettings`, `ManageThemeSettings`, `ManageNotificationSettings`, `ManageStoreSettings`), the unified import/export hub (`ImportStoreInventory`), special resource actions (`OrderResource` confirm/cancel, `ProductResource` & `ProductCategoryResource` export/import & inline toggles), `InquiryResource` badge, and `TiqniaOverviewWidget` KPI cards.
- **Updated** [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php) and [`database/factories/UserFactory.php`](../database/factories/UserFactory.php) (super-admin bootstrap + factory states `withPermissions`, `withoutPermissions`, `inactive`) and bilingual UI keys in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php).

---

## [2026-11-25] — POS-Compatible Excel/CSV Import & Export Hub with Interactive Diff Preview

### Added
- **Added** migration [`database/migrations/2026_11_25_000001_add_pos_fields_to_products_table.php`](../database/migrations/2026_11_25_000001_add_pos_fields_to_products_table.php) adding admin-only `min_stock` (nullable unsigned int) and `track_serial` (boolean, default `false`) to `products`, exposed in [`app/Filament/Resources/ProductResource.php`](../app/Filament/Resources/ProductResource.php) and respected by [`app/Filament/Widgets/TiqniaOverviewWidget.php`](../app/Filament/Widgets/TiqniaOverviewWidget.php) low-stock checks (never exposed via `Product::publicDto()`).
- **Added** [`app/Support/SpreadsheetFileReader.php`](../app/Support/SpreadsheetFileReader.php) supporting both `.xlsx` and `.csv` uploads (UTF-8 BOM stripping, Windows-1256 Arabic fallback, auto delimiter detection) and styled RTL `.xlsx` streaming exports.
- **Added** downloadable blank `.xlsx` templates (`products-template.xlsx`, `categories-template.xlsx`) matching the POS format (`الكود / SKU, اسم المنتج, التصنيف, سعر البيع, التكلفة, الكمية, الحد الأدنى, متتبع بالسيريال (0/1), ملاحظات` and `اسم التصنيف, عدد المنتجات`).

### Changed
- **Upgraded** [`app/Services/StoreInventoryExcelService.php`](../app/Services/StoreInventoryExcelService.php) and [`app/Services/ProductCategoryExcelService.php`](../app/Services/ProductCategoryExcelService.php) to:
  - Export and accept the POS `.xlsx` / `.csv` formats natively while keeping automatic backward compatibility with the previous 9-column inventory and 5-column category `.xlsx` templates.
  - Auto-create missing categories during product imports (`categoriesCreated` count) and safely skip duplicate categories.
  - Classify every uploaded row into 4 states (`new`, `modified`, `unchanged`, `error`) with field-by-field diffs (`from` → `to`), and support selective row confirmation (`confirm($token, $selectedRows, $publishNew)`).
- **Unified** [`app/Filament/Pages/ImportStoreInventory.php`](../app/Filament/Pages/ImportStoreInventory.php) and [`resources/views/filament/pages/import-store-inventory.blade.php`](../resources/views/filament/pages/import-store-inventory.blade.php) into a single two-card Import & Export Hub (Products + Categories) with an interactive Alpine-powered preview & diff comparison table (status filter pills, live search, row checkboxes, `Select new & modified` / `Select all valid` / `Clear selection`, optional publish-new toggle, and selective confirmation), styled in [`resources/css/filament-admin.css`](../resources/css/filament-admin.css).
- **Updated** [`app/Filament/Resources/ProductCategoryResource.php`](../app/Filament/Resources/ProductCategoryResource.php) to link directly to the unified `ImportStoreInventory` hub, updated bilingual keys in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php), and expanded Pest tests in [`tests/Feature/StoreInventoryExcelServiceTest.php`](../tests/Feature/StoreInventoryExcelServiceTest.php) and [`tests/Feature/ProductCategoryExcelServiceTest.php`](../tests/Feature/ProductCategoryExcelServiceTest.php).

### Removed
- **Removed** superseded standalone page [`app/Filament/Pages/ImportProductCategories.php`](../app/Filament/Pages/ImportProductCategories.php) and view [`resources/views/filament/pages/import-product-categories.blade.php`](../resources/views/filament/pages/import-product-categories.blade.php) (now unified inside `ImportStoreInventory`).

### Security
- **Patched** transitive dependency `league/csv` (`9.29.0` → `9.29.1`) in [`composer.lock`](../composer.lock) resolving advisory `GHSA-m9j4-54gj-jvf8` (`composer audit` now reports `0` advisories).

### Fixed
- **Added** `scroll-padding-top: 5.5rem` and `scroll-padding-bottom: 5.5rem` on `:root` in [`resources/css/app.css`](../resources/css/app.css) so mobile scroll-into-view and focus targets on `/shop` and other pages never sit behind the sticky header or fixed mobile action bar.

---

## [2026-11-24] — Product Categories Excel Export & Import

### Added
- **Added** [`app/Services/ProductCategoryExcelService.php`](../app/Services/ProductCategoryExcelService.php) to export and import store product categories as `.xlsx` (5 columns: `الاسم بالعربية`, `الاسم بالإنجليزية`, `الرابط (Slug)`, `الترتيب`, `مفعل`) with non-mutating review reports, single-use cached confirmation tokens, atomic `DB::transaction()` apply, duplicate detection, automatic unique slug generation, and preservation of omitted optional fields (`en` translation, `slug`, `sort_order`, `is_active`) on updates.
- **Added** [`app/Filament/Pages/ImportProductCategories.php`](../app/Filament/Pages/ImportProductCategories.php) and [`resources/views/filament/pages/import-product-categories.blade.php`](../resources/views/filament/pages/import-product-categories.blade.php) with `ProductCategoryPolicy` access gating (`canAccess()`), export template download, review-before-save table, and confirmation workflow.
- **Wired** `exportCategories` and `importCategories` table header actions in [`app/Filament/Resources/ProductCategoryResource.php`](../app/Filament/Resources/ProductCategoryResource.php) matching `ProductResource`.
- **Added** bilingual Arabic/English UI translation keys in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php), and Pest feature/UI/policy tests in [`tests/Feature/ProductCategoryExcelServiceTest.php`](../tests/Feature/ProductCategoryExcelServiceTest.php).

---

## [2026-11-24] — Main Branch Hardening & Resolution of Documented Gaps (`docs/FILES.md` §14)

### Security & Infrastructure
- **Added** [`.dockerignore`](../.dockerignore) to keep `.env`, `docker-data/`, `node_modules/`, `vendor/`, caches, and test artifacts out of Docker production build contexts.
- **Aligned** CSP `frame-src` in [`app/Http/Middleware/SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) with `MapUrlSanitizer` (`https://www.google.com` + `https://challenges.cloudflare.com`).
- **Scheduled** `inquiries:prune` daily at `03:00` (`withoutOverlapping()`) in [`routes/console.php`](../routes/console.php) for automated PDPL Law 151/2020 24-month retention.

### Fixed
- **Applied** `APP_TIMEZONE` (`Africa/Cairo` default) in [`config/app.php`](../config/app.php).
- **Protected** `is_system` pages explicitly in [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php) `DeleteBulkAction`.
- **Keyed** [`database/seeders/CatalogSeeder.php`](../database/seeders/CatalogSeeder.php) FAQ seeding on `question->ar` instead of `sort_order` so re-seeding never overwrites owner-added FAQs.
- **Generated** a valid 32×32 [`public/favicon.ico`](../public/favicon.ico) from `public/images/brand/favicon.png` (replacing the 0-byte placeholder) and updated [`design/brand/README.md`](../design/brand/README.md).
- **Cleaned up** stale Phase 1 copy (`ui.phase_badge`, `ui.services_body`) in [`lang/ar/ui.php`](../lang/ar/ui.php) and [`lang/en/ui.php`](../lang/en/ui.php), removed unused `.tiqnia-card-secondary` from [`resources/css/app.css`](../resources/css/app.css), unified WhatsApp button icons (`<x-ui.whatsapp-icon>`) on `services/show.blade.php` and `home.blade.php`, and marked all §14 gaps resolved in [`docs/FILES.md`](FILES.md).

---

## [Unreleased]

- **POS Category Alias Matching (`app/Services/StoreInventoryExcelService.php`, `tests/Feature/ProductTranslationAndSeoExcelTest.php`) (2026-11-30)**: Added canonical POS alias groups so Arabic shorthand names like `دفي ار` and `الابتوب` match existing `أجهزة تسجيل DVR/XVR` and `لابتوب` categories with zero false diffs or duplicate categories.

### Store Category Deduplication, Smart Category Matching & Import Review UI Fixes (2026-11-30)
- **Duplicate Category Merge Migration (`database/migrations/2026_11_30_000001_merge_duplicate_accessories_product_category.php`)**: Automatically merges duplicate product categories that normalize to the same Arabic name (e.g. `اكسسورات كمبيوتر منوعة` into `إكسسوارات كمبيوتر منوعة`), reassigning all products to the canonical category and deleting the empty duplicate.
- **Smart Category Matching (`app/Services/StoreInventoryExcelService.php`)**: Resolves incoming categories by numeric ID, `slug`, exact Arabic/English name, or Arabic-normalized spelling (unifying hamza/teh-marbuta/diacritics and common `اكسسورات` ↔ `اكسسوارات` variants), and compares existing product categories by `product_category_id` so minor spelling differences never create duplicate categories.
- **Review Table Checkboxes & Direct Edit Links (`resources/views/filament/pages/import-store-inventory.blade.php`, `resources/views/filament/pages/section-excel-workspace.blade.php`)**: Synced checkbox DOM `.checked` property via `x-effect` with filter-scoped `:key` to eliminate row-selection drift during filtering, and linked existing product names directly to `/admin/products/{row.productId}/edit` using the exact database ID.

### Store Inventory Excel Safe Partial Translations & Durable Review Confirmation (2026-11-30)
- **Durable Review Storage & Fallback (`app/Services/StoreInventoryExcelService.php`, `app/Filament/Pages/ImportStoreInventory.php`)**:
  - Added disk backup (`storage/app/private/tmp-store-reviews/{token}.json`) alongside Cache and accepted Livewire's `$this->review` as a fallback in `confirm()`, preventing silent `updated: 0` failures if cache expires or is cleared between preview and confirm.
  - Added explicit `expired`, `skipped`, and `skipReasons` diagnostics; `ImportStoreInventory::confirmSelected()` now shows a danger/warning notification when nothing was applied instead of a misleading green success toast with `0`.
- **Safe Partial English/SEO Diff (`StoreInventoryExcelService::diffProduct()`)**: Skipped blank incoming translation cells (`''`) during diffing so empty English cells never show as false modifications and never overwrite existing English translations.
- **Tests & Translations (`tests/Feature/ProductTranslationAndSeoExcelTest.php`, `lang/ar/ui.php`, `lang/en/ui.php`)**: Added regression test verifying blank English cells preserve existing translations and cache-miss recovery applies selected rows cleanly.

- **Auto-Healing Quality Gate (`scripts/check.sh`, `scripts/check.ps1`) (2026-11-29)**: Step `[2/7]` now auto-formats PHP files with Laravel Pint in place instead of failing on minor style diffs, and step `[6/7]` now runs `php artisan optimize:clear` (clearing compiled Blade views as well as app cache) before Playwright E2E.

- **CSP-Safe Checkout Summary (`resources/views/checkout/show.blade.php`, `resources/js/app.js`, `tests/Feature/Group1StoreCheckoutFixesTest.php`) (2026-11-29)**: Replaced inline Alpine `x-data` directives on `/checkout` with a zero-eval vanilla JS handler (`initCheckoutFulfilment()`) to comply with strict public-page CSP (`script-src` without `'unsafe-eval'`).

- **Cross-Section Excel Guard & Eager-Image Test Fix (2026-11-29)**: Added exact cross-section template rejection in `SectionExcelService::review()` so uploading a Pages template into Services is rejected even under partial-column import, and attached a test cover image in `Group2AdminAndMediaFixesTest` for `/services`.

- **Larastan Level 6 Cleanup (2026-11-29)**: Resolved 10 static analysis diagnostics across `SectionExcelWorkspace`, `SectionExcelActions`, `MaterialSymbolCatalog`, `PageViewDataResolver`, and `SectionExcelService`.

### Services Media Gallery, Interactive Lightbox & Material Symbols Upgrade (2026-11-29)
- **Model & Admin (`app/Models/Service.php`, `app/Filament/Resources/ServiceResource.php`, `app/Filament/Resources/ServiceResource/Pages/EditService.php`, `resources/views/filament/tables/columns/store-visual-cell.blade.php`)**:
  - Added `gallery` media collection, `galleryUrls()`, `resolvedCover()`, and `resolvedIcon()` to `Service`.
  - Upgraded `ServiceResource` with a dedicated Media tab (`cover` + `gallery` with `conversion('thumb')`, `appendFiles()`, `openable()`, `downloadable()`), searchable full Material Symbols catalog picker for `icon`, and unified `store-visual-cell` table preview (replacing generic logo fallback).
  - Protected both `cover` and `gallery` across `LocaleSwitcher` switches in `EditService`.
- **Public Views (`app/Http/Controllers/ServiceController.php`, `resources/views/services/index.blade.php`, `resources/views/services/show.blade.php`, `tests/Feature/PortfolioMediaAndIconsTest.php`)**:
  - Added Material Symbol placeholder visual + `+N` gallery count badge to `/services` cards and wired the CSP-safe `[data-product-gallery]` interactive thumbnail gallery & native `<dialog data-gallery-lightbox>` fullscreen zoom modal on `/services/{slug}`.
  - Fixed `ServiceController::show()` JSON-LD call to use `JsonLdBuilder::serviceData()` and removed duplicate icon badges on `/services` and `/services/{slug}` so the cover image and Material Symbol icon share a single unified visual slot.
  - Moved `ServiceResource` `icon` field into the Media tab alongside the primary cover upload and made it optional (auto-inferred when left blank, matching `ProjectResource`).


### Portfolio Media Edit Preview, Cover Preservation & Interactive Gallery Fix (2026-11-29)
- **Same-Origin Public Storage URLs (`config/filesystems.php`)**: Changed `disks.public.url` default to relative `/storage` (`env('PUBLIC_STORAGE_URL', '/storage')`) so Filament FilePond always loads existing uploaded media previews on the exact current origin without CSP/port mismatch errors.
- **Locale-Switch Media Preservation (`EditProject.php`, `EditProduct.php`, `EditProjectCategory.php`, `EditService.php`)**: Preserved non-translatable Spatie MediaLibrary upload fields (`cover`, `gallery`, `images`) across `LocaleSwitcher` switches so switching locales never clears existing cover state or deletes the cover image on save.
- **Immediate Cache Invalidation on Media Changes (`AppServiceProvider.php`)**: Registered `Media::saved` and `Media::deleted` listeners to call `SiteShellData::flushCache()` immediately whenever images are added, reordered, or deleted.
- **Distinct Cover vs. Gallery & Interactive Project Gallery (`Project.php`, `ProjectResource.php`, `PortfolioController.php`, `resources/views/portfolio/show.blade.php`, `resources/views/portfolio/index.blade.php`)**:
  - Kept `Project::coverUrl()` strictly bound to the `cover` collection, separated Cover and Gallery sections in `ProjectResource` with `->conversion('thumb')`, `->appendFiles()`, `->openable()`, and `->downloadable()`.
  - Upgraded `/portfolio/{slug}` hero gallery to reuse the CSP-safe `[data-product-gallery]` engine and native `<dialog data-gallery-lightbox>` fullscreen zoom modal (matching `/shop/{slug}` with thumbnail switching, prev/next arrows, counter, keyboard navigation, and swipe).


### Portfolio & Project Categories Media + Material Symbols Fallback (2026-11-29)
- **Fixed Missing Sample Portfolio Images in Production Docker Build (`Dockerfile`, `database/seeders/CatalogSeeder.php`)**: Preserved `legacy/images/` in the production Docker image so `CatalogSeeder` can attach the 10 bundled project cover images on first boot or re-seed; also seeded default Material Symbol icons on the 5 default `ProjectCategory` records.
- **Project & Category Media + Icon Fallback Chain (`app/Models/ProjectCategory.php`, `app/Models/Project.php`, `app/Services/MaterialSymbolCatalog.php`)**:
  - Added migration `2026_11_29_000008_add_placeholder_icon_to_project_categories_and_projects.php` adding nullable `placeholder_icon` to `project_categories` and `projects`.
  - Upgraded `ProjectCategory` to implement `Spatie\MediaLibrary\HasMedia` (`cover` single-file collection + WebP `thumb`/`card`/`hero` conversions) and `resolvedIcon()` with smart Arabic/English keyword inference.
  - Upgraded `Project::coverUrl()` to fall back from `cover` to the first `gallery` image, and added `Project::resolvedCover()` (own cover → gallery → category cover → `null`) and `Project::resolvedIcon()` (project icon → category icon → service icon → smart keyword inference).
  - Added curated `MaterialSymbolCatalog::portfolioDefaultOptions()` for Filament icon selectors.
- **Admin Panel Visual Management (`app/Filament/Resources/ProjectCategoryResource.php`, `app/Filament/Resources/ProjectResource.php`, `resources/views/filament/tables/columns/store-visual-cell.blade.php`)**:
  - Added cover upload, searchable Material Symbol icon selector, visual preview column, and `has_image` filter to `ProjectCategoryResource`.
  - Added optional Material Symbol icon selector and unified visual preview column (replacing generic logo fallback) to `ProjectResource`.
- **Public Portfolio Views (`app/Http/Controllers/PortfolioController.php`, `app/Http/Controllers/ServiceController.php`, `app/Services/PageViewDataResolver.php`, `resources/views/components/portfolio/project-visual.blade.php`, `resources/views/portfolio/index.blade.php`, `resources/views/portfolio/show.blade.php`, `resources/views/blocks/featured_portfolio.blade.php`, `resources/views/services/show.blade.php`)**:
  - Added reusable `<x-portfolio.project-visual>` component rendering real images when available and styled Material Symbol placeholders when no image exists.
  - Displayed category cover thumbnails or Material Symbol icons inside `/portfolio` category filter pills and loaded extended Material Symbols font on-demand.
- **Tests (`tests/Feature/PortfolioMediaAndIconsTest.php`)**: Added feature tests covering Material Symbol fallback rendering, gallery/category cover fallback chain, and per-project icon overrides.
 — Phase 7a: Store (catalogue, cart, cash-on-delivery orders)

### Added
- Store catalogue: `/shop`, `/shop/{slug}` (ar + `/en`), category filter,
  search, price sort, pagination; product pages with a WhatsApp button
  (prefilled message with the product name, via GeneralSettings number).
- Guest cart (session) and checkout: name, phone, fulfilment
  (pickup / Tahta delivery), address for delivery, COD + WhatsApp
  confirmation. No accounts, no cards.
- Order tracking page `/order/{reference}` (reference + matching phone).
- Filament admin: ProductResource, ProductCategoryResource, OrderResource
  (manual order creation from the panel for phone / walk-in orders,
  confirm and cancel actions). Stock is decremented once at order
  placement inside a transaction with row locks; admin confirm only
  changes the status; cancelling an order restores its stock exactly
  once (guarded by `orders.stock_restored_at`).
- Excel inventory import/export with the 9 columns of the current
  inventory file; import shows a review report and saves nothing until
  confirmed; cost and margin are admin-only and never public.
- New dependency: `phpoffice/phpspreadsheet` (approved by the owner
  22 Nov 2026; version pinned in `composer.lock` at build time) for
  `.xlsx` import/export.
- New tables: `product_categories`, `products`, `orders`, `order_items`;
  new enums `OrderStatus`, `FulfilmentMethod`; new settings group `store`.

### Security
- Prices are never taken from the browser; totals are recomputed
  server-side. Checkout has honeypot + 3s minimum fill + rate limiting
  (5 / 10 min) + optional Turnstile. Default-deny policies + Pest tests
  for all four new models.

### Fixed
- Larastan (level 6) fixes found by `./scripts/check.sh` on 22 Nov 2026:
  enum casts on `Order` moved from the `casts()` method to the `$casts`
  property, so `status` / `fulfilment` are read as enums, not strings
  (Larastan 3.15 builds models without the constructor, so it never sees
  the `casts()` method); missing
  `IconColumn` import in ProductResource; `CheckoutController::show()`
  return type widened to `View|RedirectResponse`; redundant null check
  removed in OrderController; redundant `is_array()` guards removed in
  the Excel service; import page rebuilt on a Filament v5 action form
  (pages have no `$this->form`); missing Blade views added
  (`emails.order-notification`, `filament.pages.import-store-inventory`).
- Import upload (found in the manual test 22 Nov 2026): `storeFiles(false)`
  on the review action's FileUpload — without it Filament stores the file
  and hands the action only a path string, so every submit was rejected
  as "No file selected" even though the file had uploaded.
- Language switcher on the store add/edit pages (found in the manual test
  22 Nov 2026): the four Product / ProductCategory Create and Edit pages
  had the LaraZeus `Translatable` page concern but no `LocaleSwitcher`
  header action, so there was no way to switch language like on the
  Service pages — `LocaleSwitcher::make()` added to all four pages
  (Create first, Edit before the Delete action).
- Pre-merge code review & QA hardening (24 Nov 2026):
  - Rendered `<x-honeypot />`, Turnstile widget, accessible validation (`:user-invalid` / `aria-invalid`), and top-level error alerts on `resources/views/checkout/show.blade.php` so live browser checkout passes `ProtectAgainstSpam`.
  - Added full customer details, formatted totals, and read-only order items repeater to `OrderResource::form()`, plus Confirm/Cancel header actions on `ViewOrder`, stock-safe `before` hooks on `OrderResource`/`EditOrder` delete actions, and `->live()` fulfilment toggle on `CreateOrder`.
  - Preserved existing English (`en`) product name translations during Excel updates in `StoreInventoryExcelService::confirm()`.
  - Formatted `ProductResource` table `sale_price` in EGP with low-stock badges, added `canAccess()` authorization + full `__('ui.*')` localization + logical RTL `text-start` to `ImportStoreInventory`.
  - Registered `StoreSettings` in `config/settings.php`, added settings migration `2026_11_24_000104_create_store_settings.php`, created `ManageStoreSettings` Filament page, and added New Orders + Low-Stock Products stats to `TiqniaOverviewWidget`.
  - Added `/shop` links in `NavigationItemSeeder`, cart icon with zero-query session count badge in `navbar.blade.php`, official `shopping_cart` Material Symbol and reusable `<x-ui.whatsapp-icon>` (fixing missing `chat` icon & replacing hardcoded `#25D366` with `--color-whatsapp` token), gallery thumbnails + `fetchpriority="high"` on `shop/show.blade.php`, `<search>` landmark + preserved category filter on `shop/index.blade.php`, cumulative stock checks in `CartController`, `Product` JSON-LD in `JsonLdBuilder`, `/shop` & published products in `SitemapController`, and `X-Robots-Tag: noindex, nofollow` on `/cart`, `/checkout`, and `/order/*`.
  - Removed stray `push-github.bat` script, expanded Pest (`StoreTest`, `StoreInventoryExcelServiceTest`) and Playwright E2E/Axe tests for Phase 7a, added WCAG 2.1 AA bilingual pagination component (`resources/views/components/ui/pagination.blade.php` fixing Axe `aria-prohibited-attr` on disabled pagination `<span>` elements), tuned Playwright worker concurrency (`workers: 4`, `timeout: 45s`), and pinned `phpoffice/phpspreadsheet` `5.12.0` in `docs/STACK.md`.
  - Live browser & admin QA audit fixes (24 Nov 2026): implemented local inline SVG data-URI avatar (`HasAvatar`) on `User` (eliminating `ui-avatars.com` CSP console errors and broken avatars across all `/admin` pages), fixed `"منتج مميز"` label on `ProductResource` (`ui.admin_product_is_featured`), disabled `TiqniaOverviewWidget` lazy-load blank flash (`$isLazy = false`), suppressed duplicate native `<select>` dropdown arrows in `filament-admin.css`, and added desktop footer bottom padding when the floating WhatsApp button is enabled so it never overlaps footer text.

### Docs
- `docs/STORE-PLAN.md` (Phase 7a decisions 22 Nov 2026), ADR-0008,
  `docs/DATA-MODEL.md`, `docs/SECURITY.md`, `docs/OPEN-QUESTIONS.md`
  (Q11–Q18), `docs/ROADMAP.md` (Phase 7a), `docs/FILES.md`.
- Correction: Phase 6 is DONE — https://tiqniacom.com/ is live
  (verified 22 Nov 2026 17:38); the old "not started" note was outdated.

## توثيق شامل لكل ملفات المشروع ورفعها إلى GitHub (2026-11-22)
- **إضافة** وثيقة الفهرس الكامل [`docs/FILES.md`](FILES.md) (بالإنجليزية، وفق سياسة اللغة التقنية في `AGENTS.md`) توثّق **كل ملف** في المستودع: الغرض الفعلي لكل ملف والرموز الأساسية التي يصدّرها، مقسّمة إلى جذع المستودع و`app/` (التعدادات، النماذج، السياسات، المزوّدات، لوحة التحكم بالكامل، HTTP، الخدمات، الإعدادات، DTOs، البريد، الأوامر) و`bootstrap/` و`routes/` و`config/` و`lang/` و`database/` و`resources/` و`public/` و`design/` و`legacy/` و`tests/` و`scripts/` و`docker/` و`docs/`، مع **خريطة مسارات كاملة** (عربي/إنجليزي)، وجدول إحصاءات لكل مجلد، وفهرس تحقق يربط كل سلوك بالاختبار الذي يثبته، وسياسة تحديث الوثيقة مع كل إضافة أو حذف ملف.
- **تسجيل** عشر فجوات موثّقة (§14 من `FILES.md`) تم اكتشافها أثناء المراجعة ولم يتم إصلاحها التزاماً بقاعدة عدم التغيير دون موافقة المالك: منها أن أمر `inquiries:prune` غير مجدول فعلياً، وغياب `.dockerignore` (فيُنسخ `.env` و`docker-data` إلى صورة الإنتاج)، واعتماد `CatalogSeeder` على مجلد `legacy/` المحذوف من صورة الإنتاج، وعدم تطبيق توقيت `Africa/Cairo`، وملف `public/favicon.ico` الفارغ، وترتيب أسئلة الشائعة في الـ Seeder، وتجاوز الحذف الجماعي لحماية الصفحات الأساسية، وضيق قائمة خرائط جوجل مقابل سياسة CSP، ونص `ui.phase_badge` القديم، وصنف CSS غير المستخدم.
- **تحديث** [`docs/README.md`](README.md) (فهرس المستندات العربية) و[`README.md`](../README.md) (قسم الوثائق) و[`AGENTS.md`](../AGENTS.md) (جدول «اقرأ قبل أن تكتب كوداً») لإدراج الوثيقة الجديدة، وإضافة وثيقة الخطة المستقبلية [`docs/FUTURE-A2UI-CHATBOT.md`](FUTURE-A2UI-CHATBOT.md) إلى Git بعد أن كانت مذكورة في السجل وغير متتبَّعة.
- **التحقق:** تم التأكد آلياً من أن الوثيقة تسمّي **284/284** من الملفات المتتبَّعة في Git (بعد إضافة الوثيقتين الجديدتين)، وأن كل فجوة مذكورة في §14 تحققت من الكود المصدري أو الملف الفعلي قبل تسجيلها.

---

## خطط مستقبلية وتوثيق إضافي (2026-11-22)
- **إضافة** وثيقة الخطة المستقبلية (مؤجلة لما بعد الإطلاق) [`docs/FUTURE-A2UI-CHATBOT.md`](FUTURE-A2UI-CHATBOT.md) لتصميم شات بوت تفاعلي بتقنية **A2UI** بمزود ذكاء اصطناعي متبدّل (محلي مثل `Ollama` أو سحابي عبر واجهة OpenAI-Compatible) مع ضوابط أمان صارمة ضد الاستخدام خارج نطاق الموقع، وتحديث الفهرس في [`docs/README.md`](README.md) وقائمة المؤجلات في [`docs/PRD.md`](PRD.md).

---

## المرحلة 5 — السيو (SEO)، الخصوصية، وفحص الجودة الشامل (معتمدة من المالك ومُدمجة في `main` · 2026-11-22)

### الحزم والأصول البصرية
- **تثبيت** حزمة `spatie/laravel-sitemap` (`8.2.0`) المثبتة في [`docs/STACK.md`](STACK.md) وتحديث [`composer.json`](../composer.json) و`composer.lock`.
- **إضافة** صورة المشاركة القياسية [`public/images/brand/og-default.png`](../public/images/brand/og-default.png) (`1200×630` PNG) متوافقة مع الهوية البصرية لدعم معاينات واتساب وفيسبوك وTwitter Cards.

### البيانات الوصفية، `JSON-LD`، وخرائط الموقع
- **إضافة** [`app/Support/SeoViewModel.php`](../app/Support/SeoViewModel.php)، [`app/Services/SeoMetaBuilder.php`](../app/Services/SeoMetaBuilder.php)، و[`app/Services/JsonLdBuilder.php`](../app/Services/JsonLdBuilder.php) لبناء وسوم `<title>`، `<meta name="description">`، `canonical`، `hreflang` (`ar` / `en` / `x-default`)، `og:*`، `twitter:*`، ومخططات `LocalBusiness` / `ProfessionalService` و`Service` و`FAQPage` و`BreadcrumbList` مع تهريب محارف `<` و`>` لمنع XSS.
- **تحديث** [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php)، [`HomeController.php`](../app/Http/Controllers/HomeController.php)، [`PageController.php`](../app/Http/Controllers/PageController.php)، [`ServiceController.php`](../app/Http/Controllers/ServiceController.php)، [`PortfolioController.php`](../app/Http/Controllers/PortfolioController.php)، [`ContactController.php`](../app/Http/Controllers/ContactController.php)، وقوالب العرض في `resources/views/` لتمرير وعرض بيانات السيو والبيانات المنظمة في جميع الصفحات.
- **إضافة** [`app/Http/Controllers/SitemapController.php`](../app/Http/Controllers/SitemapController.php) (`/sitemap.xml` ثنائي اللغة مع كاش 6 ساعات وتفريغ تلقائي في [`SiteShellData::flushCache()`](../app/Services/SiteShellData.php)) و[`app/Http/Controllers/RobotsController.php`](../app/Http/Controllers/RobotsController.php) (`/robots.txt` ديناميكي)، مع **حذف** الملف الثابت `public/robots.txt`.

### تحويلات 301، سياسة الخصوصية، صفحة 404، والأمان
- **إضافة** وسيط تطبيع الشرطة المائلة اللاحقة [`NormalizeTrailingSlash.php`](../app/Http/Middleware/NormalizeTrailingSlash.php) وتحويلات `301` دائمة لصفحات HTML القديمة (`/index.html`, `/about.html`, `/services.html`, `/portfolio.html`, `/contact.html` ونسخ `/en/*.html`) في [`routes/web.php`](../routes/web.php)، بالإضافة إلى توجيه روابط التجزئة القديمة `#fire` و`#social` في [`resources/js/app.js`](../resources/js/app.js) ومعرّفات الخدمات في [`services/index.blade.php`](../resources/views/services/index.blade.php).
- **إضافة** صفحة **سياسة الخصوصية** الأساسية (`privacy`، متوافقة مع قانون حماية البيانات المصري 151/2020) في [`PageSeeder.php`](../database/seeders/PageSeeder.php)، ورابطها في التذييل عبر [`NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php)، ورابطها أسفل إقرار الخصوصية في [`resources/views/components/contact/form.blade.php`](../resources/views/components/contact/form.blade.php).
- **إضافة** صفحة الخطأ المخصصة ثنائية اللغة [`resources/views/errors/404.blade.php`](../resources/views/errors/404.blade.php) مع ترجماتها في [`lang/ar/ui.php`](../lang/ar/ui.php) و[`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة** وسيط رؤوس الأمان [`SecurityHeaders.php`](../app/Http/Middleware/SecurityHeaders.php) وتسجيله في [`bootstrap/app.php`](../bootstrap/app.php) وتحديث [`docker/Caddyfile`](../docker/Caddyfile) (رؤوس `CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `HSTS` عند HTTPS، و`X-Robots-Tag: noindex, nofollow` على `/admin*` و`/livewire*` و`?preview=1` و`404`، مع ترويسات `Cache-Control` للأصول الثابتة).
- **تحديث** [`.gitignore`](../.gitignore) لاستبعاد `storage/media-library/`، وإصلاح بقاء WSL2 حياً أثناء اختبارات Playwright في [`scripts/check.ps1`](../scripts/check.ps1)، وإضافة وتحديث اختبارات المرحلة 5: [`tests/Unit/SeoAndJsonLdTest.php`](../tests/Unit/SeoAndJsonLdTest.php)، [`tests/Feature/SeoPrivacyAndSecurityTest.php`](../tests/Feature/SeoPrivacyAndSecurityTest.php)، [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php)، و[`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts)، وتحديث [`docs/ROADMAP.md`](ROADMAP.md) و[`docs/SECURITY.md`](SECURITY.md) و[`README.md`](../README.md).

### تحسين الأداء والتخبئة وتقليل الاستعلامات
- **تحسين** إعدادات PHP OPcache و`realpath_cache` في [`Dockerfile`](../Dockerfile) (`max_accelerated_files=32531`، `memory_consumption=192`، `interned_strings_buffer=16`، مع تفعيل `JIT` و`validate_timestamps=0` لمرحلة الإنتاج `prod`) وتفعيل `php artisan optimize` التلقائي للإنتاج في [`docker/entrypoint.sh`](../docker/entrypoint.sh).
- **تفعيل** التخبئة الموحدة المرتبطة بإصدار المحتوى (`SiteShellData::contentVersion()`) داخل [`PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php) (مع إزالة استعلام الخدمات المكرر)، و[`HomeController.php`](../app/Http/Controllers/HomeController.php)، و[`PageController.php`](../app/Http/Controllers/PageController.php)، و[`ServiceController.php`](../app/Http/Controllers/ServiceController.php)، و[`PortfolioController.php`](../app/Http/Controllers/PortfolioController.php)، و[`ContactController.php`](../app/Http/Controllers/ContactController.php) للوصول إلى **0 استعلامات SQL** على الطلبات الدافئة مع تفريغ تلقائي فوري عند أي تعديل في اللوحة، والتحقق من ذلك باختبار آلي في [`SeoPrivacyAndSecurityTest.php`](../tests/Feature/SeoPrivacyAndSecurityTest.php).

---

- **إضافة** سكربت التحديث الآمن للإنتاج [`scripts/update.sh`](../scripts/update.sh) (النسخ الاحتياطي التلقائي لـ SQLite والوسائط قبل التحديث، سحب `main`، إعادة البناء، `migrate --force`، تحديث الكاش، وفحص `/up` مع التوافق التلقائي مع مسارات مثل `/docker/tiqniacom/app` أو `/opt/tiqnia/app`) وتوثيقه في [`README.md`](../README.md) و[`docs/DEPLOY-RUNBOOK.md`](DEPLOY-RUNBOOK.md).
- **تفعيل** الوثوق ببروكسي شبكات Docker الخاصة فقط (`127.0.0.1`, `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`) في [`bootstrap/app.php`](../bootstrap/app.php) مع اختبار تحقق في [`SmokeTest.php`](../tests/Feature/SmokeTest.php) لضمان عمل روابط HTTPS وتسجيل الدخول خلف Nginx Proxy Manager دون حلقات تحويل.

## المرحلة 4 — نموذج التواصل، صندوق الطلبات، البريد، والحماية من السبام (معتمدة من المالك ومُدمجة في `main` · 2026-11-21)

### التخطيط والاعتماد
- **اعتماد** المرحلة 3 في [`docs/ROADMAP.md`](ROADMAP.md) و[`README.md`](../README.md)، ودمجها في `main` والانتقال إلى فرع `phase-4/contact-inquiries-mail`.

### الحماية من السبام، النماذج، والإعدادات
- **تثبيت** حزمة `spatie/laravel-honeypot` (`4.7.3`) وتحديث [`composer.json`](../composer.json)، `composer.lock`، و[`docs/STACK.md`](STACK.md)، مع إعداد [`config/honeypot.php`](../config/honeypot.php) و[`app/Services/HoneypotSpamResponder.php`](../app/Services/HoneypotSpamResponder.php).
- **إضافة** التعداد [`app/Enums/InquiryStatus.php`](../app/Enums/InquiryStatus.php) (`new`, `contacted`, `completed`, `archived`)، ترحيل [`2026_11_21_000011_create_inquiries_table.php`](../database/migrations/2026_11_21_000011_create_inquiries_table.php)، نموذج [`app/Models/Inquiry.php`](../app/Models/Inquiry.php)، سياسة المنع الافتراضي [`app/Policies/InquiryPolicy.php`](../app/Policies/InquiryPolicy.php)، وأمر التنظيف الدوري [`PruneOldInquiriesCommand.php`](../app/Console/Commands/PruneOldInquiriesCommand.php) (`inquiries:prune` للاحتفاظ بحد أقصى 24 شهراً).
- **إضافة** إعدادات الإشعارات [`app/Settings/NotificationSettings.php`](../app/Settings/NotificationSettings.php)، ترحيل [`2026_11_21_000103_create_notification_settings.php`](../database/settings/2026_11_21_000103_create_notification_settings.php)، وتحديث [`config/settings.php`](../config/settings.php).

### صندوق الطلبات باللوحة، الإشعارات البريدية، وصفحة التواصل
- **إضافة** صفحة [`ManageNotificationSettings.php`](../app/Filament/Pages/ManageNotificationSettings.php) (تعديل البريد المستلم والرد التلقائي + زر **«إرسال بريد تجريبي الآن»**) ومورد صندوق الطلبات [`InquiryResource.php`](../app/Filament/Resources/InquiryResource.php) وصفحاته (`ListInquiries` بالتبويبات، `EditInquiry` لتحديث الحالة وملاحظات المتابعة)، مع تحديث [`TiqniaOverviewWidget.php`](../app/Filament/Widgets/TiqniaOverviewWidget.php) لعرض الطلبات الجديدة.
- **إضافة** خدمة الإرسال المرن [`InquirySubmissionService.php`](../app/Services/InquirySubmissionService.php)، التحقق الاختياري [`TurnstileVerifier.php`](../app/Services/TurnstileVerifier.php)، والرسائل البريدية [`InquiryNotificationMail.php`](../app/Mail/InquiryNotificationMail.php)، [`InquiryAutoReplyMail.php`](../app/Mail/InquiryAutoReplyMail.php)، و[`TestNotificationMail.php`](../app/Mail/TestNotificationMail.php) مع قوالبها في `resources/views/emails/`.
- **تفعيل** محدد المعدل `RateLimiter::for('inquiries')` (`5/10 دقائق`) في [`AppServiceProvider.php`](../app/Providers/AppServiceProvider.php)، وتطوير [`StoreInquiryRequest.php`](../app/Http/Requests/StoreInquiryRequest.php)، [`ContactController.php`](../app/Http/Controllers/ContactController.php)، مسارات [`routes/web.php`](../routes/web.php)، مكوّن النموذج [`resources/views/components/contact/form.blade.php`](../resources/views/components/contact/form.blade.php) (متوافق مع معايير `:user-invalid` و`aria-invalid` عبر [`app.css`](../resources/css/app.css) و[`app.js`](../resources/js/app.js))، وصفحة [`resources/views/contact/show.blade.php`](../resources/views/contact/show.blade.php).
- **تحديث** [`PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php)، [`map_contact.blade.php`](../resources/views/blocks/map_contact.blade.php)، [`ServiceController.php`](../app/Http/Controllers/ServiceController.php)، [`PortfolioController.php`](../app/Http/Controllers/PortfolioController.php)، [`NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php)، [`PageSeeder.php`](../database/seeders/PageSeeder.php)، والترجمات [`lang/ar/ui.php`](../lang/ar/ui.php) و[`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة وتحديث** اختبارات المرحلة 4: [`tests/Feature/ContactAndInquiriesTest.php`](../tests/Feature/ContactAndInquiriesTest.php)، [`tests/Feature/ServicesAndPortfolioTest.php`](../tests/Feature/ServicesAndPortfolioTest.php)، [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php)، [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts)، وتنظيف الكاش قبل E2E في [`scripts/check.ps1`](../scripts/check.ps1) و[`scripts/check.sh`](../scripts/check.sh).
- **إصلاح** منع تكرار روابط القوائم في [`NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php) عبر المطابقة بالرابط والترجمة مع إزالة النسخ المكررة وترقية `/#contact` إلى `/contact` بأمان حتى عند تغيّر `sort_order`.

---

## المرحلة 3 — الخدمات، معرض الأعمال، وتحسين لوحة التحكم (معتمدة من المالك ومُدمجة في `main` · 2026-11-21)

### التخطيط والاعتماد
- **اعتماد** المرحلة 2 في [`docs/ROADMAP.md`](ROADMAP.md) و[`README.md`](../README.md)، ودمجها في `main` والانتقال إلى فرع `phase-3/services-portfolio-media`.

### الحزم والوسائط (`WebP` + `GD`)
- **تثبيت** حزم المرحلة 3 وتحديث [`composer.json`](../composer.json)، `composer.lock`، و[`docs/STACK.md`](STACK.md): `spatie/laravel-medialibrary` (`11.23.13`) و`filament/spatie-laravel-media-library-plugin` (`5.11.4`) مع إعدادهما في [`config/media-library.php`](../config/media-library.php) للتحويل التلقائي المتزامن إلى `WebP` (`thumb`, `card`, `hero`).

### قاعدة البيانات والنماذج وسياسات الأمان
- **إضافة** الترحيلات [`2026_11_21_000004_create_media_table.php`](../database/migrations/2026_11_21_000004_create_media_table.php)، [`2026_11_21_000005_add_sort_order_to_pages_table.php`](../database/migrations/2026_11_21_000005_add_sort_order_to_pages_table.php)، [`2026_11_21_000006_create_services_table.php`](../database/migrations/2026_11_21_000006_create_services_table.php)، [`2026_11_21_000007_create_project_categories_table.php`](../database/migrations/2026_11_21_000007_create_project_categories_table.php)، [`2026_11_21_000008_create_projects_table.php`](../database/migrations/2026_11_21_000008_create_projects_table.php)، [`2026_11_21_000009_create_testimonials_table.php`](../database/migrations/2026_11_21_000009_create_testimonials_table.php)، و[`2026_11_21_000010_create_faqs_table.php`](../database/migrations/2026_11_21_000010_create_faqs_table.php).
- **إضافة وتحديث** النماذج [`Service.php`](../app/Models/Service.php)، [`ProjectCategory.php`](../app/Models/ProjectCategory.php)، [`Project.php`](../app/Models/Project.php)، [`Testimonial.php`](../app/Models/Testimonial.php)، [`Faq.php`](../app/Models/Faq.php)، [`Page.php`](../app/Models/Page.php)، و[`NavigationItem.php`](../app/Models/NavigationItem.php) (`scopeOrdered`, `scopePublished`, تحويلات `WebP`).
- **إضافة** سمة الحماية المشتركة [`app/Policies/Concerns/AuthorizesAdminCrud.php`](../app/Policies/Concerns/AuthorizesAdminCrud.php) وسياسات المنع الافتراضي [`ServicePolicy`](../app/Policies/ServicePolicy.php)، [`ProjectCategoryPolicy`](../app/Policies/ProjectCategoryPolicy.php)، [`ProjectPolicy`](../app/Policies/ProjectPolicy.php)، [`TestimonialPolicy`](../app/Policies/TestimonialPolicy.php)، و[`FaqPolicy`](../app/Policies/FaqPolicy.php).

### تحسين لوحة التحكم والترتيب المزدوج
- **تحديث** [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php) وإضافة [`app/Enums/AdminNavigationGroup.php`](../app/Enums/AdminNavigationGroup.php)، [`resources/css/filament-admin.css`](../resources/css/filament-admin.css) (عبر [`vite.config.js`](../vite.config.js) و[`admin-styles.blade.php`](../resources/views/filament/admin-styles.blade.php))، الشعار المخصص [`resources/views/filament/brand-logo.blade.php`](../resources/views/filament/brand-logo.blade.php)، مبدّل الوضع النهاري/الليلي العلوي [`topbar-theme-switcher.blade.php`](../resources/views/filament/topbar-theme-switcher.blade.php) مع تعيين الوضع النهاري افتراضياً (`ThemeMode::Light`)، وودجت الإحصائيات المباشرة [`app/Filament/Widgets/TiqniaOverviewWidget.php`](../app/Filament/Widgets/TiqniaOverviewWidget.php).
- **إضافة** [`app/Filament/Support/SortableColumns.php`](../app/Filament/Support/SortableColumns.php) لتمكين الترتيب المزدوج عبر زر بارز واضح (**«ترتيب بالسحب والإفلات» / «حفظ وإنهاء الترتيب»**) مع تفريغ الكاش تلقائياً بعد إعادة الترتيب + **الترقيم اليدوي المباشر** (`TextInputColumn` محمي بالصلاحيات) في [`PageResource`](../app/Filament/Resources/PageResource.php)، [`NavigationItemResource`](../app/Filament/Resources/NavigationItemResource.php) (مع تبويبات المواضع في [`ListNavigationItems`](../app/Filament/Resources/NavigationItemResource/Pages/ListNavigationItems.php))، والموارد الخمسة الجديدة: [`ServiceResource`](../app/Filament/Resources/ServiceResource.php)، [`ProjectCategoryResource`](../app/Filament/Resources/ProjectCategoryResource.php)، [`ProjectResource`](../app/Filament/Resources/ProjectResource.php)، [`TestimonialResource`](../app/Filament/Resources/TestimonialResource.php)، و[`FaqResource`](../app/Filament/Resources/FaqResource.php).

### الواجهة العامة ونقل المحتوى
- **إضافة** [`database/seeders/CatalogSeeder.php`](../database/seeders/CatalogSeeder.php) (5 خدمات، 5 تصنيفات، 10 مشاريع من `legacy/` بشارة استرشادية وتحويل صورها تلقائياً إلى `WebP`، و6 أسئلة شائعة)، وتحديث [`NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php) و[`DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php).
- **تحديث** [`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php) لقراءة الخدمات والمشاريع والشهادات والأسئلة الحية من قاعدة البيانات، وتحديث [`services_grid.blade.php`](../resources/views/blocks/services_grid.blade.php)، [`featured_portfolio.blade.php`](../resources/views/blocks/featured_portfolio.blade.php)، و[`resources/css/app.css`](../resources/css/app.css) بنمط البطاقات المتمددة `.tiqnia-card`.
- **إضافة** [`app/Http/Controllers/Controller.php`](../app/Http/Controllers/Controller.php)، [`ServiceController.php`](../app/Http/Controllers/ServiceController.php)، [`PortfolioController.php`](../app/Http/Controllers/PortfolioController.php)، مسارات [`routes/web.php`](../routes/web.php) (`/services`, `/services/{slug}`, `/portfolio`, `/portfolio/{slug}`, `/contact`)، وقوالب العرض `resources/views/services/{index,show}.blade.php` و`resources/views/portfolio/{index,show}.blade.php` والترجمات [`lang/ar/ui.php`](../lang/ar/ui.php) و[`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة وتحديث** اختبارات المرحلة 3: [`tests/Feature/ServicesAndPortfolioTest.php`](../tests/Feature/ServicesAndPortfolioTest.php)، [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php)، و[`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts).

---

## المرحلة 2 — منشئ الصفحات (12 قسماً) والصفحات الأساسية (معتمدة من المالك ومُدمجة في `main` · 2026-11-21)

### التهيئة والتوثيق
- **تحديث** [`README.md`](../README.md) بشرح وافٍ ثنائي اللغة (العربية أولاً ثم الإنجليزية) عن المشروع وبنيته وطريقة تشغيله الكاملة عبر Docker Compose والأوامر اليومية، مع تثبيت قاعدة تحديثه مع كل تغيير في [`AGENTS.md`](../AGENTS.md).
- **اعتماد** المرحلة 1 في [`docs/ROADMAP.md`](ROADMAP.md) ودمجها في `main` والانتقال إلى فرع `phase-2/page-builder`.

### منشئ الصفحات ذو الـ 12 قسماً والصفحات الأساسية
- **إضافة** قيم التعداد [`app/Enums/PageBlockType.php`](../app/Enums/PageBlockType.php) (12 نوع قسم معتمد) و[`app/Enums/BlockBackground.php`](../app/Enums/BlockBackground.php) (`default`، `muted`، `brand_gradient`، `dark`).
- **إضافة** ترحيل [`database/migrations/2026_11_21_000003_create_pages_table.php`](../database/migrations/2026_11_21_000003_create_pages_table.php)، نموذج [`app/Models/Page.php`](../app/Models/Page.php) (حماية الصفحات الأساسية `is_system` من الحذف وتفريغ كاش الغلاف تلقائياً)، وسياسة المنع الافتراضي [`app/Policies/PagePolicy.php`](../app/Policies/PagePolicy.php).
- **إضافة** طبقة تجهيز العرض الآمن [`app/Support/PageViewModel.php`](../app/Support/PageViewModel.php) و[`app/Services/PageViewDataResolver.php`](../app/Services/PageViewDataResolver.php) (تطبيع البيانات المترجمة، تعقيم الروابط والمعرفات، تلافي نقص الحقول الاختيارية، وإخفاء قسم الشهادات تلقائياً عند فراغه).
- **إضافة** منشئ الأقسام [`app/Filament/Blocks/PageBuilderBlocks.php`](../app/Filament/Blocks/PageBuilderBlocks.php) ومورد الإدارة [`app/Filament/Resources/PageResource.php`](../app/Filament/Resources/PageResource.php) وصفحاته (`ListPages`، `CreatePage`، `EditPage`) مع دعم تبديل اللغات (`LocaleSwitcher`) وزر **المعاينة** (`?preview=1`).
- **إضافة** [`app/Http/Controllers/PageController.php`](../app/Http/Controllers/PageController.php)، وتحديث [`app/Http/Controllers/HomeController.php`](../app/Http/Controllers/HomeController.php) و[`routes/web.php`](../routes/web.php) (مسار `/{slug}` و`/en/{slug}`، وتحويل `301` من `/home` إلى `/` و`/en/home` إلى `/en`، وإرجاع `404` للزوار على المسودات).
- **إضافة** قوالب الأقسام الـ 12 في `resources/views/blocks/` (`hero`, `about_split`, `services_grid`, `features_grid`, `process_steps`, `stats_band`, `featured_portfolio`, `testimonials`, `faq_accordion`, `cta_banner`, `media_gallery`, `map_contact`) وعرض الصفحة [`resources/views/page.blade.php`](../resources/views/page.blade.php).
- **تحديث** [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) بأيقونات Material Symbols الإضافية (`chevron_left`, `chevron_right`, `check_circle`, `verified`, `support_agent`, `handshake`, `bolt`, `shield`, `devices`, `campaign`)، و[`resources/css/app.css`](../resources/css/app.css) و[`resources/js/app.js`](../resources/js/app.js) لدعم أكورديون `<details>` والكاروسيل متجاوب التمرير، و[`lang/ar/ui.php`](../lang/ar/ui.php) / [`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة وتحديث** [`database/seeders/PageSeeder.php`](../database/seeders/PageSeeder.php) (الصفحة الرئيسية `/` وصفحة «من نحن» `/about` باللغتين)، [`NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php) (توجيه روابط «من نحن» إلى `/about`)، و[`DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php).
- **إضافة وتحديث** اختبارات المرحلة 2: [`tests/Feature/PageBuilderTest.php`](../tests/Feature/PageBuilderTest.php) و[`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts)، وتحديث [`docs/ROADMAP.md`](ROADMAP.md) و[`README.md`](../README.md).

---

## المرحلة 1 — الإعدادات العامة، الثيم الديناميكي، والهيكل ثنائي اللغة (معتمدة من المالك ومُدمجة في `main` · 2026-11-21)

### الترقية الأمنية لبيئة PHP (2026-11-21)
- **إضافة** [`docs/adr/0007-php-runtime-security-upgrade-nov-2026.md`](adr/0007-php-runtime-security-upgrade-nov-2026.md) لتوثيق الترقية إلى أحدث إصدار أمني مستقر بتاريخ `2026-11-21`.
- **تعديل** [`Dockerfile`](../Dockerfile) إلى الصورة `dunglas/frankenphp:1.14.0-php8.6-alpine` (**PHP `8.6.0`** المبني في `19 Nov 2026`) مع إضافة الامتداد `mbstring` وإزالة التكرار من `install-php-extensions`.
- **تعديل** [`composer.json`](../composer.json) و`composer.lock`: رفع قيد PHP إلى `^8.5`، وتحديث `livewire/livewire` إلى `4.4.9`، وتثبيت حزم المرحلة 1: `spatie/laravel-settings` (`3.10.2`)، `filament/spatie-laravel-settings-plugin` (`5.11.4`)، `spatie/laravel-translatable` (`6.15.0`)، `lara-zeus/spatie-translatable` (`2.1.3`)، و`mcamara/laravel-localization` (`2.4.2`).

### التوطين ثنائي اللغة والإعدادات والثيم الديناميكي
- **إضافة** [`config/laravellocalization.php`](../config/laravellocalization.php)، [`app/Http/Middleware/SetPublicLocale.php`](../app/Http/Middleware/SetPublicLocale.php)، وتحديث [`bootstrap/app.php`](../bootstrap/app.php) و[`routes/web.php`](../routes/web.php) لتشغيل `/` بالعربية (`RTL` افتراضي مخفي البادئة) و`/en` بالإنجليزية (`LTR`) مع تحويل `/ar` إلى `/` (`302`).
- **تحديث** [`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php) بتفعيل `LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin` للغتين `ar` و`en`.
- **إضافة** [`config/settings.php`](../config/settings.php)، ترحيل [`database/migrations/2026_11_21_000001_create_settings_table.php`](../database/migrations/2026_11_21_000001_create_settings_table.php)، نماذج [`app/Settings/GeneralSettings.php`](../app/Settings/GeneralSettings.php) و[`app/Settings/ThemeSettings.php`](../app/Settings/ThemeSettings.php)، وترحيلات القيم الافتراضية [`2026_11_21_000101_create_general_settings.php`](../database/settings/2026_11_21_000101_create_general_settings.php) و[`2026_11_21_000102_create_theme_settings.php`](../database/settings/2026_11_21_000102_create_theme_settings.php).
- **تحديث** [`config/filesystems.php`](../config/filesystems.php) و[`docker/entrypoint.sh`](../docker/entrypoint.sh) لربط `public/storage` بالمسار الدائم `TIQNIA_PUBLIC_STORAGE_PATH` (`/data/storage/app/public`).
- **إضافة** القيم الثابتة [`app/Enums/ThemeFont.php`](../app/Enums/ThemeFont.php)، [`app/Enums/BorderRadiusStyle.php`](../app/Enums/BorderRadiusStyle.php)، [`app/Enums/NavigationLocation.php`](../app/Enums/NavigationLocation.php).
- **إضافة** خدمات الأمان وتوليد الهوية: [`app/Services/ThemeCssGenerator.php`](../app/Services/ThemeCssGenerator.php) (تحقق صارم من Hex وحساب تباين WCAG)، [`app/Services/MapUrlSanitizer.php`](../app/Services/MapUrlSanitizer.php) (حصر خرائط جوجل في `https://www.google.com/maps/embed`)، و[`app/Services/SafeUrlValidator.php`](../app/Services/SafeUrlValidator.php).
- **إضافة** صفحات إعدادات Filament 5: [`app/Filament/Pages/ManageGeneralSettings.php`](../app/Filament/Pages/ManageGeneralSettings.php) و[`app/Filament/Pages/ManageThemeSettings.php`](../app/Filament/Pages/ManageThemeSettings.php) مع التحقق الخادمي وتفريغ الكاش عند الحفظ.

### القوائم، الواجهة المتجاوبة، والاختبارات
- **إضافة** نظام القوائم الموحد: ترحيل [`2026_11_21_000002_create_navigation_items_table.php`](../database/migrations/2026_11_21_000002_create_navigation_items_table.php)، نموذج [`app/Models/NavigationItem.php`](../app/Models/NavigationItem.php)، سياسة المنع الافتراضي [`app/Policies/NavigationItemPolicy.php`](../app/Policies/NavigationItemPolicy.php)، مورد [`app/Filament/Resources/NavigationItemResource.php`](../app/Filament/Resources/NavigationItemResource.php) وصفحاته (`ListNavigationItems` / `CreateNavigationItem` / `EditNavigationItem`)، والـ Seeder [`database/seeders/NavigationItemSeeder.php`](../database/seeders/NavigationItemSeeder.php) المرتبط في [`DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php).
- **إضافة** أصول الشعار [`public/images/brand/logo.png`](../public/images/brand/logo.png) و[`public/images/brand/favicon.png`](../public/images/brand/favicon.png)، ونموذج العرض [`app/Support/SiteShellViewModel.php`](../app/Support/SiteShellViewModel.php)، وخدمة [`app/Services/SiteShellData.php`](../app/Services/SiteShellData.php)، مع تحديث [`HomeController.php`](../app/Http/Controllers/HomeController.php).
- **إضافة وتحديث** هيكل الواجهة والخطوط والأسلوب: [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php)، [`navbar.blade.php`](../resources/views/components/layout/navbar.blade.php) (قائمة موبايل أصلية بـ `popover="auto"` و`aria-current="page"` ومبدل المظهر الاختياري ثنائي الحالة)، [`footer.blade.php`](../resources/views/components/layout/footer.blade.php)، [`floating-actions.blade.php`](../resources/views/components/layout/floating-actions.blade.php) (زر واتساب العائم للديسكتوب + شريط الاتصال وواتساب للموبايل)، [`home.blade.php`](../resources/views/home.blade.php)، [`resources/css/app.css`](../resources/css/app.css) (`IBM Plex Sans Arabic` + `Cairo Variable` + قواعد `color-scheme` والخصائص المنطقية فقط)، [`resources/js/app.js`](../resources/js/app.js)، و[`lang/ar/ui.php`](../lang/ar/ui.php) / [`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة وتحديث** اختبارات المرحلة 1 وتوثيقها: [`tests/Unit/MapUrlSanitizerTest.php`](../tests/Unit/MapUrlSanitizerTest.php)، [`tests/Unit/ThemeCssGeneratorTest.php`](../tests/Unit/ThemeCssGeneratorTest.php)، [`tests/Feature/SettingsAndThemeTest.php`](../tests/Feature/SettingsAndThemeTest.php)، [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php)، [`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts)، [`docs/STACK.md`](STACK.md)، [`docs/ROADMAP.md`](ROADMAP.md)، و[`AGENTS.md`](../AGENTS.md).

### ترقية معايير Google وأيقونات Material Symbols (مهارة `google-web-standards` · 2026-11-21)
- **إنشاء مهارة عامة على مستوى النظام:** إضافة المهارة الشاملة `google-web-standards` في مسار التخصيص العام (`~/.gemini/config/skills/google-web-standards/SKILL.md` مع المراجع الثلاثة `html-css-standards.md` و`js-ts-shell-doc-standards.md` و`material-symbols-icons.md`) استناداً إلى `google/styleguide` و`google/material-design-icons` لتعمل عبر جميع المشاريع.
- **إضافة** مكوّن الأيقونات الموحّد [`resources/views/components/ui/material-icon.blade.php`](../resources/views/components/ui/material-icon.blade.php) بمسارات Google Material Symbols Outlined الأصلية (`viewBox="0 -960 960 960"`) مع عكس الاتجاه تلقائياً في العربية (`rtl:-scale-x-100`) للأيقونات الاتجاهية وإخفائها عن قارئات الشاشة (`aria-hidden="true"`).
- **تحديث** مكونات الواجهة ([`navbar.blade.php`](../resources/views/components/layout/navbar.blade.php)، [`footer.blade.php`](../resources/views/components/layout/footer.blade.php)، [`floating-actions.blade.php`](../resources/views/components/layout/floating-actions.blade.php)، [`home.blade.php`](../resources/views/home.blade.php)) لاستخدام `<x-ui.material-icon>` مع إبقاء شعار WhatsApp مستقلاً وفق سياسة استبعاد الشعارات التجارية في Material Symbols.
- **تحديث** [`resources/css/app.css`](../resources/css/app.css) (إزالة محدد المعرّف `#site-mobile-menu` واستبداله بالصنف `.tiqnia-mobile-menu[popover]`، ترتيب الخصائص أبجدياً مع الحفاظ على أولويات التراجع، وتوحيد التنسيق والمسافات)، و[`resources/js/app.js`](../resources/js/app.js) (توثيق JSDoc وصرامة `===` و`const`)، و[`scripts/check.sh`](../scripts/check.sh) (تحسين شروط Bash `[[ ... ]]` ومخرجات STDERR).
- **تحديث** اختبارات [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php) ووثائق [`docs/DESIGN-SYSTEM.md`](DESIGN-SYSTEM.md) و[`docs/CODING-STANDARDS.md`](CODING-STANDARDS.md) و[`AGENTS.md`](../AGENTS.md).

---

## المرحلة 0 — الأساس (معتمدة من المالك ومُدمجة في `main` · 2026-11-21)

### البنية الأساسية وبيئة Docker
- **إضافة** [`Dockerfile`](../Dockerfile) متعدد المراحل (`base` / `dev` / `assets` / `prod`) مبني على `dunglas/frankenphp:1.13.5-php8.4-alpine` + `composer:2.11.2` + `node:24.22.3-alpine`.
- **إضافة** [`compose.yml`](../compose.yml) للبيئة المحلية (`app` على `127.0.0.1:8080` + `mailpit` `v1.34.0` على `127.0.0.1:8025` و`1025` + مجلد `./docker-data:/data` + مجلد حزم `tiqnia_vendor`).
- **إضافة** [`compose.prod.yml`](../compose.prod.yml) للإنتاج على الـ VPS المشترك مع حدود الذاكرة (`512m`) والمجلد الدائم `/opt/tiqnia/data:/data` والشبكة الخارجية `${DOCKER_PROXY_NETWORK:-proxy}`.
- **إضافة** [`docker/Caddyfile`](../docker/Caddyfile) (إيقاف `auto_https` داخل الحاوية، ومنع تنفيذ أي ملف PHP داخل `/storage/*` برمز `403`) و[`docker/entrypoint.sh`](../docker/entrypoint.sh) لتهيئة مسارات `/data`.
- **إضافة** `.gitattributes` لفرض نهايات الأسطر `LF` على سكربتات Linux وملفات PHP/Docker على نظام Windows.

### تطبيق Laravel 13 + Filament 5 والواجهة الأمامية
- **إضافة** هيكل **Laravel `13.43.0`** و**Filament `5.11.4`** (`app/`، `bootstrap/`، `config/`، `database/`، `public/`، `resources/`، `routes/`، `storage/`، `artisan`، [`composer.json`](../composer.json)، [`composer.lock`](../composer.lock)).
- **إضافة** [`config/tiqnia.php`](../config/tiqnia.php) و[`app/Support/TiqniaConfig.php`](../app/Support/TiqniaConfig.php) لقراءة إعدادات المشروع بشكل مكتوب الأنواع بدون استدعاء `env()` خارج `config/`.
- **تحديث** [`config/database.php`](../config/database.php) (تفعيل SQLite WAL ومهلة الانتظار)، و[`config/filesystems.php`](../config/filesystems.php) و[`config/logging.php`](../config/logging.php) لدعم المسارات الدائمة تحت `/data` عبر متغيرات `.env`.
- **تحديث** [`app/Models/User.php`](../app/Models/User.php) (تطبيق `FilamentUser`) و[`app/Providers/Filament/AdminPanelProvider.php`](../app/Providers/Filament/AdminPanelProvider.php) (تفعيل لوحة `/admin` بلون العلامة `#3D4199` واسم «تقنية | Tiqnia»).
- **تحديث** [`database/seeders/DatabaseSeeder.php`](../database/seeders/DatabaseSeeder.php) لزرع حساب المدير الأول من `TiqniaConfig` دون تكرار أو بيانات حقيقية مكشوفة.
- **إضافة** واجهة المرحلة 0 ثنائية اللغة: [`app/Http/Controllers/HomeController.php`](../app/Http/Controllers/HomeController.php)، [`routes/web.php`](../routes/web.php) (`/` عربي RTL و`/en` إنجليزي LTR)، [`resources/views/home.blade.php`](../resources/views/home.blade.php)، وملفات الترجمة [`lang/ar/ui.php`](../lang/ar/ui.php) و[`lang/en/ui.php`](../lang/en/ui.php).
- **إضافة** [`package.json`](../package.json)، `package-lock.json`، [`vite.config.js`](../vite.config.js)، [`resources/css/app.css`](../resources/css/app.css) (Tailwind CSS `4.3.5` + متغيرات الألوان من الشعار + خط `@fontsource/ibm-plex-sans-arabic` مستضاف محلياً)، و[`resources/js/app.js`](../resources/js/app.js) (`alpinejs` `3.17.5`).
- **حذف** الملفات الافتراضية غير المستخدمة من قالب Laravel: `resources/views/welcome.blade.php`، `tests/Feature/ExampleTest.php`، و`tests/Unit/ExampleTest.php`.

### الجودة والاختبارات والتوثيق
- **إضافة** [`pint.json`](../pint.json)، [`phpstan.neon`](../phpstan.neon) (Larastan مستوى 6)، [`phpunit.xml`](../phpunit.xml) (بيئة SQLite معزولة)، [`playwright.config.ts`](../playwright.config.ts) (4 مشاريع: موبايل وديسكتوب بالعربية والإنجليزية).
- **إضافة** اختبارات Pest 5 ([`tests/Pest.php`](../tests/Pest.php)، [`tests/Unit/ArchitectureTest.php`](../tests/Unit/ArchitectureTest.php)، [`tests/Unit/TiqniaConfigTest.php`](../tests/Unit/TiqniaConfigTest.php)، [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php)) واختبار Playwright + Axe ([`tests/e2e/smoke.spec.ts`](../tests/e2e/smoke.spec.ts)).
- **إصلاح** عزل بيئة الاختبار في [`phpunit.xml`](../phpunit.xml) بإضافة متغيرات `<server>` بجانب `<env ... force="true">` لمنع متغيرات حاوية Docker المحقونة في `$_SERVER` من تسريب مسار قاعدة بيانات التطوير إلى `RefreshDatabase` ومسح جدول المستخدمين، مع إضافة اختبارات تراجع في [`tests/Feature/SmokeTest.php`](../tests/Feature/SmokeTest.php) وتوثيق القاعدة في [`docs/TESTING.md`](TESTING.md).
- **إضافة** سكربتات بوابة الجودة المحلية [`scripts/check.sh`](../scripts/check.sh) و[`scripts/check.ps1`](../scripts/check.ps1) (مع دعم تشغيل Docker تلقائياً عبر WSL `Ubuntu-24.04` عند غياب Docker Desktop) وخطاف [`pre-push`](../.githooks/pre-push).
- **تحديث** [`.env.example`](../.env.example) و[`.gitignore`](../.gitignore) (إضافة `docker-data/` وأصول Filament المنشورة)، وتحديث [`AGENTS.md`](../AGENTS.md)، [`CLAUDE.md`](../CLAUDE.md)، [`docs/README.md`](README.md)، [`docs/STACK.md`](STACK.md)، و[`docs/ROADMAP.md`](ROADMAP.md).
- **إضافة** هذا الملف (`docs/CHANGELOG.md`) وتثبيت قاعدة التوثيق الدائمة في `AGENTS.md` و`CLAUDE.md`.

---

## التأسيس الأولي (2026-11-19 — على الفرع `main`)

### `86863f9` — أرشفة الموقع القديم وتنظيم المجلدات
- **نقل (أرشفة)** ملفات الموقع الثابت القديم بالكامل (`index.html`, `about.html`, `services.html`, `portfolio.html`, `contact.html`, `css/`, `js/`, `images/`) إلى [`legacy/`](../legacy/README.md) كمرجع للقراءة فقط.
- **إضافة** [`legacy/README.md`](../legacy/README.md).
- **تحديث** [`AGENTS.md`](../AGENTS.md)، [`README.md`](../README.md)، [`docs/README.md`](README.md)، [`design/brand/README.md`](../design/brand/README.md)، و[`docs/ROADMAP.md`](ROADMAP.md).

### `aab0dc1` — الوثائق التأسيسية وخطة البناء
- **إضافة** ملفات الإرشاد والتهيئة: `AGENTS.md`، `CLAUDE.md`، `README.md`، `.editorconfig`، `.nvmrc`، `.env.example`، `.github/pull_request_template.md`.
- **إضافة** أصول الهوية المنسوخة إلى `design/brand/` (`logo.png`، `favicon.png`، `README.md`).
- **إضافة** الوثائق العربية (`PRD.md`، `ROADMAP.md`، `OPEN-QUESTIONS.md`، `docs/README.md`) والوثائق التقنية الإنجليزية (`STACK.md`، `ARCHITECTURE.md`، `DATA-MODEL.md`، `DESIGN-SYSTEM.md`، `CODING-STANDARDS.md`، `TESTING.md`، `SECURITY.md`، `SEO.md`، `DEPLOYMENT.md`، `DEPLOY-RUNBOOK.md`) وسجل القرارات `docs/adr/0000`–`0006`.

### `cabfc9b` — لقطة الأساس الأولية
- **إضافة** ملف `.gitignore` الأولي وأرشفة النسخة الثابتة الأساسية في Git.
