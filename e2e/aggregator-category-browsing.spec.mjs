import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 07 — Public Category Display, Browsing & Filtering
// (see phase-07-public-category-browsing-filtering.txt, section 5, scenarios
// 1-8 — scenario 9, the full flat regression suite, is run separately via
// `npm run test:aggregator` and pasted in PROGRESS.md, same convention as
// prior phases).
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });
    return stdout;
}

async function artisan(args) {
    const { stdout } = await execFileAsync('php', ['artisan', ...args], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
        timeout: 120_000,
    });
    return stdout;
}

let fx; // fixture ids/slugs from beforeAll

test.beforeAll(async () => {
    const out = await tinker(`
        $user = \\App\\Models\\User::factory()->create(['email' => 'e2e-catbrowse-${RUN}@test.local']);
        $svc = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);

        $siteA = $svc->registerSite($user, 'e2e-cb-a-${RUN}', 'https://example.test/cb-a-${RUN}')['site'];
        $siteA->update(['status' => 'active']);
        $siteB = $svc->registerSite($user, 'e2e-cb-b-${RUN}', 'https://example.test/cb-b-${RUN}')['site'];
        $siteB->update(['status' => 'active']);
        $siteInactive = $svc->registerSite($user, 'e2e-cb-off-${RUN}', 'https://example.test/cb-off-${RUN}')['site'];
        // status left as pending_connection (not active) — deliberately not approved

        $parent = \\Modules\\Aggregator\\Models\\AggCategory::create(['name' => 'E2E Parent ${RUN}', 'slug' => 'e2e-parent-${RUN}']);
        $child = \\Modules\\Aggregator\\Models\\AggCategory::create(['parent_id' => $parent->id, 'name' => 'E2E Child ${RUN}', 'slug' => 'e2e-child-${RUN}']);
        $priceCat = \\Modules\\Aggregator\\Models\\AggCategory::create(['name' => 'E2E Price ${RUN}', 'slug' => 'e2e-price-${RUN}']);
        $sortCat = \\Modules\\Aggregator\\Models\\AggCategory::create(['name' => 'E2E Sort ${RUN}', 'slug' => 'e2e-sort-${RUN}']);

        $mk = function (\\Modules\\Aggregator\\Models\\AggSite $site, string $title, string $slug, $price) {
            return \\Modules\\Aggregator\\Models\\AggRawProduct::create([
                'agg_site_id' => $site->id,
                'external_product_id' => random_int(1000000, 9999999),
                'title' => $title,
                'slug' => $slug,
                'price' => $price,
                'stock_status' => 'instock',
                'product_url' => 'https://example.test/p/' . $slug,
                'raw_payload' => [],
            ]);
        };

        $pDirect = $mk($siteA, 'E2E Direct Parent Product ${RUN}', 'e2e-direct-parent-${RUN}', 150000);
        $pDirect->categories()->attach($parent->id);

        $pChildOnly = $mk($siteA, 'E2E Child Only Product ${RUN}', 'e2e-child-only-${RUN}', 250000);
        $pChildOnly->categories()->attach($child->id);

        $pTwoCats = $mk($siteA, 'E2E Two Categories Product ${RUN}', 'e2e-two-cats-${RUN}', 175000);
        $pTwoCats->categories()->attach([$parent->id, $child->id]);

        $pInvisible = $mk($siteA, 'E2E Invisible Product ${RUN}', 'e2e-invisible-${RUN}', 190000);
        $pInvisible->categories()->attach($parent->id);
        // توجه: toggleVisibility() روی مدل تازه‌ساخته (قبل از refresh) باگ دارد —
        // چون is_visible بعد از create() هنوز در $attributes نیست (فقط default
        // ستون در DB است، نه در مدل حافظه)، !null === true می‌شود و مقدار را
        // false نمی‌کند؛ این یک باگ preexisting و خارج از محدوده فاز ۰۷ است
        // (جداگانه گزارش شد) — این‌جا مستقیم و امن از همان الگوی خود مدل
        // (query builder update، مثل linkToCanonical) استفاده می‌شود
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereKey($pInvisible->id)->update(['is_visible' => false]);

        $pInactiveSite = $mk($siteInactive, 'E2E Inactive Site Product ${RUN}', 'e2e-inactive-site-${RUN}', 195000);
        $pInactiveSite->categories()->attach($parent->id);

        // canonical dedupe group — two sellers linked to the same canonical
        // product, both filed under $parent; cMemberA has the lower id so it
        // wins as representative (no primary-store tie-break applies here) —
        // future-dated so it's guaranteed to sort first on /products page 1,
        // making the cross-page consistency check deterministic
        $canonical = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::create(['title' => 'E2E Canonical ${RUN}', 'created_by_agg_site_id' => $siteA->id]);
        $cMemberA = $mk($siteA, 'E2E Canonical Member A ${RUN}', 'e2e-canon-a-${RUN}', 160000);
        $cMemberA->categories()->attach($parent->id);
        $cMemberA->linkToCanonical($canonical->id);
        $cMemberA->created_at = now()->addMinutes(5);
        $cMemberA->save();
        $cMemberB = $mk($siteB, 'E2E Canonical Member B ${RUN}', 'e2e-canon-b-${RUN}', 170000);
        $cMemberB->categories()->attach($parent->id);
        $cMemberB->linkToCanonical($canonical->id);

        // price filter fixtures — 5 below threshold (must be excluded), 26
        // in-range (forces a 2nd page at PER_PAGE=24 once the filter is applied)
        $belowSlugs = [];
        for ($i = 0; $i < 5; $i++) {
            $p = $mk($siteA, "E2E Price Below {$i} ${RUN}", "e2e-price-below-{$i}-${RUN}", 500);
            $p->categories()->attach($priceCat->id);
            $belowSlugs[] = $p->slug;
        }
        $inRangeSlugs = [];
        for ($i = 0; $i < 26; $i++) {
            $p = $mk($siteA, "E2E Price InRange {$i} ${RUN}", "e2e-price-inrange-{$i}-${RUN}", 1000 + $i);
            $p->categories()->attach($priceCat->id);
            $inRangeSlugs[] = $p->slug;
        }

        // sort fixtures
        $sortOld = $mk($siteA, 'E2E Sort Old ${RUN}', 'e2e-sort-old-${RUN}', 111000);
        $sortOld->categories()->attach($sortCat->id);
        $sortOld->created_at = now()->subDay();
        $sortOld->save();
        $sortNew = $mk($siteA, 'E2E Sort New ${RUN}', 'e2e-sort-new-${RUN}', 999000);
        $sortNew->categories()->attach($sortCat->id);

        $rawIds = \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [$siteA->id, $siteB->id, $siteInactive->id])->pluck('id');

        echo json_encode([
            'user_id' => $user->id,
            'site_ids' => [$siteA->id, $siteB->id, $siteInactive->id],
            'raw_ids' => $rawIds,
            'canonical_id' => $canonical->id,
            'category_ids' => [$parent->id, $child->id, $priceCat->id, $sortCat->id],
            'parent_slug' => $parent->slug,
            'parent_name' => $parent->name,
            'child_slug' => $child->slug,
            'price_cat_slug' => $priceCat->slug,
            'sort_cat_slug' => $sortCat->slug,
            'p_direct_slug' => $pDirect->slug,
            'p_direct_title' => $pDirect->title,
            'p_child_only_slug' => $pChildOnly->slug,
            'p_two_cats_slug' => $pTwoCats->slug,
            'p_two_cats_title' => $pTwoCats->title,
            'p_invisible_slug' => $pInvisible->slug,
            'p_inactive_site_slug' => $pInactiveSite->slug,
            'c_member_a_slug' => $cMemberA->slug,
            'c_member_b_slug' => $cMemberB->slug,
            'below_slugs' => $belowSlugs,
            'in_range_slugs' => $inRangeSlugs,
            'sort_old_slug' => $sortOld->slug,
            'sort_new_slug' => $sortNew->slug,
        ]);
    `);
    fx = JSON.parse(out.trim());
});

