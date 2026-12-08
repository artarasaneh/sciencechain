import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

// کپی/چسباندن المان بین دو برگه‌ی مستقل (مشابه المنتور وردپرس).
// نکته‌ی اصلیِ تحت تست: کلیپ‌بورد باید از یک *بارگذاری کامل صفحه* عبور کند
// (ویرایشگر برگه‌ی دوم یک init تازه‌ی Alpine است، نه یک state SPA).

const execFileAsync = promisify(execFile);
const ROOT = process.env.E2E_ROOT || process.cwd();
const ENV_ARGS = process.env.E2E_ARTISAN_ENV ? ['--env=' + process.env.E2E_ARTISAN_ENV] : [];
if (process.env.E2E_BASE_URL) test.use({ baseURL: process.env.E2E_BASE_URL });
test.setTimeout(90000);

async function setup() {
    const RUN = 'e2ecb' + Date.now().toString(36);
    const EMAIL = `${RUN}@example.test`;
    const PASSWORD = 'e2e-pass-12345';
    const { stdout } = await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute', `
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $a = \\App\\Models\\Page::create(['title' => 'E2E CB A', 'slug' => 'e2e-${RUN}-a', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        $b = \\App\\Models\\Page::create(['title' => 'E2E CB B', 'slug' => 'e2e-${RUN}-b', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        echo 'IDS=' . $a->id . '|' . $b->id . '|' . $b->slug . '|' . $u->id;
    `], { cwd: ROOT, encoding: 'utf8' });
    const m = stdout.match(/IDS=(\d+)\|(\d+)\|(.+)\|(\d+)/);
    return { EMAIL, PASSWORD, pageA: m[1], pageB: m[2], slugB: m[3].trim(), userId: m[4] };
}

async function cleanup({ pageA, pageB, userId }) {
    await execFileAsync('php', ['artisan', ...ENV_ARGS, 'tinker', '--execute',
        `\\App\\Models\\Page::withTrashed()->whereIn('id', [${pageA}, ${pageB}])->forceDelete(); \\App\\Models\\User::whereKey(${userId})->delete();`], { cwd: ROOT });
}

async function login(page, { EMAIL, PASSWORD }) {
    await page.goto('/login');
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), page.evaluate(([e, p]) => {
        const f = [...document.querySelectorAll('form[action$="/login"]')].find((x) => x.querySelector('input[name=email]'));
        f.querySelector('input[name=email]').value = e; f.querySelector('input[name=password]').value = p; f.submit();
    }, [EMAIL, PASSWORD])]);
}

async function openBuilder(page, id) {
    await page.goto(`/builder/${id}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 20000 });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && Alpine.$data(el).config);
    });
}


