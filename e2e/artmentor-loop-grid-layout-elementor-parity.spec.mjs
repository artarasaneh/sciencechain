import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// ادامه ۱۸۲ — فاز ۲ «طرح‌بندی» (Elementor-parity): یازنی (Masonry، با
// CSS multi-column)، ارتفاع مساوی (equalHeight)، الگوی جایگزین
// (alternateTemplates — تکرار/یکبار/موقعیت ثابت/دهانه ستون). همون الگوی
// artmentor-loop-grid-query-elementor-parity.spec.mjs: کاربر/پست/الگوی
// یک‌بارمصرف، تعامل واقعی با Alpine، publish واقعی + fetch صفحه‌ی
// منتشرشده.
// اجرا: npx playwright test e2e/artmentor-loop-grid-layout-elementor-parity.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2ell' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const PAGE_SLUG = 'e2ell-page-' + RUN;
const ALT_MARKER = 'ALT-MARKER-' + RUN;

let pageId, templateId, altTemplateId, postIds, userId;

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    const out = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $ids = [];
        for ($i = 1; $i <= 5; $i++) {
            $p = \\App\\Models\\Post::create(['user_id' => $u->id, 'title' => 'E2ELL-' . $i . '-${RUN}', 'slug' => 'e2ell-' . $i . '-' . uniqid(), 'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDays(10 - $i)]);
            $ids[] = $p->id;
        }
        $page = \\App\\Models\\Page::create(['title' => 'E2E Loop Grid Layout Test', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
        $tpl = \\App\\Models\\Page::create(['title' => 'E2E Layout Main Template', 'slug' => '__e2ell-main-' . uniqid() . '__', 'template_type' => 'loop-item', 'loop_source' => 'posts', 'content' => '', 'status' => 'draft', 'config' => ['version' => '1.0', 'containers' => []]]);
        $alt = \\App\\Models\\Page::create(['title' => 'E2E Layout Alt Template', 'slug' => '__e2ell-alt-' . uniqid() . '__', 'template_type' => 'loop-item', 'loop_source' => 'posts', 'content' => '', 'status' => 'draft', 'config' => ['version' => '1.0', 'containers' => []]]);
        echo 'IDS=' . $page->id . ',' . $tpl->id . ',' . $alt->id . ',' . $u->id . ',' . implode('-', $ids);
    `);
    const m = out.match(/IDS=(\d+),(\d+),(\d+),(\d+),([\d-]+)/);
    [, pageId, templateId, altTemplateId, userId] = m;
    postIds = m[5].split('-').map(Number);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Post::whereIn('id', [${postIds.join(',')}])->forceDelete();
        \\App\\Models\\Page::whereIn('id', [${pageId}, ${templateId}, ${altTemplateId}])->forceDelete();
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

test.setTimeout(90000);

async function waitForAlpineReady(page) {
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

async function buildHeadingTemplate(page, templateId, { dynamicSource, staticText } = {}) {
    await page.goto(`/builder/${templateId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);
    await page.evaluate(({ dynamicSource, staticText }) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers.push(c);
        data.addWidget(c.id, 'heading');
        const headingWidget = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'heading');
        if (dynamicSource) headingWidget.content.dynamicSource = dynamicSource;
        if (staticText) headingWidget.content.text = staticText;
    }, { dynamicSource, staticText });
    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).save();
    });
    await page.waitForTimeout(500);
}

