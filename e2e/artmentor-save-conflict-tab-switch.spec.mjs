// 🐛 «این صفحه توسط یک نشست دیگر تغییر کرده» با وجود تنها بودنِ کاربر (۲۰۲۶-۱۱-۲۵).
// بازتولید: تب را عوض کنید (visibilitychange ⇒ hidden) ⇒ flushSaveBeacon با sendBeacon ذخیره می‌کند،
// ولی چون پاسخ خوانده نمی‌شود knownUpdatedAt همان قدیمی می‌ماند ⇒ هر ذخیره‌ی بعدیِ همان تب ۴۰۹ می‌گیرد.
// اجرای محلی: E2E_BASE_URL=http://127.0.0.1:8002 E2E_ARTISAN_ENV=arta
import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);
const ROOT = process.env.E2E_ROOT || process.cwd();
const ENV_ARGS = process.env.E2E_ARTISAN_ENV ? ['--env=' + process.env.E2E_ARTISAN_ENV] : [];
if (process.env.E2E_BASE_URL) test.use({ baseURL: process.env.E2E_BASE_URL });
test.setTimeout(60000);

async function setup() {
    const RUN = 'e2esc' + Date.now().toString(36);
    const EMAIL = `${RUN}@example.test`;
    const PASSWORD = 'e2e-pass-12345';
    const { stdout } = await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute', `
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E SC', 'slug' => 'e2e-${RUN}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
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

/** یک ویجت متن با متن دلخواه به بوم اضافه می‌کند. */
async function addHeading(page, text) {
    return page.evaluate((t) => {
        const d = Alpine.$data(document.querySelector('[x-data]'));
        const c = d.buildPresetContainer('c100'); c.structurePickerDismissed = true; d.config.containers.push(c);
        const id = d.addWidget(c.id, 'heading');
        const w = d.config.containers.flatMap((x) => x.children).find((x) => x.id === id);
        w.content.text = t;
        return id;
    }, text);
}

test('switching away from the tab and back does not poison later saves with a false conflict', async ({ page }) => {
    const ctx = await setup();
    try {
        await login(page, ctx);
        await page.goto(`/builder/${ctx.pageId}?canvas=v1`);
        await page.waitForSelector('#pb-canvas', { timeout: 20000 });
        await page.waitForFunction(() => { const el = document.querySelector('[x-data]'); return !!(el && window.Alpine && Alpine.$data(el).config); });

        await addHeading(page, 'AAA-FIRST');
        await page.waitForTimeout(100);

        // کاربر به تب دیگری می‌رود (صفحه بسته نمی‌شود)
        const saved = page.waitForResponse((r) => r.url().includes(`/api/builder/${ctx.pageId}/save`), { timeout: 10000 });
        await page.evaluate(() => {
            Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'hidden' });
            document.dispatchEvent(new Event('visibilitychange'));
        });
        await saved;
        await page.waitForTimeout(400);

        // و برمی‌گردد و ادامه می‌دهد
        await page.evaluate(() => {
            Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'visible' });
            document.dispatchEvent(new Event('visibilitychange'));
        });
        await addHeading(page, 'BBB-SECOND');
        const result = await page.evaluate(async () => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            await d.save();
            return { dirty: d.isDirty };
        });

        expect(result.dirty).toBe(false);                                  // ذخیره واقعاً انجام شد
        await expect(page.locator('.pb-toast, [class*="toast"]')).not.toContainText('نشست دیگر');

        const { stdout } = await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute',
            `echo str_contains(json_encode(\\App\\Models\\Page::find(${ctx.pageId})->config), 'BBB-SECOND') ? 'HAS' : 'MISSING';`], { cwd: ROOT, encoding: 'utf8' });
        expect(stdout).toContain('HAS');
    } finally {
        await cleanup(ctx);
    }
});