test('کلیپ‌بورد بین‌برگه‌ای: کپی المان در برگه‌ی A و چسباندن در برگه‌ی B', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    const ctx = await setup();
    try {
        await login(page, ctx);

        // ── برگه‌ی A: یک کانتینر + یک ویجت عنوان با متن نشانه‌گذاری‌شده ──
        await openBuilder(page, ctx.pageA);
        await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            const c = d.buildPresetContainer('c100');
            c.structurePickerDismissed = true;
            d.config.containers.push(c);
            const wid = d.addWidget(c.id, 'heading');
            const w = d.findContainer(wid);
            w.content.text = 'CLIP-MARKER-A';
            window.__wid = wid;
        });
        await page.waitForTimeout(200);

        // کپی از مسیر واقعی منوی راست‌کلیک ویجت
        await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            d.widgetContextMenu = { show: true, x: 0, y: 0, widgetId: window.__wid };
            d.ctxCopyWidget();
        });
        const stored = await page.evaluate(() => localStorage.getItem('artabuilder_clipboard'));
        expect(stored).toContain('CLIP-MARKER-A');

        // ── برگه‌ی B (بارگذاری کامل تازه): کلیپ‌بورد باید بازخوانی شده باشد ──
        await openBuilder(page, ctx.pageB);
        expect(await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            return !!d._clipboard && d._clipboard.content.text;
        })).toBe('CLIP-MARKER-A');

        // بوم خالی ⇒ دکمه‌ی «چسباندن» دیده می‌شود
        const pasteBtn = page.locator('.pb-empty-canvas:not(.pb-between-containers) .pb-empty-canvas-paste');
        await expect(pasteBtn).toBeVisible();

        // ویجت در ریشه رندر نمی‌شود ⇒ روی بوم کاملاً خالی باید هشدار بدهد
        await pasteBtn.click();
        await expect(page.locator('.pb-toast.warning')).toBeVisible();
        expect(await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).config.containers.length)).toBe(0);

        // یک کانتینر بساز و این بار داخلش بچسبان (رفتار المنتور: داخل کانتینر)
        await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            const c = d.buildPresetContainer('c100');
            c.structurePickerDismissed = true;
            d.config.containers.push(c);
            // پیش‌فرض‌های آماده یک ردیف با ستون‌ها می‌سازند؛ کاربر واقعی هم
            // روی همان ستون راست‌کلیک می‌کند، نه روی ردیف بیرونی.
            window.__cid = (c.children && c.children.length) ? c.children[0].id : c.id;
        });
        await page.waitForTimeout(200);
        const pasted = await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            d.contextMenu = { show: true, x: 0, y: 0, containerId: window.__cid };
            d.ctxPasteContainer();
            const host = d.findContainer(window.__cid);
            const w = host.children[host.children.length - 1];
            return { count: host.children.length, text: w.content.text, id: w.id };
        });
        expect(pasted.count).toBe(1);
        expect(pasted.text).toBe('CLIP-MARKER-A');
        // شناسه باید بازتولید شده باشد (نه همان شناسه‌ی برگه‌ی A)
        expect(pasted.id).not.toBe(await page.evaluate(() => JSON.parse(localStorage.getItem('artabuilder_clipboard')).node.id));
        await expect(page.locator('#pb-canvas')).toContainText('CLIP-MARKER-A');

        // چسباندن دوم از منوی ویجت ⇒ خواهر/برادر بعد از همان ویجت
        await page.evaluate((wid) => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            d.widgetContextMenu = { show: true, x: 0, y: 0, widgetId: wid };
            d.ctxPasteWidget();
        }, pasted.id);
        expect(await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).findContainer(window.__cid).children.length)).toBe(2);

        // ذخیره و رندر واقعی سایت
        await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).save());
        await page.waitForTimeout(1500);
        await page.goto(`/${ctx.slugB}`);
        await expect(page.locator('body')).toContainText('CLIP-MARKER-A');

        expect(errors).toEqual([]);
    } finally {
        await cleanup(ctx);
    }
});

test('کلیپ‌بورد بین‌برگه‌ای: کپی کانتینر با Ctrl+C در برگه‌ی A و Ctrl+V در برگه‌ی B', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (e) => errors.push(String(e)));
    const ctx = await setup();
    try {
        await login(page, ctx);

        await openBuilder(page, ctx.pageA);
        await page.evaluate(() => {
            const d = Alpine.$data(document.querySelector('[x-data]'));
            const c = d.buildPresetContainer('c100');
            c.structurePickerDismissed = true;
            d.config.containers.push(c);
            const wid = d.addWidget((c.children && c.children.length) ? c.children[0].id : c.id, 'heading');
            d.findContainer(wid).content.text = 'CLIP-CONTAINER-A';
            window.__cid = c.id;
        });
        // addWidget خودش در $nextTick ویجت تازه را انتخاب می‌کند؛ انتخاب
        // کانتینر باید *بعد* از آن انجام شود وگرنه بی‌اثر می‌ماند.
        await page.waitForTimeout(300);
        await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).selectContainer(window.__cid));
        await page.waitForTimeout(200);
        await page.keyboard.press('Control+c');
        expect(await page.evaluate(() => JSON.parse(localStorage.getItem('artabuilder_clipboard')).kind)).toBe('container');
        expect(await page.evaluate(() => localStorage.getItem('artabuilder_clipboard'))).toContain('CLIP-CONTAINER-A');

        // برگه‌ی B، بوم خالی، هیچ انتخابی ⇒ Ctrl+V باید در ریشه بچسباند
        await openBuilder(page, ctx.pageB);
        await page.evaluate(() => { Alpine.$data(document.querySelector('[x-data]')).selected = null; });
        await page.keyboard.press('Control+v');
        await page.waitForTimeout(300);
        expect(await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).config.containers.length)).toBe(1);
        await expect(page.locator('#pb-canvas')).toContainText('CLIP-CONTAINER-A');

        expect(errors).toEqual([]);
    } finally {
        await cleanup(ctx);
    }
});
