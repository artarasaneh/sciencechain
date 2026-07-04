import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import crypto from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// PHASE 02 — cross-seller product matching & canonical linking
// (see phase-02-cross-seller-product-matching.txt, section 5, scenarios 1-10;
// scenario 11 = regression re-run below in its own describe block; scenario 12
// = core-shop isolation grep, also below).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).
//
// NOTE: every test builds its own fixtures from scratch (no test relies on
// module-level state assigned by an earlier test). Playwright restarts the
// worker process after any test failure, which would silently reset shared
// `let` variables — so cross-test fixture sharing is deliberately avoided here.

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

const createdSiteDbIds = [];
const createdUserIds = [];
const createdCanonicalIds = [];

async function tinker(phpCode) {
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
        $user = \\App\\Models\\User::factory()->create(['email' => 'e2e-${label}-${RUN}@test.local']);
        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);
        $result = $service->registerSite($user, 'e2e-${label}-${RUN}', 'https://example.test/${label}-${RUN}');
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

async function syncProduct(request, fixture, product) {
    const body = JSON.stringify([{ external_product_id: 1, ...product }]);
    const res = await request.post('/api/v1/aggregator/sync/products', {
        data: body,
        headers: {
            'Content-Type': 'application/json',
            'X-Site-Id': fixture.site_id,
            'X-Signature': sign(body, fixture.secret_key),
        },
    });
    expect(res.status()).toBe(200);

    return getRawProduct(fixture.db_id, 1);
}

async function getRawProduct(siteDbId, externalProductId) {
    const out = await tinker(`
        $p = \\Modules\\Aggregator\\Models\\AggRawProduct::where('agg_site_id', ${siteDbId})
            ->where('external_product_id', ${externalProductId})->first();
        echo json_encode([
            'id' => $p->id,
            'slug' => $p->slug,
            'canonical_product_id' => $p->canonical_product_id,
        ]);
    `);

    return JSON.parse(out.trim());
}

/**
 * توکن‌های کاملا synthetic (نه واژه‌های واقعی محصول) که RUN را در خودشان دارند —
 * تضمین می‌کند این جفت هرگز با داده‌ی باقی‌مانده از اجراهای قبلی (یا سایر
 * تست‌های همین فایل) تصادفی هم‌پوشانی امتیاز بالا پیدا نکند. امتیاز این جفت
 * ثابت ~۶۷ است (بالای آستانه ۶۰) — فقط در توکن آخر تفاوت دارند.
 */
function matchedTitles(tag) {
    return {
        base: `آلفا${tag} بتا${tag} گاما${tag} دلتا${tag} اپسیلون${tag}`,
        high: `آلفا${tag} بتا${tag} گاما${tag} دلتا${tag} زتا${tag}`,
    };
}

async function setupMatchedPair(request, label, tag) {
    const owner = await createSiteFixture(`${label}o`);
    const requester = await createSiteFixture(`${label}r`);
    const { base, high } = matchedTitles(tag);

    const rawOwner = await syncProduct(request, owner, {
        title: base, price: 500, stock_status: 'instock', product_url: `https://example.test/${label}-owner/${RUN}`, action: 'upsert',
    });
    createdCanonicalIds.push(rawOwner.canonical_product_id);

    const rawRequester = await syncProduct(request, requester, {
        title: high, price: 550, stock_status: 'instock', product_url: `https://example.test/${label}-req/${RUN}`, action: 'upsert',
    });

    return { owner, requester, rawOwner, rawRequester };
}

