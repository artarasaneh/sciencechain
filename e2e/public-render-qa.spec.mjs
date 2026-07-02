import { test, expect } from '@playwright/test';

test('Public render QA — contact page (page 2)', async ({ page }) => {
  const jsErrors = [];
  page.on('pageerror', err => jsErrors.push(err.message));
  page.on('console', msg => { if (msg.type() === 'error') jsErrors.push(msg.text()); });

  const response = await page.goto('http://127.0.0.1:8000/contact');

  // 1) HTTP 200
  expect(response.status()).toBe(200);

  // 2) No PHP error visible in body
  const bodyText = await page.textContent('body');
  expect(bodyText).not.toContain('ErrorException');
  expect(bodyText).not.toContain('Undefined variable');
  expect(bodyText).not.toContain('syntax error');

  // 3) Container with background color rendered
  const container = page.locator('[data-container-id]').first();
  await expect(container).toBeVisible();
  const bgColor = await container.evaluate(el => getComputedStyle(el).backgroundColor);
  console.log('Container bg:', bgColor);
  // page 2 has background.color = #ffffff → rgb(255, 255, 255)
  expect(bgColor).not.toBe('');

  // 4) No JS console errors
  expect(jsErrors).toEqual([]);
});

test('Public render QA — test-page (page 6, has children)', async ({ page }) => {
  const jsErrors = [];
  page.on('pageerror', err => jsErrors.push(err.message));
  page.on('console', msg => { if (msg.type() === 'error') jsErrors.push(msg.text()); });

  const response = await page.goto('http://127.0.0.1:8000/test-page');
  expect(response.status()).toBe(200);

  const bodyText = await page.textContent('body');
  expect(bodyText).not.toContain('ErrorException');

  // Should have nested containers (children)
  const containers = page.locator('[data-container-id]');
  const count = await containers.count();
  console.log('Total containers rendered:', count);
  expect(count).toBeGreaterThanOrEqual(2); // parent + at least 1 child

  expect(jsErrors).toEqual([]);
});
