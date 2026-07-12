import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 04 — Primary Store Admin UX: Menu Links, Settings, CSV Bulk Import
// (see phase-04-primary-store-admin-ux-csv-import.txt, section 5, scenarios 1-9).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

const createdUserIds = [];
const createdBatchIds = [];
const createdSkuLikePatterns = []; // sku LIKE patterns to clean up products by, since they all live under the persistent primary store site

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

/** آپلود CSV در فرم preview — برمی‌گرداند batchId استخراج‌شده از URL بعد از redirect */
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

function buildCsv(rows) {
    const header = 'title,description,price,stock_quantity,stock_status,image_url,product_url,sku';
    const lines = rows.map((r) => [
        r.title ?? '', r.description ?? '', r.price ?? '', r.stock_quantity ?? '',
        r.stock_status ?? '', r.image_url ?? '', r.product_url ?? '', r.sku ?? '',
    ].join(','));

    return [header, ...lines].join('\n');
}

let admin;
let primaryStore;
let originalSiteName;
let originalSiteUrl;

test.beforeAll(async () => {
    const out = await tinker(`
        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-ps4-admin-${RUN}@test.local']);
        $admin->assignRole('admin');
        echo json_encode(['id' => $admin->id, 'email' => $admin->email]);
    `);
    admin = JSON.parse(out.trim());
    createdUserIds.push(admin.id);

    await artisan(['aggregator:setup-primary-store', '--url=https://touchvitrin.test']);
    const psOut = await tinker(`
        $s = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->first();
        echo json_encode(['id' => $s->id, 'site_name' => $s->site_name, 'site_url' => $s->site_url]);
    `);
    primaryStore = JSON.parse(psOut.trim());
    originalSiteName = primaryStore.site_name;
    originalSiteUrl = primaryStore.site_url;
});

test.afterAll(async () => {
    const userIds = createdUserIds.join(',') || '0';
    const batchIds = createdBatchIds.join(',') || '0';

    await tinker(`
        \\Modules\\Aggregator\\Models\\AggSite::where('id', ${primaryStore.id})->update([
            'site_name' => '${originalSiteName}',
            'site_url' => '${originalSiteUrl}',
        ]);
        \\Modules\\Aggregator\\Models\\AggCsvImportBatch::whereIn('id', [${batchIds}])->delete();
        \\App\\Models\\User::whereIn('id', [${userIds}])->delete();
        echo 'cleaned-base';
    `);

    // حذف محصولات ساخته‌شده در این سوییت بر اساس الگوی sku (چون همه زیر همان
    // سایت دائمی «فروشگاه اصلی» ساخته می‌شوند، نه یک سایت موقت قابل حذف)
    for (const pattern of createdSkuLikePatterns) {
        await tinker(`
            $ids = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})
                ->where('sku', 'like', '${pattern}')->pluck('canonical_product_id', 'id');
            \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', $ids->keys())->forceDelete();
            \\Modules\\Aggregator\\Models\\AggCanonicalProduct::whereIn('id', $ids->filter()->unique()->values())->delete();
            echo 'cleaned-${pattern}';
        `);
    }
});

test('1. admin menu: فروشگاه اصلی section + 4 links present and resolve 200', async ({ page }) => {
    await loginViaUi(page, admin.email);

    await page.goto('/admin/aggregator/sites');
    await expect(page.getByRole('button', { name: 'فروشگاه اصلی' })).toBeVisible();

    const links = [
        '/admin/aggregator/primary-store/settings',
        '/admin/aggregator/primary-store/manual-products/create',
        '/admin/aggregator/primary-store/csv-import',
        '/admin/aggregator/primary-store/manual-products',
    ];

    for (const href of links) {
        expect(await page.locator(`a[href$="${href}"]`).count()).toBeGreaterThan(0);
    }

    for (const href of links) {
        const res = await page.goto(href);
        expect(res.status()).toBe(200);
    }
});

