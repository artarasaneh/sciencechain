import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// ═══ برابری کانواس آرت‌منتور با صفحه‌ی منتشرشده — برای «همه‌ی» ویجت‌ها ═══
// قاعده‌ی کاربر (۲۰۲۶-۱۲-۰۸): «هیچ تفاوتی بین صفحه‌ی ویرایشگر و صفحه‌ی منتشرشده
// نباید وجود داشته باشد؛ تنها فرق، خودِ ابزار ویرایشگر است.»
//
// این تست هر نوع ویجتی که رندرر PHP سایت می‌شناسد (فهرست مستقیماً از `case`های
// pbRenderWidget() در _render_functions.blade.php خوانده می‌شود، پس ویجت تازه
// خودکار وارد تست می‌شود) را با تنظیمات پیش‌فرض خودِ ویرایشگر (addWidget) روی یک
// برگه می‌گذارد، ذخیره می‌کند و در سه عرض (دسکتاپ/تبلت/موبایل) از همان ویجت در
// کانواس و در صفحه‌ی منتشرشده (مرورگر مهمان، بدون لاگین) اسکرین‌شات می‌گیرد و
// اندازه + پیکسل‌ها را مقایسه می‌کند.
//
// «ratchet»: اختلاف‌های امروزِ کانواس قدیمی در e2e/artmentor-canvas-parity.known.v1.json
// ثبت شده‌اند. تست فقط وقتی قرمز می‌شود که اختلافی «تازه» (خارج از آن فهرست) پیدا
// شود. با پیش‌رفتن بازنویسی کانواس (iframe + رندر واحد PHP) این فهرست باید به صفر
// برسد؛ موردی که درست شده با PARITY_WRITE_KNOWN=1 از فهرست حذف می‌شود.
//
// گزارش کامل هر اجرا: test-results/canvas-parity-{v1|v2}/report.md (+ report.json).
// اجرا: npx playwright test e2e/artmentor-canvas-parity.spec.mjs --trace off
// کانواس جدید (iframe): PARITY_CANVAS=v2 npx playwright test ...

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000';
const RUN = 'e2epar' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';
const PAGE_SLUG = 'e2epar-page-' + RUN;
const CANVAS = process.env.PARITY_CANVAS ?? 'v1';
// فهرست اختلاف‌های شناخته‌شده جدا برای هر کانواس: نسخه‌ی ۲ باید همیشه خالی بماند.
const KNOWN_FILE = path.join(__dirname, `artmentor-canvas-parity.known.${CANVAS}.json`);
const REPORT_DIR = path.join(ROOT, 'test-results', `canvas-parity-${CANVAS}`);

// عرض‌ها همان مرزهای @media رندرر PHP (PB_BREAKPOINT_TABLET/MOBILE) و
// CANVAS_BREAKPOINTS ویرایشگرند. دسکتاپ پهن انتخاب شده تا کانواس (با پنل کناری)
// هم جای کانتینر «جعبه‌ای» ۱۱۴۰px را داشته باشد.
const BREAKPOINTS = [
    { name: 'desktop', width: 1920 },
    { name: 'tablet', width: 1024 },
    { name: 'mobile', width: 767 },
];

// آستانه‌ها: اختلاف اندازه بیش از ۱px، یا بیش از ۰٫۵٪ پیکسل‌های متفاوت
// (اختلاف مجموع سه کانال > ۴۸) ⇒ «متفاوت».
const SIZE_TOLERANCE = 1;
const PIXEL_RATIO_TOLERANCE = 0.005;

let pageId;

// لایه‌های سراسری قالب که به محتوای برگه ربطی ندارند و جای ثابتشان روی نمایشگر عکسِ هر ویجت را
// بسته به محل اسکرول می‌پوشاند: بنر کوکی (برای هر دو طرف یکسان رندر می‌شود)، نوار Debugbar محیط توسعه، و
// سربرگ چسبان قالب که با اسکرول و یک transition ظاهر می‌شود (فقط نقاشی‌اش حذف می‌شود؛ جایش در چیدمان می‌ماند).
const HIDE_TRANSIENT = '.bsc-cookie, .phpdebugbar{display:none!important} .bsc-main-header{visibility:hidden!important}';

test.use({ baseURL: BASE });

