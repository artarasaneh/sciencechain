import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import crypto from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// scenario 9 = regression re-run below in its own describe block (see bottom
// of this file), matching the nested-subprocess pattern already established
// in e2e/aggregator-canonical-matching.spec.mjs.

const execFileAsync = promisify(execFile);

// PHASE 03 — Primary Store: Admin-Managed Manual Site + Existing Product Import
// (see phase-03-primary-store-manual-site.txt, section 5, scenarios 1-9).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).
//
// Audit (section 0) confirmed CASE (a): /products/{slug} is already served by
// modules/Aggregator's own PublicProductController — there is no separate core
// product table to import from. So this suite exercises the case-(a) path:
// `php artisan aggregator:setup-primary-store` (creates the manual site +
// optionally reassigns an existing site's raw products via --from-site), not
// an "import command" reading a different table.

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

const createdSiteDbIds = [];
const createdUserIds = [];
const createdCanonicalIds = [];
// products that get reassigned to the (persistent, never-deleted) primary
// store site during tests must be tracked by their own row id — cleanup by
// "agg_site_id IN (temp site ids)" alone would miss them once their
// agg_site_id has been changed to the primary store's, permanently leaking
// rows into it across test runs and eventually colliding with fresh runs
// that reuse the same external_product_id numbers
const createdProductIds = [];

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });
    return stdout;
}

async function artisan(args) {
    const { stdout } = await execFileAsync('php', ['artisan', ...args], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });
    return stdout;
}

function sign(body, secret) {
    return crypto.createHmac('sha256', secret).update(body).digest('hex');
}

async function createApiSiteFixture(label) {
    const php = `
        $user = \\App\\Models\\User::factory()->create(['email' => 'e2e-ps-${label}-${RUN}@test.local']);
        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
        $result = $service->registerSite($user, 'e2e-ps-${label}-${RUN}', 'https://example.test/ps-${label}-${RUN}');
        $result['site']->update(['status' => 'active']);
        echo json_encode([
            'user_id'    => $user->id,
            'user_email' => $user->email,
            'db_id'      => $result['site']->id,
            'site_id'    => $result['site']->site_id,
            'secret_key' => $result['secret_key'],
        ]);
    `;
    const out = await tinker(php);
    const fixture = JSON.parse(out.trim());
    createdSiteDbIds.push(fixture.db_id);
    createdUserIds.push(fixture.user_id);
    return fixture;
}

async function syncProduct(request, fixture, externalId, product) {
    const body = JSON.stringify([{ external_product_id: externalId, ...product }]);
    const res = await request.post('/api/v1/aggregator/sync/products', {
        data: body,
        headers: {
            'Content-Type': 'application/json',
            'X-Site-Id': fixture.site_id,
            'X-Signature': sign(body, fixture.secret_key),
        },
    });
    expect(res.status()).toBe(200);
    return getRawProduct(fixture.db_id, externalId);
}

