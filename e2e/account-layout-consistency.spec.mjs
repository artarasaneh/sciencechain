import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';
import fs from 'node:fs';

const execFileAsync = promisify(execFile);

// TASK — Unify Customer Account Panel Layout (fix-account-layout-consistency.txt, Phase 3).
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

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

const SIDEBAR_LABELS = [
    'سفارشات', 'علاقه‌مندی‌ها', 'آدرس‌ها', 'نظرات',
    'مرجوعی‌ها', 'کیف پول', 'امتیازات', 'پروفایل',
];

/** Checks 1-5 of Phase 3, shared across every account page. */
async function assertUnifiedAccountLayout(page, url, activeRouteLabel) {
    const resp = await page.goto(url);
    // 1. status 200
    expect(resp.status()).toBe(200);

    // 2. sidebar exists and contains the required menu items
    const sidebar = page.locator('.account-nav');
    await expect(sidebar).toHaveCount(1);
    for (const label of SIDEBAR_LABELS) {
        await expect(sidebar.getByRole('link', { name: label })).toHaveCount(1);
    }

    // 3. sidebar column and content column are siblings inside the same row/grid container
    const siblingCheck = await page.evaluate(() => {
        const sidebarCol = document.querySelector('.account-nav')?.closest('[class*="col-"]');
        const contentCol = document.querySelector('.account-nav')
            ?.closest('.row')
            ?.querySelector('.col-lg-9');
        return !!(sidebarCol && contentCol && sidebarCol.parentElement === contentCol.parentElement);
    });
    expect(siblingCheck).toBe(true);

    // 4. main content area contains at least one theme card element
    const contentCard = page.locator('.col-lg-9 .card').first();
    await expect(contentCard).toHaveCount(1);

    // 5. the correct sidebar item has the active state
    const activeItem = sidebar.locator('.account-nav__item--active');
    await expect(activeItem).toHaveCount(1);
    await expect(activeItem.getByRole('link')).toHaveText(activeRouteLabel);
}

let fixtures;

test.beforeAll(async () => {
    const stamp = Date.now();
    const php = `
        $customer = \\App\\Models\\User::factory()->create(['email' => 'e2e-layout-${stamp}@test.local']);

        $order = \\Modules\\Shop\\Models\\Order::create([
            'order_number'    => 'E2E-${stamp}',
            'user_id'         => $customer->id,
            'status'          => 'processing',
            'payment_status'  => 'paid',
            'subtotal'        => 500000,
            'total'           => 500000,
        ]);
        \\Modules\\Shop\\Models\\OrderItem::create([
            'order_id'         => $order->id,
            'product_snapshot' => ['title' => 'E2E Test Product'],
            'quantity'         => 1,
            'unit_price'       => 500000,
            'subtotal'         => 500000,
            'total'            => 500000,
        ]);

        $product = \\App\\Models\\Product::first();

        $wishlist = \\Modules\\Shop\\Models\\Wishlist::create([
            'user_id'    => $customer->id,
            'product_id' => $product->id,
            'added_at'   => now(),
        ]);

        $review = \\Modules\\Shop\\Models\\ProductReview::create([
            'user_id'    => $customer->id,
            'product_id' => $product->id,
            'rating'     => 5,
            'title'      => 'E2E Review',
            'body'       => 'e2e test review body',
            'status'     => 'approved',
        ]);

        $loyalty = \\Modules\\Shop\\Models\\LoyaltyPoint::create([
            'user_id'       => $customer->id,
            'points'        => 20,
            'total_earned'  => 20,
            'total_redeemed'=> 0,
        ]);
        \\Modules\\Shop\\Models\\LoyaltyTransaction::create([
            'user_id' => $customer->id,
            'type'    => 'earn',
            'points'  => 20,
            'note'    => 'e2e test transaction',
        ]);

        echo json_encode([
            'customer_email' => $customer->email,
            'customer_id'    => $customer->id,
            'order_id'       => $order->id,
            'wishlist_id'    => $wishlist->id,
            'review_id'      => $review->id,
            'loyalty_id'     => $loyalty->id,
        ]);
    `;
    const out = await tinker(php);
    fixtures = JSON.parse(out.trim());
});

test.afterAll(async () => {
    await tinker(`
        \\Modules\\Shop\\Models\\OrderItem::where('order_id', ${fixtures.order_id})->delete();
        \\Modules\\Shop\\Models\\Order::where('id', ${fixtures.order_id})->delete();
        \\Modules\\Shop\\Models\\Wishlist::where('id', ${fixtures.wishlist_id})->delete();
        \\Modules\\Shop\\Models\\ProductReview::where('id', ${fixtures.review_id})->delete();
        \\Modules\\Shop\\Models\\LoyaltyTransaction::where('user_id', ${fixtures.customer_id})->delete();
        \\Modules\\Shop\\Models\\LoyaltyPoint::where('id', ${fixtures.loyalty_id})->delete();
        \\App\\Models\\User::where('id', ${fixtures.customer_id})->delete();
        echo 'cleaned';
    `);
});