test('2. CSV preview: 5 valid + 2 invalid rows reported exactly, nothing written yet', async ({ page }) => {
    createdSkuLikePatterns.push(`P4-PREV-%-${RUN}`);

    const csv = buildCsv([
        { title: `P4 Valid 1 ${RUN}`, description: 'desc 1', price: 100000, stock_quantity: 5, stock_status: 'instock', sku: `P4-PREV-1-${RUN}` },
        { title: `P4 Valid 2 ${RUN}`, price: 150000, stock_status: 'instock', sku: `P4-PREV-2-${RUN}` },
        { title: `P4 Valid 3 ${RUN}`, price: 200000, stock_status: 'outofstock', sku: `P4-PREV-3-${RUN}` },
        { title: `P4 Valid 4 ${RUN}`, price: 250000, stock_status: 'instock', sku: `P4-PREV-4-${RUN}` },
        { title: `P4 Valid 5 ${RUN}`, price: 300000, stock_status: 'instock', sku: `P4-PREV-5-${RUN}` },
        { title: '', price: 999, stock_status: 'instock', sku: `P4-PREV-6-${RUN}` }, // missing title
        { title: `P4 Invalid 7 ${RUN}`, price: 'not-a-number', stock_status: 'instock', sku: `P4-PREV-7-${RUN}` }, // bad price
    ]);

    await loginViaUi(page, admin.email);
    const batchId = await uploadCsvForPreview(page, csv, `preview-${RUN}.csv`);
    createdBatchIds.push(batchId);

    const countBefore = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-PREV-%-${RUN}')->count();`
    )).trim());
    expect(countBefore).toBe(0);

    const batchOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['status' => $b->status, 'valid_rows' => $b->valid_rows, 'invalid_rows' => $b->invalid_rows, 'errors' => $b->errors_json]);
    `);
    const batch = JSON.parse(batchOut.trim());

    expect(batch.status).toBe('pending_preview');
    expect(batch.valid_rows).toBe(5);
    expect(batch.invalid_rows).toBe(2);
    expect(batch.errors.some((e) => e.row === 7 && e.message.includes('عنوان'))).toBe(true);
    expect(batch.errors.some((e) => e.row === 8 && e.message.includes('price'))).toBe(true);

    await expect(page.getByText(/ردیف 7:.*عنوان/)).toBeVisible();
    await expect(page.getByText(/ردیف 8:.*price/)).toBeVisible();

    // دوباره چک کن بعد از دیدن صفحه preview، هنوز چیزی نوشته نشده
    const countAfterPreview = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-PREV-%-${RUN}')->count();`
    )).trim());
    expect(countAfterPreview).toBe(0);
});

let batch2Id;

test('3. CSV commit: confirms the batch from test 2 — exactly 5 rows created matching CSV content', async ({ page }) => {
    await loginViaUi(page, admin.email);

    // پیدا کردن همان batch ساخته‌شده در تست ۲ (تازه‌ترین pending_preview برای این RUN)
    const out = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::where('agg_site_id', ${primaryStore.id})
            ->where('status', 'pending_preview')->latest('id')->first();
        echo $b->id;
    `);
    batch2Id = Number(out.trim());

    await commitBatch(page, batch2Id);
    expect(page.url()).toContain(`/csv-import/${batch2Id}/status`);
    await expect(page.getByText('محصولات با موفقیت وارد شدند')).toBeVisible();

    const countAfter = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-PREV-%-${RUN}')->count();`
    )).trim());
    expect(countAfter).toBe(5);

    const rowOut = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'P4-PREV-1-${RUN}')->first();
        echo json_encode(['title' => $p->title, 'description' => $p->description, 'price' => $p->price, 'stock_quantity' => $p->stock_quantity, 'stock_status' => $p->stock_status]);
    `);
    const row = JSON.parse(rowOut.trim());
    expect(row.title).toBe(`P4 Valid 1 ${RUN}`);
    expect(row.description).toBe('desc 1');
    expect(Number(row.price)).toBe(100000);
    expect(row.stock_quantity).toBe(5);
    expect(row.stock_status).toBe('instock');

    const batchOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batch2Id});
        echo json_encode(['status' => $b->status, 'created_count' => $b->created_count, 'updated_count' => $b->updated_count, 'skipped_count' => $b->skipped_count]);
    `);
    const batch = JSON.parse(batchOut.trim());
    expect(batch.status).toBe('completed');
    expect(batch.created_count).toBe(5);
    expect(batch.updated_count).toBe(0);
    expect(batch.skipped_count).toBe(2);
});

