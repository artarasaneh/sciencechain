import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 06 — Real Category Taxonomy for Aggregator Module
// (see phase-06-category-taxonomy.txt, section 5, scenarios 1-7 — scenario 8,
// the full flat regression suite, is run separately via `npm run test:aggregator`
// and pasted in PROGRESS.md, same convention as prior phases).
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL),
// AND the 2 legacy staging tables (legacy_ec_product_categories,
// legacy_ec_product_category_product) already imported into the local dev
// database (same one-time manual step as Phase 05's staging tables).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

const createdUserIds = [];
const createdSkuLikePatterns = [];
const createdManualProductIds = [];
const createdFixtureSiteIds = [];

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

async function loginViaUi(page, email, password = 'password') {
    await page.context().clearCookies();
    await page.goto('/login');
    await page.fill('#signin-email', email);
    await page.fill('#signin-password', password);
    await Promise.all([
        page.waitForNavigation(),
        page.click('form:has(#signin-email) button[type="submit"]'),
    ]);
}

async function uploadCsvForPreview(page, csvContent, filename) {
    await page.goto('/admin/aggregator/primary-store/csv-import');
    await page.setInputFiles('input[name="csv_file"]', {
        name: filename,
        mimeType: 'text/csv',
        buffer: Buffer.from(csvContent, 'utf8'),
    });
    await Promise.all([
        page.waitForNavigation(),
        page.click('form[action*="csv-import/preview"] button[type="submit"]'),
    ]);

    const match = page.url().match(/csv-import\/(\d+)\/preview/);
    return Number(match[1]);
}

async function commitBatch(page, batchId) {
    await page.goto(`/admin/aggregator/primary-store/csv-import/${batchId}/preview`);
    await Promise.all([
        page.waitForNavigation(),
        page.click(`form[action*="csv-import/${batchId}/commit"] button[type="submit"]`),
    ]);
}

function buildCsvWithCategory(rows) {
    const header = 'title,description,price,stock_quantity,stock_status,image_url,product_url,sku,category';
    const lines = rows.map((r) => [
        r.title ?? '', r.description ?? '', r.price ?? '', r.stock_quantity ?? '',
        r.stock_status ?? '', r.image_url ?? '', r.product_url ?? '', r.sku ?? '', r.category ?? '',
    ].join(','));

    return [header, ...lines].join('\n');
}

let admin;
let primaryStore;

test.beforeAll(async () => {
    const out = await tinker(`
        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-cat-admin-${RUN}@test.local']);
        $admin->assignRole('admin');
        $site = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->firstOrFail();
        echo json_encode(['admin_id' => $admin->id, 'admin_email' => $admin->email, 'site_id' => $site->id]);
    `);
    const parsed = JSON.parse(out.trim());
    admin = { id: parsed.admin_id, email: parsed.admin_email };
    primaryStore = { id: parsed.site_id };
    createdUserIds.push(admin.id);
});

test.afterAll(async () => {
    const userIds = createdUserIds.join(',') || '0';
    const productIds = createdManualProductIds.join(',') || '0';
    const fixtureSiteIds = createdFixtureSiteIds.join(',') || '0';

    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${productIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [${fixtureSiteIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${fixtureSiteIds}])->delete();
        \\App\\Models\\User::whereIn('id', [${userIds}])->delete();
        echo 'cleaned-base';
    `);

    for (const pattern of createdSkuLikePatterns) {
        await tinker(`
            \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})
                ->where('sku', 'like', '${pattern}')->forceDelete();
            echo 'cleaned-${pattern}';
        `);
    }
});

test('1. category tree import: 143 rows, 3 known parent/child pairs match source exactly', async () => {
    const importOut = await artisan(['aggregator:import-category-tree']);
    expect(importOut).toContain('درخت دسته‌بندی وارد شد');

    const out = await tinker(`
        $total = \\Modules\\Aggregator\\Models\\AggCategory::count();
        $pairs = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_product_categories')
            ->whereNotNull('parent_id')->where('parent_id', '!=', 0)->inRandomOrder()->limit(3)->get(['id', 'parent_id']);
        $result = ['total' => $total, 'pairs' => []];
        foreach ($pairs as $p) {
            $agg = \\Modules\\Aggregator\\Models\\AggCategory::find($p->id);
            $result['pairs'][] = ['id' => $p->id, 'expectedParent' => $p->parent_id, 'actualParent' => $agg->parent_id];
        }
        echo json_encode($result);
    `);
    const result = JSON.parse(out.trim());

    expect(result.total).toBe(143);
    expect(result.pairs.length).toBe(3);
    for (const pair of result.pairs) {
        expect(pair.actualParent).toBe(pair.expectedParent);
    }

    // مثال ثابت اسپک: «آرایش لب» (id=5) زیرمجموعه «لوازم آرایش» (id=1) است
    const lipOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggCategory::find(5)->parent_id;`);
    expect(Number(lipOut.trim())).toBe(1);
});

