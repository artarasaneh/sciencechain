import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// باگ باز «کاروسل products-pro (از ۲۰۲۶-۱۲-۰۸ «چرخ و فلک» ویجت «محصولات») کارت‌های کناری را ۱۲۰px بیرون از کادر نشان
// می‌دهد» (CLAUDE.md، اولویت بالا). دو ریشه‌ی جدا پیدا شد:
//  ۱) $shadowBleedBuffer همیشه و بی‌شرط ۱۲۰px بود — رفع: بافر دینامیک
//     متناسب با سایه‌ی واقعی تنظیم‌شده (pbShadowMaxExtent، تصمیم کاربر).
//  ۲) فلش‌های کاروسل (arrowsInside=false، پیش‌فرض) عمداً ۴۶px بیرون از
//     کارت می‌نشینن — چون هیچ کانتینر والدی این رو clip نمی‌کنه (عمداً،
//     برای جلوگیری از بریده‌شدن خودِ فلش‌ها)، تا لبه‌ی صفحه می‌رسید و
//     اسکرول افقی واقعی می‌ساخت. رفع: html{overflow-x:hidden} در سطح
//     صفحه (تنها جایی که می‌شد امن clip کرد) — با تأیید تجربی که سربرگ
//     چسبان (position:sticky) شکسته نمی‌شود.
// اجرا: npx playwright test e2e/products-carousel-arrow-overflow.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2epp' + Date.now().toString(36);
const PRODUCT_TITLE = 'محصولِ تستِ سرریز کاروسل ' + RUN;
const PAGE_SLUG = 'e2epp-page-' + RUN;

let pageId;

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    const out = await tinker(`
        \\Modules\\Shop\\Models\\Product::create(['title' => '${PRODUCT_TITLE}', 'slug' => 'e2epp-product-' . uniqid(), 'price' => 150000, 'status' => 'published']);
        $config = ['containers' => [[
            'id' => 'c1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [],
            'children' => [[
                'id' => 'w1', 'type' => 'widget', 'widget' => 'products',
                'content' => [
                    'querySource' => 'latest', 'columns' => 4, 'rows' => 2,
                    'carouselEnabled' => true,
                    'carousel' => ['slidesPerView' => 4, 'infiniteLoop' => true, 'autoplay' => false, 'gap' => 36, 'arrowsPosition' => 'middle-split'],
                ],
            ]],
        ]]];
        $page = \\App\\Models\\Page::create(['title' => 'E2E carousel overflow test', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'published', 'config' => $config]);
        echo 'PAGE_ID=' . $page->id;
    `);
    pageId = out.match(/PAGE_ID=(\d+)/)[1];
});

test.afterAll(async () => {
    await tinker(`
        \\Modules\\Shop\\Models\\Product::where('title', '${PRODUCT_TITLE}')->forceDelete();
        \\App\\Models\\Page::find(${pageId})?->forceDelete();
        echo 'cleaned';
    `);
});

test.setTimeout(60000);

test('a published page with an outside-arrows products carousel cannot be scrolled horizontally', async ({ page }) => {
    await page.goto(`/${PAGE_SLUG}`, { waitUntil: 'networkidle' });

    const arrow = page.locator('.pb-loop-carousel-arrow').first();
    await expect(arrow).toBeVisible();

    // فلش واقعاً بیرون از کارت می‌نشینه (طبق طراحی — این رفتار حفظ شده،
    // رفع نشده) ولی عملاً نباید اسکرول افقیِ واقعیِ صفحه ایجاد کند.
    const before = await page.evaluate(() => document.documentElement.scrollLeft);
    await page.evaluate(() => window.scrollTo(500, 0));
    const after = await page.evaluate(() => document.documentElement.scrollLeft);
    expect(before).toBe(0);
    expect(after).toBe(0);

    const overflowX = await page.evaluate(() => getComputedStyle(document.documentElement).overflowX);
    expect(overflowX).toBe('hidden');
});

test('the sticky header still sticks to the top of the viewport after this fix', async ({ page }) => {
    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_header_sticky_enabled', '1'); echo 'ok';`);

    await page.goto('/', { waitUntil: 'networkidle' });
    const header = page.locator('.bsc-main-header').first();
    await expect(header).toHaveCSS('position', 'sticky');

    await page.evaluate(() => window.scrollTo(0, 600));
    await page.waitForTimeout(200);
    const box = await header.boundingBox();
    expect(box.y).toBeLessThan(100);

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_header_sticky_enabled', '0'); echo 'ok';`);
});
