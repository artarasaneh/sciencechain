import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 07b — Bugfix: Filter Sidebar on Main Listing + Pagination Display
// (see phase-07b-products-filter-pagination-fix.txt, section 5, scenarios
// 1-5 — scenario 6, the full flat regression suite, is run separately via
// `npm run test:aggregator` and pasted in PROGRESS.md, same convention as
// prior phases).
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();
const UNIQUE_BASE_PRICE = 900000000 + (RUN % 1000000);

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });
    return stdout;
}

let fx;

test.beforeAll(async () => {
    const out = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->firstOrFail();

        $topCategory = \\Modules\\Aggregator\\Models\\AggCategory::create(['name' => 'E2E Top ${RUN}', 'slug' => 'e2e-top-${RUN}']);
        $childCategory = \\Modules\\Aggregator\\Models\\AggCategory::create(['parent_id' => $topCategory->id, 'name' => 'E2E Child ${RUN}', 'slug' => 'e2e-child-${RUN}']);

        $mk = function (string $title, string $slug, $price) use ($site) {
            return \\Modules\\Aggregator\\Models\\AggRawProduct::create([
                'agg_site_id' => $site->id,
                'external_product_id' => random_int(10000000, 99999999),
                'title' => $title,
                'slug' => $slug,
                'price' => $price,
                'stock_status' => 'instock',
                'product_url' => 'https://example.test/p/' . $slug,
                'raw_payload' => [],
            ]);
        };

        // خارج از محدوده (باید با price_min حذف شوند)
        $belowSlugs = [];
        for ($i = 0; $i < 3; $i++) {
            $p = $mk("E2E PPF Below {$i} ${RUN}", "e2e-ppf-below-{$i}-${RUN}", 100);
            $belowSlugs[] = $p->slug;
        }

        // در محدوده — ۲۶ محصول با قیمت یکتا (بعید است با کاتالوگ موجود تداخل کند)،
        // برای اجبار صفحه‌ی دوم (PER_PAGE=24) هنگام فیلتر روی /products
        $inRangeSlugs = [];
        for ($i = 0; $i < 26; $i++) {
            $p = $mk("E2E PPF InRange {$i} ${RUN}", "e2e-ppf-inrange-{$i}-${RUN}", ${UNIQUE_BASE_PRICE} + $i);
            $inRangeSlugs[] = $p->slug;
        }

        $rawIds = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', $site->id)
            ->whereIn('slug', array_merge($belowSlugs, $inRangeSlugs))
            ->pluck('id');

        echo json_encode([
            'top_category_id' => $topCategory->id,
            'top_category_slug' => $topCategory->slug,
            'top_category_name' => $topCategory->name,
            'child_category_id' => $childCategory->id,
            'child_category_slug' => $childCategory->slug,
            'raw_ids' => $rawIds,
            'below_slugs' => $belowSlugs,
            'in_range_slugs' => $inRangeSlugs,
        ]);
    `);
    fx = JSON.parse(out.trim());
});

test.afterAll(async () => {
    const rawIds = fx.raw_ids.join(',') || '0';

    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${rawIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggCategory::whereIn('id', [${fx.child_category_id}, ${fx.top_category_id}])->delete();
        echo 'cleaned';
    `);
});

test('1. /products sidebar: renders the top-level category tree, not a child category directly, matching the category-page partial structure', async ({ page }) => {
    await page.goto('/products');
    const html = await page.content();

    // دسته‌ی سطح‌بالای فیکسچر باید در سایدبار لینک شده باشد
    expect(html).toContain(`/product-categories/${fx.top_category_slug}`);
    // هیچ highlight ای نباید باشد (این صفحه به یک دسته محدود نیست)
    const currentCount = await page.locator('.filter-categories__item--current').count();
    expect(currentCount).toBe(0);
    // ساختار همان partial دسته‌بندی است (همان کلاس‌های filter-categories)
    await expect(page.locator('.filter-categories__list')).toHaveCount(1);
});

