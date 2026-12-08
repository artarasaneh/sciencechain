// ویجت «نوشته‌ها» (posts) — تب استایل، طبق Capture366-371. هر دو سمت:
// (۱) ساختار/باینداینگ‌های Alpine در کانواس ویرایشگر، (۲) اثر واقعی روی
// HTML سایت منتشرشده (CSS محاسبه‌شده‌ی pbPostsStyleCss() + هاور واقعی
// pbBuildCustomCss()). دقیقاً همون الگوی artmentor-posts-widget-elementor-
// parity.spec.mjs (تب محتوا)، برای تب استایل.
import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);
const ROOT = '/home/user/ArtaCMS';

async function setupPage(runTag) {
    const RUN = runTag + Date.now().toString(36);
    const EMAIL = `${RUN}@example.test`;
    const PASSWORD = 'e2e-pass-12345';
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', `
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E', 'slug' => 'e2e-${RUN}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        echo 'IDS=' . $page->id . '|' . $page->slug;
    `], { cwd: ROOT, encoding: 'utf8' });
    const m = stdout.match(/IDS=(\d+)\|(.+)/);
    return { EMAIL, PASSWORD, pageId: m[1], pageSlug: m[2].trim() };
}

async function loginAndOpenBuilder(page, { EMAIL, PASSWORD, pageId }) {
    await page.goto('/login');
    const form = page.locator('form').filter({ has: page.locator('input[type=password]') }).first();
    await form.locator('input[type=email]').fill(EMAIL);
    await form.locator('input[type=password]').fill(PASSWORD);
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), form.locator('button[type=submit]').click()]);
    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers.push(c);
        data.addWidget(c.id, 'posts');
        const w = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'posts');
        data.selectContainer(w.id);
    });
    await page.waitForTimeout(250);
    await page.click('.pb-sidebar-tab:has-text("استایل")');
    await page.waitForTimeout(250);
}

test('style tab: exactly 5 own accordions (Capture366) + 5 shared ones, no stray console errors', async ({ page }) => {
    const errors = [];
    page.on('pageerror', e => errors.push(String(e)));
    page.on('console', msg => { if (msg.type() === 'error') errors.push(msg.text()); });

    const ctx = await setupPage('e2estyleA');
    await loginAndOpenBuilder(page, ctx);

    const headers = await page.evaluate(() =>
        Array.from(document.querySelectorAll('.pb-accordion-header')).map(h => h.textContent.trim().replace(/\s+/g, ' ').replace(/[▲▼]/g, '').trim())
    );
    expect(headers.slice(0, 5)).toEqual(['طرح بندی', 'باکس', 'تصویر', 'محتوا', 'صفحه‌گذاری']);
    expect(headers).toEqual(expect.arrayContaining(['پس‌زمینه', 'حاشیه', 'جدا کننده']));

    // open every one of the 5 own accordions + toggle every pencil/state-tab inside without crashing
    for (const label of ['طرح بندی', 'باکس', 'تصویر', 'محتوا', 'صفحه‌گذاری']) {
        await page.click(`.pb-accordion-header:has-text("${label}")`);
        await page.waitForTimeout(100);
    }
    await page.evaluate(() => document.querySelectorAll('.pb-link-btn').forEach(b => { try { b.click(); } catch (e) {} }));
    await page.waitForTimeout(200);
    await page.evaluate(() => document.querySelectorAll('.pb-state-tabs button').forEach(b => { try { b.click(); } catch (e) {} }));
    await page.waitForTimeout(200);

    // ui-avatars.com (خارجی) و 403 روی storage/posts/*.jpg مربوط به شبکه/مجوزهای
    // سندباکس تستن، نه اثر این فیچر — فقط دنبال خطای واقعی JS/Alpine می‌گردیم.
    const realErrors = errors.filter(e => !/favicon|ui-avatars|ERR_TUNNEL_CONNECTION_FAILED|403 \(Forbidden\)/.test(e));
    expect(realErrors).toEqual([]);
});

test('style tab: Content-tab and Style-tab posts accordions are one mutually-exclusive group', async ({ page }) => {
    const ctx = await setupPage('e2estyleB');
    await loginAndOpenBuilder(page, ctx);

    // postsStyleLayout should auto-open its own header; opening the content-tab's
    // postsQuery (via direct state, simulating a prior tab) must not stay open
    // alongside it once a posts-style accordion opens (shared ACCORDION_GROUPS entry).
    const result = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.activeSidebarSections.postsQuery = true; // simulate "left open" from content tab
        data.toggleSection('postsStyleBox');
        return {
            postsStyleBox: data.activeSidebarSections.postsStyleBox,
            postsQuery: data.activeSidebarSections.postsQuery,
            postsStyleLayout: data.activeSidebarSections.postsStyleLayout,
        };
    });
    expect(result.postsStyleBox).toBe(true);
    expect(result.postsQuery).toBe(false);
    expect(result.postsStyleLayout).toBe(false);
});

test('style tab: layout/box/button fields have a real effect on the published site HTML, including real :hover CSS', async ({ page }) => {
    const ctx = await setupPage('e2estyleC');
    await loginAndOpenBuilder(page, ctx);

    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.config.containers[0];
        const w = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'posts');
        w.content.paginationType = 'load-more';
        const ps = w.content.postsStyle;
        ps.columnGap = { value: 61, unit: 'px' };
        ps.align = 'left';
        ps.boxBorderRadius = { value: 9, unit: 'px' };
        ps.boxBgColor = '#eafbea';
        ps.boxBgColorHover = '#222222';
        ps.btnTextColor = '#102030';
        ps.btnBgColor = '#a1b2c3';
    });
    await page.waitForTimeout(300);
    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).save();
    });
    await page.waitForTimeout(1200);

    const resp = await page.request.get(`/${ctx.pageSlug}`);
    const html = await resp.text();

    expect(html).toContain('column-gap:61px');
    expect(html).toContain('border-radius:9px');
    expect(html).toContain('#eafbea');
    expect(html).toContain('background-color:#a1b2c3');
    expect(html).toContain('#102030');
    expect(html).toMatch(/:hover\{[^}]*#222222/);
});
