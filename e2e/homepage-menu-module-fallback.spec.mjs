import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 08 — Homepage & Menu Fallback Based on Module Activation State
// (see phase-08-homepage-menu-module-fallback.txt, section 5, scenarios
// 1-4 — scenario 5, the full flat regression suite, is run separately via
// `npm run test:aggregator` and pasted in PROGRESS.md, same convention as
// prior phases).
//
// These tests toggle REAL module activation (via ModuleManager, same as
// the admin module-management UI would), not mocks — because the whole
// point of this phase is behavior driven by the `modules` DB table.
// Every test restores both modules to 'active' in afterEach (the
// project's baseline state) so a failure never leaks a broken site state
// into the next test or into other spec files run in the same suite.
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });
    return stdout;
}

async function setModule(slug, active) {
    await tinker(`
        app(\\App\\Modules\\ModuleManager::class)->${active ? 'activate' : 'deactivate'}('${slug}');
        echo 'ok';
    `);
}

test.afterEach(async () => {
    // بازگردانی وضعیت پایه‌ی پروژه — هر دو فعال — صرف‌نظر از نتیجه‌ی تست
    await setModule('shop', true);
    await setModule('aggregator', true);
});

test('1. Shop active, Aggregator active: / renders Shop homepage content (Shop takes priority)', async ({ page }) => {
    await setModule('shop', true);
    await setModule('aggregator', true);

    const response = await page.goto('/');
    expect(response.status()).toBe(200);
    await expect(page).toHaveTitle('ArtaCMS | صفحه اصلی');

    const html = await page.content();
    expect(html).not.toContain('محصولات فروشندگان');
});

test('2. Shop inactive, Aggregator active: / renders the Aggregator homepage (product listing + category sidebar), same theme layout', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', true);

    const response = await page.goto('/');
    expect(response.status()).toBe(200);
    await expect(page).toHaveTitle('محصولات فروشندگان | ArtaCMS');

    // همان مارکرهای ساختاری theme-consistency (سایدبار فیلتر + گرید محصول)
    await expect(page.locator('.filter-categories__list')).toHaveCount(1);
    await expect(page.locator('.products-list__content')).toHaveCount(1);

    // هدر/فوتر مشترک سایت هنوز سالم رندر می‌شود (لوگو + فوتر)، نه یک صفحه‌ی جدا
    await expect(page.locator('header.site__header')).toHaveCount(1);
    await expect(page.locator('footer.site__footer')).toHaveCount(1);

    // یک صفحه‌ی غیرمرتبط هم دیگر 500 نمی‌دهد (اثبات این‌که رفع مشکل فقط
    // هدر خاص homepage نبود؛ هدر مشترک کل سایت اصلاح شده)
    const blogResponse = await page.goto('/blog');
    expect(blogResponse.status()).toBe(200);
});

test('3. Neither active: / returns 200 with the placeholder fallback view content, not a 500 or blank page, and that content is proven to come from the single swappable view file', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', false);

    const response = await page.goto('/');
    expect(response.status()).toBe(200);
    await expect(page).toHaveTitle('ArtaCMS');

    const html = await page.content();
    expect(html).toContain('محصولی برای نمایش پیکربندی نشده است');
    expect(html.trim().length).toBeGreaterThan(0);

    // چک فایلی (نه فقط HTTP): متن placeholder باید فقط در همان یک فایل
    // swappable باشد، نه inline در خود resolver
    const resolverSource = readFileSync(
        path.join(PROJECT_ROOT, 'app/Http/Controllers/Front/HomepageResolver.php'),
        'utf8',
    );
    expect(resolverSource).not.toContain('محصولی برای نمایش پیکربندی نشده است');
    expect(resolverSource).toContain("view('homepage-fallback')");

    const fallbackViewSource = readFileSync(
        path.join(PROJECT_ROOT, 'resources/views/homepage-fallback.blade.php'),
        'utf8',
    );
    expect(fallbackViewSource).toContain('محصولی برای نمایش پیکربندی نشده است');

    // یک صفحه‌ی غیرمرتبط هم دیگر 500 نمی‌دهد
    const blogResponse = await page.goto('/blog');
    expect(blogResponse.status()).toBe(200);
});

test('4. Main menu category links reflect the same Shop-first-then-Aggregator-then-nothing priority', async ({ page }) => {
    // حالت الف — Shop فعال: لینک‌های دپارتمان به route('shop.index', ['category'=>...]) می‌روند
    await setModule('shop', true);
    await setModule('aggregator', true);
    await page.goto('/');
    let html = await page.content();
    expect(html).toContain('دسته‌بندی محصولات');
    expect(html).toMatch(/href="[^"]*\/shop\?category=/);
    expect(html).not.toContain('/product-categories/');

    // حالت ب — Shop غیرفعال، Aggregator فعال: لینک‌های دپارتمان به
    // /product-categories/{slug} می‌روند، نه شکسته/خالی
    await setModule('shop', false);
    await setModule('aggregator', true);
    await page.goto('/');
    html = await page.content();
    expect(html).toContain('دسته‌بندی محصولات');
    expect(html).toMatch(/href="[^"]*\/product-categories\//);
    expect(html).not.toMatch(/href="[^"]*\/shop\?category=/);

    // حالت ج — هیچ‌کدام فعال نیست: کل دراپ‌داون دسته‌بندی‌ها باید مخفی باشد
    // (نه یک منوی خالی/شکسته)
    await setModule('shop', false);
    await setModule('aggregator', false);
    await page.goto('/');
    html = await page.content();
    expect(html).not.toContain('دسته‌بندی محصولات');
});
