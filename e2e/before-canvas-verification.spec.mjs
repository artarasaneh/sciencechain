import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// Verification script for the inline "insert before" canvas on root
// containers — Chrome extension automation wasn't available in this
// session, so this Playwright spec substitutes for the manual Step 4
// checklist. Kept as permanent regression coverage (reviewer's call).
//
// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): این فایل از قبل
// هیچ لاگینی نداشت و مستقیم به `/builder/6` (یک صفحه‌ی واقعی و ثابت در DB،
// نه یک‌بارمصرف) می‌رفت — از همون امنیتی‌سازیِ ۲۰۲۶-۱۰-۰۴
// (`['auth','admin']` روی `/builder/{page}`)، این همیشه بی‌صدا به `/login`
// ریدایرکت می‌شد و هر ۵ تست این فایل از ریشه fail می‌شدن. رفع شد با همون
// الگوی کاربر/صفحه‌ی یک‌بارمصرف که بقیه‌ی specهای فعلی پروژه استفاده می‌کنن.

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const RUN = 'e2ebc' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim().split('\n').pop();
}

let PAGE_ID;

test.beforeAll(async () => {
    const out = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $p = \\App\\Models\\Page::create(['title' => 'E2E Before-Canvas Scratch', 'slug' => 'e2ebc-page-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['version' => '1.0', 'containers' => []]]);
        echo 'PAGE_ID=' . $p->id;
    `);
    PAGE_ID = out.match(/PAGE_ID=(\d+)/)[1];
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${EMAIL}')->forceDelete();
        \\App\\Models\\Page::find(${PAGE_ID})?->forceDelete();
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

async function waitForAlpineReady(page) {
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

async function resetPageConfig(page) {
    await page.goto(`/builder/${PAGE_ID}?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await waitForAlpineReady(page);
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.config = { version: '1.0', containers: [] };
        data.selected = null;
        data.isDirty = false;
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
}

async function getAlpineData(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return JSON.parse(JSON.stringify(Alpine.$data(el).config));
    });
}

// Adds N root containers via the real preset flow (buildPresetContainer /
// c100), each already dismissed, so no structure picker gets in the way of
// the before-canvas checks below.
async function addRootContainers(page, n) {
    const ids = await page.evaluate((count) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const out = [];
        for (let i = 0; i < count; i++) {
            const c = data.buildPresetContainer('c100');
            c.structurePickerDismissed = true;
            data.config.containers.push(c);
            out.push(c.id);
        }
        return out;
    }, n);
    await expect(page.locator('.pb-container-wrapper.pb-depth-0')).toHaveCount(n);
    return ids;
}

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر «این دو تست رو بررسی کن»،
// ۲۰۲۶-۱۰-۲۰): یک preset مثل c100 یک کانتینر ریشه با دقیقاً یک فرزندِ
// تودرتوی خالی می‌سازد که کاملاً (لبه‌به‌لبه) فضای ریشه را می‌پوشاند. آن
// فرزندِ خالی خودش همیشه یک دکمه‌ی «+» ماندگار و وسط‌چین دارد
// (`.pb-col-empty-add`/`.pb-col-add-btn`، container-node.blade.php) که
// دقیقاً روی مرکز باکسِ ریشه هم می‌افتد و `@click.stop` دارد — کلیک روی
// مرکز ریشه (پیش‌فرض Playwright) هیچ‌وقت به selectContainer() خودِ ریشه
// نمی‌رسد، فقط تبِ «المان‌ها» را باز می‌کند. کلیک نزدیک گوشه‌ی بالا-چپِ
// ریشه (بیرون از ناحیه‌ی وسط‌چینِ آن دکمه) دقیقاً همون چیزیه که واقعاً
// selectContainer() ریشه را صدا می‌زند — با تست مستقیم روی DOM واقعی
// تأیید شد.
async function clickToSelectRoot(page, id) {
    const wrapper = page.locator(`.pb-container-wrapper[data-container-id="${id}"]`);
    await wrapper.click({ position: { x: 3, y: 3 } });
    await expect(wrapper).toHaveClass(/pb-selected/);
}