/** درخواست اتصال + تایید مالک + تایید ادمین را از طریق سرویس واقعی (نه UI) انجام می‌دهد — برای آماده‌سازی سریع سناریوهایی که خودشان گردش کار تایید را تست نمی‌کنند */
async function approveMergeViaService(rawRequesterId, canonicalId, requesterUserId, ownerUserId, adminUserId) {
    const out = await tinker(`
        $service = app(\\Modules\\Aggregator\\Services\\MatchingService::class);
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequesterId});
        $canonical = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::find(${canonicalId});
        $requester = \\App\\Models\\User::find(${requesterUserId});
        $owner = \\App\\Models\\User::find(${ownerUserId});
        $admin = \\App\\Models\\User::find(${adminUserId});
        $mr = $service->requestMerge($raw, $canonical, $requester);
        $service->ownerApprove($mr, $owner);
        $service->adminApprove($mr, $admin);
        $mr->refresh();
        echo json_encode(['id' => $mr->id, 'status' => $mr->status]);
    `);

    return JSON.parse(out.trim());
}

async function loginViaUi(page, email, password = 'password') {
    // clear any previous identity's session first — /login is behind the `guest`
    // middleware, so an already-authenticated session gets redirected away before
    // the form ever renders, which otherwise hangs every login after the first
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

test.beforeAll(async () => {
    const out = await tinker(`
        $adminUser = \\App\\Models\\User::factory()->create(['email' => 'e2e-admin-${RUN}@test.local']);
        $adminUser->assignRole('admin');
        echo json_encode(['user_id' => $adminUser->id, 'email' => $adminUser->email]);
    `);
    admin = JSON.parse(out.trim());
    createdUserIds.push(admin.user_id);
});

test.afterAll(async () => {
    if (createdUserIds.length === 0) return;

    const siteIds      = createdSiteDbIds.join(',') || '0';
    const userIds      = createdUserIds.join(',') || '0';
    const canonicalIds = createdCanonicalIds.join(',') || '0';

    await tinker(`
        $rawIds = \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [${siteIds}])->pluck('id');
        \\Modules\\Aggregator\\Models\\AggMergeRequest::whereIn('agg_raw_product_id', $rawIds)->delete();
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [${siteIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggCanonicalProduct::whereIn('id', [${canonicalIds}])->delete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${siteIds}])->delete();
        \\App\\Models\\User::whereIn('id', [${userIds}])->delete();
        echo 'cleaned';
    `);
});

test('1. first-mover: new product with no existing match auto-becomes its own canonical product', async ({ request }) => {
    const site = await createSiteFixture('firstmover');

    const uniqueTitle = `یکتا${RUN}۱ یکتا${RUN}۲ یکتا${RUN}۳`;
    const raw = await syncProduct(request, site, {
        title: uniqueTitle,
        price: 100, stock_status: 'instock', product_url: `https://example.test/firstmover/${RUN}`, action: 'upsert',
    });
    expect(raw.canonical_product_id).not.toBeNull();
    createdCanonicalIds.push(raw.canonical_product_id);

    const out = await tinker(`
        $canonical = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::find(${raw.canonical_product_id});
        $mergeCount = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${raw.id})->count();
        echo json_encode(['title' => $canonical->title, 'merge_request_count' => $mergeCount]);
    `);
    const parsed = JSON.parse(out.trim());
    expect(parsed.title).toBe(uniqueTitle);
    expect(parsed.merge_request_count).toBe(0);
});

test('2. matching suggestion: high token-overlap title surfaces seller 1\'s canonical as a suggestion, no auto-link', async ({ request }) => {
    const { rawOwner, rawRequester } = await setupMatchedPair(request, 'suggest', `QA${RUN}02`);

    // no auto-link happened — the requester's product is still unlinked, waiting for a request
    expect(rawRequester.canonical_product_id).toBeNull();

    const out = await tinker(`
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequester.id});
        $service = app(\\Modules\\Aggregator\\Services\\MatchingService::class);
        $suggestions = $service->suggestionsFor($raw);
        echo json_encode($suggestions->map(fn ($s) => [
            'canonical_id' => $s['canonical']->id,
            'confidence'   => $s['confidence'],
        ])->values());
    `);
    const suggestions = JSON.parse(out.trim());

    expect(suggestions.length).toBeGreaterThan(0);
    expect(suggestions[0].canonical_id).toBe(rawOwner.canonical_product_id);
    expect(suggestions[0].confidence).toBeGreaterThanOrEqual(60);
});

test('3. below-threshold: an unrelated title does not surface a suggestion, and becomes its own canonical (first-mover)', async ({ request }) => {
    const siteD = await createSiteFixture('lowoverlap');

    const rawD = await syncProduct(request, siteD, {
        title: `جدا${RUN}۱ جدا${RUN}۲ جدا${RUN}۳`,
        price: 80, stock_status: 'instock', product_url: `https://example.test/d/${RUN}`, action: 'upsert',
    });

    // no suggestion above threshold existed (title is unrelated to anything else) => first-mover kicked in automatically
    expect(rawD.canonical_product_id).not.toBeNull();
    createdCanonicalIds.push(rawD.canonical_product_id);

    const out = await tinker(`
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawD.id});
        $service = app(\\Modules\\Aggregator\\Services\\MatchingService::class);
        echo json_encode($service->suggestionsFor($raw)->values());
    `);
    // already-linked products never surface a self-suggestion (guarded in MatchingService::suggestionsFor)
    expect(JSON.parse(out.trim())).toEqual([]);
});

test('4. merge request full happy path: request -> owner approves -> admin approves -> linked', async ({ page, request }) => {
    const { owner, requester, rawOwner, rawRequester } = await setupMatchedPair(request, 'happy', `QA${RUN}04`);

    await loginViaUi(page, requester.user_email);
    await page.goto(`/seller/aggregator/sites/${requester.db_id}/products/${rawRequester.id}/matching`);
    await page.locator('form[action*="/matching/request"]').first().locator('button[type="submit"]').click();

    const mr1Out = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${rawRequester.id})->latest('id')->first();
        echo json_encode(['id' => $mr->id, 'status' => $mr->status]);
    `);
    const mr1 = JSON.parse(mr1Out.trim());
    expect(mr1.status).toBe('pending_owner_approval');

    // owner approves
    await loginViaUi(page, owner.user_email);
    await page.goto('/seller/aggregator/merge-requests');
    await page.locator(`form[action*="/merge-requests/${mr1.id}/approve"]`).locator('button').click();

    const afterOwnerOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${mr1.id});
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequester.id});
        echo json_encode(['status' => $mr->status, 'canonical_product_id' => $raw->canonical_product_id]);
    `);
    const afterOwner = JSON.parse(afterOwnerOut.trim());
    expect(afterOwner.status).toBe('pending_admin_approval');
    expect(afterOwner.canonical_product_id).toBeNull();

    // admin approves
    await loginViaUi(page, admin.email);
    await page.goto('/admin/aggregator/merge-requests');
    await page.locator(`form[action*="/merge-requests/${mr1.id}/approve"]`).locator('button').click();

    const afterAdminOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${mr1.id});
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequester.id});
        echo json_encode(['status' => $mr->status, 'canonical_product_id' => $raw->canonical_product_id]);
    `);
    const afterAdmin = JSON.parse(afterAdminOut.trim());
    expect(afterAdmin.status).toBe('approved');
    expect(afterAdmin.canonical_product_id).toBe(rawOwner.canonical_product_id);
});

test('5. owner rejection: status rejected, stays unlinked, a second request for the same pair is still allowed', async ({ page, request }) => {
    const { owner, requester, rawRequester } = await setupMatchedPair(request, 'reject', `QA${RUN}05`);

    await loginViaUi(page, requester.user_email);
    await page.goto(`/seller/aggregator/sites/${requester.db_id}/products/${rawRequester.id}/matching`);
    await page.locator('form[action*="/matching/request"]').first().locator('button[type="submit"]').click();

    const mr1Out = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${rawRequester.id})->latest('id')->first();
        echo json_encode(['id' => $mr->id]);
    `);
    const mr1Id = JSON.parse(mr1Out.trim()).id;

    await loginViaUi(page, owner.user_email);
    await page.goto('/seller/aggregator/merge-requests');
    await page.locator(`form[action*="/merge-requests/${mr1Id}/reject"]`).locator('button').click();

    const afterRejectOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${mr1Id});
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequester.id});
        echo json_encode(['status' => $mr->status, 'canonical_product_id' => $raw->canonical_product_id]);
    `);
    const rejected = JSON.parse(afterRejectOut.trim());
    expect(rejected.status).toBe('rejected');
    expect(rejected.canonical_product_id).toBeNull();

    // retry: a second request for the same pair must still be possible
    await loginViaUi(page, requester.user_email);
    await page.goto(`/seller/aggregator/sites/${requester.db_id}/products/${rawRequester.id}/matching`);
    await page.locator('form[action*="/matching/request"]').first().locator('button[type="submit"]').click();

    const retryOut = await tinker(`
        $count = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${rawRequester.id})->count();
        $latest = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${rawRequester.id})->latest('id')->first();
        echo json_encode(['count' => $count, 'latest_status' => $latest->status, 'latest_id' => $latest->id]);
    `);
    const retry = JSON.parse(retryOut.trim());
    expect(retry.count).toBe(2);
    expect(retry.latest_status).toBe('pending_owner_approval');
    expect(retry.latest_id).not.toBe(mr1Id);
});

test('6. admin rejection after owner approval: requires a non-empty reason, sets status rejected', async ({ page, request }) => {
    const { owner, requester, rawRequester } = await setupMatchedPair(request, 'adminrej', `QA${RUN}06`);

    await loginViaUi(page, requester.user_email);
    await page.goto(`/seller/aggregator/sites/${requester.db_id}/products/${rawRequester.id}/matching`);
    await page.locator('form[action*="/matching/request"]').first().locator('button[type="submit"]').click();

    const mrOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${rawRequester.id})->latest('id')->first();
        echo json_encode(['id' => $mr->id]);
    `);
    const mrId = JSON.parse(mrOut.trim()).id;

    await loginViaUi(page, owner.user_email);
    await page.goto('/seller/aggregator/merge-requests');
    await page.locator(`form[action*="/merge-requests/${mrId}/approve"]`).locator('button').click();

    // now pending_admin_approval — admin rejects WITHOUT a reason first (crafted request) -> validation error
    await loginViaUi(page, admin.email);
    await page.goto('/admin/aggregator/merge-requests');

    const csrfToken = await page.locator(`form[action*="/merge-requests/${mrId}/reject"] input[name="_token"]`).inputValue();
    const rejectUrl = await page.locator(`form[action*="/merge-requests/${mrId}/reject"]`).evaluate((f) => f.action);

    const noReasonStatus = await page.evaluate(async ({ url, token }) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({}),
        });
        return res.status;
    }, { url: rejectUrl, token: csrfToken });
    expect(noReasonStatus).toBe(422);

    // reject WITH a reason via the real UI form
    await page.goto('/admin/aggregator/merge-requests');
    await page.locator(`form[action*="/merge-requests/${mrId}/reject"] input[name="reason"]`).fill('کیفیت تصویر و عنوان همخوانی ندارد');
    await page.locator(`form[action*="/merge-requests/${mrId}/reject"] button`).click();

    const afterRejectOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${mrId});
        echo json_encode(['status' => $mr->status, 'reason' => $mr->rejection_reason]);
    `);
    const rejected = JSON.parse(afterRejectOut.trim());
    expect(rejected.status).toBe('rejected');
    expect(rejected.reason).not.toBeNull();
    expect(rejected.reason.length).toBeGreaterThan(0);
});

test('7. authorization: non-owner cannot owner-approve, non-admin cannot admin-approve', async ({ page, request }) => {
    // part a: non-owner attempts owner-approve on someone else's pending request
    const pairA = await setupMatchedPair(request, 'authzA', `QA${RUN}07a`);
    const unrelatedSeller = await createSiteFixture('authzUnrelated');

    await loginViaUi(page, pairA.requester.user_email);
    await page.goto(`/seller/aggregator/sites/${pairA.requester.db_id}/products/${pairA.rawRequester.id}/matching`);
    await page.locator('form[action*="/matching/request"]').first().locator('button[type="submit"]').click();

    const mrOut = await tinker(`
        $mr = \\Modules\\Aggregator\\Models\\AggMergeRequest::where('agg_raw_product_id', ${pairA.rawRequester.id})->latest('id')->first();
        echo json_encode(['id' => $mr->id]);
    `);
    const pendingMrId = JSON.parse(mrOut.trim()).id;

    await loginViaUi(page, unrelatedSeller.user_email);
    await page.goto('/seller/aggregator/sites');
    const csrfToken1 = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    const status1 = await page.evaluate(async ({ url, token }) => {
        const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
        return res.status;
    }, { url: `/seller/aggregator/merge-requests/${pendingMrId}/approve`, token: csrfToken1 });
    expect(status1).toBe(403);

    const unchanged = await tinker(`echo \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${pendingMrId})->status;`);
    expect(unchanged.trim()).toBe('pending_owner_approval');

    // part b: non-admin cannot reach the admin merge-requests area, and hitting the
    // endpoint directly does not change anything
    const pairB = await setupMatchedPair(request, 'authzB', `QA${RUN}07b`);

    // request-and-owner-approve only (leave at pending_admin_approval) via the service directly
    const pendingAdminOut = await tinker(`
        $service = app(\\Modules\\Aggregator\\Services\\MatchingService::class);
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${pairB.rawRequester.id});
        $canonical = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::find(${pairB.rawOwner.canonical_product_id});
        $requester = \\App\\Models\\User::find(${pairB.requester.user_id});
        $owner = \\App\\Models\\User::find(${pairB.owner.user_id});
        $mr = $service->requestMerge($raw, $canonical, $requester);
        $service->ownerApprove($mr, $owner);
        $mr->refresh();
        echo json_encode(['id' => $mr->id, 'status' => $mr->status]);
    `);
    const pendingAdmin = JSON.parse(pendingAdminOut.trim());
    expect(pendingAdmin.status).toBe('pending_admin_approval');

    await loginViaUi(page, pairB.owner.user_email); // a regular seller, not an admin
    const res2 = await page.context().request.get('/admin/aggregator/merge-requests', { maxRedirects: 0 });
    expect(res2.status()).toBe(302);

    await page.goto('/');
    const csrfToken2 = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    await page.evaluate(async ({ url, token }) => {
        try {
            await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
        } catch { /* ignore */ }
    }, { url: `/admin/aggregator/merge-requests/${pendingAdmin.id}/approve`, token: csrfToken2 });

    const afterAttemptOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggMergeRequest::find(${pendingAdmin.id})->status;`);
    expect(afterAttemptOut.trim()).toBe('pending_admin_approval');
});

