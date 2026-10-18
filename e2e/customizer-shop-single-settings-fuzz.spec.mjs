import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// «فروشگاه ‹ تنظیمات برای هر نوشته» — audit (۲۰۲۶-۱۰-۱۸، بعد از جداسازی ۲۰۲۶-۱۰-۰۳). رگرسیون باگ واقعی:
//  ۸ فیلد متنی/textarea بدون maxlength سمت کلاینت ⇒ متن بلندتر از قانون سرور کل «انتشار» را
//  ۴۲۲ می‌کرد (دقیقاً همون کلاس باگ «فروشگاه ‹ تنظیمات بایگانی»، «وبلاگ»، «پروژه‌ها» و غیره).
// اجرا: npx playwright test e2e/customizer-shop-single-settings-fuzz.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2ess' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        echo 'ok';
    `);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        foreach ([
            'shop_single_countdown_title', 'shop_single_generic_content_after_meta',
            'shop_single_trust_badges_title', 'shop_single_trust_badges_image',
            'shop_single_size_guide_tab_title', 'shop_single_size_guide_html',
            'shop_single_faq_tab_title', 'shop_single_shipping_returns_tab_title',
            'shop_single_shipping_returns_content', 'shop_single_faq_items',
        ] as \\$k) { \\App\\Models\\Setting::where('key', 'bootstrap_theme_' . \\$k)->delete(); }
        echo 'cleaned';
    `);
});

test.beforeEach(async ({ page }) => {
    await page.goto('/login');
    const form = page.locator('form').filter({ has: page.locator('input[type=password]') }).first();
    await form.locator('input[type=email]').fill(EMAIL);
    await form.locator('input[type=password]').fill(PASSWORD);
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), form.locator('button[type=submit]').click()]);
});

test.setTimeout(60000);

test('۸ فیلد متنی/textarea: متن بلند کل انتشار را ۴۲۲ نمی‌کند (maxlength سمت کلاینت)', async ({ page }) => {
    const dialogs = [];
    page.on('dialog', async (d) => { dialogs.push(d.message()); await d.accept(); });

    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="shop"]').first().click();
    await page.locator('.pbc-row[data-goto="shop-single-settings"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'shop-single-settings');

    const fields = [
        ['#pbcShopSingleCountdownTitle', 250, 200],
        ['#pbcShopSingleGenericContentAfterMeta', 5100, 5000],
        ['#pbcShopSingleTrustBadgesTitle', 250, 200],
        ['#pbcShopSingleTrustBadgesImageUrl', 60100, 60000],
        ['#pbcShopSingleSizeGuideTabTitle', 250, 200],
        ['#pbcShopSingleSizeGuideHtml', 5100, 5000],
        ['#pbcShopSingleFaqTabTitle', 250, 200],
        ['#pbcShopSingleShippingReturnsTabTitle', 250, 200],
        ['#pbcShopSingleShippingReturnsContent', 5100, 5000],
    ];
    for (const [sel, typeLen, limit] of fields) {
        // پیشوند RUN تا مقدار هر اجرا با اجرای قبلی فرق کند (dirty-tracking واقعی).
        await page.locator(sel).fill((RUN + 'A'.repeat(typeLen)).slice(0, typeLen));
        expect((await page.locator(sel).inputValue()).length, sel).toBe(limit);
    }

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);
    expect(dialogs).toHaveLength(0);
});

test('ردیف پرسش/پاسخ «سوالات متداول»: متن بلند کل انتشار را ۴۲۲ نمی‌کند (maxlength سمت کلاینت)', async ({ page }) => {
    const dialogs = [];
    page.on('dialog', async (d) => { dialogs.push(d.message()); await d.accept(); });

    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="shop"]').first().click();
    await page.locator('.pbc-row[data-goto="shop-single-settings"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'shop-single-settings');

    await page.locator('#pbcShopSingleFaqAdd').click();
    const q = page.locator('[data-faq-q]').first();
    const a = page.locator('[data-faq-a]').first();
    await q.fill((RUN + 'Q'.repeat(250)).slice(0, 250));
    await a.fill((RUN + 'A'.repeat(2050)).slice(0, 2050));
    expect((await q.inputValue()).length).toBe(200);
    expect((await a.inputValue()).length).toBe(2000);

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);
    expect(dialogs).toHaveLength(0);
});