test.afterAll(async () => {
    const rawIds = fx.raw_ids.join(',') || '0';
    const siteIds = fx.site_ids.join(',') || '0';
    const categoryIds = fx.category_ids.join(',') || '0';

    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${rawIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggCanonicalProduct::where('id', ${fx.canonical_id})->delete();
        \\Modules\\Aggregator\\Models\\AggCategory::whereIn('id', [${categoryIds}])->delete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${siteIds}])->delete();
        \\App\\Models\\User::where('id', ${fx.user_id})->delete();
        echo 'cleaned';
    `);
});

test('1. product detail page: product with 2 assigned categories shows exactly 2 tags linking correctly', async ({ page }) => {
    await page.goto(`/products/${fx.p_two_cats_slug}`);

    const tagLinks = page.locator('.product__categories .tags__list a');
    await expect(tagLinks).toHaveCount(2);

    const hrefs = await tagLinks.evaluateAll((els) => els.map((el) => el.getAttribute('href')));
    expect(hrefs.some((h) => h.includes(`/product-categories/${fx.parent_slug}`))).toBe(true);
    expect(hrefs.some((h) => h.includes(`/product-categories/${fx.child_slug}`))).toBe(true);
});

test('2. category page — direct match: shows a product directly assigned to it', async ({ page }) => {
    await page.goto(`/product-categories/${fx.parent_slug}`);
    const html = await page.content();

    expect(html).toContain(fx.p_direct_slug);
});

test('3. category page — descendant inclusion: parent page also shows a child-only product', async ({ page }) => {
    await page.goto(`/product-categories/${fx.parent_slug}`);
    const html = await page.content();

    expect(html).toContain(fx.p_child_only_slug);
});

test('4. de-duplication consistency: canonical group with 2 sellers shows as ONE card with the same representative/count rule as /products', async ({ page }) => {
    await page.goto(`/product-categories/${fx.parent_slug}`);
    const html = await page.content();

    // نماینده (کمترین id بین دو عضو، چون هیچ‌کدام primary store نیستند) باید
    // لینک شود؛ عضو دوم نباید به‌صورت جداگانه یک کارت مستقل داشته باشد
    expect(html).toContain(fx.c_member_a_slug);
    expect(html).not.toContain(fx.c_member_b_slug);
    expect(html).toContain('2 فروشنده');

    // همان گروه با همان نماینده و همان تعداد باید در /products هم (صفحه‌ی اول،
    // چون created_at آن عمداً ۵ دقیقه جلوتر تنظیم شده) دیده شود
    await page.goto('/products');
    const indexHtml = await page.content();
    expect(indexHtml).toContain(fx.c_member_a_slug);
    expect(indexHtml).not.toContain(fx.c_member_b_slug);
});

test('5. price filter: only in-range products returned, and the filter persists across pagination', async ({ page }) => {
    // بدون فیلتر — همه‌ی ۳۱ محصول (۵ ارزان + ۲۶ در محدوده)
    await page.goto(`/product-categories/${fx.price_cat_slug}`);
    let html = await page.content();
    expect(html).toContain('31 محصول');

    // با فیلتر price_min=1000 — فقط ۲۶ محصول در محدوده باید بمانند
    await page.goto(`/product-categories/${fx.price_cat_slug}?price_min=1000`);
    html = await page.content();
    expect(html).toContain('26 محصول');
    for (const slug of fx.below_slugs) {
        expect(html).not.toContain(slug);
    }

    const page2Href = await page.locator('.products-view__pagination a', { hasText: '2' }).first().getAttribute('href');
    expect(page2Href).toContain('price_min=1000');

    await page.goto(page2Href);
    const page2Html = await page.content();
    for (const slug of fx.below_slugs) {
        expect(page2Html).not.toContain(slug);
    }

    // مجموع محصولات صفحه ۱ + صفحه ۲ باید دقیقاً همان ۲۶ مورد در محدوده باشد
    const combined = html + page2Html;
    const matchedCount = fx.in_range_slugs.filter((slug) => combined.includes(slug)).length;
    expect(matchedCount).toBe(26);
});

test('6. sort: price-ascending returns correct order; default sort preserves recency priority', async ({ page }) => {
    await page.goto(`/product-categories/${fx.sort_cat_slug}?sort=price_asc`);
    let html = await page.content();
    expect(html.indexOf(fx.sort_old_slug)).toBeLessThan(html.indexOf(fx.sort_new_slug));

    await page.goto(`/product-categories/${fx.sort_cat_slug}`);
    html = await page.content();
    expect(html.indexOf(fx.sort_new_slug)).toBeLessThan(html.indexOf(fx.sort_old_slug));
});

test('7. visibility rules: invisible product and inactive-site product do not appear on the category page', async ({ page }) => {
    await page.goto(`/product-categories/${fx.parent_slug}`);
    const html = await page.content();

    expect(html).not.toContain(fx.p_invisible_slug);
    expect(html).not.toContain(fx.p_inactive_site_slug);
});

test('8. route collision check: /product-categories/{slug} and /products/{slug} both resolve correctly, no shadowing', async ({ page }) => {
    const categoryResponse = await page.goto(`/product-categories/${fx.parent_slug}`);
    expect(categoryResponse.status()).toBe(200);
    let html = await page.content();
    expect(html).toContain(fx.parent_name);
    expect(html).not.toContain('مشاهده و خرید در فروشگاه'); // CTA is product-page-only

    const productResponse = await page.goto(`/products/${fx.p_direct_slug}`);
    expect(productResponse.status()).toBe(200);
    html = await page.content();
    expect(html).toContain(fx.p_direct_title);
    expect(html).not.toContain('widget-filters'); // sidebar is category-page-only
});
