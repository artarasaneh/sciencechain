import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// ادامه ۱۸۳ — فاز ۳ «صفحه‌گذاری» (Elementor-parity): ۶ حالت (هیچکدام/
// شماره/قبلی‌بعدی/شماره+قبلی‌بعدی/روی‌کلیک‌بارگذاری‌کنید/اسکرول‌بی‌نهایت)،
// هر دو حالت AJAX با endpoint واقعی (loopGridWidgetPage) و «گزینه‌های
// اضافی» (پیام نبود نتیجه، toggle+متن). همون الگوی دو فایل قبلی: کاربر/
// پست/الگوی یک‌بارمصرف، تعامل واقعی با Alpine، publish واقعی + fetch
// صفحه‌ی منتشرشده — و برای AJAX، یک fetch واقعیِ دیگر روی همون endpoint
// که مرورگر واقعی هم صدا می‌زند (نه فقط شبیه‌سازی DOM).
// اجرا: npx playwright test e2e/artmentor-loop-grid-pagination-elementor-parity.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2elp' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const PAGE_SLUG = 'e2elp-page-' + RUN;
const TOTAL_POSTS = 12;

let pageId, templateId, userId, postIds;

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
        for ($i = 1; $i <= ${TOTAL_POSTS}; $i++) {
            $n = str_pad($i, 2, '0', STR_PAD_LEFT);
            $p = \\App\\Models\\Post::create(['user_id' => $u->id, 'title' => 'E2ELP-' . $n . '-${RUN}', 'slug' => 'e2elp-' . $i . '-' . uniqid(), 'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDays(${TOTAL_POSTS} + 1 - $i)]);
            $ids[] = $p->id;
        }
        $page = \\App\\Models\\Page::create(['title' => 'E2E Loop Grid Pagination Test', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
        $tpl = \\App\\Models\\Page::create(['title' => 'E2E Pagination Template', 'slug' => '__e2elp-tpl-' . uniqid() . '__', 'template_type' => 'loop-item', 'loop_source' => 'posts', 'content' => '', 'status' => 'draft', 'config' => ['version' => '1.0', 'containers' => []]]);
        echo 'IDS=' . $page->id . ',' . $tpl->id . ',' . $u->id . ',' . implode('-', $ids);
    `);
    const m = out.match(/IDS=(\d+),(\d+),(\d+),([\d-]+)/);
    [, pageId, templateId, userId] = m;
    postIds = m[4].split('-').map(Number);
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Post::whereIn('id', [${postIds.join(',')}])->forceDelete();
        \\App\\Models\\Page::whereIn('id', [${pageId}, ${templateId}])->forceDelete();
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

test('loop-grid pagination: numbers/prev-next with real labels, load-more + infinite-scroll real AJAX round-trip, no-results toggle — no JS errors, published-site parity', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (e) => pageErrors.push(e.message));

    // الگوی آیتم واقعی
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
        const headingWidget = c.children.find((ch) => ch.type === 'widget' && ch.widget === 'heading');
        headingWidget.content.dynamicSource = 'title';
    });
    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).save(); });
    await page.waitForTimeout(500);

    // صفحه‌ی اصلی + شبکه حلقه
    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);
    const loopGridId = await page.evaluate(({ templateId, userId }) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addLoopGrid(null);
        const lg = data.config.containers[data.config.containers.length - 1];
        data.selectContainer(lg.id);
        data.selected.loopGrid.templatePageId = templateId;
        data.selected.loopGrid.templateName = 'E2E Pagination Template';
        data.selected.loopGrid.postsPerPage = 5;
        data.selected.loopGrid.includeExclude = 'include';
        data.selected.loopGrid.includeBy = [{ type: 'author', items: [{ id: userId, label: 'x' }] }];
        data.selected.loopGrid.orderBy = 'title';
        data.selected.loopGrid.order = 'asc';
        return lg.id;
    }, { templateId: Number(templateId), userId: Number(userId) });
    await page.waitForTimeout(900);

    const getPreview = () => page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        // ادامه ۱۸۳ — صفحه‌بندی عمداً جدا از آیتم‌ها نگه داشته می‌شه
        // (loopGridPaginationHtml، نه بخشی از loopGridPreviewHtml) تا بیرونِ
        // ناحیه‌ی grid رندر بشه، نه یک آیتم دیگه‌ی همون grid؛ برای مقایسه‌ی
        // ساده در این تست، هر دو رو پشت‌سرهم برمی‌گردونیم.
        return (data.loopGridPreviewHtml[data.selected.id] || '') + (data.loopGridPaginationHtml[data.selected.id] || '');
    });

    // ۱) شماره — ۱۲ پست، ۵ تا در صفحه ⇒ ۳ صفحه؛ شماره‌ها باید در پیش‌نمایش باشند.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.paginationType = 'numbers';
    });
    await page.waitForTimeout(900);
    let html = await getPreview();
    expect(html).toContain('pb-loop-pagination');
    expect(html).toContain('>1<');
    expect(html).toContain('>3<');
    expect(html).toContain('E2ELP-01-' + RUN);
    expect(html).not.toContain('E2ELP-06-' + RUN); // صفحه‌ی دوم

    // ۲) شماره+قبلی/بعدی با برچسب سفارشی
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.paginationType = 'numbers-prev-next';
        data.selected.loopGrid.pagination.prevLabel = 'قبلی‌تر';
        data.selected.loopGrid.pagination.nextLabel = 'بعدی‌تر';
    });
    await page.waitForTimeout(900);
    html = await getPreview();
    expect(html).toContain('بعدی‌تر');
    expect(html).not.toContain('قبلی‌تر'); // صفحه‌ی اول، دکمه‌ی قبلی نباید باشد

    // ۳) شمارش «کوتاه شدن» — محدودیت صفحه کوچک + تعداد صفحه‌ی زیاد (با
    // postsPerPage=1 در همین ۱۲ پست، ۱۲ صفحه می‌شود).
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.paginationType = 'numbers';
        data.selected.loopGrid.postsPerPage = 1;
        data.selected.loopGrid.pagination.pageLimit = 3;
        data.selected.loopGrid.pagination.shorten = true;
    });
    await page.waitForTimeout(900);
    html = await getPreview();
    expect(html).toContain('…');

    // برگردون به ۵ در صفحه برای بقیه‌ی تست.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.postsPerPage = 5;
        data.selected.loopGrid.pagination.shorten = false;
    });
    await page.waitForTimeout(900);

    // ۴) «گزینه‌های اضافی» — پیام نبود نتیجه‌ی سفارشی (با یک فیلتر که هیچ
    // نتیجه‌ای نداره).
    await page.evaluate((RUN) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.includeBy = [{ type: 'author', items: [{ id: 999999, label: 'x' }] }];
        data.selected.loopGrid.noResultsMessageEnabled = true;
        data.selected.loopGrid.noResultsMessage = 'پیام سفارشی ' + RUN;
    }, RUN);
    await page.waitForTimeout(900);
    html = await getPreview();
    expect(html).toContain('پیام سفارشی ' + RUN);

    // برگردون فیلتر درست برای بقیه‌ی تست.
    await page.evaluate((userId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.includeBy = [{ type: 'author', items: [{ id: userId, label: 'x' }] }];
        data.selected.loopGrid.noResultsMessageEnabled = false;
    }, Number(userId));
    await page.waitForTimeout(900);

    expect(pageErrors).toEqual([]);

    // ۵) منتشر کن، بعد روی سایت واقعی AJAX واقعی (نه شبیه‌سازی) رو برای
    // «روی کلیک بارگذاری کنید» تست کن — دقیقاً endpointی که خودِ دکمه
    // هم صدا می‌زنه.
    await page.evaluate((RUN) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.selected.loopGrid.paginationType = 'load-more';
        data.selected.loopGrid.pagination.buttonText = 'بارگذاری بیشتر ' + RUN;
    }, RUN);
    await page.waitForTimeout(500);
    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).publish(); });
    await page.waitForTimeout(500);

    const liveRes = await page.request.get(`/${PAGE_SLUG}`);
    expect(liveRes.status()).toBe(200);
    const liveHtml = await liveRes.text();
    expect(liveHtml).toContain('بارگذاری بیشتر ' + RUN);
    expect(liveHtml).toContain('E2ELP-01-' + RUN);
    expect(liveHtml).not.toContain('E2ELP-06-' + RUN);

    // دکمه‌ی «بارگذاری بیشتر» رو واقعاً روی مرورگر کلیک کن — fetch واقعی
    // به loopGridWidgetPage، نه شبیه‌سازی.
    await page.goto(`/${PAGE_SLUG}`);
    await page.waitForSelector('.pb-loop-loadmore-btn', { timeout: 10000 });
    await page.click('.pb-loop-loadmore-btn');
    await page.waitForSelector('text=E2ELP-06-' + RUN, { timeout: 10000 });
    const afterLoadMore = await page.content();
    expect(afterLoadMore).toContain('E2ELP-06-' + RUN);

    // ۶) اسکرول بی‌نهایت — همون صفحه، این‌بار با publish مجدد.
    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);
    await page.evaluate((loopGridId) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const lg = data.findContainer(loopGridId);
        data.selectContainer(lg.id);
        data.selected.loopGrid.paginationType = 'infinite-scroll';
    }, loopGridId);
    await page.waitForTimeout(500);
    await page.evaluate(async () => { await Alpine.$data(document.querySelector('[x-data]')).publish(); });
    await page.waitForTimeout(500);

    await page.goto(`/${PAGE_SLUG}`);
    await page.waitForSelector('.pb-loop-infinite-sentinel', { timeout: 10000 });
    // sentinel رو به دید بیار تا IntersectionObserver واقعی trigger بشه.
    await page.evaluate(() => document.querySelector('.pb-loop-infinite-sentinel').scrollIntoView());
    await page.waitForSelector('text=E2ELP-06-' + RUN, { timeout: 10000 });
});
