import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// ادامه ۱۸۱ — فاز ۱ «کوئری شبکه حلقه» (Elementor-parity): source گسترده‌تر
// (posts/products/projects/pages/manual/current_query/related + دو منبع
// اختصاصی ArtaCMS)، include/exclude + «شامل بر اساس» (شرط/نویسنده)، فیلتر
// تاریخ، مرتب‌سازی گسترده، شناسه‌ی کوئری. این تست همون الگوی
// artmentor-canvas-posts-products-live-parity.spec.mjs را دنبال می‌کند:
// کاربر/صفحه/پست یک‌بارمصرف (نه دست‌کاری admin@example.com واقعی)، تعامل
// واقعی با Alpine (نه فراخوانی مستقیم تابع PHP)، publish واقعی + fetch صفحه‌ی
// منتشرشده‌ی واقعی.
// اجرا: npx playwright test e2e/artmentor-loop-grid-query-elementor-parity.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2elg' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const POST_A_TITLE = 'نوشته الف ' + RUN;
const POST_B_TITLE = 'نوشته ب ' + RUN;
const PAGE_SLUG = 'e2elg-page-' + RUN;

let pageId, templateId, postAId, postBId, categoryId;

test.use({ baseURL: BASE });

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

test.beforeAll(async () => {
    const out = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $author = \\App\\Models\\User::first();
        $cat = \\App\\Models\\Category::first();
        $a = \\App\\Models\\Post::create(['user_id' => $author->id, 'category_id' => $cat->id, 'title' => '${POST_A_TITLE}', 'slug' => 'e2elg-a-' . uniqid(), 'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        $b = \\App\\Models\\Post::create(['user_id' => $author->id, 'title' => '${POST_B_TITLE}', 'slug' => 'e2elg-b-' . uniqid(), 'content' => '<p>y</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        $page = \\App\\Models\\Page::create(['title' => 'E2E Loop Grid Query Test', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
        $tpl = \\App\\Models\\Page::create(['title' => 'E2E Loop Item Template', 'slug' => '__e2elg-loop-item-' . uniqid() . '__', 'template_type' => 'loop-item', 'loop_source' => 'posts', 'content' => '', 'status' => 'draft', 'config' => ['version' => '1.0', 'containers' => []]]);
        echo 'IDS=' . $page->id . ',' . $tpl->id . ',' . $a->id . ',' . $b->id . ',' . $cat->id;
    `);
    const m = out.match(/IDS=(\d+),(\d+),(\d+),(\d+),(\d+)/);
    [, pageId, templateId, postAId, postBId, categoryId] = m;
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Post::whereIn('id', [${postAId}, ${postBId}])->forceDelete();
        \\App\\Models\\Page::find(${pageId})?->forceDelete();
        \\App\\Models\\Page::find(${templateId})?->forceDelete();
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
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

test('loop-grid query panel: source switching, include/exclude by term, manual selection, no JS errors, live preview + real publish match', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (e) => pageErrors.push(e.message));

    // اول الگوی آیتم (Loop Item Template) را واقعاً بساز: یک کانتینر ریشه
    // + یک heading با dynamicSource='title' (همون addWidget/buildPresetContainer
    // واقعی که کلیک پنل هم صدا می‌زند، نه JSON دستچین‌شده).
    await page.goto(`/builder/${templateId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers.push(c);
        data.addWidget(c.id, 'heading');
        // buildPresetContainer('c100') خودش یک ردیف تودرتو می‌سازد (children[0]
        // یک کانتینر خالی است)؛ addWidget ویجت تازه را به آخر همان children
        // اضافه می‌کند، پس children[1] خودِ heading است (تأییدشده با چاپ شکل
        // واقعی در این محیط، نه حدس).
        const headingWidget = c.children.find(ch => ch.type === 'widget' && ch.widget === 'heading');
        headingWidget.content.dynamicSource = 'title';
    });
    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).save();
    });
    await page.waitForTimeout(500);

    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);

    // یک «شبکه حلقه» واقعی اضافه کن (همون addLoopGrid که کلیک/دراپ واقعی
    // هم صدا می‌زند)، انتخابش کن و الگوی بالا را به آن وصل کن.
    const loopGridId = await page.evaluate((tplId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addLoopGrid(null);
        const lg = data.config.containers[data.config.containers.length - 1];
        data.selectContainer(lg.id);
        data.selected.loopGrid.templatePageId = tplId;
        data.selected.loopGrid.templateName = 'E2E Loop Item Template';
        return lg.id;
    }, Number(templateId));
    expect(loopGridId).toBeTruthy();

    // source='posts' (پیش‌فرض) + «شامل بر اساس»: یک معیار «شرط» با
    // دسته‌بندی واقعیِ پست الف — باید فقط همون پست را نشان بدهد.
    await page.evaluate((catId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.includeExclude = 'include';
        data.selected.loopGrid.includeBy = [{ type: 'term', items: [{ id: catId, label: 'x' }] }];
    }, Number(categoryId));
    await page.waitForTimeout(900); // debounce 500ms + fetch

    let previewHtml = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        return data.loopGridPreviewHtml[data.selected.id] || '';
    });
    expect(previewHtml).toContain(POST_A_TITLE);
    expect(previewHtml).not.toContain(POST_B_TITLE);

    // source='manual' + انتخاب پست ب به‌صورت دستی (از طریق endpoint واقعی
    // جستجو، نه مقدار دستچین‌شده در تست).
    await page.evaluate(async (postBId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.source = 'manual';
        data.selected.loopGrid.itemType = 'posts';
        const res = await fetch(data.loopGridSearchEndpoint(data.selected.loopGrid) + '?q=');
        const opts = await res.json();
        const match = opts.find((o) => o.id === postBId);
        data.selected.loopGrid.manualItems = match ? [match] : [];
    }, Number(postBId));
    await page.waitForTimeout(900);

    previewHtml = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        return data.loopGridPreviewHtml[data.selected.id] || '';
    });
    expect(previewHtml).toContain(POST_B_TITLE);
    expect(previewHtml).not.toContain(POST_A_TITLE);

    // source='related' با پست الف به‌عنوان مرجع — باید پست دیگری با همون
    // دسته‌بندی (در این تست فقط پست الف خودش دسته دارد، پس نتیجه خالی و
    // پیام «موردی یافت نشد» منطقی است؛ مهم این‌جا نبود کرش/throw است).
    await page.evaluate((postAId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.source = 'related';
        data.selected.loopGrid.itemType = 'posts';
        data.selected.loopGrid.relatedRefId = postAId;
        data.selected.loopGrid.relatedRefLabel = 'x';
    }, Number(postAId));
    await page.waitForTimeout(900);

    // سوئیچ هر منبع دیگر هم باید بدون throw انجام شود (محصولات/پروژه‌ها/
    // برگه‌ها/دسته‌بندی‌ها/کوئری کنونی) — این پروژه فعلاً محصول/پروژه‌ای در
    // DB تست ندارد، پس فقط «بدون خطا» را چک می‌کنیم، نه محتوای نتیجه.
    for (const src of ['products', 'projects', 'pages', 'post-categories', 'product-categories', 'current_query']) {
        await page.evaluate((s) => {
            const el = document.querySelector('[x-data]');
            const data = Alpine.$data(el);
            data.selected.loopGrid.source = s;
        }, src);
        await page.waitForTimeout(700);
    }

    expect(pageErrors).toEqual([]);

    // برگرد به source='posts' با «شامل بر اساس» روی دسته‌بندی پست الف،
    // بعد واقعاً publish کن و سایت منتشرشده‌ی واقعی را چک کن.
    await page.evaluate((catId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.source = 'posts';
        data.selected.loopGrid.includeExclude = 'include';
        data.selected.loopGrid.includeBy = [{ type: 'term', items: [{ id: catId, label: 'x' }] }];
        data.selected.loopGrid.queryId = 'e2e-query-id';
    }, Number(categoryId));
    await page.waitForTimeout(500);

    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).publish();
    });
    await page.waitForTimeout(500);

    const liveRes = await page.request.get(`/${PAGE_SLUG}`);
    expect(liveRes.status()).toBe(200);
    const liveHtml = await liveRes.text();
    expect(liveHtml).toContain(POST_A_TITLE);
    expect(liveHtml).not.toContain(POST_B_TITLE);
});
