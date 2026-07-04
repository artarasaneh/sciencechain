import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import crypto from 'node:crypto';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// Phase 1 Aggregator module — HTTP-level tests for spec section 9 (scenarios 1-10).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL)
// and the Aggregator module installed + activated (php artisan) against the dev DB.

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

const createdSiteDbIds = [];

async function tinker(phpCode) {
    // execFile (not execFileSync) — a sync child_process call would block Node's
    // event loop, which would starve the in-process mock HTTP server used by
    // test 8 while the PHP job tries to connect back to it (self-deadlock).
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });

    return stdout;
}

function sign(body, secret) {
    return crypto.createHmac('sha256', secret).update(body).digest('hex');
}

async function createSiteFixture(label) {
    const php = `
        $user = \\App\\Models\\User::factory()->create();
        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
        $result = $service->registerSite($user, 'e2e-${label}', 'https://example.test/${label}');
        echo json_encode([
            'user_id'    => $user->id,
            'db_id'      => $result['site']->id,
            'site_id'    => $result['site']->site_id,
            'secret_key' => $result['secret_key'],
        ]);
    `;
    const out = await tinker(php);
    const fixture = JSON.parse(out.trim());
    createdSiteDbIds.push(fixture.db_id);

    return fixture;
}

function startMockCatalogServer(totalProducts, perPage) {
    return new Promise((resolve) => {
        const server = http.createServer((req, res) => {
            const url = new URL(req.url, 'http://127.0.0.1');
            const page = Number(url.searchParams.get('page') || '1');
            const totalPages = Math.ceil(totalProducts / perPage);
            const start = (page - 1) * perPage;
            const count = Math.max(0, Math.min(perPage, totalProducts - start));

            const products = [];
            for (let i = 0; i < count; i++) {
                const id = start + i + 1;
                products.push({
                    external_product_id: 900000 + id,
                    external_parent_id: null,
                    title: `Bulk Product ${id}`,
                    price: 9.99,
                    stock_status: 'instock',
                    product_url: `https://mock.test/p/${id}`,
                    is_variation: false,
                    action: 'upsert',
                });
            }

            res.setHeader('Content-Type', 'application/json');
            res.end(JSON.stringify({ products, total_pages: totalPages }));
        });

        server.listen(0, '127.0.0.1', () => resolve(server));
    });
}

test.afterAll(async () => {
    if (createdSiteDbIds.length === 0) {
        return;
    }

    const ids = createdSiteDbIds.join(',');
    await tinker(`
        $canonicalIds = \\Modules\\Aggregator\\Models\\AggRawProduct::withTrashed()->whereIn('agg_site_id', [${ids}])
            ->whereNotNull('canonical_product_id')->pluck('canonical_product_id');
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [${ids}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggSyncLog::whereIn('agg_site_id', [${ids}])->delete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${ids}])->delete();
        \\Modules\\Aggregator\\Models\\AggCanonicalProduct::whereIn('id', $canonicalIds)->delete();
        echo 'cleaned';
    `);
});

test('1. handshake with valid signature returns 200 and site status becomes connected_pending_review', async ({ request }) => {
    const fx = await createSiteFixture('handshake-valid');
    const body = JSON.stringify({ site_url: 'https://example.test/handshake-valid', wc_version: '8.0', wp_version: '6.5' });
    const sig = sign(body, fx.secret_key);

    const res = await request.post('/api/v1/aggregator/handshake', {
        data: body,
        headers: {
            'Content-Type': 'application/json',
            'X-Site-Id': fx.site_id,
            'X-Signature': sig,
            'X-Plugin-Version': '1.0.0',
        },
    });

    expect(res.status()).toBe(200);
    const json = await res.json();
    expect(json.status).toBe('connected_pending_review');
});

test('2. handshake with invalid signature returns exactly 401', async ({ request }) => {
    const fx = await createSiteFixture('handshake-invalid-sig');
    const body = JSON.stringify({ site_url: 'https://example.test/x' });

    const res = await request.post('/api/v1/aggregator/handshake', {
        data: body,
        headers: {
            'Content-Type': 'application/json',
            'X-Site-Id': fx.site_id,
            'X-Signature': 'deadbeef00',
        },
    });

    expect(res.status()).toBe(401);
});

