import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// PHASE 01b — bugfix: bulk visibility toggle + seller dashboard navigation
// (see phase-01b-bugfix-bulk-toggle-seller-dashboard.txt, section 4).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

const createdSiteDbIds = [];
const createdUserIds = [];

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });

    return stdout;
}

async function loginViaUi(page, email, password = 'password') {
    await page.goto('/login');
    await page.fill('#signin-email', email);
    await page.fill('#signin-password', password);
    await Promise.all([
        page.waitForNavigation(),
        page.click('form:has(#signin-email) button[type="submit"]'),
    ]);
}

let fixtures;

test.beforeAll(async () => {
    const php = `
        $sellerA = \\App\\Models\\User::factory()->create(['email' => 'e2e-sellerA-${Date.now()}@test.local']);
        $sellerC = \\App\\Models\\User::factory()->create(['email' => 'e2e-sellerC-${Date.now()}@test.local']);
        $sellerD = \\App\\Models\\User::factory()->create(['email' => 'e2e-sellerD-${Date.now()}@test.local']);
        $adminUser = \\App\\Models\\User::factory()->create(['email' => 'e2e-admin-${Date.now()}@test.local']);
        $adminUser->assignRole('admin');

        $service = app(\\Modules\\Aggregator\\Services\\AggregatorSiteService::class);

        $resA = $service->registerSite($sellerA, 'e2e Seller A Shop', 'https://example.test/e2e-a');
        $resC = $service->registerSite($sellerC, 'e2e Seller C Shop', 'https://example.test/e2e-c');
        $resD = $service->registerSite($sellerD, 'e2e Seller D Shop', 'https://example.test/e2e-d');

        $siteA = $resA['site']; $siteA->update(['status' => 'active']);
        $siteC = $resC['site']; $siteC->update(['status' => 'active']);
        $siteD = $resD['site']; $siteD->update(['status' => 'active']);

        $makeProduct = function ($site, $extId, $title) {
            return \\Modules\\Aggregator\\Models\\AggRawProduct::create([
                'agg_site_id'          => $site->id,
                'external_product_id' => $extId,
                'title'                => $title,
                'slug'                 => \\Illuminate\\Support\\Str::slug($title) . '-' . \\Illuminate\\Support\\Str::random(6),
                'price'                => 10,
                'stock_status'         => 'instock',
                'product_url'          => 'https://example.test/p/' . $extId,
                'raw_payload'          => [],
            ]);
        };

        $bulkA1 = $makeProduct($siteA, 810001, 'Bulk Nav Product A1');
        $bulkA2 = $makeProduct($siteA, 810002, 'Bulk Nav Product A2');
        $bulkA3 = $makeProduct($siteA, 810003, 'Bulk Nav Product A3');

        $bulkC1 = $makeProduct($siteC, 820001, 'Bulk Admin Product C1');
        $bulkC2 = $makeProduct($siteC, 820002, 'Bulk Admin Product C2');

        $attackD1 = $makeProduct($siteD, 830001, 'Cross Site Product D1');

        echo json_encode([
            'sellerA_email' => $sellerA->email,
            'sellerC_email' => $sellerC->email,
            'admin_email'   => $adminUser->email,
            'user_ids'      => [$sellerA->id, $sellerC->id, $sellerD->id, $adminUser->id],
            'site_db_ids'   => [$siteA->id, $siteC->id, $siteD->id],
            'siteA_id'      => $siteA->id,
            'siteC_id'      => $siteC->id,
            'siteD_id'      => $siteD->id,
            'bulkA1_id'     => $bulkA1->id,
            'bulkA2_id'     => $bulkA2->id,
            'bulkA3_id'     => $bulkA3->id,
            'bulkC1_id'     => $bulkC1->id,
            'bulkC2_id'     => $bulkC2->id,
            'attackD1_id'   => $attackD1->id,
            'attackD1_slug' => $attackD1->slug,
        ]);
    `;

    const out = await tinker(php);
    fixtures = JSON.parse(out.trim());
    createdSiteDbIds.push(...fixtures.site_db_ids);
    createdUserIds.push(...fixtures.user_ids);
});