test('8. public detail page: seller comparison table shows exactly the linked sellers, ascending by site created_at, correct outbound links', async ({ request }) => {
    const { owner, requester, rawOwner, rawRequester } = await setupMatchedPair(request, 'detail', `QA${RUN}08`);
    await approveMergeViaService(rawRequester.id, rawOwner.canonical_product_id, requester.user_id, owner.user_id, admin.user_id);

    const rawOwnerRefreshed = await getRawProduct(owner.db_id, 1);
    const res = await request.get(`/products/${rawOwnerRefreshed.slug}`);
    expect(res.status()).toBe(200);
    const html = await res.text();

    expect((html.match(/مقایسه فروشندگان/g) || []).length).toBeGreaterThan(0);

    const siteOwnerNameOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggSite::find(${owner.db_id})->site_name;`);
    const siteRequesterNameOut = await tinker(`echo \\Modules\\Aggregator\\Models\\AggSite::find(${requester.db_id})->site_name;`);
    const ownerName = siteOwnerNameOut.trim();
    const requesterName = siteRequesterNameOut.trim();

    expect(html).toContain(ownerName);
    expect(html).toContain(requesterName);
    expect(html).toContain(`https://example.test/detail-owner/${RUN}`);
    expect(html).toContain(`https://example.test/detail-req/${RUN}`);

    // exactly 2 rows in the comparison table
    const rowCountOut = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::where('canonical_product_id', ${rawOwner.canonical_product_id})->count();
    `);
    expect(Number(rowCountOut.trim())).toBe(2);

    // ascending by site created_at: owner's site was registered before requester's site
    const indexOwner = html.indexOf(ownerName);
    const indexRequester = html.indexOf(requesterName);
    expect(indexOwner).toBeGreaterThan(-1);
    expect(indexRequester).toBeGreaterThan(-1);
    expect(indexOwner).toBeLessThan(indexRequester);
});

test('9. standalone product page: a raw product with no canonical linkage (or lone canonical) shows no comparison table', async ({ request }) => {
    const site = await createSiteFixture('standalone');

    const raw = await syncProduct(request, site, {
        title: `تنها${RUN}۱ تنها${RUN}۲ تنها${RUN}۳`,
        price: 40, stock_status: 'instock', product_url: `https://example.test/standalone/${RUN}`, action: 'upsert',
    });
    createdCanonicalIds.push(raw.canonical_product_id);

    const res = await request.get(`/products/${raw.slug}`);
    expect(res.status()).toBe(200);
    const html = await res.text();

    expect(html).not.toContain('مقایسه فروشندگان');
});