/**
 * اجرای کد PHP با tinker و برگرداندن خط آخر خروجی.
 * @param {string} php
 * @returns {Promise<string>}
 */
async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

/**
 * فهرست همه‌ی نوع ویجت‌هایی که رندرر PHP سایت می‌شناسد — مستقیم از سورس.
 * @returns {string[]}
 */
function widgetTypesFromRenderer() {
    const src = fs.readFileSync(path.join(ROOT, 'modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'), 'utf8');
    const start = src.indexOf('function pbRenderWidget(array');
    const end = src.indexOf('function pbContainerScrollFxAttrs', start);
    const body = src.slice(start, end);
    const types = new Set();
    for (const m of body.matchAll(/^ {12}case '([a-z0-9-]+)'/gm)) types.add(m[1]);
    return [...types].sort();
}

test.beforeAll(async () => {
    const out = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E canvas parity', 'slug' => '${PAGE_SLUG}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        echo 'PAGE_ID=' . $page->id;
    `);
    pageId = out.match(/PAGE_ID=(\d+)/)[1];
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Page::find(${pageId})?->forceDelete();
        echo 'cleaned';
    `);
});

/**
 * ورود ادمین تست (فرم ورود تایمر ضداسپم دارد ⇒ کمی صبر قبل از ارسال).
 * @param {import('@playwright/test').Page} page
 */
async function login(page) {
    await page.goto('/login');
    const form = page.locator('form').filter({ has: page.locator('input[type=password]') }).first();
    await form.locator('input[type=email]').fill(EMAIL);
    await form.locator('input[type=password]').fill(PASSWORD);
    await page.waitForTimeout(4000);
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), form.locator('button[type=submit]').click()]);
}

/**
 * مقایسه‌ی پیکسلی دو PNG داخل خودِ مرورگر (بدون وابستگی npm تازه).
 * @param {import('@playwright/test').Page} cmp
 * @param {Buffer} a
 * @param {Buffer} b
 */
async function comparePng(cmp, a, b) {
    return cmp.evaluate(async ([a64, b64]) => {
        const load = (src) => new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = 'data:image/png;base64,' + src; });
        const [ia, ib] = await Promise.all([load(a64), load(b64)]);
        const w = Math.min(ia.width, ib.width);
        const h = Math.min(ia.height, ib.height);
        if (!w || !h) return { ratio: 1 };
        const pixels = (img) => { const c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.drawImage(img, 0, 0); return x.getImageData(0, 0, w, h).data; };
        const da = pixels(ia);
        const db = pixels(ib);
        // جابه‌جایی زیرپیکسلی (مختصات کسری المان در دو سند) ضدنویز را یک پیکسل جابه‌جا می‌کند ⇒
        // کمترین اختلاف در جابه‌جایی‌های ±۱ پیکسل؛ هر اختلاف واقعی‌تر از این بیرون می‌ماند.
        let best = 1;
        for (const [dx, dy] of [[0, 0], [0, 1], [0, -1], [1, 0], [-1, 0], [1, 1], [-1, -1], [1, -1], [-1, 1]]) {
            let diff = 0;
            let n = 0;
            for (let y = 1; y < h - 1; y++) {
                for (let x = 1; x < w - 1; x++) {
                    const i = (y * w + x) * 4;
                    const j = ((y + dy) * w + (x + dx)) * 4;
                    n++;
                    if (Math.abs(da[i] - db[j]) + Math.abs(da[i + 1] - db[j + 1]) + Math.abs(da[i + 2] - db[j + 2]) > 48) diff++;
                }
            }
            best = Math.min(best, n ? diff / n : 0);
            if (best === 0) break;
        }
        return { ratio: best };
    }, [a.toString('base64'), b.toString('base64')]);
}

/**
 * اسکرین‌شات + اندازه‌ی یک المان؛ المانِ ناموجود/بی‌اندازه ⇒ shot=null.
 * المان به بالای نمایشگر اسکرول می‌شود و فقط بخشِ داخل نمایشگر عکس گرفته می‌شود: نمایشگر کانواس
 * خودِ iframe است و هر چه بیرونش باشد (ویجت‌های بلندتر از صفحه) فقط صفحه‌ی ویرایشگر را نشان
 * می‌دهد، نه محتوا. اندازه‌ی کامل در box می‌ماند و جدا مقایسه می‌شود.
 * @param {import('@playwright/test').Locator} loc
 * @param {() => Promise<{top: number, bottom: number}>} viewport  مرز نمایشگر در مختصات صفحه‌ی اصلی
 */