test('3. handshake with valid site_id but tampered body returns exactly 401', async ({ request }) => {
    const fx = await createSiteFixture('handshake-tampered');
    const originalBody = JSON.stringify({ site_url: 'https://example.test/original' });
    const sig = sign(originalBody, fx.secret_key);
    const tamperedBody = JSON.stringify({ site_url: 'https://example.test/tampered' });

    const res = await request.post('/api/v1/aggregator/handshake', {
        data: tamperedBody,
        headers: {
            'Content-Type': 'application/json',
            'X-Site-Id': fx.site_id,
            'X-Signature': sig,
        },
    });

    expect(res.status()).toBe(401);
});

test('4. after secret_key regeneration, a request signed with the OLD key returns exactly 401', async ({ request }) => {
    const fx = await createSiteFixture('regen-test');

    const regenOut = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::find(${fx.db_id});
        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
        echo json_encode(['new_key' => $service->regenerateSecretKey($site)]);
    `);
    const { new_key } = JSON.parse(regenOut.trim());

    const body = JSON.stringify({ site_url: 'https://example.test/regen-test' });

    const resOld = await request.post('/api/v1/aggregator/handshake', {
        data: body,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body, fx.secret_key) },
    });
    expect(resOld.status()).toBe(401);

    const resNew = await request.post('/api/v1/aggregator/handshake', {
        data: body,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body, new_key) },
    });
    expect(resNew.status()).toBe(200);
});

test('5. incremental sync upsert then update keeps exactly one row with the updated price', async ({ request }) => {
    const fx = await createSiteFixture('sync-upsert');
    const item = (price) => JSON.stringify([{
        external_product_id: 9001,
        title: 'Widget',
        price,
        stock_status: 'instock',
        product_url: 'https://example.test/9001',
        action: 'upsert',
    }]);

    const body1 = item(100);
    const res1 = await request.post('/api/v1/aggregator/sync/products', {
        data: body1,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body1, fx.secret_key) },
    });
    expect(res1.status()).toBe(200);

    const body2 = item(250);
    const res2 = await request.post('/api/v1/aggregator/sync/products', {
        data: body2,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body2, fx.secret_key) },
    });
    expect(res2.status()).toBe(200);

    const out = await tinker(`
        $rows = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${fx.db_id})->where('external_product_id', 9001)->get();
        echo json_encode(['count' => $rows->count(), 'price' => $rows->first()->price]);
    `);
    const { count, price } = JSON.parse(out.trim());

    expect(count).toBe(1);
    expect(Number(price)).toBe(250);
});

test('6. incremental sync delete action removes the row (soft delete)', async ({ request }) => {
    const fx = await createSiteFixture('sync-delete');
    const upsertBody = JSON.stringify([{
        external_product_id: 9101,
        title: 'ToDelete',
        price: 10,
        stock_status: 'instock',
        product_url: 'https://example.test/9101',
        action: 'upsert',
    }]);
    await request.post('/api/v1/aggregator/sync/products', {
        data: upsertBody,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(upsertBody, fx.secret_key) },
    });

    const beforeCountOut = await tinker(
        `echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${fx.db_id})->count();`,
    );
    const beforeCount = Number(beforeCountOut.trim());

    const deleteBody = JSON.stringify([{ external_product_id: 9101, action: 'delete' }]);
    const res = await request.post('/api/v1/aggregator/sync/products', {
        data: deleteBody,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(deleteBody, fx.secret_key) },
    });
    expect(res.status()).toBe(200);

    const out = await tinker(`
        $active = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${fx.db_id})->count();
        $trashed = \\Modules\\Aggregator\\Models\\AggRawProduct::withTrashed()->where('agg_site_id', ${fx.db_id})->where('external_product_id', 9101)->first();
        echo json_encode(['active' => $active, 'deleted_at' => $trashed->deleted_at]);
    `);
    const after = JSON.parse(out.trim());

    expect(after.active).toBe(beforeCount - 1);
    expect(after.deleted_at).not.toBeNull();
});

test('7. rate limit: the (limit+1)th request within 60 seconds returns exactly 429', async ({ request }) => {
    const fx = await createSiteFixture('rate-limit');
    const limitOut = await tinker(`echo config('aggregator.sync_rate_limit_per_minute', 60);`);
    const limit = Number(limitOut.trim());

    let lastStatus;
    for (let i = 1; i <= limit + 1; i++) {
        const body = JSON.stringify([{
            external_product_id: 500000 + i,
            title: 'RL',
            price: 1,
            stock_status: 'instock',
            product_url: `https://example.test/rl/${i}`,
            action: 'upsert',
        }]);
        const res = await request.post('/api/v1/aggregator/sync/products', {
            data: body,
            headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body, fx.secret_key) },
        });
        lastStatus = res.status();

        if (i <= limit) {
            expect(lastStatus).toBe(200);
        }
    }

    expect(lastStatus).toBe(429);
});