async function getRawProduct(siteDbId, externalProductId) {
    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${siteDbId})
            ->where('external_product_id', ${externalProductId})->first();
        echo $p ? json_encode($p->only(['id','slug','title','description','price','product_url','attributes_json','canonical_product_id','agg_site_id'])) : 'null';
    `);
    const parsed = JSON.parse(out.trim());
    if (parsed) createdCanonicalIds.push(parsed.canonical_product_id);
    return parsed;
}

/**
 * Slices out just the seller-comparison-table portion of the product page's HTML.
 * The current product's own info section (CTA button, meta table) ALSO contains
 * its own product_url/site_name, which appear earlier in the DOM than the
 * comparison table — searching the full page for those substrings would find
 * that self-referential occurrence first, not the comparison-table order.
 */
function comparisonTableHtml(html) {
    const marker = 'مقایسه فروشندگان';
    const start = html.indexOf(marker);
    if (start === -1) {
        throw new Error('comparison table marker not found in page HTML');
    }
    return html.slice(start);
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

let admin;
let primaryStore;

test.beforeAll(async () => {
    const out = await tinker(`
        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-ps-admin-${RUN}@test.local']);
        $admin->assignRole('admin');
        echo json_encode(['id' => $admin->id, 'email' => $admin->email]);
    `);
    admin = JSON.parse(out.trim());
    createdUserIds.push(admin.id);

    // ensure a primary store exists (idempotent — reuses one if the CLI test below already made it)
    await artisan(['aggregator:setup-primary-store', '--url=https://touchvitrin.test']);
    const psOut = await tinker(`
        $s = \\Modules\\Aggregator\\Models\\AggSite::where('is_primary_store', true)->first();
        echo json_encode(['id' => $s->id, 'site_name' => $s->site_name]);
    `);
    primaryStore = JSON.parse(psOut.trim());
});

test.afterAll(async () => {
    const siteIds = createdSiteDbIds.join(',') || '0';
    const userIds = createdUserIds.join(',') || '0';
    const canonicalIds = [...new Set(createdCanonicalIds.filter(Boolean))].join(',') || '0';
    const productIds = [...new Set(createdProductIds.filter(Boolean))].join(',') || '0';
    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::withTrashed()->whereIn('agg_site_id', [${siteIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggRawProduct::withTrashed()->whereIn('id', [${productIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggCanonicalProduct::whereIn('id', [${canonicalIds}])->delete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${siteIds}])->delete();
        \\App\\Models\\User::whereIn('id', [${userIds}])->delete();
        echo 'cleaned';
    `);
});

test('1. creating the TouchVitrine manual site via admin: connection_type=manual, is_primary_store=true, no credentials, active', async () => {
    const out = await tinker(`
        $s = \\Modules\\Aggregator\\Models\\AggSite::find(${primaryStore.id});
        echo json_encode([
            'connection_type'  => $s->connection_type,
            'is_primary_store' => $s->is_primary_store,
            'site_id'          => $s->site_id,
            'secret_key_hash'  => $s->secret_key_hash,
            'status'           => $s->status,
            'user_id'          => $s->user_id,
        ]);
    `);
    const site = JSON.parse(out.trim());

    expect(site.connection_type).toBe('manual');
    expect(site.is_primary_store).toBe(true);
    expect(site.site_id).toBeNull();
    expect(site.secret_key_hash).toBeNull();
    expect(site.status).toBe('active');
    expect(site.user_id).toBeNull();
});

