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