test('8. bulk import job pulls 3 pages (50/50/20) and creates exactly 120 rows', async () => {
    const server = await startMockCatalogServer(120, 50);
    const { port } = server.address();
    const siteUrl = `http://127.0.0.1:${port}`;

    try {
        const out = await tinker(`
            $user = \\App\\Models\\User::factory()->create();
            $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
            $result = $service->registerSite($user, 'e2e-bulk-import', '${siteUrl}');
            $site = $result['site'];
            $job = new \\Modules\\Aggregator\\Jobs\\BulkImportProductsJob($site->id);
            app()->call([$job, 'handle']);
            echo json_encode([
                'db_id' => $site->id,
                'count' => \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', $site->id)->count(),
            ]);
        `);
        const { db_id, count } = JSON.parse(out.trim());
        createdSiteDbIds.push(db_id);

        expect(count).toBe(120);
    } finally {
        server.close();
    }
});

test('9. variation handling: parent + 2 variations create 3 rows with correct linkage', async ({ request }) => {
    const fx = await createSiteFixture('variation-test');
    const body = JSON.stringify([
        { external_product_id: 7000, title: 'Parent Shirt', price: 0, stock_status: 'instock', product_url: 'https://example.test/7000', is_variation: false, action: 'upsert' },
        { external_product_id: 7001, external_parent_id: 7000, title: 'Shirt Red M', price: 50, stock_status: 'instock', product_url: 'https://example.test/7001', is_variation: true, action: 'upsert' },
        { external_product_id: 7002, external_parent_id: 7000, title: 'Shirt Blue L', price: 55, stock_status: 'instock', product_url: 'https://example.test/7002', is_variation: true, action: 'upsert' },
    ]);

    const res = await request.post('/api/v1/aggregator/sync/products', {
        data: body,
        headers: { 'Content-Type': 'application/json', 'X-Site-Id': fx.site_id, 'X-Signature': sign(body, fx.secret_key) },
    });
    expect(res.status()).toBe(200);
    expect((await res.json()).count).toBe(3);

    const out = await tinker(`
        $rows = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${fx.db_id})
            ->whereIn('external_product_id', [7000, 7001, 7002])->get();
        echo json_encode([
            'total'      => $rows->count(),
            'variations' => $rows->where('is_variation', true)->count(),
            'parent_ids' => $rows->where('is_variation', true)->pluck('external_parent_id')->values(),
        ]);
    `);
    const parsed = JSON.parse(out.trim());

    expect(parsed.total).toBe(3);
    expect(parsed.variations).toBe(2);
    expect(parsed.parent_ids.sort()).toEqual([7000, 7000]);
});

test('10. admin approval sets exactly active; rejection sets exactly rejected and requires a non-empty reason', async () => {
    const fxApprove = await createSiteFixture('approve-test');
    const fxReject = await createSiteFixture('reject-test');

    const approveOut = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::find(${fxApprove.db_id});
        app(\\Modules\\Aggregator\\Http\\Controllers\\Admin\\ApprovalController::class)->approve($site);
        $site->refresh();
        echo $site->status;
    `);
    expect(approveOut.trim()).toBe('active');

    const rejectOut = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::find(${fxReject.db_id});
        $req = \\Illuminate\\Http\\Request::create('/', 'POST', ['reason' => 'catalog quality issues']);
        app(\\Modules\\Aggregator\\Http\\Controllers\\Admin\\ApprovalController::class)->reject($req, $site);
        $site->refresh();
        echo $site->status;
    `);
    expect(rejectOut.trim()).toBe('rejected');

    const validationOut = await tinker(`
        $site = \\Modules\\Aggregator\\Models\\AggSite::find(${fxReject.db_id});
        try {
            $req = \\Illuminate\\Http\\Request::create('/', 'POST', []);
            app(\\Modules\\Aggregator\\Http\\Controllers\\Admin\\ApprovalController::class)->reject($req, $site);
            echo 'NO_ERROR';
        } catch (\\Illuminate\\Validation\\ValidationException $e) {
            echo 'VALIDATION_ERROR';
        }
    `);
    expect(validationOut.trim()).toBe('VALIDATION_ERROR');
});