test('2. API rejection: a crafted site_id impersonating the manual site is rejected on both handshake and sync, no data changes', async ({ request }) => {
    // simulate "someone somehow obtained a valid-looking site_id" per the spec's
    // own wording — temporarily give the manual site a site_id so the middleware's
    // lookup succeeds, to specifically exercise the explicit connection_type
    // check rather than just the (already-impossible-by-schema) missing-site_id case
    const fakeSiteId = `manual-impersonation-${RUN}`;
    const countBefore = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->count();`
    )).trim());
    await tinker(`\\Modules\\Aggregator\\Models\\AggSite::where('id', ${primaryStore.id})->update(['site_id' => '${fakeSiteId}']);`);

    try {
        const handshakeBody = JSON.stringify({ site_url: 'https://evil.test' });
        const handshakeRes = await request.post('/api/v1/aggregator/handshake', {
            data: handshakeBody,
            headers: {
                'Content-Type': 'application/json',
                'X-Site-Id': fakeSiteId,
                'X-Signature': sign(handshakeBody, 'guessed-secret'),
            },
        });
        expect(handshakeRes.status()).toBe(401);

        const syncBody = JSON.stringify([{ external_product_id: 999, title: 'x', price: 1, stock_status: 'instock', product_url: 'https://evil.test/x', action: 'upsert' }]);
        const syncRes = await request.post('/api/v1/aggregator/sync/products', {
            data: syncBody,
            headers: {
                'Content-Type': 'application/json',
                'X-Site-Id': fakeSiteId,
                'X-Signature': sign(syncBody, 'guessed-secret'),
            },
        });
        expect(syncRes.status()).toBe(401);

        const afterState = await tinker(`
            $s = \\Modules\\Aggregator\\Models\\AggSite::find(${primaryStore.id});
            echo json_encode([
                'status'        => $s->status,
                'products'      => \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->count(),
            ]);
        `);
        const after = JSON.parse(afterState.trim());
        expect(after.status).toBe('active');
        expect(after.products).toBe(countBefore);
    } finally {
        await tinker(`\\Modules\\Aggregator\\Models\\AggSite::where('id', ${primaryStore.id})->update(['site_id' => null]);`);
    }
});

test('3-4. import command idempotency + fidelity: reassigning an existing site\'s products preserves URLs/description/attributes exactly, twice-run creates no duplicates', async ({ request }) => {
    const legacy = await createApiSiteFixture(`legacy-${RUN}`);

    const seedProducts = [
        { title: `Legacy Product A ${RUN}`, description: 'توضیح واقعی محصول آ', attributes: { رنگ: 'قرمز', سایز: 'L' } },
        { title: `Legacy Product B ${RUN}`, description: 'توضیح واقعی محصول ب', attributes: { رنگ: 'آبی' } },
        { title: `Legacy Product C ${RUN}`, description: 'توضیح واقعی محصول ج', attributes: null },
    ];

    const before = [];
    for (let i = 0; i < seedProducts.length; i++) {
        const p = seedProducts[i];
        const row = await syncProduct(request, legacy, 100 + i, {
            title: p.title,
            description: p.description,
            price: 12345 + i,
            stock_status: 'instock',
            product_url: `https://touchvitrin.test/products/legacy-real-url-${i}-${RUN}`,
            attributes: p.attributes,
        });
        before.push(row);
    }

    const countBaseline = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->count();`
    )).trim());

    // run #1
    await artisan(['aggregator:setup-primary-store', `--from-site=${legacy.db_id}`]);
    const countAfterFirst = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->count();`
    )).trim());

    // run #2 — must be a no-op (idempotency, test 3)
    await artisan(['aggregator:setup-primary-store', `--from-site=${legacy.db_id}`]);
    const countAfterSecond = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->count();`
    )).trim());

    expect(countAfterFirst).toBe(countBaseline + 3);
    expect(countAfterSecond).toBe(countAfterFirst);

    // fidelity (test 4) — byte-for-byte product_url + description/attributes, only agg_site_id changed
    for (let i = 0; i < before.length; i++) {
        const after = await getRawProduct(primaryStore.id, 100 + i);
        expect(after).not.toBeNull();
        createdProductIds.push(after.id); // now lives under the persistent primary store — must be cleaned up by id, not by (temp) site id
        expect(after.product_url).toBe(before[i].product_url);
        expect(after.title).toBe(before[i].title);
        expect(after.description).toBe(before[i].description);
        expect(JSON.stringify(after.attributes_json)).toBe(JSON.stringify(before[i].attributes_json));
    }

    const legacyRemaining = Number((await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${legacy.db_id})->count();`
    )).trim());
    expect(legacyRemaining).toBe(0);
});

