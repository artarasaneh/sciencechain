import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// «فروشگاه ‹ تنظیمات بایگانی» — audit (۲۰۲۶-۱۰-۱۸، بعد از جداسازی ۴.۱۰). رگرسیون باگ‌های واقعی:
//  ۱) ۶ فیلد متنی (عنوان افزودن به سبد + متن متحرک فروش + ۴ ترجمه) بدون maxlength سمت کلاینت ⇒
//     متن بلندتر از قانون سرور کل «انتشار» را ۴۲۲ می‌کرد.
// اجرا: npx playwright test e2e/customizer-shop-archive-fuzz.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2esa' + Date.now().toString(36);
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
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_add_to_cart_title', '');
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_sale_animation_text', '');
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_translate_sold_out', 'فروخته شده');
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_translate_quickview', 'نمای سریع');
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_translate_free_shipping', 'ارسال رایگان');
        \\App\\Models\\Setting::set('bootstrap_theme_shop_archive_translate_checkout', 'تسویه حساب');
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

test('۶ فیلد متنی: متن بلند کل انتشار را ۴۲۲ نمی‌کند (maxlength سمت کلاینت)', async ({ page }) => {
    const dialogs = [];
    page.on('dialog', async (d) => { dialogs.push(d.message()); await d.accept(); });

    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="shop"]').first().click();
    await page.locator('.pbc-row[data-goto="shop-archive-settings"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'shop-archive-settings');

    const fields = [
        ['#pbcShopAddToCartTitle', 150, 100],
        ['#pbcShopSaleAnimationText', 250, 200],
        ['#pbcShopTranslateSoldOut', 150, 100],
        ['#pbcShopTranslateQuickview', 150, 100],
        ['#pbcShopTranslateFreeShipping', 150, 100],
        ['#pbcShopTranslateCheckout', 150, 100],
    ];
    for (const [sel, typeLen, limit] of fields) {
        // پیشوند RUN تا مقدار هر اجرا با اجرای قبلی فرق کند (dirty-tracking واقعی،
        // نه مقدار یکسانی که «انتشار» را به‌خاطر «بدون تغییر» بی‌اثر کند).
        await page.locator(sel).fill((RUN + 'A'.repeat(typeLen)).slice(0, typeLen));
        expect((await page.locator(sel).inputValue()).length, sel).toBe(limit);
    }

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);
    expect(dialogs).toHaveLength(0);
});
