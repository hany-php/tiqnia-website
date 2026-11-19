# المشروع القديم — النسخة الثابتة الأصلية (`legacy/`)

يحتوي هذا المجلد على النسخة القديمة الأصلية من موقع شركة **تقنية** (5 صفحات HTML ثابتة + CSS + JavaScript + الصور)، محفوظة هنا كمرجع للقراءة فقط حتى يتم نقل المحتوى والصور في **المرحلة 3** من [خطة التطوير](../docs/ROADMAP.md).

> **ملحوظة التسمية:** سُمّي المجلد بالإنجليزية `legacy/` (المقابل التقني لكلمة «قديم») لتجنّب مشاكل المسارات العربية في أوامر Git وحاويات Docker وخوادم Linux عند النشر.
> **حالة الاستخدام:** للقراءة والمرجع فقط — لا يتم تعديل هذه الملفات ولا تُخدم مباشرةً في بيئة الإنتاج بعد إطلاق النظام الجديد (جميع الروابط القديمة مثل `index.html` و`services.html` تحوَّل تلقائياً بـ `301 Redirect` إلى الروابط الحديثة الموضحة في [`docs/SEO.md`](../docs/SEO.md)).

---

# Legacy Static Website (Read-Only Archive)

This directory archives the original 5-page static Tiqnia HTML/CSS/JS/images site as an untouched reference snapshot prior to scaffolding the Laravel 13 + Filament 5 application in Phase 0.

## Contents
- `index.html`, `about.html`, `services.html`, `portfolio.html`, `contact.html`
- `css/styles.css`
- `js/main.js`
- `images/` (logo, favicon, and 10 sample project PNGs)

**Rules:** Read-only reference. Never modify files here, and never serve `legacy/` directly in production routes.
