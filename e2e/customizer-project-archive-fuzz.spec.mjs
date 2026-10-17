import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// «پروژه‌ها ‹ تنظیمات بایگانی» — audit دوم (۲۰۲۶-۱۰-۱۷). رگرسیون ۳ باگ:
//  ۱) ۸ فیلد متنی (۶ نامک/عنوان + توضیحات بایگانی + ادامه‌مطلب) بدون maxlength سمت کلاینت ⇒
//     متن بلندتر از قانون سرور کل «انتشار» را ۴۲۲ می‌کرد.
//  ۲) «عنوان بایگانی»/«ادامه مطلب» تک‌کلمه‌ی بلند بدون word-break اسکرول افقی می‌ساخت.
//  ۳) data-full (متن کامل، نه چکیده) برای همه‌ی بازدیدکننده‌ها در HTML چاپ می‌شد.
// اجرا: npx playwright test e2e/customizer-project-archive-fuzz.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2epa' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    await tinker(`
        $u = \\App\\Models\\User::create(['name' => 'e2epa', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        \\App\\Models\\Setting::set('bootstrap_theme_project_slug', 'projects');
        \\App\\Models\\Setting::set('bootstrap_theme_project_archive_title', 'پروژه ها');
        \\App\\Models\\Setting::set('bootstrap_theme_project_archive_description', '');
        \\App\\Models\\Setting::set('bootstrap_theme_project_readmore_text', 'اطلاعات بیشتر');
        \\App\\Models\\Project::create(['user_id' => $u->id, 'title' => 'پروژه ${RUN}', 'slug' => '${RUN}-1', 'content' => '<p>این یک محتوای محرمانه و طولانی است</p>', 'status' => 'published', 'published_at' => now()]);
        echo 'ok';
    `);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Project::where('slug', 'like', '${RUN}-%')->delete();
        \\App\\Models\\Setting::set('bootstrap_theme_project_slug', 'projects');
        \\App\\Models\\Setting::set('bootstrap_theme_project_archive_title', 'پروژه ها');
        \\App\\Models\\Setting::set('bootstrap_theme_project_archive_description', '');
        \\App\\Models\\Setting::set('bootstrap_theme_project_readmore_text', 'اطلاعات بیشتر');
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

test('۸ فیلد متنی: متن بلند کل انتشار را ۴۲۲ نمی‌کند (maxlength سمت کلاینت)', async ({ page }) => {
    const dialogs = [];
    page.on('dialog', async (d) => { dialogs.push(d.message()); await d.accept(); });

    await page.goto('/admin/themes/bootstrap-classic/customizer');
    await page.locator('.pbc-row[data-goto="project"]').first().click();
    await page.locator('.pbc-row[data-goto="project-archive-settings"]').first().click();
    await expect(page.locator('.pbc-page.is-active')).toHaveAttribute('data-page', 'project-archive-settings');

    const fields = [
        ['#pbcProjectSlug', 220, 200],
        ['#pbcProjectArchiveTitle', 220, 200],
        ['#pbcProjectCategorySlug', 220, 200],
        ['#pbcProjectCategoryTitle', 220, 200],
        ['#pbcProjectTagSlug', 220, 200],
        ['#pbcProjectTagTitle', 220, 200],
        ['#pbcProjectReadmoreText', 120, 100],
    ];
    for (const [sel, typeLen, limit] of fields) {
        await page.locator(sel).fill('A'.repeat(typeLen));
        expect((await page.locator(sel).inputValue()).length).toBe(limit);
    }
    await page.locator('#pbcProjectArchiveDescription').fill('ب'.repeat(2100));
    expect((await page.locator('#pbcProjectArchiveDescription').inputValue()).length).toBe(2000);

    const resp = page.waitForResponse((r) => r.url().includes('/customizer') && r.request().method() === 'POST');
    await page.locator('#pbcPublishBtn').click();
    expect((await resp).status()).toBe(200);
    expect(dialogs).toHaveLength(0);

    // «نامک» هم جزو این فیلدها بود و با انتشار واقعی مسیر /projects رو عوض کرد — برای تست‌های بعدی برگردون
    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_slug', 'projects'); echo 'slug reset';`);
});

test('«عنوان بایگانی» تک‌کلمه‌ی بلند اسکرول افقی نمی‌سازد (۱۲۸۰ و ۳۹۰px)', async ({ page }) => {
    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_archive_title', '${'A'.repeat(200)}'); echo 'set';`);

    for (const width of [1280, 390]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/projects');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `عرض ${width}px: اسکرول افقی`).toBeLessThanOrEqual(1);
    }

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_archive_title', 'پروژه ها'); echo 'reset';`);
});

test('data-full فقط برای ادمین رندر می‌شود، نه بازدیدکننده‌ی عادی', async ({ page, context }) => {
    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_excerpt_length', '3'); echo 'set';`);

    // بازدیدکننده‌ی عادی — بدون کوکی
    const anonContext = await page.context().browser().newContext();
    const anonPage = await anonContext.newPage();
    await anonPage.goto(BASE + '/projects');
    const anonHtml = await anonPage.content();
    expect(anonHtml).not.toContain('data-full="');
    await anonContext.close();

    // ادمین (همین page، لاگین‌شده از beforeEach)
    await page.goto('/projects');
    const adminHtml = await page.content();
    expect(adminHtml).toContain('data-full="');

    await tinker(`\\App\\Models\\Setting::set('bootstrap_theme_project_excerpt_length', '20'); echo 'reset';`);
});