test('4. CSV idempotency: re-upload same 5 rows with one price changed — no duplicates, price updates', async ({ page }) => {
    const csv = buildCsv([
        { title: `P4 Valid 1 ${RUN}`, description: 'desc 1', price: 111111, stock_quantity: 5, stock_status: 'instock', sku: `P4-PREV-1-${RUN}` }, // price changed
        { title: `P4 Valid 2 ${RUN}`, price: 150000, stock_status: 'instock', sku: `P4-PREV-2-${RUN}` },
        { title: `P4 Valid 3 ${RUN}`, price: 200000, stock_status: 'outofstock', sku: `P4-PREV-3-${RUN}` },
        { title: `P4 Valid 4 ${RUN}`, price: 250000, stock_status: 'instock', sku: `P4-PREV-4-${RUN}` },
        { title: `P4 Valid 5 ${RUN}`, price: 300000, stock_status: 'instock', sku: `P4-PREV-5-${RUN}` },
    ]);

    await loginViaUi(page, admin.email);
    const batchId = await uploadCsvForPreview(page, csv, `reupload-${RUN}.csv`);
    createdBatchIds.push(batchId);

    const previewOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['valid_rows' => $b->valid_rows, 'invalid_rows' => $b->invalid_rows]);
    `);
    const preview = JSON.parse(previewOut.trim());
    expect(preview.valid_rows).toBe(5);
    expect(preview.invalid_rows).toBe(0);

    await commitBatch(page, batchId);

    const countAfter = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-PREV-%-${RUN}')->count();`
    )).trim());
    expect(countAfter).toBe(5); // هنوز ۵ تا — نه ۱۰ تا

    const priceOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'P4-PREV-1-${RUN}')->first()->price;`);
    expect(Number(priceOut.trim())).toBe(111111);

    const batchOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['created_count' => $b->created_count, 'updated_count' => $b->updated_count]);
    `);
    const batch = JSON.parse(batchOut.trim());
    expect(batch.created_count).toBe(0);
    expect(batch.updated_count).toBe(5);
});

test('5. large file queueing: >threshold rows processed via queued job with progress indicator', async ({ page }) => {
    test.setTimeout(120_000);
    createdSkuLikePatterns.push(`P4-BULK-%-${RUN}`);

    const ROWS = 520;
    const rows = [];
    for (let i = 0; i < ROWS; i++) {
        rows.push({ title: `P4 Bulk Product ${i} ${RUN}`, price: 100000 + i, stock_status: 'instock', sku: `P4-BULK-${i}-${RUN}` });
    }
    const csv = buildCsv(rows);

    await loginViaUi(page, admin.email);
    const batchId = await uploadCsvForPreview(page, csv, `bulk-${RUN}.csv`);
    createdBatchIds.push(batchId);

    const previewOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['valid_rows' => $b->valid_rows]);
    `);
    const preview = JSON.parse(previewOut.trim());
    expect(preview.valid_rows).toBe(ROWS);
    expect(preview.valid_rows).toBeGreaterThan(500);

    await commitBatch(page, batchId);
    expect(page.url()).toContain(`/csv-import/${batchId}/status`);
    await expect(page.getByText('در حال پردازش')).toBeVisible();

    const statusAfterCommit = (await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId})->status;`
    )).trim();
    expect(statusAfterCommit).toBe('processing');

    // پردازش job صف‌شده به‌صورت یک‌بار-مصرف (worker دائمی در محیط تست اجرا نیست)
    await artisan(['queue:work', 'database', '--queue=default', '--stop-when-empty']);

    const finalOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggCsvImportBatch::find(${batchId});
        echo json_encode(['status' => $b->status, 'created_count' => $b->created_count]);
    `);
    const final = JSON.parse(finalOut.trim());
    expect(final.status).toBe('completed');
    expect(final.created_count).toBe(ROWS);

    const countInDb = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-BULK-%-${RUN}')->count();`
    )).trim());
    expect(countInDb).toBe(ROWS);
});