test('5. manual CRUD via admin UI: new product is created, visible in agg_raw_products, and enters the matching pipeline', async ({ page }) => {
    await loginViaUi(page, admin.email);

    const title = `Manual Admin Product ${RUN}`;
    await page.goto(`/admin/aggregator/sites/${primaryStore.id}/manual-products/create`);
    await page.fill('input[name="title"]', title);
    await page.fill('input[name="price"]', '990000');
    await page.selectOption('select[name="stock_status"]', 'instock');
    await page.fill('textarea[name="description"]', 'توضیح محصول ایجادشده توسط ادمین');

    await Promise.all([
        page.waitForNavigation(),
        page.locator('form[action*="manual-products"] button[type="submit"]').click(),
    ]);

    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${primaryStore.id})->where('title', '${title}')->first();
        echo $p ? json_encode(['id' => $p->id, 'slug' => $p->slug, 'product_url' => $p->product_url, 'canonical_product_id' => $p->canonical_product_id, 'is_visible' => $p->is_visible]) : 'null';
    `);
    const created = JSON.parse(out.trim());
    createdCanonicalIds.push(created?.canonical_product_id);
    createdProductIds.push(created?.id);

    expect(created).not.toBeNull();
    expect(created.is_visible).toBe(true);
    // first-mover: a genuinely novel title becomes its own canonical product immediately (Phase 2 behavior) —
    // this IS the "goes through the existing matching pipeline" requirement, exercised for free via the shared upsert()
    expect(created.canonical_product_id).not.toBeNull();
    // product_url auto-filled with the product's own public URL since the admin left it blank —
    // asserting the path only (not origin), since `url()` builds from APP_URL config
    // (localhost:8000) while Playwright's baseURL is 127.0.0.1:8000, different hosts
    expect(created.product_url).toContain(`/products/${created.slug}`);

    await expect(page.getByText(title)).toBeVisible();
});

test('6. authorization: a non-admin seller cannot reach the manual product CRUD routes', async ({ page }) => {
    const seller = await createApiSiteFixture(`sellerauth-${RUN}`);
    await loginViaUi(page, seller.user_email);

    const resp = await page.goto(`/admin/aggregator/sites/${primaryStore.id}/manual-products`);
    // the shared `admin` middleware redirects non-admins to route('login') rather
    // than a literal 403 status (same documented, pre-existing behavior noted for
    // the admin merge-requests routes in Phase 2) — functionally equivalent denial.
    // Since this seller is already authenticated, the `guest` middleware on the
    // login route itself then bounces them onward again (e.g. to their own
    // dashboard) — the only assertion that matters is that they never actually
    // reached the protected manual-products page.
    expect(page.url()).not.toContain('manual-products');
    expect(resp.status()).toBe(200);
});

test('7. sort order: canonical product linked to primary store + one API seller — primary store row appears first regardless of membership dates', async ({ request }) => {
    const seller = await createApiSiteFixture(`sortwin-${RUN}`);
    // force the seller to look OLDER than the primary store, to prove
    // is_primary_store overrides the membership-date tie-breaker rather than
    // happening to agree with it
    await tinker(`\\Modules\\Aggregator\\Models\\AggSite::where('id', ${seller.db_id})->update(['created_at' => '2000-01-01 00:00:00']);`);

    const sellerRaw = await syncProduct(request, seller, 1, {
        title: `Sort Test Seller ${RUN}`, price: 100, stock_status: 'instock',
        product_url: `https://example.test/sort-seller-${RUN}`, action: 'upsert',
    });

    const canonicalId = Number((await tinker(`
        $c = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::create(['title' => 'Sort Test Canonical ${RUN}']);
        \\Modules\\Aggregator\\Models\\AggRawProduct::find(${sellerRaw.id})->linkToCanonical($c->id);
        echo $c->id;
    `)).trim());
    createdCanonicalIds.push(canonicalId);

    const psRawId = Number((await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::create([
            'agg_site_id' => ${primaryStore.id},
            'external_product_id' => ${RUN},
            'title' => 'Sort Test Primary ${RUN}',
            'slug' => 'sort-test-primary-${RUN}',
            'price' => 100,
            'stock_status' => 'instock',
            'product_url' => 'https://touchvitrin.test/products/sort-test-primary-${RUN}',
            'raw_payload' => [],
        ]);
        $p->linkToCanonical(${canonicalId});
        echo $p->id;
    `)).trim());
    createdProductIds.push(psRawId); // lives under the persistent primary store — clean up by id

    const slug = (await tinker(`echo \\Modules\\Aggregator\\Models\\AggRawProduct::find(${sellerRaw.id})->slug;`)).trim();
    const res = await request.get(`/products/${slug}`);
    const table = comparisonTableHtml(await res.text());

    // توجه: دیگر نمی‌شود از روی لینک «مشاهده و خرید» (product_url) ردیف
    // فروشگاه اصلی را در جدول پیدا کرد — آن لینک برای ردیف is_primary_store
    // عمداً مخفی شده (فروشگاه اصلی سایت بیرونی واقعی برای هدایت کاربر ندارد)؛
    // به‌جایش از ستون نام فروشنده که برای هر دو ردیف همیشه نمایش داده
    // می‌شود استفاده می‌کنیم
    const primaryIndex = table.indexOf(primaryStore.site_name);
    const sellerIndex = table.indexOf(`sort-seller-${RUN}`);
    expect(primaryIndex).toBeGreaterThan(-1);
    expect(sellerIndex).toBeGreaterThan(-1);
    expect(primaryIndex).toBeLessThan(sellerIndex);

    createdCanonicalIds.push(canonicalId);
});

test('8. fallback sort: canonical product NOT linked to the primary store keeps the existing membership-date order', async ({ request }) => {
    const older = await createApiSiteFixture(`fallback-older-${RUN}`);
    const newer = await createApiSiteFixture(`fallback-newer-${RUN}`);
    await tinker(`\\Modules\\Aggregator\\Models\\AggSite::where('id', ${older.db_id})->update(['created_at' => '2000-01-01 00:00:00']);`);
    await tinker(`\\Modules\\Aggregator\\Models\\AggSite::where('id', ${newer.db_id})->update(['created_at' => '2099-01-01 00:00:00']);`);

    const olderRaw = await syncProduct(request, older, 1, {
        title: `Fallback Older ${RUN}`, price: 100, stock_status: 'instock',
        product_url: `https://example.test/fallback-older-${RUN}`, action: 'upsert',
    });
    const newerRaw = await syncProduct(request, newer, 1, {
        title: `Fallback Newer ${RUN}`, price: 100, stock_status: 'instock',
        product_url: `https://example.test/fallback-newer-${RUN}`, action: 'upsert',
    });

    const canonicalId = Number((await tinker(`
        $c = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::create(['title' => 'Fallback Canonical ${RUN}']);
        \\Modules\\Aggregator\\Models\\AggRawProduct::find(${olderRaw.id})->linkToCanonical($c->id);
        \\Modules\\Aggregator\\Models\\AggRawProduct::find(${newerRaw.id})->linkToCanonical($c->id);
        echo $c->id;
    `)).trim());
    createdCanonicalIds.push(canonicalId);

    const slug = (await tinker(`echo \\Modules\\Aggregator\\Models\\AggRawProduct::find(${newerRaw.id})->slug;`)).trim();
    const res = await request.get(`/products/${slug}`);
    const table = comparisonTableHtml(await res.text());

    const olderIndex = table.indexOf(`fallback-older-${RUN}`);
    const newerIndex = table.indexOf(`fallback-newer-${RUN}`);
    expect(olderIndex).toBeGreaterThan(-1);
    expect(newerIndex).toBeGreaterThan(-1);
    expect(olderIndex).toBeLessThan(newerIndex);
});