test.beforeEach(async ({ page }) => {
    await loginViaUi(page, fixtures.customer_email);
});

test('1. /account/profile — unified layout (sidebar + content siblings, active item, card)', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/profile', 'پروفایل');
});

test('2. /account/orders — unified layout + filter tabs + order card with جزئیات button', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/orders', 'سفارشات');

    // 6a. status filter tabs present
    const tabs = ['همه', 'در انتظار', 'پردازش', 'ارسال', 'تحویل', 'تکمیل', 'لغو شده'];
    for (const tab of tabs) {
        await expect(page.getByRole('link', { name: tab, exact: true })).toHaveCount(1);
    }

    // 6b. at least one order card with a جزئیات button
    const orderCard = page.locator('.col-lg-9 .card', { hasText: 'E2E-' }).first();
    await expect(orderCard).toBeVisible();
    await expect(orderCard.getByRole('link', { name: 'جزئیات' })).toHaveCount(1);
});

test('3. /account/returns — unified layout (sidebar + content siblings, active item, card)', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/returns', 'مرجوعی‌ها');
});

test('4. /account/wallet — unified layout + تاریخچه تراکنش‌ها heading inside the content column', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/wallet', 'کیف پول');

    // 6c. "تاریخچه تراکنش‌ها" heading must be inside the content column, not after the layout container
    const heading = page.locator('.col-lg-9').getByRole('heading', { name: 'تاریخچه تراکنش‌ها' });
    await expect(heading).toHaveCount(1);
});

test('7. /account/wishlist — unified layout + product card with an add-to-cart button', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/wishlist', 'علاقه‌مندی‌ها');

    const productCard = page.locator('.col-lg-9 .card .card').first();
    await expect(productCard).toBeVisible();
    await expect(productCard.getByRole('button', { name: 'افزودن به سبد' })).toHaveCount(1);
});

test('8. /account/reviews — unified layout + submitted review visible inside the content column', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/reviews', 'نظرات');

    const reviewsCard = page.locator('.col-lg-9').getByRole('heading', { name: 'نظرات ثبت‌شده' });
    await expect(reviewsCard).toHaveCount(1);
    await expect(page.locator('.col-lg-9').getByText('E2E Review')).toBeVisible();
});

test('9. /account/points — unified layout + تاریخچه امتیازات heading inside the content column', async ({ page }) => {
    await assertUnifiedAccountLayout(page, '/account/points', 'امتیازات');

    const heading = page.locator('.col-lg-9').getByRole('heading', { name: 'تاریخچه امتیازات' });
    await expect(heading).toHaveCount(1);
});

test('10. HTML integrity: balanced <div> tags in the eight account Blade sources', async () => {
    const files = [
        'modules/Shop/Resources/views/front/account/layout.blade.php',
        'modules/Shop/Resources/views/front/account/profile.blade.php',
        'modules/Shop/Resources/views/front/orders/index.blade.php',
        'modules/Shop/Resources/views/front/account/returns/index.blade.php',
        'modules/Shop/Resources/views/front/account/wallet.blade.php',
        'modules/Shop/Resources/views/front/account/wishlist.blade.php',
        'modules/Shop/Resources/views/front/account/reviews.blade.php',
        'modules/Shop/Resources/views/front/account/points.blade.php',
    ];

    for (const relPath of files) {
        const src = fs.readFileSync(path.join(PROJECT_ROOT, relPath), 'utf8');
        const opens = (src.match(/<div\b/g) || []).length;
        const closes = (src.match(/<\/div>/g) || []).length;
        expect(opens, `${relPath}: unbalanced <div> tags (${opens} open vs ${closes} close)`).toBe(closes);
    }
});

test('11. footer is never nested inside the account layout body, on any of the seven pages', async ({ page }) => {
    const urls = [
        '/account/profile', '/account/orders', '/account/returns', '/account/wallet',
        '/account/wishlist', '/account/reviews', '/account/points',
    ];
    for (const url of urls) {
        await page.goto(url);
        const footerOutsideBody = await page.evaluate(() => {
            const footer = document.querySelector('footer.site__footer');
            const body = document.querySelector('.site__body');
            return !!(footer && body && !body.contains(footer));
        });
        expect(footerOutsideBody, `${url}: footer must not be nested inside .site__body`).toBe(true);
    }
});