async function capture(loc, viewport) {
    if (await loc.count() === 0) return { missing: true, box: null, shot: null };
    await loc.evaluate((el) => el.scrollIntoView({ block: 'start', behavior: 'instant' })).catch(() => {});
    await loc.page().waitForTimeout(250);
    const box = await loc.boundingBox();
    if (!box || box.width < 1 || box.height < 1) return { missing: false, box, shot: null };
    const vp = await viewport();
    const top = Math.max(box.y, vp.top);
    const bottom = Math.min(box.y + box.height, vp.bottom);
    if (bottom - top < 1) return { missing: false, box, shot: null };
    const shot = await loc.page().screenshot({ clip: { x: box.x, y: top, width: box.width, height: bottom - top }, animations: 'disabled', timeout: 5000 }).catch(() => null);
    return { missing: false, box, shot };
}

/**
 * محل ویجت در کانواس: قدیمی (div داخل صفحه‌ی ادمین) یا جدید (iframe).
 * @param {import('@playwright/test').Page} page
 * @param {string} id
 */
function canvasWidget(page, id) {
    if (CANVAS === 'v2') {
        return page.frameLocator('#pb-canvas-frame').locator(`[data-container-id="${id}"]`).first();
    }
    return page.locator(`#pb-canvas .pb-widget-wrapper[data-container-id="${id}"] > .pb-widget-preview`).first();
}

/**
 * عرض «نمایشگر» کانواس: نسخه‌ی ۲ = عرض iframe؛ نسخه‌ی قدیمی = عرض محتوای #pb-canvas.
 * @param {import('@playwright/test').Page} page
 * @returns {Promise<number>}
 */
async function canvasViewportWidth(page) {
    return page.evaluate((v2) => {
        const el = v2 ? document.getElementById('pb-canvas-frame') : document.getElementById('pb-canvas');
        return Math.round(v2 ? el.clientWidth : el.getBoundingClientRect().width);
    }, CANVAS === 'v2');
}

