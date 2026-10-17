import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// «پروژه‌ها ‹ تنظیمات بایگانی» — audit دوم (۲۰۲۶-۱۰-۱۷). ۳ فیچر واقعی‌شده با تصمیم صریح کاربر
// (قبلاً Honest Gap): «نوع عنوان» پاریتی کامل با وبلاگ (کد کوتاه/محتوای برگه/تصویر دلخواه)،
// «الگو» (چیدمان واقعی گرید/کارت)، پیش‌نمایش زنده‌ی عنوان/توضیحات بایگانی.
// اجرا: npx playwright test e2e/customizer-project-archive-features.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2epf' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    await tinker(`
        $u = \\App\\Models\\User::create(['name' => 'e2epf', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        \\App\\Models\\Project::create(['user_id' => $u->id, 'title' => 'پروژه ${RUN}', 'slug' => '${RUN}-1', 'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()]);
        \\App\\Models\\Page::create(['title' => 'برگه ${RUN}', 'slug' => '${RUN}-page', 'content' => '<p>محتوای-برگه-${RUN}</p>', 'status' => 'published']);
        echo 'ok';
    `);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Project::where('slug', 'like', '${RUN}-%')->delete();
        \\App\\Models\\Page::where('slug', '${RUN}-page')->delete();
        \\App\\Models\\Setting::set('bootstrap_theme_project_title_type', 'default');
        \\App\\Models\\Setting::set('bootstrap_theme_project_pattern', '');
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

test('«نوع عنوان: کد کوتاه» پیش‌نمایش زنده + انتشار واقعی روی سایت', async ({ page }) => {
    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="project"]').first().click();
    await page.locator('.pbc-row[data-goto="project-archive-settings"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'project-archive-settings');

    await page.locator('#pbcProjectTitleTypeBtn').click();
    await page.locator('[data-project-title-type="custom-shortcode"]').click();
    await expect(page.locator('#pbcProjectTitleShortcodeField')).toBeVisible();
    await page.locator('#pbcProjectTitleShortcode').fill('<div id="e2e-shortcode-marker">سلام از کد کوتاه</div>');
    await page.waitForTimeout(400);

    const frame = page.frameLocator('#pbc-preview');
    await expect(frame.locator('#e2e-shortcode-marker')).toHaveText('سلام از کد کوتاه');

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);

    const site = await page.request.get(BASE + '/projects');
    expect(await site.text()).toContain('سلام از کد کوتاه');

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_title_type', 'default'); echo 'reset';`);
});

test('«الگو» چیدمان واقعی گرید/کارت را در پیش‌نمایش و سایت عوض می‌کند', async ({ page }) => {
    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="project"]').first().click();
    await page.locator('.pbc-row[data-goto="project-archive-settings"]').first().click();

    await page.locator('#pbcProjectPatternBtn').click();
    await page.locator('#pbcProjectPatternGrid [data-blog-pattern="pattern-8"]').click();
    await page.waitForTimeout(400);
    const frame = page.frameLocator('#pbc-preview');
    await expect(frame.locator('#bsProjGrid')).toHaveClass(/bs-blog-grid-zigzag/);

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);

    const site = await page.request.get(BASE + '/projects');
    expect(await site.text()).toContain('bs-blog-grid-zigzag');

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_pattern', ''); echo 'reset';`);
});

test('پیش‌نمایش زنده‌ی «عنوان بایگانی»/«توضیحات بایگانی» (خالی→غیرخالی بدون همیشه-رندر)', async ({ page }) => {
    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="project"]').first().click();
    await page.locator('.pbc-row[data-goto="project-archive-settings"]').first().click();

    const frame = page.frameLocator('#pbc-preview');
    await expect(frame.locator('#bsProjDesc')).toBeHidden();

    await page.locator('#pbcProjectArchiveTitle').fill('عنوان E2E زنده');
    await page.locator('#pbcProjectArchiveDescription').fill('توضیح E2E زنده');
    await page.waitForTimeout(400);

    await expect(frame.locator('#bsProjTitle')).toHaveText('عنوان E2E زنده');
    await expect(frame.locator('#bsProjDesc')).toBeVisible();
    await expect(frame.locator('#bsProjDesc')).toHaveText('توضیح E2E زنده');

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_archive_title', 'پروژه ها'); \\App\\Models\\Setting::set('bootstrap_theme_project_archive_description', ''); echo 'reset';`);
});
