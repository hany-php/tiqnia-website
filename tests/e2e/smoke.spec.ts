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

test.describe('Phase 0 Foundation Smoke Tests', () => {
  test('Arabic root (/) renders RTL cleanly with zero overflow or serious a11y issues', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);

    const html = page.locator('html');
    await expect(html).toHaveAttribute('lang', 'ar');
    await expect(html).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('h1')).toBeVisible();

    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth,
    );
    expect(hasOverflow).toBe(false);

    const axeResults = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21aa'])
      .analyze();
    const blockingViolations = axeResults.violations.filter(
      (v) => v.impact === 'critical' || v.impact === 'serious',
    );
    expect(blockingViolations).toEqual([]);
    expect(errors).toEqual([]);

    await page.getByTestId('lang-switch').click();
    await expect(page).toHaveURL(/\/en\/?$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
  });

  test('English route (/en) renders LTR cleanly and switches back to Arabic', async ({ page }) => {
    const errors = await attachErrorListeners(page);

    const response = await page.goto('/en');
    expect(response?.status()).toBe(200);

    const html = page.locator('html');
    await expect(html).toHaveAttribute('lang', 'en');
    await expect(html).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('h1')).toBeVisible();

    const hasOverflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth,
    );
    expect(hasOverflow).toBe(false);

    const axeResults = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21aa'])
      .analyze();
    const blockingViolations = axeResults.violations.filter(
      (v) => v.impact === 'critical' || v.impact === 'serious',
    );
    expect(blockingViolations).toEqual([]);
    expect(errors).toEqual([]);

    await page.getByTestId('lang-switch').click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  });

  test('Health check (/up) and Filament admin login (/admin/login) respond cleanly', async ({ page, request }) => {
    const up = await request.get('/up');
    expect(up.status()).toBe(200);

    const adminRes = await page.goto('/admin/login');
    expect(adminRes?.status()).toBe(200);
    await expect(page.locator('form')).toBeVisible();
  });
});
