# موقع تقنية ونظام إدارة المحتوى | Tiqnia Website & CMS (`تقنية`)

> **ملاحظة التوثيق المستمر:** يتم تحديث هذا الملف (`README.md`) وسجل التغييرات ([`docs/CHANGELOG.md`](docs/CHANGELOG.md)) تلقائياً مع كل ميزة أو تعديل أو مرحلة جديدة في المشروع.

- [القسم العربي — الشرح الوافي ودليل التشغيل عبر Docker](#القسم-العربي--موقع-تقنية-ونظام-إدارة-المحتوى)
- [English Section — Project Overview & Docker Guide](#english-section--tiqnia-website--cms)

---

## القسم العربي — موقع تقنية ونظام إدارة المحتوى

### 1. نبذة عن المشروع
**موقع تقنية (`Tiqnia`)** هو منصة ويب متكاملة ثنائية اللغة (**العربية RTL افتراضياً على `/`، والإنجليزية LTR على `/en`**) مع لوحة تحكم حديثة مبنية على **Filament 5** لشركة **تقنية للحلول التقنية المتكاملة** (طهطا — سوهاج، مصر).

يستبدل المشروع الموقع القديم المكوّن من 5 صفحات HTML ثابتة (المؤرشف للقراءة فقط داخل [`legacy/`](legacy/README.md)) بتطبيق سريع يركز على التحويل والتواصل المباشر (واتساب، اتصال هاتفي، ونموذج تواصل متصل بصندوق رسائل وإشعارات بريدية)، مع تحكم كامل لصاحب المشروع من لوحة الإدارة دون تعديل الكود:
- **الهوية والألوان والخطوط:** تغيير اسم الشركة، الشعار، الأيقونة، ألوان الهوية (مع تحقق أمني صارم وتباين متوافق مع WCAG)، والخطوط المستضافة محلياً (`IBM Plex Sans Arabic` و`Cairo Variable`)، مع خيار تفعيل الوضع الليلي.
- **منشئ الصفحات (16 قسماً + القسم المرن):** بناء وترتيب وإخفاء/إظهار أقسام الصفحات عبر 16 قالباً جاهزاً (12 قسماً أساسياً + `store_products` و`youtube_videos` و`custom_block` و`flexible_section`) مع استوديو المعاينة المباشرة (`PageStudio`).
- **الخدمات ومعرض الأعمال:** تغطي مسارات الشركة الخمسة (التجهيزات والكمبيوتر، كاميرات المراقبة، إنذار الحريق، الحلول البرمجية، وإدارة وسائل التواصل الاجتماعي) مع صور WebP تلقائية (المرحلة 3).
- **التواصل والـ SEO:** صندوق طلبات مع حماية ضد السبام وبريد إشعارات قابل للتعديل (المرحلة 4)، وخرائط موقع ثنائية اللغة وبيانات `LocalBusiness` (المرحلة 5).
- **إدارة المستخدمين والصلاحيات التفصيلية والمصادقة الثنائية:** إدارة كاملة لحسابات لوحة التحكم (إضافة، تعديل، تفعيل/تعطيل، حذف) مع مصفوفة صلاحيات دقيقة (130 صلاحية عبر جميع أقسام الموقع والمتجر والشحن والكوبونات والمرتجعات والسلات المتروكة وتنبيهات التوفر والتقييمات والباقات والمدونة والعملاء ومزامنة الكاشير والتقارير المالية والأمان والإعدادات) للتحكم في كل إجراء لكل مستخدم على حدة ([`ADR-0010`](docs/adr/0010-user-management-and-granular-permissions.md))، مع دعم **المصادقة الثنائية الاختيارية (`TOTP 2FA` + رموز الاسترداد)** من ملف كل مدير (`/admin/profile`).
- **مركز التقارير والإحصائيات المتوافق مع الخصوصية (المرحلة 11):** تتبّع زيارات خادمي بدون كوكيز أو تخزين `IP` (`analytics_daily_*` مع فلترة البوتات) ونقرات التحويل (`واتساب`، `اتصال`، `إضافة للسلة`، `تشغيل فيديو`)، مع لوحة `/admin/reports-center` (4 تبويبات للمبيعات والمخزون الراكد، الزيارات والتحويلات، أداء المحتوى، والعملاء والاستفسارات) وتصدير `.xlsx`/`.csv` وعزل تام للتكلفة والأرباح بصلاحية مستقلة (`reports.financial.view`).
- **تطبيق الويب التقدمي (PWA) والشعار المتجهي (`SVG`):** إمكانية تثبيت الموقع ولوحة التحكم (`/admin`) على الهاتف والكمبيوتر عبر `manifest.webmanifest` ديناميكي بلغتين، وأيقونات `PNG` و`Maskable` و`Apple Touch` مولّدة من شعار تقنية المتجهي (`design/brand/logo.svg`)، و`Service Worker` آمن (بدون تخزين بيانات الأدمن أو السلة/الطلبات في الكاش)، وصفحة عدم اتصال (`/offline`)، وتحكم كامل من صفحة إعدادات `PWA` في Filament.

### 2. البنية التقنية والإصدارات المثبتة
- **بيئة التشغيل:** `PHP 8.6.0` داخل صورة `dunglas/frankenphp:1.14.3-php8.6-alpine` (خادم Caddy + FrankenPHP على المنفذ الداخلي `8080`).
- **الإطار الأساسي ولوحة التحكم:** `Laravel 13.49.0` + `Filament 5.12.7` + `Livewire 4.4.13`.
- **قاعدة البيانات:** `SQLite` في وضع `WAL` محفوظة على قرص المضيف الدائم (`/data/database/database.sqlite` محلياً تحت `./docker-data/`).
- **الواجهة الأمامية والأيقونات:** `Tailwind CSS 4.3.5` (مع الخصائص المنطقية فقط لدعم RTL/LTR)، `Vite 8.4.6`، `Alpine.js 3.17.6`، خطوط `IBM Plex Sans Arabic` و`Cairo` مستضافة محلياً، وأيقونات **Google Material Symbols Outlined** عبر مكوّن [`<x-ui.material-icon>`](resources/views/components/ui/material-icon.blade.php).
- **الوسائط والأمان والتوطين والمتجر:** `spatie/laravel-medialibrary` (`11.25.3`) + `filament/spatie-laravel-media-library-plugin` (`5.12.7`) لتحويل الصور تلقائياً إلى `WebP`، `spatie/laravel-honeypot` (`4.7.3`) للحماية من السبام، `spatie/laravel-sitemap` (`8.2.2`) لخرائط الموقع ثنائية اللغة، `phpoffice/phpspreadsheet` (`5.13.0`) لمركز استيراد وتصدير المنتجات والتصنيفات بصيغتي `.xlsx` و`.csv` (متوافق مع ملفات برنامج الكاشير والمخزون مع معاينة مقارنة وتحديد انتقائي قبل الحفظ)، بالإضافة إلى `spatie/laravel-settings` (`3.10.6`)، `spatie/laravel-translatable` (`6.15.2`)، `lara-zeus/spatie-translatable` (`2.2.4`)، و`mcamara/laravel-localization` (`2.4.2`).
- **الجودة والاختبارات:** `Laravel Pint` (`1.33.0`), `Larastan` مستوى 6 (`3.16.0`), `Pest` (`5.5.0`), و`Playwright` (`1.66.1`) + `@axe-core/playwright` (`4.14.1`).

### 3. حالة المراحل الحالية
- **المرحلة 0 (الأساس وبيئة Docker وبوابة الجودة):** مكتملة ومعتمدة ✅
- **المرحلة 1 (الإعدادات العامة، الثيم الديناميكي، القوائم، والهيكل ثنائي اللغة + ترقية PHP 8.6.0 ومعايير Google):** مكتملة ومعتمدة ✅
- **المرحلة 2 (منشئ الصفحات ذو الـ 12 قسماً والصفحات الأساسية):** مكتملة ومعتمدة ✅
- **المرحلة 3 (الخدمات، معرض الأعمال، تحويل الصور WebP + تحسين لوحة التحكم والترتيب بالسحب والإفلات والترقيم اليدوي):** مكتملة ومعتمدة ✅
- **المرحلة 4 (نموذج التواصل التفاعلي، صندوق الطلبات، البريد عبر Mailpit، والحماية من السبام):** مكتملة ومعتمدة ✅
- **المرحلة 5 (السيو `SEO` و`JSON-LD` وخرائط الموقع والخصوصية وفحص Lighthouse الشامل):** مكتملة ومعتمدة ✅
- **المرحلة 6 (النشر على الـ VPS وإطلاق الدومين `tiqniacom.com`):** مكتملة ✅
- **المرحلة 7أ (المتجر الإلكتروني: كتالوج متطور بـ 37 نمطاً تعبيرياً + مكتبة Google Material Symbols الكاملة 3,945 أيقونة مستضافة محلياً تُحمّل عند الطلب فقط وفلاتر فورية حسب الشركة والموديل والسعر والتوفر، مركز إعدادات كامل بأزرار ترتيب وسحب وإفلات للتحكم في كل بلوكات وأنماط المتجر والسلة، سلة تسوق مطوّرة بتفريغ كامل وحذف منتج، طلب كاش عند الاستلام، صورة أساسية + معرض للصور، ومركز استيراد/تصدير Excel/CSV وZIP للصور):** مكتملة ومعتمدة ✅
- **المرحلة 8 (مكتبة الفيديو — قنوات وفيديوهات يوتيوب: استيراد من رابط القناة والاختيار منها، منع التكرار مع رسالة باسم القناة، صفحات `/videos` وربطها بقسم الصفحات والقوائم بنفس نمط المتجر، سيو `VideoObject`):** مكتملة ومعتمدة في [`docs/VIDEOS-PLAN.md`](docs/VIDEOS-PLAN.md) و[`ADR-0011`](docs/adr/0011-youtube-video-library.md) ✅
- **مراحل التوسعة لما بعد الإطلاق (`v2.0` — الخطة في [`docs/EXPANSION-PLAN.md`](docs/EXPANSION-PLAN.md)):** قوائم تشغيل الفيديو والمزامنة اليومية التلقائية وتنبيهات اللوحة (`8ب`) ✅ · المدونة والمقالات التقنية (`9`) ✅ · حسابات العملاء الاختيارية (`10`) ✅ · مزامنة المخزون والكتالوج والوسائط ثنائية الاتجاه v1.1 مع `TechZone-POS` (`7ج` + `/api/v1/pos/*` v1.1) ✅ · مركز التقارير والإحصائيات باللوحة (`11`) ✅ (مكتملة بالكامل 🎉)
- **المرحلة 12 (تحسينات المتجر واللوجستيات):** مناطق ورسوم الشحن المرنة وحد الشحن المجاني (`12.1`) ✅ · كوبونات الخصم وحساب صافي الأرباح بعد الخصومات (`12.2`) ✅ · فواتير وإيصالات الطلبات القابلة للطباعة (`12.3`) ✅ · قائمة المفضلة وتنبيهات «أبلغني عند التوفر» (`12.4`) ✅ (مكتملة بالكامل 🎉)
- **المرحلة 13 (الإغلاق والجودة الشاملة):** رفع Mobile Lighthouse Accessibility إلى `100/100`، توسيع اختبارات Playwright E2E، مزامنة كل الوثائق المتأخرة، وتوثيق النسخ الاحتياطي خارج السيرفر ✅
- **المرحلة 14 (نمو المتجر والتحويل وخدمة ما بعد البيع):** الأسعار قبل الخصم والعدّاد التنازلي، تقييمات العملاء المعتمدة + `JSON-LD`، جدول المواصفات والمقارنة الجانبية (`/compare`)، الباقات المجمعة (`/bundles`) بخصم مخزون ذري، وتتبع السيريال والاستعلام الآمن عن الضمان (`/warranty`) ✅
- **المرحلة 15 (التشغيل اللوجستي، المرتجعات، الرسائل التلقائية، وتدقيق الأمان والأداء):** تتبع الشحنات وبوليصة الشحن (`A6`/`A4`)، المرتجعات والاستبدال (`14` يوماً وفق قانون حماية المستهلك المصري)، رسائل حالة الطلب وطلبات التقييم (`3` أيام)، السلات المتروكة بموافقة صريحة (`PDPL` وحذف تلقائي بعد `30` يوماً)، اختبار الضغط المحلي (`scripts/load-test.mjs`)، اختبارات أمان المرحلة 14 (`Phase14SecurityAuditTest`)، وتجربة استرجاع النسخ الاحتياطي (`backup.sh --restore-drill`) ✅ *(مع بقاء الدفع أونلاين `7ب`، ربط تطبيق `TechZone-POS`، شات بوت `A2UI`، وإشعارات WhatsApp API كخطط مستقبلية مؤجلة)*.

---

### 4. دليل التشغيل الكامل باستخدام Docker (التطوير المحلي)

#### المتطلبات المسبقة
- **Docker** و**Docker Compose** (على Windows: يُنصح بتشغيل Docker داخل **WSL `Ubuntu-24.04`** إن لم يكن Docker Desktop مفعّلاً؛ وتكتشف سكربتات المشروع ذلك تلقائياً).
- **Node.js `24.24.0`** (أو `24.22.1+`) مع `npm` لبناء أصول الواجهة وتشغيل اختبارات Playwright.

#### خطوات التشغيل لأول مرة
1. **نسخ ملف البيئة وتعبئة بيانات الإدارة:**
   ```bash
   cp .env.example .env
   ```
   افتح ملف `.env` وحدّد القيم الآمنة لبيئتك (لا ترفع ملف `.env` إلى Git أبداً):
   - `ADMIN_EMAIL` (البريد الإلكتروني للدخول إلى `/admin`)
   - `ADMIN_PASSWORD` (كلمة مرور قوية للمدير)
   - `ADMIN_NOTIFICATION_EMAIL` (البريد الذي يستلم إشعارات نموذج التواصل)

2. **بناء وتشغيل حاويات Docker (`app` + `mailpit`):**
   ```bash
   docker compose up -d --build
   ```
   > **ملاحظة لمستخدمي Windows + WSL:** إذا كان محرك Docker يعمل داخل WSL `Ubuntu-24.04`، نفّذ أوامر Docker من داخل طرفية `wsl -d Ubuntu-24.04` أو استخدم `./scripts/check.ps1` الذي يتعامل مع ذلك تلقائياً.

3. **توليد مفتاح التطبيق وتجهيز الحزم وقاعدة البيانات:**
   ```bash
   docker compose exec app composer install --no-interaction
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan storage:link
   docker compose exec app php artisan migrate --seed
   ```

4. **تثبيت وبناء أصول الواجهة الأمامية (Tailwind + Vite + الخطوط):**
   ```bash
   npm install
   npm run build
   ```
   *(أو `npm run dev` أثناء التطوير المباشر).*

5. **روابط الوصول المحلية:**
   - الموقع بالعربية (الافتراضي RTL): `http://127.0.0.1:8080/`
   - الموقع بالإنجليزية (LTR): `http://127.0.0.1:8080/en`
   - لوحة التحكم Filament: `http://127.0.0.1:8080/admin`
   - فحص الجاهزية الصحية: `http://127.0.0.1:8080/up`
   - صندوق البريد التجريبي (Mailpit UI): `http://127.0.0.1:8025` (SMTP على المنفذ `1025`)

#### الأوامر اليومية وفحص الجودة
- **تشغيل بوابة الجودة الكاملة (Lint + Larastan + Pest + Vite + Playwright/Axe + Audit):**
  - على Windows (PowerShell):
    ```powershell
    ./scripts/check.ps1
    ```
  - على Linux / macOS / WSL:
    ```bash
    ./scripts/check.sh
    ```
- **إعادة بناء الحاوية بعد تعديل `Dockerfile`:**
  ```bash
  docker compose down && docker compose up -d --build
  ```
- **أخذ نسخة احتياطية آمنة مع التدوير التلقائي واختبار الاستعادة:**
  ```bash
  ./scripts/backup.sh                  # نسخة يومية آمنة (SQLite WAL + الوسائط) مع احتفاظ بـ 14 يومية + 4 أسبوعية
  ./scripts/backup.sh --restore-drill  # اختبار استعادة غير مدمر للتحقق من سلامة النسخة
  ```
  *(تُحفظ البيانات والملفات المرفوعة محلياً داخل `./docker-data/` فلا تُحذف عند إيقاف الحاوية بـ `docker compose down`).*

#### نظرة عامة على النشر في الإنتاج (`compose.prod.yml`)
- يستهدف الخادم الافتراضي المشترك (VPS) عبر [`compose.prod.yml`](compose.prod.yml) وربط الشبكة الخارجية `${DOCKER_PROXY_NETWORK:-proxy}` (Traefik أو Nginx Proxy Manager) **دون ربط المنفذين `80` أو `443`**.
- تُحفظ البيانات الدائمة على المضيف داخل `${TIQNIA_DATA_DIR:-/opt/tiqnia/data}:/data` مع حد ذاكرة `512m`، ويمكن تحديث نشر الإنتاج لاحقاً بأمر واحد عبر [`scripts/update.sh`](scripts/update.sh) مع **رجوع تلقائي (Auto-Rollback)** للنسخة السابقة وقاعدة البيانات إذا فشل الفحص الصحي بعد التحديث؛ للتفاصيل راجع [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) و[`docs/DEPLOY-RUNBOOK.md`](docs/DEPLOY-RUNBOOK.md).

---

## English Section — Tiqnia Website & CMS

### 1. Project Overview
**Tiqnia (`تقنية`)** is a bilingual corporate website (**Arabic RTL default at `/`, English LTR at `/en`**) and **Filament 5** CMS for Tiqnia Integrated Technology Solutions (Tahta, Sohag, Egypt).

It replaces the archived 5-page static HTML site (kept read-only under [`legacy/`](legacy/README.md)) with a fast, conversion-focused web application (WhatsApp, click-to-call, and contact form with database inbox + configurable notifications) managed entirely from `/admin`:
- **Dynamic Brand & Theme Controls:** Manage company identity, contact info, Google Maps embed URL (strictly allowlisted), social links, palette hex colors (WCAG contrast-checked via `ThemeCssGenerator`), self-hosted fonts (`IBM Plex Sans Arabic` / `Cairo Variable`), and an optional visitor dark-mode toggle.
- **16-Section Page Builder & Visual Studio:** Build, reorder, toggle visibility, and preview bilingual pages from 16 reusable blocks (12 core + `store_products`, `youtube_videos`, `custom_block`, `flexible_section`) with split-screen live preview.
- **Services, Portfolio & Media (Phase 3):** Dedicated pages for Tiqnia's 5 core tracks (Hardware & IT, CCTV, Fire Alarms, Software Development, Digital Marketing), filterable portfolio with sample badges, and automated `WebP` conversions.
- **Leads, Anti-Spam & Local SEO:** Contact form with honeypot, timing check, rate limiting, optional Turnstile, and database inbox (Phase 4), plus bilingual `sitemap.xml`, `LocalBusiness` JSON-LD, and HTTP `301` redirects from legacy URLs (Phase 5).
- **Admin Users, Granular Permissions & Optional TOTP 2FA:** Full Filament user management (create, edit, activate/deactivate, delete) with 130 granular per-user permissions across every admin resource, setting, shipping zones, promo coupons, order returns, abandoned carts, stock alerts, product reviews, product bundles, blog, customer, POS sync, financial report, and security action, quick role presets, anti-escalation / last-super-admin protection ([`ADR-0010`](docs/adr/0010-user-management-and-granular-permissions.md)), and optional per-admin TOTP 2FA with recovery codes inside `/admin/profile`.
- **Privacy-First Visitor Analytics & Reports Center (Phase 11):** Cookie-free, IP-free server-side daily visitor rollups (`analytics_daily_*`, bot/prefetch/admin filtered) and conversion beacons (`whatsapp_click`, `phone_click`, `add_to_cart`, `video_play`), plus the 4-tab `/admin/reports-center` dashboard (Sales & Frozen-COGS Profit/Slow-Stock, Traffic & Conversions, Content Performance, Customers & Inquiries), `.xlsx`/`.csv` exports, scheduled `analytics:prune`, and strict financial isolation behind `reports.financial.view`.
- **Progressive Web App (PWA) & Vector Brand Logo:** Installable web app experience across both the public site and Filament `/admin` panel with bilingual dynamic manifests (`/manifest.webmanifest`, `/en/manifest.webmanifest`), dedicated `ManagePwaSettings` admin page, safe zero-dependency Service Worker (`public/sw.js` — never caches admin/Livewire/cart/checkout/order routes), bilingual `/offline` fallback pages, subtle install buttons, and hand-crafted vector brand logo (`design/brand/logo.svg`) with `192px`/`512px`/`maskable`/`apple-touch-icon` assets.
- **Storefront Catalog, Smart Live Filters & Storefront Command Center (Phase 7a):** Bilingual `/shop` & `/en/shop` storefront with instant live facet filtering (brand/company, model/SKU & quick specs, EGP price presets, availability/featured), mobile native `<dialog>` filter drawer, 37 curated archetypes + full self-hosted Google Material Symbols library (`material-symbols@0.51.0`, 3,945 icons loaded strictly on-demand), separate primary cover + 8-photo gallery in Filament with clean thumbnail table columns, 4-tab `ManageStoreSettings` storefront customization (with Up/Down & drag-and-drop repeater controls and navbar cart visibility sync), redesigned two-column `/cart` with quantity steppers & Clear Cart confirmation modal, and unified Excel/CSV + bulk ZIP image import/export.

### 2. Pinned Stack & Current Status
- **Runtime:** `PHP 8.6.0` (`dunglas/frankenphp:1.14.3-php8.6-alpine`, internal HTTP port `8080`).
- **Framework & Admin:** `Laravel 13.49.0`, `Filament 5.12.7`, `Livewire 4.4.13`.
- **Database:** `SQLite` (WAL mode) persisted on host bind mount (`/data/database/database.sqlite` -> `./docker-data/`).
- **Frontend & Icons:** `Tailwind CSS 4.3.5` (logical properties only), `Vite 8.4.6`, `Alpine.js 3.17.6`, self-hosted `@fontsource/ibm-plex-sans-arabic` & `@fontsource-variable/cairo`, and **Google Material Symbols Outlined** via [`<x-ui.material-icon>`](resources/views/components/ui/material-icon.blade.php).
- **Packages:** `spatie/laravel-medialibrary` (`11.25.3`), `filament/spatie-laravel-media-library-plugin` (`5.12.7`), `spatie/laravel-honeypot` (`4.7.3`), `spatie/laravel-sitemap` (`8.2.2`), `phpoffice/phpspreadsheet` (`5.13.0`), `spatie/laravel-settings` (`3.10.6`), `spatie/laravel-translatable` (`6.15.2`), `lara-zeus/spatie-translatable` (`2.2.4`), `mcamara/laravel-localization` (`2.4.2`).
- **Quality & Testing:** `Laravel Pint` (`1.33.0`), `Larastan` level 6 (`3.16.0`), `Pest` (`5.5.0`), `Playwright` (`1.66.1`) + `@axe-core/playwright` (`4.14.1`).
- **Progress:** Phase 0 ✅ · Phase 1 ✅ · Phase 2 ✅ · Phase 3 ✅ · Phase 4 ✅ · Phase 5 ✅ · Phase 6 ✅ · Phase 7a ✅ · Phase 8 (YouTube Video Library) ✅ · Phase 8b (Saved Video Playlists & Daily YouTube Discovery Alerts) ✅ · Phase 9 (Bilingual Tech Blog) ✅ · Phase 10 (Customer Accounts, Address Book & PDPL Rights) ✅ · Phase 7c (`TechZone-POS` Full Two-Way Unified Sync v1.1 — `/api/v1/pos/*`) ✅ · Phase 11 (Admin Reports Center & Privacy-First Analytics) ✅ · Phase 12 (Store Logistics & Conversion: Shipping Zones, Promo Coupons, Printable Invoices, Wishlist & Back-in-Stock Alerts) ✅ · Phase 13 (Quality, Accessibility `100/100`, E2E Coverage & Docs Closure) ✅ · Phase 14 (Store Growth & After-Sales Trust: Compare-at Discounts & Flash Offers, Moderated Reviews + JSON-LD, Specs & `/compare`, Atomic Bundles `/bundles`, Serial Warranty Lookup `/warranty`) ✅ · Phase 15 (Operations, Returns, Lifecycle Emails & Security Audit: Shipment Tracking & Waybill, 14-day Returns, Status & 3-day Review Emails, Opt-in PDPL Abandoned Carts, Local Load Test, Phase 14 Security Audit Suite & Verified Backup Restore Drill) ✅. *(Deferred future plans: `7b` online payments, `7c` desktop `TechZone-POS` integration, `A2UI` chatbot, and WhatsApp Business API notifications.)*

### 3. Docker Setup & Running Locally

#### Prerequisites
- **Docker** & **Docker Compose** (on Windows, WSL `Ubuntu-24.04` Docker Engine is supported natively alongside Docker Desktop).
- **Node.js `24.24.0`** (`24.22.1+`) and `npm`.

#### First-Time Setup
1. **Create `.env` from template:**
   ```bash
   cp .env.example .env
   ```
   Set `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and `ADMIN_NOTIFICATION_EMAIL` in `.env` (never commit `.env`).

2. **Build and start the Docker containers (`app` + `mailpit`):**
   ```bash
   docker compose up -d --build
   ```

3. **Install PHP dependencies, generate app key, link storage, and migrate/seed:**
   ```bash
   docker compose exec app composer install --no-interaction
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan storage:link
   docker compose exec app php artisan migrate --seed
   ```

4. **Install and build frontend assets:**
   ```bash
   npm install
   npm run build
   ```

5. **Local URLs:**
   - Arabic public site (default RTL): `http://127.0.0.1:8080/`
   - English public site (LTR): `http://127.0.0.1:8080/en`
   - Filament Admin Panel: `http://127.0.0.1:8080/admin`
   - Health endpoint: `http://127.0.0.1:8080/up`
   - Mailpit inbox UI: `http://127.0.0.1:8025` (SMTP on `:1025`)

#### Quality Gate & Useful Commands
```powershell
# Windows (runs Pint --test, Larastan level 6, Pest, JS lint + Vite build, Playwright+Axe, Composer/npm audit)
./scripts/check.ps1
```
```bash
# Linux / macOS / WSL
./scripts/check.sh

# Rebuild container after Dockerfile updates
docker compose down && docker compose up -d --build

# Safe WAL-aware SQLite + media backup (14 daily / 4 weekly retention) & non-destructive restore drill
./scripts/backup.sh
./scripts/backup.sh --restore-drill
```

#### Production Deployment Overview
[`compose.prod.yml`](compose.prod.yml) connects to the shared VPS reverse proxy network (`${DOCKER_PROXY_NETWORK:-proxy}`, Traefik/NPM) without binding host ports `80` or `443`, persists data under `${TIQNIA_DATA_DIR:-/opt/tiqnia/data}:/data`, and enforces a `512m` memory cap. Subsequent code updates on the VPS can be applied via [`scripts/update.sh`](scripts/update.sh) (pre-update SQLite/media backup, `previous_sha` capture, `git pull --ff-only`, container rebuild, `migrate --force`, cache refresh, `/up` & `/` verification, and automatic rollback to the previous commit + DB snapshot on failure). See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) and [`docs/DEPLOY-RUNBOOK.md`](docs/DEPLOY-RUNBOOK.md).

---

## Repository Structure & Documentation
```text
.
├── AGENTS.md                 # Non-negotiable engineering & workflow rules
├── CLAUDE.md                 # Session checklist & owner communication rules
├── README.md                 # Comprehensive Arabic + English overview & Docker guide
├── Dockerfile                # Multi-stage FrankenPHP (PHP 8.6.0) + Node 24 build
├── compose.yml               # Local dev stack (app :8080 + mailpit :8025/:1025)
├── compose.prod.yml          # Shared VPS production stack (external proxy network)
├── app/                      # Enums, Filament, Http, Models, Policies, Services, Settings, Support
├── config/                   # Laravel, localization, settings & Tiqnia configs
├── database/                 # Migrations, settings migrations, seeders, factories
├── design/brand/             # Brand source logo, favicon & palette notes
├── docs/                     # Arabic owner docs (PRD, ROADMAP) & English specs + ADRs + CHANGELOG
├── lang/                     # Bilingual UI translations (ar/ and en/)
├── legacy/                   # Read-only archive of the original static HTML site
├── resources/                # Tailwind v4 CSS, JS, Blade layouts, components & pages
├── scripts/                  # Quality gate (check.ps1 / check.sh), Lighthouse (lighthouse.sh), backups (backup.sh) & VPS update (update.sh)
└── tests/                    # Pest (Unit/Feature) & Playwright + Axe (e2e/) suites
```

- **AI agents & developers:** [`AGENTS.md`](AGENTS.md) · [`CLAUDE.md`](CLAUDE.md) · [`docs/FILES.md`](docs/FILES.md) · [`docs/STACK.md`](docs/STACK.md) · [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · [`docs/DATA-MODEL.md`](docs/DATA-MODEL.md) · [`docs/DESIGN-SYSTEM.md`](docs/DESIGN-SYSTEM.md) · [`docs/CODING-STANDARDS.md`](docs/CODING-STANDARDS.md)
- **Project owner (Arabic):** [`docs/README.md`](docs/README.md) · [`docs/PRD.md`](docs/PRD.md) · [`docs/ROADMAP.md`](docs/ROADMAP.md) · [`docs/STORE-PLAN.md`](docs/STORE-PLAN.md) · [`docs/VIDEOS-PLAN.md`](docs/VIDEOS-PLAN.md) · [`docs/CHANGELOG.md`](docs/CHANGELOG.md)

<!-- Updated 2026-11-28: Dynamic homepage selection (`is_homepage`), super-admin `is_system` control, `store_products` & `custom_block` Page Builder blocks, and `ContentBlockResource` custom blocks manager (72 granular permissions). -->

<!-- Updated 2026-11-28: Added Odoo-style Theme Engine (color presets, typography, layout, components) and Visual Page Studio (split live preview, desktop/mobile toggle, click-to-select, Undo/Redo). -->
<!-- Updated 2026-11-28 (Phase 3): Added alert_banner, countdown_timer, progress_bars, blockquote, and quick_buy_product widgets inside FlexibleSection. -->
