import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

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
    await expect(page.locator('header nav > ul > li > a')).toHaveCount(5);
    await expect(page.locator('footer')).toBeVisible();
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
      await page.locator('[data-tiqnia-contact-form] input[name="email"]').first().fill('e2e-visitor@example.com');
      await page.locator('[data-tiqnia-contact-form] textarea[name="message"]').first().fill('أرغب في معاينة تركيب كاميرات مراقبة لفرع الشركة.');
      await page.locator('[data-tiqnia-contact-form] input[name="consent"]').first().check();

      await page.locator('[data-tiqnia-contact-form] button[type="submit"]').first().click();
      await expect(page.getByTestId('contact-success-alert')).toBeVisible();
      await assertAxeClean(page);

      // Verify real SMTP delivery into local Mailpit inbox
      const mailpitRes = await page.request.get('http://127.0.0.1:8025/api/v1/messages');
      expect(mailpitRes.status()).toBe(200);
      const mailpitJson = await mailpitRes.json();
      expect((mailpitJson.messages || []).length).toBeGreaterThanOrEqual(1);
    }

    expect(errors).toEqual([]);
  });
});
