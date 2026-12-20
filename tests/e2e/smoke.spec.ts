import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import { expect, test } from '@playwright/test';

function resolveE2eVisitorEmail(): string {
  const fromEnv = process.env.E2E_VISITOR_EMAIL?.trim();
  if (fromEnv) {
    return fromEnv;
  }

  try {
    const envPath = path.resolve(process.cwd(), '.env');
    if (fs.existsSync(envPath)) {
      const match = fs.readFileSync(envPath, 'utf8').match(/^E2E_VISITOR_EMAIL=(.+)$/m);
      if (match?.[1]) {
        const cleaned = match[1].trim().replace(/^["']|["']$/g, '');
        if (cleaned) {
          return cleaned;
        }
      }
    }
  } catch {
    // Fallback to default test address
  }

  return 'e2e-visitor@example.com';
}

async function attachErrorListeners(page: import('@playwright/test').Page) {
  const errors: string[] = [];
  page.on('pageerror', (err) => errors.push(`pageerror: ${err.message}`));
  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      errors.push(`console.error: ${msg.text()}`);
    }
  });
  return errors;
}

async function assertResponsiveShell(page: import('@playwright/test').Page) {
  const viewportWidth = page.viewportSize()?.width ?? 1440;

  if (viewportWidth < 768) {
    const toggle = page.getByTestId('mobile-menu-toggle');
    const popover = page.getByTestId('mobile-menu-popover');

    await expect(toggle).toBeVisible();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(popover).toBeHidden();

    await toggle.click();
    await expect(popover).toBeVisible();
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');

    await page.keyboard.press('Escape');
    await expect(popover).toBeHidden();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');

    const mobileBar = page.getByTestId('mobile-action-bar');
    await expect(mobileBar).toBeVisible();
    await expect(page.getByTestId('mobile-call-action')).toHaveAttribute('href', /^tel:/);
    await expect(page.getByTestId('mobile-whatsapp-action')).toHaveAttribute('href', /wa\.me/);
    await expect(page.getByTestId('whatsapp-fab')).toBeHidden();
  } else {
    await expect(page.getByTestId('mobile-menu-toggle')).toBeHidden();
    await expect(page.getByTestId('mobile-action-bar')).toBeHidden();

    const fab = page.getByTestId('whatsapp-fab');
    await expect(fab).toBeVisible();
    await expect(fab).toHaveAttribute('href', /wa\.me/);
  }
}

async function assertAxeClean(page: import('@playwright/test').Page) {
  const axeResults = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa'])
    .analyze();
  const blockingViolations = axeResults.violations.filter(
    (v) => v.impact === 'critical' || v.impact === 'serious',
  );
  expect(blockingViolations).toEqual([]);
}