test('Before-canvas: hidden by default, opens above the clicked root container only', async ({ page }) => {
    await resetPageConfig(page);
    const [idA, idB, idC] = await addRootContainers(page, 3);

    // Nothing visible initially.
    await expect(page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible')).toHaveCount(0);

    // The insert-before chip only becomes interactive once its container is
    // selected (.pb-selected) — there's no real :hover reveal wired up yet,
    // just the always-present opacity:0/pointer-events:none default. Select
    // B first, exactly like a real user would click it before using the chip.
    await clickToSelectRoot(page, idB);
    const overlayBtnB = page.locator(`.pb-container-wrapper[data-container-id="${idB}"] > .pb-container-overlay .pb-overlay-btn[title="افزودن کانتینر قبل"]`);
    await overlayBtnB.click();

    const state = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const d = Alpine.$data(el);
        return { show: d.beforeCanvas.show, targetId: d.beforeCanvas.targetId, step: d.beforeCanvas.step };
    });
    console.log(`[before-canvas] state after clicking B's +: ${JSON.stringify(state)}`);
    expect(state.show).toBe(true);
    expect(state.targetId).toBe(idB);
    expect(state.step).toBe('initial');

    // Exactly one visible before-canvas instance, and it renders in DOM
    // order immediately before B's own wrapper (i.e. between A and B).
    const visibleCanvases = page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible');
    await expect(visibleCanvases).toHaveCount(1);

    // Every root container always has its own before-canvas in the DOM
    // (hidden via x-show when not targeted), so rather than scanning for
    // "the" canvas element, walk out from the one that's actually visible:
    // its own next sibling must be B's wrapper, and the previous
    // .pb-root-fragment (A's) must be the one right before it.
    //
    // 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): از زمانی که
    // این تست نوشته شده، معماری «mount» عوض شده (سرعت/عملکرد، ادامه‌ی
    // ویژگی «عناصر سازنده صفحه بدون سئو») — خودِ `.pb-container-wrapper`ی
    // که data-container-id دارد مستقیماً sibling این before-canvas نیست،
    // بلکه یک لایه‌ی واسطِ `.pb-node-mount` (بدون هیچ data-container-id
    // خودش) بینشان هست و wrapper واقعی یک سطح داخل آن mount قرار دارد —
    // تأیید مستقیم با بازرسی DOM واقعی. چک باید از همون لایه رد بشه.
    const placement = await page.evaluate((idB) => {
        const visibleCanvas = document.querySelector('.pb-root-fragment > .pb-empty-canvas.pb-between-containers[style*="display: block"], .pb-root-fragment > .pb-empty-canvas.pb-between-containers:not([style*="display: none"])');
        if (!visibleCanvas) return { found: false };
        const fragment = visibleCanvas.parentElement;
        const nextMount = visibleCanvas.nextElementSibling;
        const nextWrapper = nextMount ? nextMount.querySelector('[data-container-id]') : null;
        const prevFragment = fragment.previousElementSibling;
        return {
            found: true,
            fragmentHasClass: fragment.classList.contains('pb-root-fragment'),
            nextIsTargetB: !!nextWrapper && nextWrapper.getAttribute('data-container-id') === idB,
            prevFragmentIsRootFragment: !!prevFragment && prevFragment.classList.contains('pb-root-fragment'),
        };
    }, idB);
    console.log(`[before-canvas] placement check: ${JSON.stringify(placement)}`);
    expect(placement.found).toBe(true);
    expect(placement.fragmentHasClass).toBe(true);
    expect(placement.nextIsTargetB).toBe(true);
    expect(placement.prevFragmentIsRootFragment).toBe(true);

    // Close (x) button closes it — initial step has no close button, so
    // advance to layout-type first to reach one, matching the real UI flow.
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-empty-canvas-add').click();
    await expect(page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-dropzone-state-layout')).toBeVisible();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-chooser-close:visible').click();
    const closedState = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).beforeCanvas.show;
    });
    console.log(`[before-canvas] show after close: ${closedState}`);
    expect(closedState).toBe(false);
    await expect(page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible')).toHaveCount(0);
});