test('loop-grid layout: masonry CSS, equal-height align-items, alternate templates (repeat/once/fixed) — no JS errors, canvas + published parity', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (e) => pageErrors.push(e.message));

    await buildHeadingTemplate(page, templateId, { dynamicSource: 'title' });
    await buildHeadingTemplate(page, altTemplateId, { staticText: ALT_MARKER });

    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);

    await page.evaluate(({ templateId, userId }) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addLoopGrid(null);
        const lg = data.config.containers[data.config.containers.length - 1];
        data.selectContainer(lg.id);
        data.selected.loopGrid.templatePageId = templateId;
        data.selected.loopGrid.templateName = 'E2E Layout Main Template';
        data.selected.loopGrid.postsPerPage = 5;
        // فقط پست‌های این کاربرِ یک‌بارمصرف (بقیه‌ی پست‌های seed شده‌ی DB
        // را حذف می‌کند) — دقیقاً مکانیزم «شامل بر اساس ‹ نویسنده».
        data.selected.loopGrid.includeExclude = 'include';
        data.selected.loopGrid.includeBy = [{ type: 'author', items: [{ id: userId, label: 'x' }] }];
        data.selected.loopGrid.orderBy = 'title';
        data.selected.loopGrid.order = 'asc';
    }, { templateId: Number(templateId), userId: Number(userId) });
    await page.waitForTimeout(900);

    const getPreview = () => page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        return data.loopGridPreviewHtml[data.selected.id] || '';
    });

    // پایه: ۵ پست، بدون الگوی جایگزین — هیچ‌کدام نباید ALT_MARKER داشته باشند.
    let html = await getPreview();
    expect((html.match(new RegExp(ALT_MARKER, 'g')) || []).length).toBe(0);
    expect(html).toContain('E2ELL-1-' + RUN);
    expect(html).toContain('E2ELL-5-' + RUN);

    // الگوی جایگزین، موقعیت=۲، تکرار (پیش‌فرض) — باید دقیقاً ۲ بار
    // (موقعیت ۲ و ۴ از ۵ آیتم) جایگزین شود.
    await page.evaluate((altTemplateId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.alternateEnabled = true;
        data.selected.loopGrid.alternateTemplates = [{ templatePageId: altTemplateId, templateName: 'alt', position: 2, onceOnly: false, columnSpan: 1, columnSpan_tablet: null, columnSpan_mobile: null, fixedPosition: false }];
    }, Number(altTemplateId));
    await page.waitForTimeout(900);

    html = await getPreview();
    expect((html.match(new RegExp(ALT_MARKER, 'g')) || []).length).toBe(2);

    // یکبار درخواست کنید=true — فقط موقعیت ۲، نه ۴.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.alternateTemplates[0].onceOnly = true;
    });
    await page.waitForTimeout(900);
    html = await getPreview();
    expect((html.match(new RegExp(ALT_MARKER, 'g')) || []).length).toBe(1);

    // موقعیت مورد ثابت=true، موقعیت=۳ — فقط موقعیت ۳.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.alternateTemplates[0].onceOnly = false;
        data.selected.loopGrid.alternateTemplates[0].fixedPosition = true;
        data.selected.loopGrid.alternateTemplates[0].position = 3;
    });
    await page.waitForTimeout(900);
    html = await getPreview();
    expect((html.match(new RegExp(ALT_MARKER, 'g')) || []).length).toBe(1);
    expect(html.indexOf(ALT_MARKER)).toBeGreaterThan(html.indexOf('E2ELL-2-' + RUN));
    expect(html.indexOf(ALT_MARKER)).toBeLessThan(html.indexOf('E2ELL-4-' + RUN));

    // الگوی جایگزین را خاموش کن، یازنی را روشن کن — wrapper باید
    // column-count داشته باشد (نه display:grid)، آیتم‌ها break-inside.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.alternateEnabled = false;
        data.selected.loopGrid.masonry = true;
    });
    await page.waitForTimeout(900);
    const canvasHtml = await page.locator('#pb-canvas').innerHTML();
    expect(canvasHtml).toContain('column-count');
    expect(canvasHtml).toContain('break-inside:avoid-column');

    // یازنی را خاموش، ارتفاع مساوی را روشن کن — align-items:stretch.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.masonry = false;
        data.selected.loopGrid.equalHeight = true;
    });
    await page.waitForTimeout(500);
    let canvasHtml2 = await page.locator('#pb-canvas').innerHTML();
    expect(canvasHtml2).toContain('align-items:stretch');

    // ارتفاع مساوی خاموش — align-items:start.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.equalHeight = false;
    });
    await page.waitForTimeout(500);
    canvasHtml2 = await page.locator('#pb-canvas').innerHTML();
    expect(canvasHtml2).toContain('align-items:start');

    expect(pageErrors).toEqual([]);

    // حالا دوباره الگوی جایگزین (تکرار، موقعیت=۲) را روشن کن، منتشر کن،
    // و سایت واقعی را چک کن (canvas-live-parity واقعی).
    await page.evaluate((altTemplateId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.masonry = false;
        data.selected.loopGrid.alternateEnabled = true;
        // columnSpan_tablet متفاوت از دسکتاپ — رگرسیون یافته‌ی بازبینی کد:
        // قبلاً مقدار تبلت/موبایل ذخیره می‌شد ولی هیچ اثری نداشت.
        data.selected.loopGrid.alternateTemplates = [{ templatePageId: altTemplateId, templateName: 'alt', position: 2, onceOnly: false, columnSpan: 2, columnSpan_tablet: 1, columnSpan_mobile: null, fixedPosition: false }];
    }, Number(altTemplateId));
    await page.waitForTimeout(500);

    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).publish();
    });
    await page.waitForTimeout(500);

    const liveRes = await page.request.get(`/${PAGE_SLUG}`);
    expect(liveRes.status()).toBe(200);
    const liveHtml = await liveRes.text();
    expect((liveHtml.match(new RegExp(ALT_MARKER, 'g')) || []).length).toBe(2);
    expect(liveHtml).toContain('E2ELL-1-' + RUN);
    expect(liveHtml).toContain('grid-column:span 2');
    // رگرسیون: override ریسپانسیو تبلت باید به‌صورت یک @media واقعی،
    // روی کلاس پایدارِ همون اسلات الگوی جایگزین، در خروجی صفحه باشد.
    expect(liveHtml).toMatch(/pb-loop-alt-[\w-]+-0\s*\{\s*grid-column:span 1 !important/);
});