test('2. backfill accuracy: known example product links to its exact source category', async () => {
    await artisan(['aggregator:backfill-legacy-product-categories']);

    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('slug', 'liquid-lipstick-golden-rose-code-lgcr-08')->first();
        $expected = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_product_category_product')
            ->where('product_id', $p->external_product_id)->pluck('category_id')->sort()->values();
        $actual = $p->categories()->pluck('agg_categories.id')->sort()->values();
        echo json_encode(['expected' => $expected, 'actual' => $actual]);
    `);
    const r = JSON.parse(out.trim());

    expect(r.actual).toEqual(r.expected);
    expect(r.actual.length).toBeGreaterThan(0);
});

test('3. backfill scoping: no category links created for another site\'s raw products sharing the same external_product_id', async () => {
    const out = await tinker(`
        $user = \\App\\Models\\User::factory()->create(['email' => 'e2e-cat-scope-${RUN}@test.local']);
        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
        $result = $service->registerSite($user, 'e2e-cat-scope-${RUN}', 'https://example.test/cat-scope-${RUN}');
        $result['site']->update(['status' => 'active']);

        // همان external_product_id=1 که در سایت اصلی به دسته 37 وصل است، اینجا زیر یک سایت دیگر
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::create([
            'agg_site_id' => $result['site']->id,
            'external_product_id' => 1,
            'title' => 'E2E scoping test product',
            'slug' => 'e2e-scoping-test-product-${RUN}',
            'price' => 1000,
            'stock_status' => 'instock',
            'product_url' => 'https://example.test/p/1',
            'raw_payload' => [],
        ]);
        echo json_encode(['user_id' => $user->id, 'site_id' => $result['site']->id, 'raw_id' => $raw->id]);
    `);
    const fixture = JSON.parse(out.trim());
    createdUserIds.push(fixture.user_id);
    createdFixtureSiteIds.push(fixture.site_id);

    await artisan(['aggregator:backfill-legacy-product-categories']);

    const linkOut = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::find(${fixture.raw_id})->categories()->count();
    `);
    expect(Number(linkOut.trim())).toBe(0);
});

test('4. backfill reporting: unmatched pivot row count is reported, not silently dropped', async () => {
    const expectedOut = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->firstOrFail();
        $existingExternalIds = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', $site->id)->pluck('external_product_id');
        $unmatched = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_product_category_product')
            ->whereNotIn('product_id', $existingExternalIds)->count();
        echo $unmatched;
    `);
    const expectedUnmatched = Number(expectedOut.trim());
    expect(expectedUnmatched).toBeGreaterThan(0);

    const cmdOut = await artisan(['aggregator:backfill-legacy-product-categories']);
    expect(cmdOut).toContain('تطبیق‌نیافته (unmatched)');
    expect(cmdOut).toContain(String(expectedUnmatched));
});

test('5. admin category picker: assigning a category via the manual-product form persists agg_category_product', async ({ page }) => {
    await loginViaUi(page, admin.email);

    await page.goto(`/admin/aggregator/sites/${primaryStore.id}/manual-products/create`);
    await page.fill('input[name="title"]', `E2E Category Picker Product ${RUN}`);
    await page.fill('input[name="price"]', '129000');
    await page.selectOption('select[name="stock_status"]', 'instock');
    await page.fill('input[name="sku"]', `E2E-CAT-PICK-${RUN}`);
    createdSkuLikePatterns.push(`E2E-CAT-PICK-${RUN}`);

    // چک‌باکس دسته‌بندی #1 («لوازم آرایش») را انتخاب کن
    await page.check('input[name="category_ids[]"][value="1"]');

    await Promise.all([
        page.waitForNavigation(),
        page.click(`form[action$="/manual-products"] button[type="submit"]`),
    ]);

    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'E2E-CAT-PICK-${RUN}')->first();
        echo json_encode(['id' => $p->id, 'category_ids' => $p->categories()->pluck('agg_categories.id')]);
    `);
    const r = JSON.parse(out.trim());
    createdManualProductIds.push(r.id);

    expect(r.category_ids).toContain(1);
});