test.afterAll(async () => {
    if (createdSiteDbIds.length === 0) return;

    const siteIds = createdSiteDbIds.join(',');
    const userIds = createdUserIds.join(',');
    await tinker(`
        \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('agg_site_id', [${siteIds}])->forceDelete();
        \\Modules\\Aggregator\\Models\\AggSite::whereIn('id', [${siteIds}])->delete();
        \\App\\Models\\User::whereIn('id', [${userIds}])->delete();
        echo 'cleaned';
    `);
});

test('1. bulk toggle — seller view: hide 3 products, reload, UI + DB both show is_visible=false', async ({ page }) => {
    await loginViaUi(page, fixtures.sellerA_email);

    await page.goto(`/seller/aggregator/sites/${fixtures.siteA_id}/products`);

    await page.check(`input[name="product_ids[]"][value="${fixtures.bulkA1_id}"]`);
    await page.check(`input[name="product_ids[]"][value="${fixtures.bulkA2_id}"]`);
    await page.check(`input[name="product_ids[]"][value="${fixtures.bulkA3_id}"]`);

    const hideBtn = page.locator('#bulk-hide-btn');
    await expect(hideBtn).toBeEnabled();

    await Promise.all([
        page.waitForNavigation(),
        hideBtn.click(),
    ]);

    await expect(page.locator('.alert-success').first()).toBeVisible();

    await page.reload();
    const rows = page.locator('tbody tr');
    await expect(rows).toHaveCount(3);
    await expect(page.getByText('پنهان است')).toHaveCount(3);

    const dbState = await tinker(`
        echo json_encode(
            \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${fixtures.bulkA1_id}, ${fixtures.bulkA2_id}, ${fixtures.bulkA3_id}])
                ->pluck('is_visible', 'id')
        );
    `);
    const parsed = JSON.parse(dbState.trim());
    expect(parsed[fixtures.bulkA1_id]).toBe(false);
    expect(parsed[fixtures.bulkA2_id]).toBe(false);
    expect(parsed[fixtures.bulkA3_id]).toBe(false);
});

test('2. bulk toggle — admin view: hide 2 products of a different site, UI + DB both show is_visible=false', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);

    await page.goto(`/admin/aggregator/sites/${fixtures.siteC_id}`);

    await page.check(`input[name="product_ids[]"][value="${fixtures.bulkC1_id}"]`);
    await page.check(`input[name="product_ids[]"][value="${fixtures.bulkC2_id}"]`);

    const hideBtn = page.locator('#bulk-hide-btn');
    await expect(hideBtn).toBeEnabled();

    await Promise.all([
        page.waitForNavigation(),
        hideBtn.click(),
    ]);

    await page.reload();
    await expect(page.getByText('غیرفعال')).toHaveCount(2);

    const dbState = await tinker(`
        echo json_encode(
            \\Modules\\Aggregator\\Models\\AggRawProduct::whereIn('id', [${fixtures.bulkC1_id}, ${fixtures.bulkC2_id}])
                ->pluck('is_visible', 'id')
        );
    `);
    const parsed = JSON.parse(dbState.trim());
    expect(parsed[fixtures.bulkC1_id]).toBe(false);
    expect(parsed[fixtures.bulkC2_id]).toBe(false);
});