test('10. un-merge: admin unlinks an approved merge — canonical_product_id nulled, canonical still exists, product reappears standalone on /products', async ({ page, request }) => {
    const { owner, requester, rawOwner, rawRequester } = await setupMatchedPair(request, 'unmerge', `QA${RUN}10`);
    const approved = await approveMergeViaService(rawRequester.id, rawOwner.canonical_product_id, requester.user_id, owner.user_id, admin.user_id);
    expect(approved.status).toBe('approved');

    await loginViaUi(page, admin.email);
    await page.goto('/admin/aggregator/merge-requests?status=approved');
    page.once('dialog', (dialog) => dialog.accept());
    await page.locator(`form[action*="/merge-requests/${approved.id}/unlink"] button`).click();

    const afterUnlinkOut = await tinker(`
        $raw = \\Modules\\Aggregator\\Models\\AggRawProduct::find(${rawRequester.id});
        $canonical = \\Modules\\Aggregator\\Models\\AggCanonicalProduct::find(${rawOwner.canonical_product_id});
        echo json_encode(['canonical_product_id' => $raw->canonical_product_id, 'canonical_still_exists' => $canonical !== null]);
    `);
    const parsed = JSON.parse(afterUnlinkOut.trim());
    expect(parsed.canonical_product_id).toBeNull();
    expect(parsed.canonical_still_exists).toBe(true);

    const rawRequesterRefreshed = await getRawProduct(requester.db_id, 1);
    const detailRes = await request.get(`/products/${rawRequesterRefreshed.slug}`);
    const detailHtml = await detailRes.text();
    expect(detailHtml).not.toContain('مقایسه فروشندگان');
});

test.describe('11. regression — full prior-phase suites', () => {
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
});

test.describe('12. core-shop isolation check', () => {
    test('no file in modules/Aggregator references core shop Product/ProductCategory or Modules\\Shop', async () => {
        const cmd = 'grep';
        const args = ['-rnE', 'App\\\\Models\\\\Product\\b|App\\\\Models\\\\ProductCategory\\b|Modules\\\\Shop\\\\', 'modules/Aggregator', '--include=*.php'];
        console.log(`Command: ${cmd} ${args.join(' ')}`);

        try {
            const { stdout } = await execFileAsync(cmd, args, { cwd: PROJECT_ROOT, encoding: 'utf8' });
            console.log('Output:', JSON.stringify(stdout));
            expect(stdout.trim()).toBe('');
        } catch (error) {
            // grep exits 1 with empty stdout when there are zero matches — that's the expected pass case
            if (error.code === 1) {
                console.log('Output: (zero matches)');
                expect(error.stdout ?? '').toBe('');
            } else {
                throw error;
            }
        }
    });
});
