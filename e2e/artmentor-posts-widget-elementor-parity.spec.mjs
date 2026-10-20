import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

// ویجت «نوشته‌ها» (posts) — بازسازی کامل Posts واقعی المنتور (۳ پوسته:
// کلاسیک/کارت‌ها/محتوای کامل + کوئری + صفحه‌بندی ۶‌حالته)، مستقل از
// posts-grid/posts-list قدیمی. تصمیم کاربر 2026-10-20 بر اساس ویدیوی
// مرجع + چند سؤال رفع‌ابهام (طرح آجری/ارتفاع مساوی کارت‌ها/باز شدن پیوند
// در تب جدید). اجرا: npx playwright test e2e/artmentor-posts-widget-elementor-parity.spec.mjs

const execFileAsync = promisify(execFile);
const ROOT = '/home/user/ArtaCMS';
const RUN = 'e2epw' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const PAGE_SLUG = 'e2epw-page-' + RUN;

let pageId, catId;

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    const out = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E Posts Widget', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        $cat = \\App\\Models\\Category::first();
        echo 'IDS=' . $page->id . ',' . $cat->id;
    `);
    const m = out.match(/IDS=(\d+),(\d+)/);
    [, pageId, catId] = m;
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Page::where('id', ${pageId})->forceDelete();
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

async function waitForAlpineReady(page) {
    await page.goto(`/builder/${pageId}`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

async function freshWidget(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers = [c];
        data.addWidget(c.id, 'posts');
        const w = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'posts');
        data.selectContainer(w.id);
        return w.id;
    });
}

test('skeleton: panel entry under «ابزارهای حرفه‌ای», defaultWidget, label', async ({ page }) => {
    await waitForAlpineReady(page);

    const item = page.locator('.pb-element-item[data-widget-type="posts"]');
    await expect(item).toHaveCount(1);
    await expect(item).toContainText('نوشته‌ها');

    const result = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers.push(c);
        data.addWidget(c.id, 'posts');
        const w = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'posts');
        return { skin: w.content.skin, label: data.widgetLabel(w) };
    });
    expect(result.skin).toBe('classic');
    expect(result.label).toBe('نوشته‌ها');
});

test('classic skin: canvas live preview, responsive columns, published parity', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);

    await page.waitForFunction((wid) => {
        const data = Alpine.$data(document.querySelector('[x-data]'));
        return data.postsPreviewHtml?.[wid]?.includes('pb-posts-grid');
    }, widgetId, { timeout: 10000 });
    await expect(page.locator('.pb-posts-grid article').first()).toBeVisible();

    await page.evaluate((wid) => { Alpine.$data(document.querySelector('[x-data]')).findContainer(wid).content.columns = 2; }, widgetId);
    await page.waitForTimeout(800);
    expect(await page.locator('.pb-posts-grid').first().getAttribute('style')).toContain('repeat(2,1fr)');

    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);
    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-grid article').first()).toBeVisible({ timeout: 10000 });
});

test('cards skin: fields swap, canvas preview, published parity', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.waitForFunction((wid) => Alpine.$data(document.querySelector('[x-data]')).postsPreviewHtml?.[wid]?.includes('pb-posts-grid'), widgetId, { timeout: 10000 });

    const skinSelect = page.locator('select').filter({ has: page.locator('option[value="full_content"]') }).first();
    await skinSelect.selectOption('cards');
    await page.waitForTimeout(700);

    await expect(page.locator('label.pb-label', { hasText: 'نمایش تصویر' })).toBeVisible();
    await expect(page.locator('label.pb-label', { hasText: 'ارتفاع مساوی کارت‌ها' })).toBeVisible();
    await expect(page.locator('.pb-posts-grid article').first()).toBeVisible();

    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);
    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-grid article').first()).toBeVisible({ timeout: 10000 });
});

test('full_content skin: fields swap, no excerpt/image-resolution fields, canvas + published parity', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.waitForFunction((wid) => Alpine.$data(document.querySelector('[x-data]')).postsPreviewHtml?.[wid]?.includes('pb-posts-grid'), widgetId, { timeout: 10000 });

    const skinSelect = page.locator('select').filter({ has: page.locator('option[value="full_content"]') }).first();
    await skinSelect.selectOption('full_content');
    await page.waitForTimeout(200);

    await expect(page.locator('label.pb-label', { hasText: 'ردیف Gap' })).toBeVisible();
    await expect(page.locator('label.pb-label', { hasText: 'نمایش تصویر بند انگشتی‌ها' })).toBeVisible();
    await expect(page.locator('label.pb-label', { hasText: 'رزولوشن تصویر' })).toHaveCount(0);
    await expect(page.locator('label.pb-label', { hasText: 'متن خلاصه' })).toHaveCount(0);

    await page.waitForFunction((wid) => Alpine.$data(document.querySelector('[x-data]')).postsPreviewHtml?.[wid]?.includes('pb-posts-fullcontent'), widgetId, { timeout: 10000 });
    await expect(page.locator('.pb-posts-fullcontent article').first()).toBeVisible();

    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);
    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-fullcontent article').first()).toBeVisible({ timeout: 10000 });
});

test('query accordion: include-by-category has real filtering effect, published parity', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.evaluate((wid) => { Alpine.$data(document.querySelector('[x-data]')).findContainer(wid).content.postsPerPage = 50; }, widgetId);
    await page.waitForFunction((wid) => Alpine.$data(document.querySelector('[x-data]')).postsPreviewHtml?.[wid]?.includes('pb-posts-grid'), widgetId, { timeout: 10000 });
    await page.waitForTimeout(800);
    const unfilteredCount = await page.locator('.pb-posts-grid article').count();

    await page.evaluate(({ wid, catId }) => {
        const w = Alpine.$data(document.querySelector('[x-data]')).findContainer(wid);
        w.content.includeBy = [{ type: 'term', items: [{ id: catId, label: 'cat' }] }];
    }, { wid: widgetId, catId: Number(catId) });
    await page.waitForTimeout(800);
    const filteredCount = await page.locator('.pb-posts-grid article').count();

    expect(filteredCount).toBeLessThan(unfilteredCount);
    expect(filteredCount).toBeGreaterThan(0);

    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);
    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-grid article').first()).toBeVisible({ timeout: 10000 });
    expect(await page.locator('.pb-posts-grid article').count()).toBe(filteredCount);
});

test('pagination: numbers (reload) real multi-page navigation on published site', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.evaluate((wid) => {
        const w = Alpine.$data(document.querySelector('[x-data]')).findContainer(wid);
        w.content.postsPerPage = 2;
        w.content.paginationType = 'numbers';
        w.content.pagination.loadType = 'reload';
    }, widgetId);
    await page.waitForTimeout(800);
    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);

    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-grid article')).toHaveCount(2);
    const page1Titles = await page.locator('.pb-posts-grid article h3').allTextContents();

    const pagination = page.locator('.pb-posts-pagination');
    await expect(pagination).toBeVisible();
    await pagination.locator('a', { hasText: '2' }).click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('.pb-posts-grid article')).toHaveCount(2);
    const page2Titles = await page.locator('.pb-posts-grid article h3').allTextContents();
    expect(page2Titles).not.toEqual(page1Titles);
});

test('pagination: load-more AJAX append (no reload) on published site', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.evaluate((wid) => {
        const w = Alpine.$data(document.querySelector('[x-data]')).findContainer(wid);
        w.content.postsPerPage = 2;
        w.content.paginationType = 'load-more';
    }, widgetId);
    await page.waitForTimeout(800);
    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);

    await page.goto('/' + PAGE_SLUG);
    await expect(page.locator('.pb-posts-grid article')).toHaveCount(2);
    const btn = page.locator('.pb-posts-loadmore-btn');
    await expect(btn).toBeVisible();
    await btn.click();
    await expect(page.locator('.pb-posts-grid article')).toHaveCount(4, { timeout: 10000 });
});

test('pagination: spinner/button-icon fields open the real icon picker (not a toggle)', async ({ page }) => {
    await waitForAlpineReady(page);
    const widgetId = await freshWidget(page);
    await page.evaluate((wid) => { Alpine.$data(document.querySelector('[x-data]')).findContainer(wid).content.paginationType = 'load-more'; }, widgetId);
    await page.waitForTimeout(200);

    await page.locator('.pb-accordion-header', { hasText: 'صفحه‌بندی' }).click();
    await page.waitForTimeout(200);

    const spinnerBtn = page.locator('label.pb-label', { hasText: 'اسپینر' }).locator('xpath=following-sibling::button[1]');
    await spinnerBtn.click();

    await expect(page.locator('text=انتخاب آیکون')).toBeVisible({ timeout: 3000 });
    await page.locator('input[placeholder*="جستجوی آیکون"]').fill('star');
    await page.waitForTimeout(200);
    const firstIcon = page.locator('div[style*="grid-template-columns"] button[title]').first();
    await expect(firstIcon).toBeVisible({ timeout: 3000 });
    const iconClass = await firstIcon.getAttribute('title');
    await firstIcon.click();

    const applied = await page.evaluate((wid) => Alpine.$data(document.querySelector('[x-data]')).findContainer(wid).content.pagination.spinnerIcon, widgetId);
    expect(applied).toBe(iconClass);
});
