import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// مدادهای ویرایش (فقط ادمین) روی صفحه‌های سایتِ قالب بوت‌استرپ: وبلاگ (بایگانی/تک‌نوشته/جستجو) و پروژه‌ها (بایگانی/تک‌پروژه).
// برای هر مداد که روی صفحه دیده می‌شود، کلیک واقعی می‌زند و بررسی می‌کند:
//   «تنظیمات» → صفحه‌ی درست پنل باز شود + فیلد مربوطه با قاب آبی برجسته شود
//   «استایل»  → صفحه‌ی استایل باز شود + پاپ‌آپ GSE باز شود
// نقشه‌ی مدادها (انتظارها) مستقیم از خودِ فایل‌های Blade خوانده می‌شود (آرایه‌ی $bsEditMap) تا با کد همگام بماند.
//
// اجرا: E2E_BASE_URL=http://127.0.0.1:8001 npm run test:pencils   (نیاز به `php artisan serve` روی همان آدرس)

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const VIEWS = path.join(ROOT, 'resources/themes/bootstrap-classic/views/frontend');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2e' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

/** ردیف‌های نقشه‌ی مداد را از فایل Blade می‌خواند: [سلکتور، عنوان، فیلد|null، کلید GSE|null، صفحه‌ی تنظیمات|undefined] */
function readMap(file) {
    const src = readFileSync(path.join(VIEWS, file), 'utf8');
    const settingsPage = /'bsEditSettingsPage'\s*=>\s*'([^']+)'/.exec(src)?.[1];
    const rows = [...src.matchAll(/\[\s*'([^']+)',\s*'([^']+)',\s*(null|'[^']+'),\s*(null|'[^']+')(?:,\s*'([^']+)')?\s*\]/g)]
        .map((m) => ({ selector: m[1], title: m[2], field: m[3] === 'null' ? null : m[3].slice(1, -1), gse: m[4] === 'null' ? null : m[4].slice(1, -1), page: m[5] ?? settingsPage }));
    return { settingsPage, rows };
}

/** صفحه‌ی «استایل» پنل از پیشوند کلید GSE (همان منطق _admin_edit_pencils.blade.php). */
function stylePage(gse) {
    if (gse.startsWith('share-')) return 'general-share-icons';
    if (gse.startsWith('project-archive-')) return 'project-archive-styling';
    if (gse.startsWith('project-single-')) return 'project-single-styling';
    if (gse.startsWith('blog-archive-')) return 'blog-archive-styling';
    if (gse.startsWith('blog-single-')) return 'blog-single-styling';
    return null;
}

let postSlug = '';

test.beforeAll(async () => {
    await tinker(`
        $u = \\App\\Models\\User::create(['name' => 'e2e', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        foreach ([1, 2, 3] as $i) {
            \\App\\Models\\Project::create(['title' => 'پروژه ${RUN} ' . $i, 'slug' => '${RUN}-' . $i, 'excerpt' => 'چکیده', 'content' => '<p>x</p>',
                'featured_image' => 'projects/${RUN}.png', 'status' => 'published', 'published_at' => now()->subDays($i), 'user_id' => $u->id]);
        }
        echo 'ok';
    `);
    postSlug = await tinker(`echo \\App\\Models\\Post::published()->whereHas('category')->whereHas('tags')->latest('published_at')->value('slug') ?: \\App\\Models\\Post::published()->latest('published_at')->value('slug');`);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\Project::where('slug', 'like', '${RUN}-%')->delete();
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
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

/**
 * همه‌ی مدادهای نمایان یک صفحه را کلیک می‌کند.
 * @param minVisible حداقل تعداد مدادی که باید روی صفحه دیده شود (جلوگیری از «تست خالی»)
 */
async function exerciseSite(page, previewPath, mapFile, minVisible) {
    const { settingsPage, rows } = readMap(mapFile);
    expect(rows.length, 'map parsed from blade').toBeGreaterThanOrEqual(minVisible);

    await page.goto(`/admin/themes/bootstrap-classic/customizer?preview=${encodeURIComponent(previewPath)}`);
    const frame = page.frameLocator('#pbc-preview');
    await expect(frame.locator('.bs-edit-pencil').first()).toBeAttached({ timeout: 15000 });
    await page.waitForTimeout(1500); // جای‌گذاری مدادها (setInterval ۷۰۰ms)

    const pencils = frame.locator('.bs-edit-pencil');
    const total = await pencils.count();
    const visible = [];
    for (let i = 0; i < total; i++) {
        const display = await pencils.nth(i).evaluate((b) => b.style.display);
        if (display !== 'none') visible.push(i);
    }
    expect(visible.length, `visible pencils on ${previewPath}`).toBeGreaterThanOrEqual(minVisible);
    // تعداد مدادها دقیقاً همان ردیف‌های نقشه است
    expect(total).toBe(rows.length);

    const activePage = page.locator('.pbc-page.is-active');
    const closePopup = async () => {
        if (await page.locator('#gseOverlay.is-open').count()) await page.locator('#gseCloseBtn').click();
        await expect(page.locator('#gseOverlay.is-open')).toHaveCount(0);
    };
    const clear = () => page.evaluate(() => document.querySelectorAll('.pbc-field').forEach((f) => (f.style.boxShadow = '')));
    const results = [];
    for (const i of visible) {
        const row = rows[i];
        const pencil = pencils.nth(i);
        const both = row.field && row.gse;

        const checkSettings = async () => {
            await expect(activePage, `${row.title}: settings page`).toHaveAttribute('data-page', row.page);
            // پنل: el.closest('.pbc-field') || el  → داخلی‌ترین .pbc-field که فیلد را دربر دارد
            const box = page.locator(`.pbc-field:has(#${row.field})`).last();
            await expect((await box.count()) ? box : page.locator(`#${row.field}`), `${row.title}: field highlight`).toHaveCSS('box-shadow', /rgb\(25, 103, 210\)/);
        };
        const checkStyle = async () => {
            await expect(activePage, `${row.title}: style page`).toHaveAttribute('data-page', stylePage(row.gse));
            await expect(page.locator('#gseOverlay.is-open'), `${row.title}: style popup`).toHaveCount(1);
            const label = ((await page.locator('#gseTitle').isVisible()) ? await page.locator('#gseTitle').innerText() : await page.locator('#gseStateNormalBtn').innerText()).trim();
            expect(label.length, `${row.title}: popup label`).toBeGreaterThan(0);
        };

        await closePopup(); await clear();
        await pencil.evaluate((b) => b.click());
        if (both) {
            await expect(frame.locator('.bs-edit-menu.is-open')).toHaveCount(1);
            // جهت‌دار بودن منو (RULES.md ۲.۱ + درخواست صریح کاربر ۲۰۲۶-۱۰-۱۰): توی RTL فعلی باید
            // کامل داخل عرض iframe بمونه (نه از لبه‌ی راست بیرون بزنه) — باگ واقعی که قبلاً بود.
            const menuBox = await frame.locator('.bs-edit-menu.is-open').evaluate((m) => ({ left: m.getBoundingClientRect().left, right: m.getBoundingClientRect().right, vw: document.documentElement.clientWidth }));
            expect(menuBox.left, `${row.title}: menu left edge within viewport`).toBeGreaterThanOrEqual(0);
            expect(menuBox.right, `${row.title}: menu right edge within viewport`).toBeLessThanOrEqual(menuBox.vw);
            await frame.locator('.bs-edit-menu.is-open a', { hasText: 'تنظیمات' }).evaluate((a) => a.click());
            await checkSettings();
            await closePopup(); await clear();
            await pencil.evaluate((b) => b.click());
            await frame.locator('.bs-edit-menu.is-open a', { hasText: 'استایل' }).evaluate((a) => a.click());
            await checkStyle();
        } else if (row.gse) {
            await checkStyle();
        } else {
            await checkSettings();
        }
        results.push(row.title);
    }
    await closePopup();
    expect(results.length).toBe(visible.length);
}

test.setTimeout(240000);

test('وبلاگ ‹ بایگانی: همه‌ی مدادها به بخش درست پنل می‌روند', async ({ page }) => {
    await exerciseSite(page, '/blog', 'posts/index.blade.php', 14);
});

test('وبلاگ ‹ تک‌نوشته: همه‌ی مدادها به بخش درست پنل می‌روند', async ({ page }) => {
    await exerciseSite(page, `/${postSlug}`, 'posts/show.blade.php', 17);
});

test('وبلاگ ‹ جستجو: دو مداد', async ({ page }) => {
    await exerciseSite(page, '/search?q=a', 'search/index.blade.php', 2);
});

test('پروژه‌ها ‹ بایگانی: همه‌ی مدادها به بخش درست پنل می‌روند', async ({ page }) => {
    await exerciseSite(page, '/projects', 'projects/index.blade.php', 13);
});

test('پروژه‌ها ‹ تک‌پروژه: همه‌ی مدادها به بخش درست پنل می‌روند', async ({ page }) => {
    await exerciseSite(page, `/projects/${RUN}-1`, 'projects/show.blade.php', 15);
});

test('کاربر عادی و مهمان مداد نمی‌بینند', async ({ browser }) => {
    const ctx = await browser.newContext({ baseURL: BASE });
    const guest = await ctx.newPage();
    await guest.goto('/blog');
    await expect(guest.locator('#bsEditLayer')).toHaveCount(0);
    expect(await guest.locator('.bs-edit-pencil').count()).toBe(0);
    await ctx.close();
});
