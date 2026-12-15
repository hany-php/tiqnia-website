# Coding Standards (`CODING-STANDARDS`)

## 1. PHP & Static Analysis Rules
- **Strict types:** Start every PHP file in `app/`, `database/`, `routes/`, and `tests/` with `<?php\n\ndeclare(strict_types=1);`.
- **Static analysis (`Larastan`):** Must pass `./vendor/bin/phpstan analyse` at **level 6** (minimum) with zero ignored errors outside reviewed baseline exceptions. Explicit parameter and return types on all methods and closures.
- **Formatting (`Laravel Pint`):** Uses default `laravel` preset (`pint.json` if customized). Every file must pass `./vendor/bin/pint --test`.
- **No `env()` outside `config/`:** Calling `env()` in `app/`, `resources/`, or `routes/` is forbidden so `php artisan config:cache` never breaks in production.

---

## 2. Structure & Size Guidelines
- Keep Controllers single-action or skinny REST (`<= 120` lines). Move business rules to focused Services in `app/Services/` (`<= 200` lines).
- Keep Blade partial blocks modular (`resources/views/blocks/<block_key>.blade.php` — one file per Page Builder block).
- Avoid duplicate logic: extract shared Blade components (`<x-ui.button>`, `<x-ui.section-header>`, `<x-media.webp>`) and PHP helpers/concerns rather than copy-pasting markup or queries.
- Never load full Eloquent models without eager loading relations when rendering lists (`Service::with('media')`, `Project::with(['category', 'media'])`).

---

## 3. Naming Conventions

| Artifact | Convention | Example |
|---|---|---|
| Eloquent Model | Singular PascalCase | `ProjectCategory`, `Inquiry` |
| Table | Plural `snake_case` | `project_categories`, `inquiries` |
| Filament Resource | `<Model>Resource` | `ServiceResource`, `InquiryResource` |
| Policy | `<Model>Policy` | `InquiryPolicy` |
| Service Class | Descriptive noun/action | `ThemeCssGenerator`, `InquirySubmissionService` |
| Blade Component | Kebab-case under `components/` | `<x-ui.service-card />` |
| Page Builder Block | `snake_case` key matching template | `services_grid` -> `resources/views/blocks/services_grid.blade.php` |
| Route Names | Dot-separated locale-agnostic | `public.home`, `public.services.show`, `public.contact.store` |
| Git Branch | `phase-<n>/<topic>` | `phase-1/theme-settings` |
| Commit Message | Conventional Commits | `feat(theme): validate hex tokens in ThemeCssGenerator` |

---

## 4. Framework, Google Standards & UI Rules
- **Mass assignment:** Never use `$guarded = []`. Explicitly declare `$fillable` on every model.
- **Validation:** Every public POST/PATCH action uses a dedicated `FormRequest` class. Every Filament field declaring HTML or URLs validates/sanitizes before saving and rendering (`MapUrlSanitizer`, `ThemeCssGenerator`, safe rich-text tag allowlist).
- **Blade XSS prevention:** Always use `{{ $value }}`. Never use `{!! $value !!}` unless the field passed through a strict HTML sanitizer (`BlogHtmlSanitizer` or Symfony HtmlSanitizer) AND is documented in `SECURITY.md`.
- **Strict Public CSP (No `unsafe-eval` / No Inline Alpine Expressions):** Public pages enforce `script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com` (without `'unsafe-eval'`). Therefore, NEVER put inline Alpine `x-data="{ ... }"` or `x-on:*` JavaScript expressions in public Blade views (`resources/views/**` outside `resources/views/filament/**`). Always wire public UI interactions via `data-*` attributes and clean event listeners in `resources/js/app.js` (and rebuild with `npm run build`).
- **Same-Origin Admin Preview & Studio Tabs:** When a Filament admin action opens a same-origin tab that must return focus to its opener tab and close itself (e.g., Visual Page Studio, `?preview=1` draft previews), use `->extraAttributes(['target' => '_blank', 'rel' => 'opener'])` instead of `->openUrlInNewTab()` (which adds `rel="noopener"` and nulls `window.opener`). Validate any inline Alpine `x-data` edits in `resources/views/filament/**` with `node` before committing.
- **Google Style Guide Alignment (`google-web-standards`):** HTML/CSS/JS/Shell/Markdown files follow Google Style Guide conventions (no CSS `#id` selectors, unitless `0`, alphabetized CSS declarations with progressive-fallback source-order exceptions documented inline, single-quoted CSS/JS strings, `const`/`let`, strict `===`, JSDoc helpers, and `[[ ... ]]` in Bash scripts).
- **Material Symbols & Tailwind RTL:** Render public UI icons exclusively through the allowlisted [`<x-ui.material-icon>`](../resources/views/components/ui/material-icon.blade.php) component (`google/material-design-icons` 24px Outlined SVGs), using logical spacing/alignment (`ms-*`, `me-*`, `text-start`, automatic `rtl:-scale-x-100` on directional icons). Zero raw hex codes in Blade templates.
- **UI copy:** Never hardcode visible Arabic/English strings in Blade or Controllers; put static strings in `lang/ar/*.php` and `lang/en/*.php`, or read from translated Settings/Models.

---

## 5. Error Handling & Logging
- Log exceptions cleanly without leaking customer PII (mask phone numbers/emails in log context: e.g., `010****5603`).
- Fail loudly on invalid configuration or theme security violations internally, while showing friendly localized errors to visitors (never render stack traces when `APP_DEBUG=false`).

---

## 6. Dependency Policy
- Never add a Composer or npm package without checking:
  1. PHP `8.6.0` (with PHP `^8.5` constraint) + Laravel `13` + Filament `5` compatibility.
  2. Maintenance health and security advisories.
  3. Owner approval + exact version pin added to [`STACK.md`](STACK.md).

---

## 7. Pre-Commit Review Checklist
- [ ] `declare(strict_types=1);` present on new PHP files
- [ ] Zero `env()`, `$guarded = []`, unescaped `{!! !!}`, or raw CSS hex values in Blade
- [ ] Logical CSS utilities (`ms-`/`me-`/`text-start`) used instead of `ml-`/`mr-`
- [ ] Zero inline Alpine `x-data`/`x-on` JS expressions on public Blade views (strict CSP without `unsafe-eval`)
- [ ] `pint --test`, `phpstan analyse`, and `TranslationIntegrityTest` / `PageStudioParityTest` pass cleanly
- [ ] Relevant Pest + Playwright tests added/updated
