import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// «وبلاگ ‹ صفحه جستجو» — audit دوم (۲۰۲۶-۱۰-۱۷). رگرسیون ۲ باگ:
//  ۱) «پیشوند عنوان»/«پست تایپ‌ها» بدون maxlength سمت کلاینت ⇒ متن بلندتر از قانون سرور (max:200/500)
//     کل «انتشار» را ۴۲۲ می‌کرد (همون کلاس باگ قبلاً در «وبلاگ ‹ تنظیمات بایگانی» دیده‌شده).
//  ۲) «پیشوند عنوان» تک‌کلمه‌ی بدون فاصله (یا کلیدواژه‌ی ?q= بلند) بدون word-break اسکرول افقی می‌ساخت.
// اجرا: npx playwright test e2e/customizer-blog-search-fuzz.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2ebs' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    await tinker(`
        $u = \\App\\Models\\User::create(['name' => 'e2ebs', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_post_types', '');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_posts_per_page', '4');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_sidebar', 'default');
        echo 'ok';
    `);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_post_types', '');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_posts_per_page', '4');
        \\App\\Models\\Setting::set('bootstrap_theme_blog_search_sidebar', 'default');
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

test('«پیشوند عنوان»/«پست تایپ‌ها»: متن بلند کل انتشار را ۴۲۲ نمی‌کند (maxlength سمت کلاینت)', async ({ page }) => {
    const dialogs = [];
    page.on('dialog', async (d) => { dialogs.push(d.message()); await d.accept(); });

    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="blog"]').first().click();
    await page.locator('.pbc-row[data-goto="blog-search"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'blog-search');

    await page.locator('#pbcBlogSearchTitlePrefix').fill('پ'.repeat(250));
    await page.locator('#pbcBlogSearchPostTypes').fill('پ'.repeat(600));
    expect((await page.locator('#pbcBlogSearchTitlePrefix').inputValue()).length).toBe(200);
    expect((await page.locator('#pbcBlogSearchPostTypes').inputValue()).length).toBe(500);

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);
    expect(dialogs).toHaveLength(0);
});

test('«پیشوند عنوان»ِ تک‌کلمه‌ی بلند اسکرول افقی نمی‌سازد (۱۲۸۰ و ۳۹۰px)', async ({ page }) => {
    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_blog_search_title_prefix', '${'A'.repeat(200)}'); echo 'set';`);

    for (const width of [1280, 390]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/search?q=' + 'B'.repeat(100));
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `عرض ${width}px: اسکرول افقی`).toBeLessThanOrEqual(1);
    }

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_blog_search_title_prefix', 'نتایج جستجو برای'); echo 'reset';`);
});
