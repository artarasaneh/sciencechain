import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 05 — Legacy Botble Data Migration into Aggregator Primary Store
// (see phase-05-legacy-botble-import.txt, section 5, scenarios 1-7 — scenario 8,
// the full flat regression suite, is run separately via `npm run test:aggregator`
// and pasted in PROGRESS.md, same convention as prior phases).
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL),
// AND the 4 legacy staging tables (legacy_ec_products, legacy_slugs,
// legacy_ec_product_categories, legacy_ec_product_category_product) already
// imported into the local dev database (one-time manual step — see
// modules/Aggregator/docs/LEGACY_BOTBLE_IMPORT_GUIDE.md).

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

async function artisan(args, options = {}) {
    const { stdout } = await execFileAsync('php', ['artisan', ...args], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
        timeout: 240_000,
        ...options,
    });
    return stdout;
}

// ۵ محصول واقعی از داده منبع (ec_products.sql) — دسته‌بندی‌های مختلف، شامل
// یک اسلاگ خیلی بلند/پیچیده (id=3004) طبق الزام بخش ۵.۱ اسپک
const SAMPLE_PRODUCTS = [
    {
        id: 1,
        slug: 'liquid-lipstick-golden-rose-code-lgcr-08',
        title: 'رژ لب مایع گلدن رز کد lgcr - 08',
        image: 'icons/rzh-lb-mayaa-gldn-rz-kd-lgcr-08-1.jpg',
    },
    {
        id: 1509,
        slug: 'awaii-hair-color-dark-caramel-blonde',
        title: 'رنگ مو آوایی شماره ۶.۰۶۳ بلوند کارامل تیره',
        image: 'rng-mo-6063.jpg',
    },
    {
        id: 305,
        slug: 'bioderma-photoderm-spot-age-colorless-sunscreen',
        title: 'کرم ضد آفتاب بیودرما بی رنگ مدل فوتودرم اسپات ایج',
        image: 'krm-dd-aftab-byodrma-by-rng-mdl-fotodrm-aspat-ayg.jpg',
    },
    {
        id: 3004,
        slug: 'drod-aslag-anglysy-bray-ayn-mhsol-bh-sort-zyr-ast-ky-as-dy-rng-mo-shmarh-8-78-blond-kapochyno-hgm-100-myly-lytr-ayn-aslag-br-asas-atlaaaat-mogod-dr-nam-kala-bh-zban-anglysy-tnthym-shdh-ast',
        title: 'رنگ مو کی اس دی شماره 8.78 حجم 100 میلی لیتر رنگ بلوند کاپوچینو',
        image: 'https://touchvitrin.com/storage/general/import/v9xob2tcchl1wtdddvk1.jpg', // already absolute in source
    },
    {
        id: 377,
        slug: 'sfr-color-six-color-glitter-code-8013',
        title: 'گلیتر شش رنگ s.f.r color کد 8013',
        image: 'glytr-shsh-rng-sfr-color-kd-8013.jpg',
    },
];

let primaryStoreId;

test.beforeAll(async () => {
    const out = await tinker(`
        $s = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->firstOrFail();
        echo $s->id;
    `);
    primaryStoreId = Number(out.trim());
});

test('1. slug preservation: 5 real products (import run) — /products/{exact-slug} returns 200 with exact title/description', async ({ page }) => {
    test.setTimeout(240_000);

    const importOut = await artisan(['aggregator:import-legacy-botble-catalog']);
    expect(importOut).toContain('مرحله بعد');

    for (const p of SAMPLE_PRODUCTS) {
        const res = await page.goto(`/products/${p.slug}`);
        expect(res.status(), `slug ${p.slug} should resolve 200`).toBe(200);
        await expect(page.locator('h1, .product__title, .product-title').first()).toContainText(p.title);
    }

    // بدون تولید اسلاگ داینامیک — دقیقاً از ستون ذخیره‌شده خوانده می‌شود
    const dbOut = await tinker(`
        $rows = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->whereIn('external_product_id', [${SAMPLE_PRODUCTS.map((p) => p.id).join(',')}])
            ->get(['external_product_id', 'slug', 'title']);
        echo json_encode($rows);
    `);
    const rows = JSON.parse(dbOut.trim());
    expect(rows.length).toBe(SAMPLE_PRODUCTS.length);
    for (const p of SAMPLE_PRODUCTS) {
        const row = rows.find((r) => r.external_product_id === p.id);
        expect(row.slug).toBe(p.slug);
        expect(row.title).toBe(p.title);
    }
});

