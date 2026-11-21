# سجل التغييرات والتوثيق (CHANGELOG)

يوثّق هذا الملف **كل إضافة أو تعديل أو حذف** يتم في المشروع بشكل دائم، تنفيذاً لقاعدة صاحب المشروع الصارمة بأن يرافق كل تغيير تحديثٌ فوري للتوثيق.

---

## المرحلة 1 — الإعدادات العامة، الثيم الديناميكي، والهيكل ثنائي اللغة (قيد التنفيذ · 2026-11-21)

### خطة التنفيذ الجارية
- ترقية بيئة التشغيل إلى أحدث إصدار أمني مستقر من PHP (`8.6.0` مع تقييم التوافق أو الرجوع الحتمي إلى `8.5.13`) وإضافة ADR خاص بذلك.
- تفعيل الحزم المطلوبة لـ Spatie Settings وSpatie Translatable وLara Zeus وMcamara Laravel Localization وتجهيز لوحة الإدارة وواجهة الموقع ثنائية اللغة.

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