test('canvas renders every widget exactly like the published page (desktop/tablet/mobile)', async ({ page, browser }) => {
    test.setTimeout(20 * 60 * 1000);
    let types = widgetTypesFromRenderer();
    expect(types.length).toBeGreaterThan(50);
    // اجرای سریع برای چند ویجت: PARITY_ONLY=share-buttons,post-navigation
    if (process.env.PARITY_ONLY) {
        const only = new Set(process.env.PARITY_ONLY.split(',').map((t) => t.trim()));
        types = types.filter((t) => only.has(t));
    }

    await page.setViewportSize({ width: 1920, height: 1080 });
    await login(page);
    await page.goto(`/builder/${pageId}` + (CANVAS === 'v2' ? '?canvas=v2' : '?canvas=v1'));
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
    await page.addStyleTag({ content: HIDE_TRANSIENT });

    // هر ویجت در یک کانتینر ریشه‌ی جدا، با پیش‌فرض‌های خودِ ویرایشگر.
    const placed = await page.evaluate((types) => {
        const app = window.Alpine.$data(document.querySelector('[x-data]'));
        const out = [];
        for (const type of types) {
            app.addContainer();
            const c = app.config.containers[app.config.containers.length - 1];
            const wid = app.addWidget(c.id, type);
            out.push({ type, containerId: c.id, widgetId: wid });
        }
        app.selected = null;
        return out;
    }, types);
    await page.evaluate(async () => {
        const app = window.Alpine.$data(document.querySelector('[x-data]'));
        await app.save();
    });
    // پیش‌نمایش‌های سروری (نوشته‌ها/محصولات/…) و فونت‌ها
    await page.waitForTimeout(3000);
    if (CANVAS === 'v2') {
        // فقط محتوا مقایسه شود: ابزار ویرایشگر (outline/دکمه/جای خالی) خاموش
        const frame = page.frameLocator('#pb-canvas-frame');
        await expect.poll(() => page.evaluate(() => document.getElementById('pb-canvas-frame')?.contentWindow?.pbCanvasAgent?.count() ?? 0), { timeout: 60000 }).toBe(placed.length);
        await page.evaluate(() => document.getElementById('pb-canvas-frame').contentWindow.pbCanvasAgent.chrome(false));
        await frame.locator('body').waitFor();
        await page.frame({ url: /\/canvas-frame/ })?.addStyleTag({ content: HIDE_TRANSIENT });
    }

    const known = fs.existsSync(KNOWN_FILE) ? JSON.parse(fs.readFileSync(KNOWN_FILE, 'utf8')) : { differences: [] };
    const knownSet = new Set(known.differences ?? []);

    const guest = await browser.newContext({ viewport: { width: 1920, height: 1080 } });
    const pub = await guest.newPage();
    const cmp = await guest.newPage();
    await cmp.goto('about:blank');

    const rows = [];
    for (const bp of BREAKPOINTS) {
        // کانواس: سوییچ دستگاه خودِ ویرایشگر
        await page.evaluate((name) => {
            const app = window.Alpine.$data(document.querySelector('[x-data]'));
            app.activeBreakpoint = name;
        }, bp.name);
        await page.waitForTimeout(800);

        // دسکتاپ: کانواس کنار پنل باریک‌تر از پنجره است ⇒ صفحه‌ی منتشرشده با «همان عرض
        // نمایشگر کانواس» مقایسه می‌شود (نه ۱۹۲۰). تبلت/موبایل: عرض اسمی‌ای که سوییچ دستگاه
        // ادعا می‌کند (۱۰۲۴/۷۶۷) — اگر کانواس آن را درست نشان ندهد، همان اختلاف واقعی است.
        const viewportWidth = bp.name === 'desktop' ? await canvasViewportWidth(page) : bp.width;
        // ارتفاع نمایشگر: کانواس نسخه‌ی ۲ خودش یک نمایشگر است (iframe) ⇒ vh/100vh ویجت‌ها
        // نسبت به ارتفاع همان iframe حساب می‌شود؛ سایت با همان ارتفاع مقایسه می‌شود.
        const viewportHeight = CANVAS === 'v2' ? await page.evaluate(() => document.getElementById('pb-canvas-frame').clientHeight) : 1080;
        await pub.setViewportSize({ width: viewportWidth, height: viewportHeight });
        await pub.goto(`/page/${PAGE_SLUG}`);
        await pub.waitForLoadState('load');
        await pub.addStyleTag({ content: HIDE_TRANSIENT });
        await pub.waitForTimeout(1500);

        const pubViewport = async () => ({ top: 0, bottom: viewportHeight });
        const canvasViewport = async () => page.evaluate((v2) => {
            const r = (v2 ? document.getElementById('pb-canvas-frame') : document.getElementById('pb-canvas-wrap')).getBoundingClientRect();
            return { top: Math.max(0, r.top), bottom: Math.min(window.innerHeight, r.bottom) };
        }, CANVAS === 'v2');
        for (const p of placed) {
            const pubLoc = pub.locator(`[data-container-id="${p.widgetId}"]`).first();
            const c = await capture(canvasWidget(page, p.widgetId), canvasViewport);
            const s = await capture(pubLoc, pubViewport);
            const row = { widget: p.type, breakpoint: bp.name, canvas: c.box ? [Math.round(c.box.width), Math.round(c.box.height)] : null, published: s.box ? [Math.round(s.box.width), Math.round(s.box.height)] : null, ratio: null, verdict: 'same', note: '' };
            if (c.missing || s.missing) {
                row.verdict = c.missing && s.missing ? 'same' : (c.missing ? 'missing-in-canvas' : 'missing-on-site');
            } else if (!c.shot || !s.shot) {
                row.verdict = (!c.shot && !s.shot) ? 'same' : 'size';
            } else if (Math.abs(c.box.width - s.box.width) > SIZE_TOLERANCE || Math.abs(c.box.height - s.box.height) > SIZE_TOLERANCE) {
                row.verdict = 'size';
                row.ratio = (await comparePng(cmp, c.shot, s.shot)).ratio;
            } else {
                row.ratio = (await comparePng(cmp, c.shot, s.shot)).ratio;
                if (row.ratio > PIXEL_RATIO_TOLERANCE) {
                    // ویجتی که با زمان عوض می‌شود (اسلاید خودکار، گلوب چرخان) در دو لحظه‌ی متفاوت با
                    // خودش هم برابر نیست. تا ۶ ثانیه هر ثانیه یک عکس دیگر از سایت: اگر یکی با کانواس
                    // برابر شد ⇒ کانواس همان قابی را نشان می‌دهد که سایت هم نشان می‌دهد. اگر نشد ولی
                    // خودِ سایت در این مدت عوض شد ⇒ «متحرک»، فقط اندازه مقایسه می‌شود. وگرنه اختلاف واقعی.
                    let selfMax = 0;
                    for (let k = 1; k <= 6 && row.verdict === 'same' && !row.note; k++) {
                        await pub.waitForTimeout(1000);
                        const sk = await capture(pubLoc, pubViewport);
                        if (!sk.shot) break;
                        const vsCanvas = (await comparePng(cmp, c.shot, sk.shot)).ratio;
                        if (vsCanvas <= PIXEL_RATIO_TOLERANCE) { row.ratio = vsCanvas; row.note = `هم‌قاب با سایت پس از ${k}s`; break; }
                        selfMax = Math.max(selfMax, (await comparePng(cmp, s.shot, sk.shot)).ratio);
                    }
                    if (!row.note) {
                        if (selfMax > PIXEL_RATIO_TOLERANCE) row.note = `متحرک (خودِ سایت در ۶ ثانیه تا ${(selfMax * 100).toFixed(1)}٪ عوض شد) ⇒ فقط اندازه`;
                        else row.verdict = 'pixels';
                    }
                }
            }
            if (row.verdict !== 'same' && c.shot && s.shot) {
                const dir = path.join(REPORT_DIR, 'shots');
                fs.mkdirSync(dir, { recursive: true });
                fs.writeFileSync(path.join(dir, `${p.type}.${bp.name}.canvas.png`), c.shot);
                fs.writeFileSync(path.join(dir, `${p.type}.${bp.name}.published.png`), s.shot);
            }
            rows.push(row);
        }
    }
    await guest.close();

    // گزارش
    fs.mkdirSync(REPORT_DIR, { recursive: true });
    fs.writeFileSync(path.join(REPORT_DIR, 'report.json'), JSON.stringify({ canvas: CANVAS, rows }, null, 2));
    const diffRows = rows.filter((r) => r.verdict !== 'same');
    const fmt = (v) => (v ? `${v[0]}×${v[1]}` : '—');
    const md = [
        `# برابری کانواس (${CANVAS}) با صفحه‌ی منتشرشده`,
        '',
        `${types.length} ویجت × ${BREAKPOINTS.length} عرض = ${rows.length} مقایسه؛ متفاوت: **${diffRows.length}**؛ ویجت‌هایی که حداقل در یک عرض متفاوت‌اند: **${new Set(diffRows.map((r) => r.widget)).size}**`,
        '',
        '| ویجت | عرض | نتیجه | کانواس | سایت | پیکسل متفاوت | توضیح |',
        '|---|---|---|---|---|---|---|',
        ...rows.map((r) => `| ${r.widget} | ${r.breakpoint} | ${r.verdict} | ${fmt(r.canvas)} | ${fmt(r.published)} | ${r.ratio === null ? '—' : (r.ratio * 100).toFixed(1) + '%'} | ${r.note || ''} |`),
    ].join('\n');
    fs.writeFileSync(path.join(REPORT_DIR, 'report.md'), md + '\n');

    const keys = diffRows.map((r) => `${r.widget}@${r.breakpoint}`);
    if (process.env.PARITY_WRITE_KNOWN === '1' && !process.env.PARITY_ONLY) { // فهرست ناقص (PARITY_ONLY) بقیه را پاک می‌کرد
        fs.writeFileSync(KNOWN_FILE, JSON.stringify({ canvas: CANVAS, generated: new Date().toISOString().slice(0, 10), differences: keys.sort() }, null, 2) + '\n');
    }
    const fixed = process.env.PARITY_ONLY ? [] : [...knownSet].filter((k) => !keys.includes(k));
    if (fixed.length) console.log(`[canvas-parity] ${fixed.length} known difference(s) now match — shrink the known list: ${fixed.join(', ')}`);
    const regressions = keys.filter((k) => !knownSet.has(k));
    expect(regressions, `new canvas/published differences (see test-results/canvas-parity-${CANVAS}/report.md)`).toEqual([]);
});