test.describe('Phase 1 & 2 Bilingual Page Builder, Shell & A11y Tests', () => {
  test('Arabic root (/) renders 12-block Home page RTL with interactive FAQ accordion and zero a11y issues', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);

    const html = page.locator('html');
    await expect(html).toHaveAttribute('lang', 'ar');
    await expect(html).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('h1')).toBeVisible();
    await expect(page.locator('header nav')).toHaveCount(1);
    expect(await page.locator('header nav > ul > li > a').count()).toBeGreaterThanOrEqual(6);
    await expect(page.getByTestId('navbar-cart-link')).toBeVisible();
    await expect(page.getByRole('contentinfo')).toBeVisible();
    await expect(page.locator('[data-block-type="hero"]')).toBeVisible();
    await expect(page.locator('[data-block-type="services_grid"]')).toBeVisible();
    await expect(page.locator('[data-block-type="featured_portfolio"]')).toBeVisible();

    const firstFaq = page.locator('.tiqnia-accordion-item').first();
    await expect(firstFaq).not.toHaveAttribute('open', '');
    await firstFaq.locator('summary').click();
    await expect(firstFaq).toHaveAttribute('open', '');

    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth,
    );
    expect(hasOverflow).toBe(false);

    await assertResponsiveShell(page);
    await assertAxeClean(page);
    expect(errors).toEqual([]);

    await page.getByTestId('lang-switch').click();
    await expect(page).toHaveURL(/\/en\/?$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
  });

  test('English route (/en) renders LTR cleanly and switches back to Arabic (/)', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    const response = await page.goto('/en');
    expect(response?.status()).toBe(200);

    const html = page.locator('html');
    await expect(html).toHaveAttribute('lang', 'en');
    await expect(html).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('h1')).toBeVisible();
    await expect(page.locator('[data-block-type="hero"]')).toBeVisible();

    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth,
    );
    expect(hasOverflow).toBe(false);

    await assertResponsiveShell(page);
    await assertAxeClean(page);
    expect(errors).toEqual([]);

    await page.getByTestId('lang-switch').click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  });

  test('Bilingual About pages (/about and /en/about) render cleanly without overflow or a11y violations', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    const arRes = await page.goto('/about');
    expect(arRes?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('[data-block-type="about_split"]')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    const enRes = await page.goto('/en/about');
    expect(enRes?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('[data-block-type="about_split"]')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    expect(errors).toEqual([]);
  });

  test('Health check (/up), /ar canonical redirect, draft 404, and Filament admin login (/admin/login) respond cleanly', async ({ page, request }) => {
    const up = await request.get('/up');
    expect(up.status()).toBe(200);

    const arRedirect = await request.get('/ar', { maxRedirects: 0 });
    expect([301, 302]).toContain(arRedirect.status());

    const draftRes = await request.get('/non-existent-draft-page?preview=1');
    expect(draftRes.status()).toBe(404);

    const adminRes = await page.goto('/admin/login');
    expect(adminRes?.status()).toBe(200);
    await expect(page.locator('form')).toBeVisible();
  });
});