test('3. authorization: crafted bulk request mixing own + foreign-site product id is rejected (403), foreign product unchanged', async ({ page }) => {
    await loginViaUi(page, fixtures.sellerA_email);

    await page.goto(`/seller/aggregator/sites/${fixtures.siteA_id}/products`);

    const csrfToken = await page.locator('#bulk-form input[name="_token"]').inputValue();
    const bulkUrl = await page.locator('#bulk-form').evaluate((form) => form.action);

    const status = await page.evaluate(async ({ url, token, ids }) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            credentials: 'same-origin',
            body: JSON.stringify({ product_ids: ids, visible: false }),
        });
        return res.status;
    }, { url: bulkUrl, token: csrfToken, ids: [fixtures.bulkA1_id, fixtures.attackD1_id] });

    expect(status).toBe(403);

    const dbState = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::find(${fixtures.attackD1_id})->is_visible ? 'true' : 'false';
    `);
    expect(dbState.trim()).toBe('true');
});

test('4. seller dashboard navigation: entry point exists in header, every sidebar link click returns 200', async ({ page, context }) => {
    await loginViaUi(page, fixtures.sellerA_email);

    // The main site's account-menu must now contain a working entry point into the
    // aggregator seller panel (previously missing entirely — root cause of the 404 report).
    await page.goto('/');
    const entryHref = await page.locator('a[href*="/seller/aggregator/sites"]').first().getAttribute('href');
    expect(entryHref).toContain('/seller/aggregator/sites');

    const testedUrls = [];

    const goto = async (url) => {
        const response = await page.goto(url);
        testedUrls.push([url, response.status()]);
        return response;
    };

    // Enter the panel (root cause #3: bare /seller/aggregator used to 404 — now redirects).
    const rootResponse = await page.goto('/seller/aggregator');
    testedUrls.push(['/seller/aggregator (bare, redirects)', rootResponse.status()]);
    expect(rootResponse.status()).toBe(200);
    expect(page.url()).toContain('/seller/aggregator/sites');

    // Click through every link present in the seller sidebar, one by one.
    // Scoped to the sidebar's own nav (`.account-nav`, the theme's native shared
    // dashboard-sidebar component also used by /account) — the page now also
    // renders the site's shared header, which has its own <nav> elements, so an
    // unscoped `nav` locator would be ambiguous.
    const sidebar = page.locator('.account-nav');

    const sitesIndexResp = await Promise.all([
        page.waitForNavigation(),
        sidebar.getByRole('link', { name: 'سایت‌های من' }).click(),
    ]);
    testedUrls.push(['سایت‌های من', sitesIndexResp[0].status()]);
    expect(sitesIndexResp[0].status()).toBe(200);

    const createResp = await Promise.all([
        page.waitForNavigation(),
        sidebar.getByRole('link', { name: 'معرفی سایت جدید', exact: true }).click(),
    ]);
    testedUrls.push(['معرفی سایت جدید', createResp[0].status()]);
    expect(createResp[0].status()).toBe(200);

    await goto(`/seller/aggregator/sites/${fixtures.siteA_id}/products`);
    const productsLinkResp = await Promise.all([
        page.waitForNavigation(),
        sidebar.getByRole('link', { name: /محصولات/ }).click(),
    ]);
    testedUrls.push(['محصولات «...»', productsLinkResp[0].status()]);
    expect(productsLinkResp[0].status()).toBe(200);

    const [publicShopPage] = await Promise.all([
        context.waitForEvent('page'),
        sidebar.getByRole('link', { name: 'فروشگاه عمومی (/products)' }).click(),
    ]);
    await publicShopPage.waitForLoadState();
    testedUrls.push(['فروشگاه عمومی (/products)', 200]);
    expect(publicShopPage.url()).toContain('/products');
    await publicShopPage.close();

    console.log('Seller nav links tested:', JSON.stringify(testedUrls, null, 2));
});

test('6. public /products regression: bulk-hidden products disappear from listing and their URLs 404', async ({ page, request }) => {
    const hiddenSlugOut = await tinker(`
        echo \\Modules\\Aggregator\\Models\\AggRawProduct::find(${fixtures.bulkA1_id})->slug;
    `);
    const hiddenSlug = hiddenSlugOut.trim();

    const listingRes = await request.get('/products');
    const listingHtml = await listingRes.text();
    expect(listingHtml).not.toContain(hiddenSlug);

    const showRes = await request.get(`/products/${hiddenSlug}`);
    expect(showRes.status()).toBe(404);
});