test.describe('9. regression — full prior-phase suites (Phases 1, 01b, 02)', () => {
    test('re-run e2e/aggregator-sync.spec.mjs and e2e/aggregator-bulk-toggle-and-nav.spec.mjs', async () => {
        const { stdout, stderr } = await execFileAsync(
            'npx',
            ['playwright', 'test', 'e2e/aggregator-sync.spec.mjs', 'e2e/aggregator-bulk-toggle-and-nav.spec.mjs', '--reporter=list'],
            { cwd: PROJECT_ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 },
        );
        const output = stdout + stderr;
        console.log(output);
        expect(output).toMatch(/15 passed/);
    });

    test('re-run e2e/aggregator-canonical-matching.spec.mjs (includes its own nested regression of Phases 1/01b)', async () => {
        // this file's own suite takes ~1.4-1.6m (12 tests, one of which shells
        // out to a further nested regression run) — well past Playwright's
        // default 60s per-test timeout, so it needs its own explicit budget
        test.setTimeout(240_000);
        const { stdout, stderr } = await execFileAsync(
            'npx',
            ['playwright', 'test', 'e2e/aggregator-canonical-matching.spec.mjs', '--reporter=list'],
            { cwd: PROJECT_ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 },
        );
        const output = stdout + stderr;
        console.log(output);
        expect(output).toMatch(/12 passed/);
    });
});