test.describe('Phase 3 Services, Portfolio, Media Weight & Link Integrity', () => {
  test('Services catalog, detail page, Portfolio filtering, images, weight (< 1MB) and a11y pass in current locale', async ({ page }) => {
    const errors = await attachErrorListeners(page);
    const isDesktop = (page.viewportSize()?.width ?? 1440) >= 768;

    // 1. Check /services
    const servicesRes = await page.goto('/services');
    expect(servicesRes?.status()).toBe(200);
    await expect(page.locator('h1')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    // 2. Navigate to a service detail page (/services/cameras)
    const serviceDetailRes = await page.goto('/services/cameras');
    expect(serviceDetailRes?.status()).toBe(200);
    await expect(page.locator('h1')).toBeVisible();
    await expect(page.locator('.tiqnia-accordion-item').first()).toBeVisible();
    await assertAxeClean(page);

    // 3. Portfolio catalog + WebP image naturalWidth check + transfer weight < 1 MB
    const portfolioRes = await page.goto('/portfolio');
    expect(portfolioRes?.status()).toBe(200);
    await expect(page.locator('[data-testid="sample-project-badge"]').first()).toBeVisible();

    const mediaReport = await page.evaluate(async () => {
      const imgs = Array.from(document.querySelectorAll('img'));
      for (const img of imgs) {
        if (!img.complete) {
          img.scrollIntoView();
          await new Promise<void>((resolve) => {
            img.addEventListener('load', () => resolve(), { once: true });
            img.addEventListener('error', () => resolve(), { once: true });
            setTimeout(resolve, 3000);
          });
        }
      }
      const brokenImages = imgs
        .filter((img) => img.naturalWidth === 0)
        .map((img) => img.getAttribute('src'));

      const resources = performance.getEntriesByType('resource') as PerformanceResourceTiming[];
      const totalBytes = resources.reduce((sum, entry) => sum + (entry.transferSize || entry.encodedBodySize || 0), 0);

      return { imgCount: imgs.length, brokenImages, totalBytes };
    });

    expect(mediaReport.imgCount).toBeGreaterThanOrEqual(10);
    expect(mediaReport.brokenImages).toEqual([]);
    expect(mediaReport.totalBytes).toBeLessThan(1024 * 1024);

    // 4. Filter by category (?category=security-cameras) and verify card count decreases cleanly
    await page.goto('/portfolio?category=security-cameras');
    await expect(page.locator('article')).toHaveCount(3);
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    // 5. Open a project detail page (/portfolio/retail-cctv-network) and English routes on desktop
    const projectRes = await page.goto('/portfolio/retail-cctv-network');
    expect(projectRes?.status()).toBe(200);
    await expect(page.locator('[data-testid="sample-project-badge"]')).toBeVisible();
    await assertAxeClean(page);

    if (isDesktop) {
      const enPortfolio = await page.goto('/en/portfolio?category=software-web');
      expect(enPortfolio?.status()).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
      await expect(page.locator('article')).toHaveCount(3);
      await assertAxeClean(page);
    }

    expect(errors).toEqual([]);
  });
});

test.describe('Phase 4 Contact Form, Validation, Anti-Spam & Mail Delivery', () => {
  test('Contact page pre-fills service from URL, validates after interaction, submits safely, and passes a11y', async ({ page }, testInfo) => {
    const errors = await attachErrorListeners(page);

    const response = await page.goto('/contact?service=cameras');
    expect(response?.status()).toBe(200);
    await expect(page.locator('h1')).toBeVisible();

    const select = page.locator('select[name="service_slug"]');
    await expect(select).toHaveValue('cameras');

    // Verify validate-input-after-interaction: initially aria-invalid="false", becomes "true" on blur when short
    const nameInput = page.locator('[data-tiqnia-contact-form] input[name="name"]').first();
    await expect(nameInput).toHaveAttribute('aria-invalid', 'false');
    await nameInput.fill('A');
    await nameInput.blur();
    await expect(nameInput).toHaveAttribute('aria-invalid', 'true');

    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    if (testInfo.project.name === 'desktop-ar') {
      // Wait > 3s minimum honeypot fill timer before valid submission
      await page.waitForTimeout(3200);

      await nameInput.fill('اختبار متصفح تقنية');
      await page.locator('[data-tiqnia-contact-form] input[name="phone"]').first().fill('+201055465603');
      await page.locator('[data-tiqnia-contact-form] input[name="email"]').first().fill(resolveE2eVisitorEmail());
      await page.locator('[data-tiqnia-contact-form] textarea[name="message"]').first().fill('أرغب في معاينة تركيب كاميرات مراقبة لفرع الشركة.');
      await page.locator('[data-tiqnia-contact-form] input[name="consent"]').first().check();

      await page.locator('[data-tiqnia-contact-form] button[type="submit"]').first().click();
      await expect(page.getByTestId('contact-success-alert')).toBeVisible();
      await assertAxeClean(page);

      // Verify Mailpit inbox only when using default local Mailpit (skip when E2E_VISITOR_EMAIL targets real SMTP)
      const customVisitorEmail = resolveE2eVisitorEmail();
      if (customVisitorEmail === 'e2e-visitor@example.com' && process.env.E2E_SKIP_MAILPIT !== '1') {
        const mailpitRes = await page.request.get('http://127.0.0.1:8025/api/v1/messages');
        expect(mailpitRes.status()).toBe(200);
        const mailpitJson = await mailpitRes.json();
        expect((mailpitJson.messages || []).length).toBeGreaterThanOrEqual(1);
      }
    }

    expect(errors).toEqual([]);
  });
});

test.describe('Phase 5 SEO, Redirects, Privacy Policy, 404 & Security Headers', () => {
  test('Legacy 301 redirects, trailing slash normalization, sitemap.xml, robots.txt, and security headers pass', async ({ page, request }) => {
    const errors = await attachErrorListeners(page);

    const redirects: Array<[string, string]> = [
      ['/index.html', '/'],
      ['/about.html', '/about'],
      ['/services.html', '/services'],
      ['/portfolio.html', '/portfolio'],
      ['/contact.html', '/contact'],
      ['/about/', '/about'],
      ['/en/', '/en'],
    ];

    for (const [source, expectedDest] of redirects) {
      const res = await request.get(source, { maxRedirects: 0 });
      expect(res.status()).toBe(301);
      const location = res.headers()['location'] ?? '';
      const resolvedPath = new URL(location, 'http://127.0.0.1:8080').pathname;
      expect(resolvedPath).toBe(expectedDest);
    }

    const robotsRes = await request.get('/robots.txt');
    expect(robotsRes.status()).toBe(200);
    const robotsText = await robotsRes.text();
    expect(robotsText).toContain('Disallow: /admin');
    expect(robotsText).toContain('Disallow: /livewire');
    expect(robotsText).toContain('Disallow: /analytics');
    expect(robotsText).toContain('/sitemap.xml');

    const sitemapRes = await request.get('/sitemap.xml');
    expect(sitemapRes.status()).toBe(200);
    expect(sitemapRes.headers()['content-type']).toContain('application/xml');
    const sitemapXml = await sitemapRes.text();
    expect(sitemapXml).toContain('hreflang="ar"');
    expect(sitemapXml).toContain('hreflang="en"');
    expect(sitemapXml).toContain('hreflang="x-default"');
    expect(sitemapXml).toContain('/services/cameras');
    expect(sitemapXml).toContain('/privacy');
    expect(sitemapXml).not.toContain('/admin');

    // Verify metadata, Open Graph image fetchability, JSON-LD, and security headers on Service detail
    const serviceRes = await page.goto('/services/cameras');
    expect(serviceRes?.status()).toBe(200);
    const headers = serviceRes?.headers() ?? {};
    expect(headers['x-content-type-options']).toBe('nosniff');
    expect(headers['x-frame-options']).toBe('SAMEORIGIN');
    expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
    expect(headers['permissions-policy']).toContain('camera=()');
    expect(headers['content-security-policy']).toContain("default-src 'self'");

    await expect(page.locator('link[rel="canonical"]')).toHaveCount(1);
    await expect(page.locator('link[rel="alternate"][hreflang="ar"]')).toHaveCount(1);
    await expect(page.locator('link[rel="alternate"][hreflang="en"]')).toHaveCount(1);
    await expect(page.locator('link[rel="alternate"][hreflang="x-default"]')).toHaveCount(1);

    const ogImageUrl = await page.locator('meta[property="og:image"]').getAttribute('content');
    expect(ogImageUrl).toBeTruthy();
    const ogImageRes = await request.get(ogImageUrl!);
    expect(ogImageRes.status()).toBe(200);

    const jsonLdSchemas = await page.locator('script[type="application/ld+json"]').allTextContents();
    expect(jsonLdSchemas.length).toBeGreaterThanOrEqual(3);
    const parsedTypes = jsonLdSchemas.flatMap((raw) => {
      const obj = JSON.parse(raw);
      return Array.isArray(obj['@type']) ? obj['@type'] : [obj['@type']];
    });
    expect(parsedTypes).toContain('LocalBusiness');
    expect(parsedTypes).toContain('Service');
    expect(parsedTypes).toContain('BreadcrumbList');
    expect(parsedTypes).toContain('FAQPage');

    // Legacy hash redirect helper on /services#fire and /services#social
    await page.goto('/services#fire');
    await expect(page).toHaveURL(/\/services\/fire-alarm$/);

    // Verify admin login emits zero CSP console errors
    await page.goto('/admin/login');
    await expect(page.locator('form')).toBeVisible();

    expect(errors).toEqual([]);
  });

  test('Privacy Policy (/privacy, /en/privacy) and bilingual 404 pages render cleanly with zero a11y or overflow issues', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    for (const [url, expectedDir] of [['/privacy', 'rtl'], ['/en/privacy', 'ltr']] as const) {
      const res = await page.goto(url);
      expect(res?.status()).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('dir', expectedDir);
      await expect(page.locator('h1')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    const contactRes = await page.goto('/contact');
    expect(contactRes?.status()).toBe(200);
    await expect(page.getByTestId('contact-privacy-link')).toHaveAttribute('href', '/privacy');

    expect(errors).toEqual([]);

    const ar404 = await page.goto('/missing-page-e2e-check');
    expect(ar404?.status()).toBe(404);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByTestId('error-404-section')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    const en404 = await page.goto('/en/missing-page-e2e-check');
    expect(en404?.status()).toBe(404);
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(page.getByTestId('error-404-section')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    const unexpected404Errors = errors.filter(
      (msg) => !msg.includes('status of 404 (Not Found)'),
    );
    expect(unexpected404Errors).toEqual([]);
  });
});

test.describe('Phase 7a Store Catalogue, Cart, Checkout & A11y', () => {
  test('Store pages (/shop, /en/shop, product, /cart, /checkout) work cleanly with zero overflow or a11y issues', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    // 1. Arabic RTL /shop + category-aware placeholders + filter drawer/controls
    const arShopRes = await page.goto('/shop');
    expect(arShopRes?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('h1')).toBeVisible();
    await expect(page.getByTestId('shop-results-count')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    // Verify mobile filter modal drawer opens, toggles filter instantly, and closes via Escape
    const viewportWidth = page.viewportSize()?.width ?? 1440;
    if (viewportWidth < 1024) {
      const filterTrigger = page.getByTestId('shop-mobile-filter-trigger');
      const filterDrawer = page.getByTestId('shop-filter-drawer');
      await expect(filterTrigger).toBeVisible();
      await filterTrigger.click();
      await expect(filterDrawer).toBeVisible();
      await expect(filterDrawer).toHaveCSS('opacity', '1');
      await assertAxeClean(page);
      await page.locator('#mobile-in-stock').check();
      await expect(page).toHaveURL(/in_stock=1/);
      await page.keyboard.press('Escape');
      await expect(filterDrawer).toBeHidden();
    } else {
      // Desktop: toggling in-stock applies immediately without clicking any submit button
      await page.locator('#desktop-in-stock').check();
      await expect(page).toHaveURL(/in_stock=1/);
      await expect(page.getByTestId('shop-active-filters')).toBeVisible();
    }

    // Verify brand + model query filtering and active filter chip display
    const filteredShopRes = await page.goto('/shop?brand=dahua&in_stock=1');
    expect(filteredShopRes?.status()).toBe(200);
    await expect(page.getByTestId('shop-active-filters')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    // 2. English LTR /en/shop
    const enShopRes = await page.goto('/en/shop');
    expect(enShopRes?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('h1')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
    await assertAxeClean(page);

    // 3. Open first in-stock purchasable product detail & test cart + checkout form when available
    await page.goto('/shop?in_stock=1');
    const purchasableCard = page
      .locator('article')
      .filter({ has: page.locator('form[action$="/cart/add"] button[type="submit"]') })
      .first();
    if ((await purchasableCard.count()) > 0) {
      await purchasableCard.locator('h2 a').first().click();
      await expect(page).toHaveURL(/\/shop\/[a-z0-9-]+$/);
      await expect(page.locator('h1')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);

      // Add to cart -> /cart
      await page.locator('form[action$="/cart/add"] button[type="submit"]').first().click();
      await expect(page).toHaveURL(/\/cart$/);
      await expect(page.getByTestId('navbar-cart-count')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);

      // Verify coupon form (when enabled) stays strictly inside its summary card container (no flex overflow).
      const couponForm = page.locator('form[action$="/cart/coupon"]').first();
      if ((await couponForm.count()) > 0 && (await couponForm.isVisible())) {
        const couponCheck = await couponForm.evaluate((form) => {
          const btn = form.querySelector('button[type="submit"]');
          if (!btn) return true;
          const formRect = form.getBoundingClientRect();
          const btnRect = btn.getBoundingClientRect();
          return btnRect.left >= formRect.left - 2 && btnRect.right <= formRect.right + 2;
        });
        expect(couponCheck).toBe(true);
      }

      // Navigate to /checkout and verify honeypot fields (checkout + opt-in cart reminder) + a11y
      await page.locator('a[href$="/checkout"]').click();
      await expect(page).toHaveURL(/\/checkout$/);
      await expect(page.locator('form[data-tiqnia-contact-form] input[name="valid_from"]')).toHaveCount(1);
      await expect(page.locator('form[data-testid="abandoned-cart-optin-form"] input[name="valid_from"]')).toHaveCount(1);
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);

      // Test Clear Entire Cart native <dialog> confirmation modal + clean up cart session
      await page.goto('/cart');
      const clearTrigger = page.getByTestId('cart-clear-trigger');
      const clearDialog = page.getByTestId('cart-clear-dialog');
      await expect(clearTrigger).toBeVisible();
      await clearTrigger.click();
      await expect(clearDialog).toBeVisible();
      await assertAxeClean(page);
      await page.keyboard.press('Escape');
      await expect(clearDialog).toBeHidden();

      await clearTrigger.click();
      await expect(clearDialog).toBeVisible();
      await page.getByTestId('cart-clear-confirm-btn').click();
      await expect(page).toHaveURL(/\/cart$/);
      await expect(clearTrigger).toHaveCount(0);
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    } else {
      const cartRes = await page.goto('/cart');
      expect(cartRes?.status()).toBe(200);
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    expect(errors).toEqual([]);
  });
});

test.describe('Progressive Web App (PWA) Manifest, Icons, Service Worker & Offline Fallback', () => {
  test('Manifest, icons, sw.js headers, offline pages, and admin PWA metadata pass with zero a11y issues', async ({ page, request }) => {
    const errors = await attachErrorListeners(page);

    for (const [manifestUrl, expectedLang, expectedDir] of [
      ['/manifest.webmanifest', 'ar', 'rtl'],
      ['/en/manifest.webmanifest', 'en', 'ltr'],
    ] as const) {
      const res = await request.get(manifestUrl);
      expect(res.status()).toBe(200);
      expect(res.headers()['content-type']).toContain('application/manifest+json');
      const manifest = await res.json();
      expect(manifest.id).toBe('/');
      expect(manifest.scope).toBe('/');
      expect(manifest.lang).toBe(expectedLang);
      expect(manifest.dir).toBe(expectedDir);
      expect(manifest.icons.length).toBeGreaterThanOrEqual(4);

      for (const icon of manifest.icons) {
        const iconRes = await request.get(icon.src);
        expect(iconRes.status()).toBe(200);
        expect(iconRes.headers()['content-type']).toContain('image/png');
      }
    }

    const swRes = await request.get('/sw.js');
    expect(swRes.status()).toBe(200);
    expect(swRes.headers()['cache-control']).toContain('no-cache');

    for (const [offlineUrl, expectedDir] of [
      ['/offline', 'rtl'],
      ['/en/offline', 'ltr'],
    ] as const) {
      const res = await page.goto(offlineUrl);
      expect(res?.status()).toBe(200);
      expect(res?.headers()['x-robots-tag']).toContain('noindex');
      await expect(page.locator('html')).toHaveAttribute('dir', expectedDir);
      await expect(page.locator('h1')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    await page.goto('/admin/login');
    await expect(page.locator('link[rel="manifest"]')).toHaveAttribute('href', '/manifest.webmanifest');

    expect(errors).toEqual([]);
  });
});

test.describe('Phase 8 YouTube Video Library (/videos & /en/videos)', () => {
  test('Bilingual /videos and /en/videos render cleanly across viewports without overflow or a11y violations', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    for (const [videosUrl, expectedLang, expectedDir] of [
      ['/videos', 'ar', 'rtl'],
      ['/en/videos', 'en', 'ltr'],
    ] as const) {
      const res = await page.goto(videosUrl);
      expect(res?.status()).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('lang', expectedLang);
      await expect(page.locator('html')).toHaveAttribute('dir', expectedDir);
      await expect(page.locator('h1')).toBeVisible();
      await expect(page.locator('input[type="search"][name="q"]')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    for (const [playlistsUrl, expectedLang, expectedDir] of [
      ['/videos/playlists', 'ar', 'rtl'],
      ['/en/videos/playlists', 'en', 'ltr'],
      ['/blog', 'ar', 'rtl'],
      ['/en/blog', 'en', 'ltr'],
      ['/return-policy', 'ar', 'rtl'],
      ['/en/return-policy', 'en', 'ltr'],
      ['/wishlist', 'ar', 'rtl'],
      ['/en/wishlist', 'en', 'ltr'],
      ['/bundles', 'ar', 'rtl'],
      ['/en/bundles', 'en', 'ltr'],
      ['/compare', 'ar', 'rtl'],
      ['/en/compare', 'en', 'ltr'],
      ['/warranty', 'ar', 'rtl'],
      ['/en/warranty', 'en', 'ltr'],
      ['/account/login', 'ar', 'rtl'],
      ['/en/account/login', 'en', 'ltr'],
      ['/account/register', 'ar', 'rtl'],
      ['/en/account/register', 'en', 'ltr'],
    ] as const) {
      const res = await page.goto(playlistsUrl);
      expect(res?.status()).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('lang', expectedLang);
      await expect(page.locator('html')).toHaveAttribute('dir', expectedDir);
      await expect(page.locator('h1')).toBeVisible();
      const bodyText = await page.locator('body').innerText();
      expect(bodyText).not.toMatch(/pagination\.(previous|next)/);
      expect(bodyText).not.toMatch(/\b(article|laptop_windows|calendar_today|assignment_return|build_circle|compare_arrows|verified_user|rate_review|local_offer)\b/);
      // WCAG 2.5.3 Label in Name: language switcher accessible name includes visible text.
      const langSwitch = page.locator('[data-testid="lang-switch"]');
      if ((await langSwitch.count()) > 0 && (await langSwitch.isVisible())) {
        const visibleText = (await langSwitch.innerText()).trim();
        const ariaLabel = (await langSwitch.getAttribute('aria-label')) ?? '';
        expect(ariaLabel).toContain(visibleText);
      }
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    // If any published blog post or playlist exists, verify detail view too.
    await page.goto('/blog');
    const firstPostLink = page.locator('article h3 a[href^="/blog/"]').first();
    if ((await firstPostLink.count()) > 0) {
      await firstPostLink.click();
      await expect(page).toHaveURL(/\/blog\/[a-z0-9-]+$/);
      await expect(page.locator('h1')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    await page.goto('/videos/playlists');
    const firstPlaylistLink = page.locator('article a[href^="/videos/playlists/"]').first();
    if ((await firstPlaylistLink.count()) > 0) {
      await firstPlaylistLink.click();
      await expect(page).toHaveURL(/\/videos\/playlists\/[a-z0-9-]+$/);
      await expect(page.locator('h1')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);
    }

    // If any published video exists, verify CSP-safe click-to-load player facade & iframe mount with zero console errors.
    await page.goto('/videos');
    const firstVideoLink = page.locator('article h3 a[href^="/videos/"]').first();
    if ((await firstVideoLink.count()) > 0) {
      await page.route('https://www.youtube-nocookie.com/embed/*', (route) =>
        route.fulfill({
          status: 200,
          contentType: 'text/html',
          body: '<!doctype html><html lang="en"><head><title>YouTube Mock</title></head><body>Player Ready</body></html>',
        }),
      );

      await firstVideoLink.click();
      await expect(page).toHaveURL(/\/videos\/[a-z0-9-]+$/);

      const facade = page.locator('[data-video-facade="true"]');
      const playButton = facade.locator('[data-video-play]');
      await expect(facade).toBeVisible();
      await expect(facade.locator('img')).toBeVisible();
      await expect(playButton).toBeVisible();
      await expect(facade.locator('iframe')).toHaveCount(0);
      expect(await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)).toBe(false);
      await assertAxeClean(page);

      await playButton.click();
      const iframe = facade.locator('iframe');
      await expect(iframe).toBeVisible();
      await expect(iframe).toHaveAttribute(
        'src',
        /^https:\/\/www\.youtube-nocookie\.com\/embed\/[A-Za-z0-9_-]{11}\?.*autoplay=1/,
      );
      await page.unroute('https://www.youtube-nocookie.com/embed/*');
    }

    expect(errors).toEqual([]);
  });
});