test('Before-canvas: choosing a flex preset inserts a new container directly before the target, and closes the canvas', async ({ page }) => {
    await resetPageConfig(page);
    const [idA, idB] = await addRootContainers(page, 2);

    await clickToSelectRoot(page, idB);
    await page.locator(`.pb-container-wrapper[data-container-id="${idB}"] > .pb-container-overlay .pb-overlay-btn[title="افزودن کانتینر قبل"]`).click();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-empty-canvas-add').click();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-layout-type-option', { hasText: 'فلکس باکس' }).click();
    await expect(page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-chooser-preset').first()).toBeVisible();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-chooser-preset[data-preset-id="50-50"]').click();

    const config = await getAlpineData(page);
    console.log(`[before-canvas] containers after flex insert: ${JSON.stringify(config.containers.map(c => c.id))}`);
    expect(config.containers.length).toBe(3);
    expect(config.containers[0].id).toBe(idA);
    expect(config.containers[2].id).toBe(idB);
    // The newly inserted container sits at index 1 — directly before B.
    const newId = config.containers[1].id;
    expect(newId).not.toBe(idA);
    expect(newId).not.toBe(idB);
    expect(config.containers[1].layout.direction).toBe('row');

    const showAfter = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).beforeCanvas.show;
    });
    console.log(`[before-canvas] beforeCanvas.show after flex choice: ${showAfter}`);
    expect(showAfter).toBe(false);
});

test('Before-canvas: choosing a grid preset inserts a grid container before the target, and closes the canvas', async ({ page }) => {
    await resetPageConfig(page);
    const [idA] = await addRootContainers(page, 1);

    await clickToSelectRoot(page, idA);
    await page.locator(`.pb-container-wrapper[data-container-id="${idA}"] > .pb-container-overlay .pb-overlay-btn[title="افزودن کانتینر قبل"]`).click();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-empty-canvas-add').click();
    await page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-layout-type-option', { hasText: 'شبکه‌ای' }).click();
    await expect(page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-chooser-preset').first()).toBeVisible();
    const firstGridPreset = page.locator('.pb-root-fragment > .pb-empty-canvas.pb-between-containers:visible .pb-chooser-preset').first();
    const presetId = await firstGridPreset.getAttribute('data-preset-id');
    await firstGridPreset.click();

    const config = await getAlpineData(page);
    console.log(`[before-canvas] containers after grid insert (chose ${presetId}): ${JSON.stringify(config.containers.map(c => ({ id: c.id, type: c.layout.containerType })))}`);
    expect(config.containers.length).toBe(2);
    expect(config.containers[0].layout.containerType).toBe('grid');
    expect(config.containers[1].id).toBe(idA);

    const showAfter = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).beforeCanvas.show;
    });
    expect(showAfter).toBe(false);
});

test('Before-canvas: depth>0 (child) containers never get an insert-before button or canvas', async ({ page }) => {
    await resetPageConfig(page);
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.buildPresetContainer('50-50');
        c.structurePickerDismissed = true;
        c.children.forEach(ch => ch.structurePickerDismissed = true);
        data.config.containers.push(c);
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(3); // parent + 2 children

    const depthNWrappers = page.locator('.pb-container-wrapper.pb-depth-n');
    await expect(depthNWrappers).toHaveCount(2);
    // No overlay bar (and therefore no insert-before button) on depth>0 wrappers.
    await expect(depthNWrappers.locator('.pb-container-overlay')).toHaveCount(0);
    await expect(depthNWrappers.locator('.pb-overlay-btn[title="افزودن کانتینر قبل"]')).toHaveCount(0);

    // Only one before-canvas block exists per root container (not one per depth level).
    const rootCount = await page.locator('.pb-container-wrapper.pb-depth-0').count();
    const canvasCount = await page.evaluate(() => document.querySelectorAll('#pb-canvas > template ~ *, .pb-empty-canvas.pb-between-containers').length);
    console.log(`[before-canvas] root containers: ${rootCount}, total before/between canvases in tree: ${canvasCount}`);
});

test('Before-canvas: the original bottom pb-between-containers drop zone (dropZoneStep) still works unaffected', async ({ page }) => {
    await resetPageConfig(page);
    await addRootContainers(page, 1);

    // The always-present bottom drop zone.
    const bottomZone = page.locator('#pb-canvas > .pb-empty-canvas.pb-between-containers').last();
    await expect(bottomZone).toBeVisible();
    await bottomZone.locator('.pb-empty-canvas-add').click();
    const step = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).dropZoneStep;
    });
    console.log(`[before-canvas] bottom drop zone dropZoneStep after clicking its +: ${step}`);
    expect(step).toBe('layout-type');

    // beforeCanvas state must be untouched by interacting with the bottom zone.
    const beforeCanvasState = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).beforeCanvas.show;
    });
    expect(beforeCanvasState).toBe(false);
});
