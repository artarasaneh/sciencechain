import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// باگ باز «data-driven widgets در canvas placeholder نشان می‌دهند» (CLAUDE.md،
// اولویت بالا) — ویجت‌های «شبکه مطالب»/«لیست مطالب»/«شبکه محصولات» در کانواس
// آرت‌منتور به‌جای دیتای واقعی، کارت‌های ساختگی («عنوان مطلب نمونه»/«نام
// محصول») نشان می‌دادن. رفع: canvas-live-parity (همون الگوی products/
// product-categories/cart-menu). از ۲۰۲۶-۱۲-۰۸ «شبکه/لیست مطالب» در «نوشته‌ها» و «شبکه محصولات» در
// «محصولات» ادغام شدند ⇒ این تست همان دو ویجت باقی‌مانده را در کانواس و سایت منتشرشده چک می‌کند.
// اجرا: npx playwright test e2e/artmentor-canvas-posts-products-live-parity.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2eam' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const POST_TITLE = 'عنوانِ واقعیِ تستِ کانواس ' + RUN;
const PRODUCT_TITLE = 'محصولِ واقعیِ تستِ کانواس ' + RUN;
const PAGE_SLUG = 'e2eam-page-' + RUN;

let pageId;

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
        \\App\\Models\\Post::create(['user_id' => $author->id, 'title' => '${POST_TITLE}', 'slug' => 'e2eam-post-' . uniqid(), 'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        \\Modules\\Shop\\Models\\Product::create(['title' => '${PRODUCT_TITLE}', 'slug' => 'e2eam-product-' . uniqid(), 'price' => 444000, 'status' => 'published']);
        $page = \\App\\Models\\Page::create(['title' => 'E2E ArtMentor Canvas Test', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'draft', 'config' => ['containers' => []]]);
        echo 'PAGE_ID=' . $page->id;
    `);
    pageId = out.match(/PAGE_ID=(\d+)/)[1];
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Post::where('title', '${POST_TITLE}')->forceDelete();
        \\Modules\\Shop\\Models\\Product::where('title', '${PRODUCT_TITLE}')->forceDelete();
        \\App\\Models\\Page::find(${pageId})?->forceDelete();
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

test('canvas shows real post/product titles for posts/products, not placeholder text; published site matches', async ({ page }) => {
    const pageErrors = [];
    page.on('pageerror', (e) => pageErrors.push(e.message));

    await page.goto(`/builder/${pageId}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 15000 });
    await waitForAlpineReady(page);

    // یک کانتینر ریشه + هر سه ویجت — از طریق addWidget واقعیِ Alpine، همون
    // تابعی که کلیک واقعی روی المان پنل هم صدا می‌زند (نه drag شبیه‌سازی‌شده).
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('c100');
        c.structurePickerDismissed = true;
        data.config.containers.push(c);
        // «شبکه/لیست مطالب» و «شبکه محصولات» از ۲۰۲۶-۱۲-۰۸ در «نوشته‌ها»/«محصولات» ادغام شدند
        data.addWidget(c.id, 'posts');
        data.addWidget(c.id, 'products');
    });

    // هر سه fetch واقعی (debounce 500ms + fetch) باید تمام شده باشند.
    await page.waitForTimeout(1200);

    const canvasHtml = await page.locator('#pb-canvas').innerHTML();
    expect(canvasHtml).toContain(POST_TITLE);
    expect(canvasHtml).toContain(PRODUCT_TITLE);
    expect(canvasHtml).not.toContain('عنوان مطلب نمونه');
    expect(canvasHtml).not.toContain('نام محصول');
    expect(canvasHtml).not.toContain('داده از پایگاه داده بارگذاری می‌شود');
    expect(pageErrors).toEqual([]);

    // حالا منتشر کن — publish() خودش اول save می‌کند، بعد endpoint انتشار را می‌زند.
    await page.evaluate(async () => {
        const el = document.querySelector('[x-data]');
        await Alpine.$data(el).publish();
    });
    await page.waitForTimeout(500);

    // سایت منتشرشده‌ی واقعی را چک کن — باید دقیقاً همون سه تابع مشترک رندر
    // شده باشند (canvas-live-parity واقعی، نه فقط کانواس).
    const liveRes = await page.request.get(`/${PAGE_SLUG}`);
    expect(liveRes.status()).toBe(200);
    const liveHtml = await liveRes.text();
    expect(liveHtml).toContain(POST_TITLE);
    expect(liveHtml).toContain(PRODUCT_TITLE);
    expect(liveHtml).not.toContain('عنوان مطلب نمونه');
    expect(liveHtml).not.toContain('نام محصول');
});
