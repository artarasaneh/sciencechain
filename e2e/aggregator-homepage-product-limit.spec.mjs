import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 08b — Homepage Product Limit (Aggregator-served homepage)
// (see phase-08b-homepage-product-limit.txt, section 3, scenarios 1-4 —
// scenario 5, the full flat regression suite, is run separately via
// `npm run test:aggregator` and pasted in PROGRESS.md, same convention as
// prior phases).
//
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL),
// and Shop inactive + Aggregator active for the homepage to render the
// Aggregator catalog (handled per-test via ModuleManager, restored in afterEach).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();
// در آینده‌ی دور (اما داخل محدوده‌ی ستون TIMESTAMP، حداکثر ۲۰۳۸) —
// تضمین می‌کند این فیکسچرها همیشه جدیدترین created_at کل کاتالوگ باشند،
// صرف‌نظر از داده‌های موجود قبلی
const FUTURE_BASE = new Date('2030-01-01T00:00:00Z').getTime();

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

let fx;

test.beforeAll(async () => {
    const out = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->firstOrFail();

        $slugs = [];
        for ($i = 0; $i < 25; $i++) {
            $slug = "e2e-hpl-{$i}-${RUN}";
            $ts = \\Carbon\\Carbon::createFromTimestamp((${FUTURE_BASE} / 1000) + $i);
            $p = \\Modules\\Aggregator\\Models\\AggRawProduct::create([
                'agg_site_id' => $site->id,
                'external_product_id' => random_int(10000000, 99999999),
                'title' => "E2E HPL {$i} ${RUN}",
                'slug' => $slug,
                'price' => 123000 + $i,
                'stock_status' => 'instock',
                'product_url' => 'https://example.test/p/' . $slug,
                'raw_payload' => [],
            ]);
            $p->created_at = $ts;
            $p->save();
            $slugs[] = $slug;
        }

        $rawIds = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', $site->id)
            ->whereIn('slug', $slugs)
            ->pluck('id');

        // ۲۰ محصول جدیدترین واقعی از دید DB (برای اثبات مستقل مرتب‌سازی) —
        // چون همه‌ی فیکسچرها در آینده‌ی دور هستند، این دقیقاً همان ۲۰ تای آخر است
        $expectedTop20 = \\Modules\\Aggregator\\Models\\AggRawProduct::where('is_visible', true)
            ->whereHas('site', fn (\$q) => \$q->where('status', 'active'))
            ->orderByDesc('created_at')
            ->limit(20)
            ->pluck('slug');

        echo json_encode([
            'raw_ids' => $rawIds,
            'slugs' => $slugs,
            'expected_top_20' => $expectedTop20,
        ]);
    `);
    fx = JSON.parse(out.trim());
});

test.afterAll(async () => {
    const rawIds = fx.raw_ids.join(',') || '0';
    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${rawIds}])->forceDelete();
        echo 'cleaned';
    `);
});

test.afterEach(async () => {
    await setModule('shop', true);
    await setModule('aggregator', true);
});

test('1. homepage renders exactly 20 products when Aggregator is the active homepage source', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', true);

    const response = await page.goto('/');
    expect(response.status()).toBe(200);

    await expect(page.locator('.products-list__content .products-list__item')).toHaveCount(20);
});

test('2. no pagination links/controls appear on the homepage', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', true);

    await page.goto('/');
    await expect(page.locator('ul.pagination')).toHaveCount(0);
    await expect(page.locator('.products-view__pagination')).toHaveCount(0);
});

test('3. the 20 shown are the 20 most-recently-created visible products (spot-checked against a direct DB query)', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', true);

    await page.goto('/');
    const html = await page.content();

    expect(fx.expected_top_20.length).toBe(20);
    for (const slug of fx.expected_top_20) {
        expect(html).toContain(`/products/${slug}`);
    }

    // فیکسچرهای قدیمی‌تر (خارج از ۲۰ تای آخر) نباید در homepage باشند
    const olderSlugs = fx.slugs.filter((s) => !fx.expected_top_20.includes(s));
    for (const slug of olderSlugs) {
        expect(html).not.toContain(`/products/${slug}`);
    }
});

test('4. /products itself still paginates normally and is unaffected by the homepage limit', async ({ page }) => {
    await setModule('shop', false);
    await setModule('aggregator', true);

    const response = await page.goto('/products');
    expect(response.status()).toBe(200);

    // ۲۵ فیکسچر تازه، در کنار هر کاتالوگ موجود، از PER_PAGE=24 عبور می‌کند
    await expect(page.locator('ul.pagination')).toHaveCount(1);
    const totalText = await page.locator('.view-options__legend').textContent();
    const total = parseInt(totalText.replace(/\D/g, ''), 10);
    expect(total).toBeGreaterThan(20);
});