test('6. CSV category column: valid name links correctly; unknown name is a preview validation error, not silently skipped', async ({ page }) => {
    createdSkuLikePatterns.push(`E2E-CAT-CSV-%-${RUN}`);

    const csv = buildCsvWithCategory([
        { title: `E2E CSV Valid Category ${RUN}`, price: 50000, stock_status: 'instock', sku: `E2E-CAT-CSV-1-${RUN}`, category: 'لوازم آرایش' },
        { title: `E2E CSV Bad Category ${RUN}`, price: 60000, stock_status: 'instock', sku: `E2E-CAT-CSV-2-${RUN}`, category: 'دسته‌ی کاملاً ساختگی که وجود ندارد' },
    ]);

    await loginViaUi(page, admin.email);
    const batchId = await uploadCsvForPreview(page, csv, `cat-preview-${RUN}.csv`);

    const previewOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['valid_rows' => $b->valid_rows, 'invalid_rows' => $b->invalid_rows, 'errors' => $b->errors_json]);
    `);
    const preview = JSON.parse(previewOut.trim());
    expect(preview.valid_rows).toBe(1);
    expect(preview.invalid_rows).toBe(1);
    expect(preview.errors.some((e) => e.row === 3 && e.message.includes('دسته‌بندی'))).toBe(true);

    await commitBatch(page, batchId);

    const rowOut = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'E2E-CAT-CSV-1-${RUN}')->first();
        $bad = \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'E2E-CAT-CSV-2-${RUN}')->exists();
        echo json_encode(['category_ids' => $p->categories()->pluck('agg_categories.id'), 'bad_row_created' => $bad]);
    `);
    const row = JSON.parse(rowOut.trim());
    expect(row.category_ids).toEqual([1]);
    expect(row.bad_row_created).toBe(false); // ردیف نامعتبر هرگز commit نشد
});

test('7. idempotency: re-running both category-tree import and the backfill twice creates no duplicate rows', async () => {
    const before = await tinker(`
        echo json_encode([
            'categories' => \\Modules\\Aggregator\\Models\\AggCategory::count(),
            'pivot' => \\Illuminate\\Support\\Facades\\DB::table('agg_category_product')->count(),
        ]);
    `);
    const beforeCounts = JSON.parse(before.trim());

    await artisan(['aggregator:import-category-tree']);
    await artisan(['aggregator:import-category-tree']);
    await artisan(['aggregator:backfill-legacy-product-categories']);
    await artisan(['aggregator:backfill-legacy-product-categories']);

    const after = await tinker(`
        echo json_encode([
            'categories' => \\Modules\\Aggregator\\Models\\AggCategory::count(),
            'pivot' => \\Illuminate\\Support\\Facades\\DB::table('agg_category_product')->count(),
            'dupPivot' => \\Illuminate\\Support\\Facades\\DB::table('agg_category_product')
                ->select('category_id', 'agg_raw_product_id')->groupBy('category_id', 'agg_raw_product_id')
                ->havingRaw('COUNT(*) > 1')->count(),
        ]);
    `);
    const afterCounts = JSON.parse(after.trim());

    expect(afterCounts.categories).toBe(beforeCounts.categories);
    expect(afterCounts.pivot).toBe(beforeCounts.pivot);
    expect(afterCounts.dupPivot).toBe(0);
});