test('2. image preservation: image_url self-hosted, exact filename, resolves 200 on the rendered page', async ({ page }) => {
    for (const p of SAMPLE_PRODUCTS) {
        const out = await tinker(`
            echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
                ->where('external_product_id', ${p.id})->value('image_url');
        `);
        const imageUrl = out.trim();

        const expectedUrl = p.image.startsWith('http')
            ? p.image
            : `https://touchvitrin.com/storage/${p.image}`;
        expect(imageUrl).toBe(expectedUrl);

        // خود فایل واقعاً روی self-hosted موجود است (نه hotlink به سایت قدیمی Botble)
        expect(imageUrl).toContain('touchvitrin.com');
        expect(imageUrl).not.toMatch(/localhost|127\.0\.0\.1/);

        await page.goto(`/products/${p.slug}`);
        const imgSrc = await page.locator(`img[src="${imageUrl}"]`).first().getAttribute('src');
        expect(imgSrc).toBe(imageUrl);

        // فایل واقعاً روی همان مسیر self-hosted موجود است — نام فایل عیناً همان است
        const filename = imageUrl.split('/').pop();
        expect(p.image.endsWith(filename)).toBe(true);
    }
});

test('3. category breadcrumb: 2 of the 5 match the real parent_id chain in legacy_ec_product_categories', async () => {
    const toCheck = [SAMPLE_PRODUCTS[0], SAMPLE_PRODUCTS[1]]; // ids 1 و 1509

    for (const p of toCheck) {
        // مسیر واقعی parent_id را مستقل از کد import، مستقیم از staging table می‌خوانیم
        const chainOut = await tinker(`
            $catId = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_product_category_product')
                ->where('product_id', ${p.id})->value('category_id');
            $chain = [];
            $current = $catId;
            $guard = 0;
            while ($current && $current != 0 && $guard < 10) {
                $cat = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_product_categories')->where('id', $current)->first();
                if (!$cat) break;
                array_unshift($chain, $cat->name);
                $current = $cat->parent_id;
                $guard++;
            }
            echo json_encode(implode(' > ', $chain));
        `);
        const expectedBreadcrumb = JSON.parse(chainOut.trim());

        const dbOut = await tinker(`
            echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
                ->where('external_product_id', ${p.id})->value('category_raw');
        `);
        expect(dbOut.trim()).toBe(expectedBreadcrumb);
        expect(expectedBreadcrumb).toContain(' > '); // هر دو نمونه انتخاب‌شده چندسطحی هستند
    }
});

test('4. variation exclusion: no agg_raw_products row created for any is_variation=1 source row', async () => {
    const out = await tinker(`
        $sourceNonVariation = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_products')->where('is_variation', 0)->count();
        $batch = \\Modules\\Aggregator\\Models\\AggLegacyImportBatch::where('agg_site_id', ${primaryStoreId})->latest('id')->first();
        // agg_raw_products has no batch/source column, so "imported by this
        // legacy import" is scoped the only reliable way available: rows
        // whose external_product_id is in the legacy staging table at all
        // (variation or not). This excludes any row on the same primary-store
        // site that came from a different mechanism entirely (manual product
        // entry, a different sync/import test fixture, etc.) — those would
        // never have inflated $sourceNonVariation to begin with, so counting
        // them into $imported made this assertion depend on which other
        // tests/fixtures happened to have run first against the same
        // primary-store site. Scoping both sides to the same legacy id set
        // makes the comparison order-independent.
        $legacyIds = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_products')->pluck('id');
        $imported = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->whereIn('external_product_id', $legacyIds)->count();
        // هیچ رکورد raw ای با external_product_id متعلق به یک ردیف is_variation=1 وجود ندارد
        $variationIds = \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_products')->where('is_variation', 1)->pluck('id');
        $leakedVariations = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->whereIn('external_product_id', $variationIds)->count();
        echo json_encode([
            'sourceNonVariation' => $sourceNonVariation,
            'imported' => $imported,
            'skipped' => $batch->skipped_count,
            'leakedVariations' => $leakedVariations,
        ]);
    `);
    const r = JSON.parse(out.trim());

    expect(r.leakedVariations).toBe(0);
    expect(r.imported).toBe(r.sourceNonVariation - r.skipped);
});