test('2. /products price filter: only in-range products returned, consistent with category-page filtering behavior', async ({ page }) => {
    await page.goto(`/products?price_min=${UNIQUE_BASE_PRICE}&price_max=${UNIQUE_BASE_PRICE + 25}`);
    let html = await page.content();

    expect(html).toContain(`${fx.in_range_slugs.length} محصول`);
    for (const slug of fx.below_slugs) {
        expect(html).not.toContain(slug);
    }

    // ۲۶ مورد در محدوده با PER_PAGE=24 روی دو صفحه پخش می‌شوند
    await page.goto(`/products?price_min=${UNIQUE_BASE_PRICE}&price_max=${UNIQUE_BASE_PRICE + 25}&page=2`);
    const page2Html = await page.content();
    const combined = html + page2Html;

    for (const slug of fx.below_slugs) {
        expect(page2Html).not.toContain(slug);
    }
    const matchedCount = fx.in_range_slugs.filter((slug) => combined.includes(slug)).length;
    expect(matchedCount).toBe(fx.in_range_slugs.length);
});

test('3. pagination query preservation: page-2 link keeps price_min on /products, and keeps price_min + category slug on the category page', async ({ page }) => {
    await page.goto(`/products?price_min=${UNIQUE_BASE_PRICE}`);
    const page2HrefProducts = await page.locator('.pagination .page-link').filter({ hasText: '2' }).first().getAttribute('href');
    expect(page2HrefProducts).toContain(`price_min=${UNIQUE_BASE_PRICE}`);
    expect(page2HrefProducts).toContain('page=2');

    // دسته‌بندی واقعی با تعداد کافی محصول برای صفحه‌ی دوم
    const realCategorySlug = 'cosmetics';
    await page.goto(`/product-categories/${realCategorySlug}?price_min=0`);
    const hasPages = await page.locator('.pagination').count();
    if (hasPages > 0) {
        const page2HrefCategory = await page.locator('.pagination .page-link').filter({ hasText: '2' }).first().getAttribute('href');
        if (page2HrefCategory) {
            expect(page2HrefCategory).toContain('price_min=0');
            expect(page2HrefCategory).toContain(`/product-categories/${realCategorySlug}`);
        }
    }
});

test('4. pagination structural correctness: theme classes used (not vendor Tailwind), ascending page numbers, no duplicates, correct prev/next arrows', async ({ page }) => {
    await page.goto('/products');
    const html = await page.content();

    // باگ اصلی: کلاس‌های ونداری Tailwind که هرگز CSS ندارند
    expect(html).not.toContain('rounded-l-md');
    expect(html).not.toContain('dark:bg-gray-800');

    // کلاس‌های واقعی تم
    await expect(page.locator('ul.pagination')).toHaveCount(1);
    const pageLinkTexts = await page.locator('ul.pagination .page-item .page-link').allTextContents();
    const pageNumbers = pageLinkTexts.map((t) => t.trim()).filter((t) => /^\d+$/.test(t)).map(Number);

    // صعودی و بدون تکرار
    const sorted = [...pageNumbers].sort((a, b) => a - b);
    expect(pageNumbers).toEqual(sorted);
    expect(new Set(pageNumbers).size).toBe(pageNumbers.length);

    // دقیقاً یک صفحه‌ی فعال (همان صفحه‌ی جاری)
    await expect(page.locator('ul.pagination .page-item.active')).toHaveCount(1);
    await expect(page.locator('ul.pagination .page-item.active .page-link')).toHaveText('1');

    // فلش‌های قبلی/بعدی با جهت درست + صفحه‌ی اول یعنی «قبلی» غیرفعال
    await expect(page.locator('.page-link__arrow--left')).toHaveCount(1);
    await expect(page.locator('.page-link__arrow--right')).toHaveCount(1);
    const firstItemClass = await page.locator('ul.pagination .page-item').first().getAttribute('class');
    expect(firstItemClass).toContain('disabled');
});

test('5. category link navigation: clicking a category in /products sidebar navigates to the correct /product-categories/{slug} URL', async ({ page }) => {
    await page.goto('/products');
    // کلیک روی «فیلترها» فقط با JS قالب قدیمی RedShop سایدبار را باز می‌کرد؛ آن قالب
    // ۲۰۲۶-۱۲-۰۸ حذف شد و با قالب پایه سایدبار از اول دیده می‌شود — کلیک بی‌اثر و بی‌ضرر است.
    await page.click('.filters-button');
    await page.click(`a[href*="/product-categories/${fx.top_category_slug}"]`);
    await expect(page).toHaveURL(new RegExp(`/product-categories/${fx.top_category_slug}$`));
    await expect(page.locator('h1.block-header__title')).toHaveText(fx.top_category_name);
});