test('6. authorization: non-admin and anonymous cannot access CSV import or store settings routes', async ({ page, request }) => {
    const protectedUrls = [
        '/admin/aggregator/primary-store/settings',
        '/admin/aggregator/primary-store/csv-import',
    ];

    // anonymous — request follows redirects by default; باید نهایتاً به login برسد، نه صفحه محافظت‌شده
    for (const url of protectedUrls) {
        const res = await request.get(url);
        expect(res.url()).toContain('/login');
    }

    // non-admin authenticated user
    const nonAdminOut = await tinker(`
        $u = \\App\\Models\\User::factory()->create(['email' => 'e2e-ps4-nonadmin-${RUN}@test.local']);
        echo json_encode(['id' => $u->id, 'email' => $u->email]);
    `);
    const nonAdmin = JSON.parse(nonAdminOut.trim());
    createdUserIds.push(nonAdmin.id);

    await loginViaUi(page, nonAdmin.email);

    for (const url of protectedUrls) {
        const res = await page.goto(url);
        expect(page.url()).not.toContain('csv-import');
        expect(page.url()).not.toContain('primary-store/settings');
        expect(res.status()).toBe(200); // بعد از ریدایرکت به login/داشبورد
    }
});

test('7. matching pipeline integration: every CSV-imported product goes through canonical matching', async () => {
    // محصولات ساخته‌شده در تست ۳ (P4-PREV-1..5) عناوین بسیار مشابه‌ای دارند
    // (فقط عدد تک‌رقمی فرق دارد که توسط tokenizer فیلتر می‌شود) — پس دقیقاً
    // اولین ردیف (first-mover) باید canonical خودش را بگیرد و بقیه باید
    // پیشنهاد اتصال (suggestion) به همان canonical داشته باشند — این
    // پیشنهاد فقط هنگام درخواست محاسبه می‌شود (MatchingService::suggestionsFor)،
    // نه یک رکورد از پیش ذخیره‌شده در agg_merge_requests.
    const out = await tinker(`
        $products = \\Modules\\Aggregator\\Models\\AggRawProduct::where('sku', 'like', 'P4-PREV-%-${RUN}')
            ->whereIn('sku', ['P4-PREV-1-${RUN}', 'P4-PREV-2-${RUN}', 'P4-PREV-3-${RUN}', 'P4-PREV-4-${RUN}', 'P4-PREV-5-${RUN}'])
            ->get();
        $matchingService = app(\\Modules\\Aggregator\\Services\\MatchingService::class);
        $results = $products->map(function (\$p) use (\$matchingService) {
            return [
                'sku' => \$p->sku,
                'canonical_product_id' => \$p->canonical_product_id,
                'has_suggestion' => \$matchingService->suggestionsFor(\$p)->isNotEmpty(),
            ];
        });
        echo json_encode($results);
    `);
    const rows = JSON.parse(out.trim());

    expect(rows.length).toBe(5);
    // حداقل یکی (first-mover) باید بلافاصله canonical خودش را گرفته باشد
    expect(rows.some((r) => r.canonical_product_id !== null)).toBe(true);
    // همه باید یا canonical داشته باشند یا پیشنهاد اتصال — یعنی همه از pipeline عبور کرده‌اند
    for (const r of rows) {
        expect(r.canonical_product_id !== null || r.has_suggestion).toBe(true);
    }
});

test('8. store settings: editing site_name persists in agg_sites', async ({ page }) => {
    await loginViaUi(page, admin.email);

    const newName = `TouchVitrine Edited ${RUN}`;
    await page.goto('/admin/aggregator/primary-store/settings');
    await page.fill('input[name="site_name"]', newName);
    await Promise.all([
        page.waitForNavigation(),
        page.click('form[action*="primary-store/settings"] button[type="submit"]'),
    ]);

    await expect(page.getByText('تنظیمات فروشگاه اصلی به‌روزرسانی شد')).toBeVisible();

    const out = await tinker(`echo \\Modules\\Aggregator\\Models\\AggSite::find(${primaryStore.id})->site_name;`);
    expect(out.trim()).toBe(newName);
});

// Regression across spec files is no longer re-run as a nested subprocess
// here — run all aggregator spec files together instead, e.g.
// `npm run test:aggregator`.