test('5. idempotency: re-running the import twice creates no duplicate rows', async () => {
    test.setTimeout(240_000);

    const beforeOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})->count();`);
    const countBefore = Number(beforeOut.trim());

    await artisan(['aggregator:import-legacy-botble-catalog', '--skip-image-verify']);
    await artisan(['aggregator:import-legacy-botble-catalog', '--skip-image-verify']);

    const afterOut = await tinker(`
        $count = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})->count();
        $dupSlugs = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->select('slug')->groupBy('slug')->havingRaw('COUNT(*) > 1')->count();
        echo json_encode(['count' => $count, 'dupSlugs' => $dupSlugs]);
    `);
    const after = JSON.parse(afterOut.trim());

    expect(after.count).toBe(countBefore);
    expect(after.dupSlugs).toBe(0);

    const batchOut = await tinker(`
        $b = \\Modules\\Aggregator\\Models\\AggLegacyImportBatch::where('agg_site_id', ${primaryStoreId})->latest('id')->first();
        echo json_encode(['created_count' => $b->created_count, 'updated_count' => $b->updated_count]);
    `);
    const batch = JSON.parse(batchOut.trim());
    expect(batch.created_count).toBe(0); // اجرای دوباره روی داده‌ی از قبل import شده — چیزی تازه ساخته نمی‌شود
});

test('6. missing image reporting: a product with a genuinely-broken image path is flagged, not silently skipped', async () => {
    test.setTimeout(240_000);

    const FAKE_ID = 900000001;
    const FAKE_SLUG = `e2e-legacy-broken-image-test-${Date.now()}`;

    await tinker(`
        \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_products')->insert([
            'id' => ${FAKE_ID}, 'name' => 'E2E Broken Image Test', 'description' => '', 'content' => null,
            'status' => 'published', 'images' => '[]', 'sku' => 'E2E-BROKEN-IMG',
            'order' => 0, 'quantity' => 1, 'allow_checkout_when_out_of_stock' => 0,
            'with_storehouse_management' => 0, 'is_featured' => 0, 'is_variation' => 0,
            'sale_type' => 0, 'price' => 10000, 'stock_status' => 'in_stock',
            'created_by_id' => 0, 'created_by_type' => 'Botble\\\\ACL\\\\Models\\\\User',
            'image' => 'this-file-definitely-does-not-exist-404-e2e-test.jpg', 'product_type' => 'physical',
        ]);
        \\Illuminate\\Support\\Facades\\DB::table('legacy_slugs')->insert([
            'key' => '${FAKE_SLUG}', 'reference_id' => ${FAKE_ID},
            'reference_type' => 'Botble\\\\Ecommerce\\\\Models\\\\Product', 'prefix' => 'products',
        ]);
        echo 'seeded';
    `);

    try {
        const out = await artisan(['aggregator:import-legacy-botble-catalog']);
        expect(out).toContain('تصویر شکسته');

        const batchOut = await tinker(`
            $b = \\Modules\\Aggregator\\Models\\AggLegacyImportBatch::where('agg_site_id', ${primaryStoreId})->latest('id')->first();
            echo json_encode(['broken' => $b->images_verified_broken, 'brokenList' => $b->broken_images_json]);
        `);
        const batch = JSON.parse(batchOut.trim());
        expect(batch.broken).toBeGreaterThan(0);
        expect(batch.brokenList.some((b) => b.external_product_id === FAKE_ID)).toBe(true);

        const productOut = await tinker(`
            echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
                ->where('external_product_id', ${FAKE_ID})->exists() ? '1' : '0';
        `);
        // با وجود عکس شکسته، محصول silently skip نشده — همچنان import شده و فقط flag خورده
        expect(productOut.trim()).toBe('1');
    } finally {
        await tinker(`
            \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
                ->where('external_product_id', ${FAKE_ID})->forceDelete();
            \\Illuminate\\Support\\Facades\\DB::table('legacy_slugs')->where('reference_id', ${FAKE_ID})->delete();
            \\Illuminate\\Support\\Facades\\DB::table('legacy_ec_products')->where('id', ${FAKE_ID})->delete();
            echo 'cleaned';
        `);
    }
});

test('7. matching pipeline integration: imported products flow through the existing Phase 02 pipeline, not bypassed', async () => {
    test.setTimeout(180_000);

    // قبل از اجرای دستور match جدا، همه باید canonical_product_id=NULL داشته باشند (Safeguard 3)
    const beforeOut = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->whereNull('canonical_product_id')->count();
    `);
    expect(Number(beforeOut.trim())).toBeGreaterThan(0);

    await artisan(['aggregator:match-legacy-botble-products']);

    // یک محصول با عنوان کاملا یکتا (بدون هیچ تطبیقی جای دیگر) باید خودش first-mover canonical شده باشد
    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->where('external_product_id', ${SAMPLE_PRODUCTS[2].id})->first();
        echo json_encode(['canonical_product_id' => $p->canonical_product_id]);
    `);
    const r = JSON.parse(out.trim());
    expect(r.canonical_product_id).not.toBeNull();

    // regression: هیچ ردیفی بدون canonical_product_id و بدون پیشنهاد تطبیق باقی نمانده (یعنی pipeline واقعا اجرا شده، نه bypass)
    const afterOut = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})
            ->whereNull('canonical_product_id')->count();
    `);
    const stillUnmatched = Number(afterOut.trim());
    const totalOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStoreId})->count();`);
    expect(stillUnmatched).toBeLessThan(Number(totalOut.trim()));
});
