// ویجت‌های «بردکرامب» و «مشخصات نوشته» (۲۰۲۶-۱۱-۲۵، رفع CLS قالب تک‌نوشته) — سمت کانواس ویرایشگر
// (قانون ۴.۲ RULES.md؛ سمت رندرر PHP: tests/Feature/PostTemplatePartsTest.php).
// اجرای محلی روی نصب دیگر: E2E_BASE_URL=http://127.0.0.1:8002 E2E_ARTISAN_ENV=arta
import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);
const ROOT = process.env.E2E_ROOT || process.cwd();
const ENV_ARGS = process.env.E2E_ARTISAN_ENV ? ['--env=' + process.env.E2E_ARTISAN_ENV] : [];
if (process.env.E2E_BASE_URL) test.use({ baseURL: process.env.E2E_BASE_URL });
test.setTimeout(60000);

async function setupPage() {
    const RUN = 'e2epp' + Date.now().toString(36);
    const EMAIL = `${RUN}@example.test`;
    const PASSWORD = 'e2e-pass-12345';
    const { stdout } = await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute', `
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E PP', 'slug' => 'e2e-${RUN}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        echo 'IDS=' . $page->id . '|' . $page->slug . '|' . $u->id;
    `], { cwd: ROOT, encoding: 'utf8' });
    const m = stdout.match(/IDS=(\d+)\|(.+)\|(\d+)/);
    return { EMAIL, PASSWORD, pageId: m[1], pageSlug: m[2].trim(), userId: m[3] };
}

async function cleanup({ pageId, userId }) {
    await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute',
        `\\App\\Models\\Page::withTrashed()->whereKey(${pageId})->forceDelete(); \\App\\Models\\User::whereKey(${userId})->delete();`], { cwd: ROOT });
}

async function login(page, { EMAIL, PASSWORD }) {
    await page.goto('/login');
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), page.evaluate(([e, p]) => {
        const f = [...document.querySelectorAll('form[action$="/login"]')].find((x) => x.querySelector('input[name=email]'));
        f.querySelector('input[name=email]').value = e; f.querySelector('input[name=password]').value = p; f.submit();
    }, [EMAIL, PASSWORD])]);
}

test('breadcrumb + post-meta: palette, canvas preview, live toggles, save and site render', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    const ctx = await setupPage();
    try {
        await login(page, ctx);
        await page.goto(`/builder/${ctx.pageId}?canvas=v1`);
        await page.waitForSelector('#pb-canvas', { timeout: 20000 });
        await page.waitForFunction(() => { const el = document.querySelector('[x-data]'); return !!(el && window.Alpine && Alpine.$data(el).config); });

        for (const t of ['breadcrumb', 'post-meta']) {
            await expect(page.locator(`.pb-element-item[data-widget-type="${t}"]`)).toHaveCount(1);
        }

        const ids = await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            const out = {};
            for (const t of ['breadcrumb', 'post-meta']) {
                const c = d.buildPresetContainer('c100'); c.structurePickerDismissed = true; d.config.containers.push(c);
                out[t] = d.addWidget(c.id, t);
            }
            return out;
        });
        await page.waitForTimeout(300);

        const canvas = page.locator('#pb-canvas');
        await expect(canvas).toContainText('نویسنده‌ی نمونه');
        await expect(canvas).toContainText('دقیقه زمان خواندن');
        expect(await canvas.innerHTML()).toContain('ar-crumbs');

        // پیش‌نمایش زنده (قانون ۴.۱): خاموش‌کردن یک تنظیم همان لحظه در کانواس
        await page.evaluate((ids) => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            const find = (id) => d.config.containers.flatMap((c) => c.children).find((w) => w.id === id);
            find(ids['post-meta']).content.showAuthor = false;
            find(ids['breadcrumb']).content.showCurrent = false;
        }, ids);
        await page.waitForTimeout(300);
        await expect(canvas).not.toContainText('نویسنده‌ی نمونه');
        await expect(canvas).not.toContainText('عنوان صفحه‌ی جاری');

        // پنل تنظیمات هر دو ویجت بدون خطا باز شود
        for (const t of Object.keys(ids)) {
            await page.evaluate((id) => Alpine.$data(document.querySelector('[x-data]')).selectContainer(id), ids[t]);
            await page.waitForTimeout(200);
            const headers = page.locator('.pb-accordion-header');
            for (let i = 0; i < Math.min(await headers.count(), 3); i++) { await headers.nth(i).click(); await page.waitForTimeout(80); }
        }

        await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
        await page.goto('/' + ctx.pageSlug);
        await expect(page.locator('nav.ar-crumbs')).toHaveCount(1);
        await expect(page.locator('ul.ar-meta-list')).toHaveCount(1);
        // روی سایت هم هیچ اسکریپتی این دو بخش را پر نمی‌کند (علت CLS)
        expect(await page.content()).not.toContain('document.currentScript.previousElementSibling');
        expect(errors).toEqual([]);
    } finally {
        await cleanup(ctx);
    }
});
