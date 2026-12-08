import { test, expect } from './_fixtures.mjs';
import assert from 'node:assert/strict';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// Verification suite for the "already works correctly" / "needs live browser pass"
// claims made in BUILDER-AUDIT.md §2 (Phase 1-7 defect confirmation table).
// Ported from the standalone verify_builder_audit_claims.cjs script into the
// Playwright suite proper so `npx playwright test` picks these up automatically.
//
// Read-only against the app: never clicks Save, never persists config via the UI.
// Each test runs against its own disposable page (created in beforeAll, deleted
// in afterAll) so the real content pages are never touched.
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.js baseURL).
//
// All waits below are condition-based (expect(...) auto-retry, expect.poll, or
// waiting for a specific DOM/class change) rather than fixed waitForTimeout
// sleeps — Alpine's @click/@input handlers run synchronously, so most
// state mutations are already reflected by the time the triggering
// Playwright action's promise resolves; the remaining cases wait for the
// specific DOM signal (a class, a count, an attribute) that the next
// assertion actually depends on.

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = 'e2eba' + Date.now().toString(36);
const EMAIL = `${RUN}@example.test`;
const PASSWORD = 'e2e-pass-12345';

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });
    return stdout;
}

// A known-good single-container config (flex type, all style/advanced fields
// populated) — cloned into a fresh disposable page per run rather than relying
// on a hardcoded pre-existing page id.
const SCRATCH_CONFIG = {"version":"1.0","containers":[{"id":"c_1781861808579_lnub6","type":"container","style":{"border":{"type":"solid","color":"#e5e7eb","width":{"top":3,"left":3,"right":3,"bottom":3,"linked":true},"radius":{"bl":0,"br":0,"tl":0,"tr":0,"unit":"px","linked":true}},"shadow":{"x":0,"y":4,"blur":16,"color":"rgba(0,0,0,0.1)","inset":false,"spread":0,"enabled":false},"overlay":{"type":"color","color":"rgba(0,0,0,0.5)","enabled":false,"opacity":50,"gradient":{"type":"linear","angle":135,"stops":[{"color":"#000000","position":0},{"color":"#000000","position":100}]}},"background":{"type":"classic","color":"#ff0000","image":{"src":null,"size":"cover","repeat":"no-repeat","position":"center center","attachment":"scroll"},"video":{"url":null,"playOnMobile":false,"fallbackImage":null},"gradient":{"type":"linear","angle":135,"stops":[{"color":"#667eea","position":0},{"color":"#764ba2","position":100}]}},"borderHover":{"type":"none","color":"#e5e7eb","width":{"top":1,"left":1,"right":1,"bottom":1,"linked":true},"radius":{"bl":0,"br":0,"tl":0,"tr":0,"unit":"px","linked":true},"transitionDuration":300},"shadowHover":{"x":0,"y":4,"blur":16,"color":"rgba(0,0,0,0.1)","inset":false,"spread":0,"enabled":false},"globalColors":{"linkColor":null,"useBgLayer":false,"containerBg":null},"overlayHover":{"type":"color","color":"rgba(0,0,0,0.5)","enabled":false,"opacity":50,"gradient":{"type":"linear","angle":135,"stops":[{"color":"#000000","position":0},{"color":"#000000","position":100}]}},"shapeDividers":{"top":{"flip":false,"type":"none","color":"#ffffff","front":false,"width":100,"height":100},"bottom":{"flip":false,"type":"none","color":"#ffffff","front":false,"width":100,"height":100}},"backgroundHover":{"type":"classic","color":null,"image":{"src":null,"size":"cover","repeat":"no-repeat","position":"center center","attachment":"scroll"},"video":{"url":null,"playOnMobile":false,"fallbackImage":null},"gradient":{"type":"linear","angle":135,"stops":[{"color":"#667eea","position":0},{"color":"#764ba2","position":100}]}}},"layout":{"gap":{"col":20,"row":20,"unit":"px","linked":true},"wrap":true,"align":"stretch","width":{"unit":"%","value":100},"justify":"flex-start","gridCols":3,"direction":"row","minHeight":{"unit":"px","value":0},"gridColGap":null,"gridRowGap":null,"stretchRows":false,"contentWidth":"full","gridAutoFlow":"row","width_mobile":null,"width_tablet":null,"boxedMaxWidth":1200,"containerType":"grid","gridRowsCount":2,"gridAlignItems":"stretch","gridJustifyItems":"stretch","minHeight_mobile":null,"minHeight_tablet":null,"gridOverviewToggle":true},"advanced":{"cssId":null,"order":0,"margin":{"top":0,"left":0,"unit":"px","right":0,"bottom":0,"linked":false},"zIndex":0,"padding":{"top":40,"left":20,"unit":"px","right":20,"bottom":40,"linked":false},"cssClass":null,"flexSize":"default","overflow":"visible","position":"default","alignSelf":"auto","customCss":null,"particles":{"color":"#6366f1","speed":1,"density":80,"enabled":false},"transform":{"flipH":false,"flipV":false,"skewX":0,"skewY":0,"rotate":0,"scaleX":1,"scaleY":1,"offsetX":0,"offsetY":0,"rotateX":0,"rotateY":0},"flexCustom":{"grow":0,"basis":"auto","shrink":1},"hideMobile":false,"hideTablet":false,"responsive":{"hideMobile":false,"hideTablet":false,"hideDesktop":false},"blockReveal":{"type":"reveal-left","color":"#6366f1","enabled":false},"hideDesktop":false,"stickyOffset":0,"margin_mobile":null,"margin_tablet":null,"motionEffects":{"mouse":{"speed":1,"effect":"tilt","enabled":false},"scroll":{"speed":4,"enabled":false,"direction":"vertical","viewportEnd":100,"viewportStart":0},"sticky":"none","entrance":{"delay":0,"duration":1000,"animation":"none"}},"padding_mobile":null,"padding_tablet":null,"transformHover":{"flipH":false,"flipV":false,"skewX":0,"skewY":0,"rotate":0,"scaleX":1,"scaleY":1,"offsetX":0,"offsetY":0,"rotateX":0,"rotateY":0,"transitionDuration":300},"customAttributes":[],"conditionalDisplay":{"rules":[],"enabled":false}},"children":[]}]};

let PAGE_ID;

test.beforeAll(async () => {
    const configJson = JSON.stringify(SCRATCH_CONFIG).replace(/'/g, "\\'");
    const slug = `pw-builder-verify-${Date.now()}`;
    const stdout = await tinker(`
        $u = \\App\\Models\\User::create(['name' => '${RUN}', 'email' => '${EMAIL}', 'password' => \\Hash::make('${PASSWORD}')]);
        \\Spatie\\Permission\\Models\\Role::findOrCreate('admin', 'web'); $u->assignRole('admin');
        $p = \\App\\Models\\Page::create([
            'title' => 'PW-BUILDER-VERIFY-SCRATCH',
            'slug' => '${slug}',
            'content' => '',
            'config' => json_decode('${configJson}', true),
            'status' => 'draft',
        ]);
        echo $p->id;
    `);
    PAGE_ID = stdout.trim().match(/\d+/)[0];
});

test.afterAll(async () => {
    if (PAGE_ID) {
        await tinker(`\\App\\Models\\Page::find(${PAGE_ID})?->delete(); echo 'deleted';`);
    }
    await tinker(`\\App\\Models\\User::where('email', '${EMAIL}')->forceDelete(); echo 'cleaned';`);
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر «این دو تست رو بررسی کن»،
// ۲۰۲۶-۱۰-۲۰): این فایل هیچ‌وقت لاگین نمی‌کرد — از همون امنیتی‌سازیِ
// ۲۰۲۶-۱۰-۰۴ (`/builder/{page}` پشت middleware ['auth','admin'])، هر
// `gotoFresh()` بی‌صدا به `/login` ریدایرکت می‌شد و اولین
// `Alpine.$data(el)` روی یک `el` که اصلاً Alpine نداره («Cannot read
// properties of undefined (reading '_x_dataStack')») کرش می‌کرد — یعنی
// هر ۲۵ تستِ این فایل از ریشه fail می‌شدن، نه به‌خاطر یک رگرسیونِ واقعی
// در builder.
test.beforeEach(async ({ page }) => {
    await page.goto('/login');
    const form = page.locator('form').filter({ has: page.locator('input[type=password]') }).first();
    await form.locator('input[type=email]').fill(EMAIL);
    await form.locator('input[type=password]').fill(PASSWORD);
    await Promise.all([page.waitForURL((u) => !u.pathname.endsWith('/login')), form.locator('button[type=submit]').click()]);
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): این تابع فرض
// می‌کرد صفحه‌ی scratch مشترک هیچ‌وقت در DB تغییر نمی‌کنه (کامنت بالای
// فایل: «never persists config via the UI»)، ولی یک شبکه‌ی ایمنیِ واقعی و
// عمدی (`flushSaveBeacon()`، pagehide/visibilitychange، pagebuilder.js)
// هر config کثیف (isDirty) رو مستقیم با sendBeacon توی DB می‌نویسه — دقیقاً
// همون لحظه‌ای که Playwright بین تست‌ها صفحه رو می‌بنده/عوض می‌کنه. یعنی
// هر تستی که این صفحه‌ی مشترک رو کثیف می‌کرد (افزودن کانتینر، تکثیر، ...)
// بی‌صدا توی DB persist می‌شد و تست بعدی دیگه از SCRATCH_CONFIG اصلی شروع
// نمی‌کرد. رفع: دقیقاً همون الگوی resetPageConfig() در
// before-canvas-verification.spec.mjs — بعد از لود، config رو صریحاً به
// یک کپی تازه‌ی SCRATCH_CONFIG برمی‌گردونیم و isDirty رو false می‌کنیم.
async function gotoFresh(page) {
    await page.goto(`/builder/${PAGE_ID}?canvas=v1`, { waitUntil: 'networkidle', timeout: 15000 });
    await page.evaluate((fresh) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.config = fresh;
        data.selected = null;
        data.isDirty = false;
        // 🐛 رفع باگ واقعی (یافت‌شده با تست واقعی، ۲۰۲۶-۱۰-۲۰): جایگزینیِ
        // یکجای `data.config` یک آرایه‌ی تازه می‌سازه که به لطفِ
        // `:key="container.id"` (همون id قدیمی) باعث می‌شه x-for گره‌ی DOM
        // رو دوباره استفاده کنه، ولی `x-effect="applyCustomAttrs($el, node)"`
        // روی اون دیگه واقعاً دوباره اجرا نمی‌شه — تأیید مستقیم با/بدون این
        // خط. همون الگوی خودِ پروژه (renderGen++، چند جا در pagebuilder.js
        // برای «config یکجا جایگزین شد، remount کامل لازمه») اینجا هم لازمه.
        data.renderGen++;
    }, JSON.parse(JSON.stringify(SCRATCH_CONFIG)));
}

async function rootData(page) {
    return page.evaluate(() => {
        const el = [...document.querySelectorAll('[x-data]')]
            .find(e => e.getAttribute('x-data').includes('pageBuilder'));
        const d = window.Alpine.$data(el);
        return JSON.parse(JSON.stringify({ containers: d.config.containers, clipboard: d._clipboard }));
    });
}

async function containerCount(page) {
    return (await rootData(page)).containers.length;
}

// Selects the first top-level container and switches the left panel to its
// "edit" tab. The wrapper gaining .pb-selected and the sidebar tabs becoming
// visible are the real signals the rest of the test depends on — Alpine sets
// them synchronously inside the @click handler, so these resolve immediately
// once true rather than after a fixed delay.
async function selectFirstContainerAndOpenEdit(page) {
    const wrapper = page.locator('.pb-container-wrapper').first();
    await wrapper.click();
    await expect(wrapper).toHaveClass(/pb-selected/);
    await page.locator('#pb-tab-edit').click();
    await expect(page.locator('.pb-sidebar-tab').first()).toBeVisible();
}

async function openSidebarTab(page, label) {
    const tab = page.locator('.pb-sidebar-tab', { hasText: label });
    await tab.click();
    await expect(tab).toHaveClass(/active/);
}

// Accordion bodies are rendered via `<template x-if="activeSidebarSections.X">`
// — the body element doesn't exist in the DOM at all until expanded, so
// waiting for it to attach is a precise, real signal (not a guessed delay).
//
// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): این تابع بی‌قید‌و‌شرط
// کلیک می‌کرد — برای بخش‌هایی که از قبل باز بودن (دقیقاً همونی که کامنت
// پایین‌تر همین فایل هم می‌گه: «background» و چند بخش دیگه از قبل باز
// هستن)، این کلیک بسته‌اش می‌کرد، نه باز. حالا اول وضعیت فعلی رو چک می‌کنه.
async function openAccordion(page, label) {
    const body = accordionBodyFor(page, label);
    if (await body.isVisible().catch(() => false)) return;
    const header = page.locator('.pb-accordion-header', { hasText: label });
    await header.click();
    await expect(accordionBodyFor(page, label)).toBeVisible();
}

// Scoped accordion-body locator: several sections (e.g. "background") are open
// by default alongside whichever one a test opens, so plain `.pb-accordion-body`
// can resolve to more than one element. This walks to the specific body that
// immediately follows the given header, skipping the intervening <template> tag.
function accordionBodyFor(page, headerLabel) {
    const header = page.locator('.pb-accordion-header', { hasText: headerLabel });
    return header.locator('xpath=following-sibling::div[contains(@class,"pb-accordion-body")][1]');
}

// Exact match on a context menu item's inner label span (Phase 3.3 added
// "چسباندن استایل" alongside "چسباندن" — an item's full text also
// concatenates its shortcut hint, e.g. "چسباندنCtrl+V", and "چسباندن" is a
// genuine substring of "چسباندن استایل", so a plain hasText/text substring
// match on the whole item would ambiguously resolve to both).
// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر «این دو تست رو بررسی کن»،
// ۲۰۲۶-۱۰-۲۰): دکمه‌ی سراسریِ قدیمیِ «افزودن کانتینر» (`.pb-add-container-btn`)
// از UI کامل حذف شده — فقط یک قانون CSS مرده برایش باقی مانده
// (index.blade.php). افزودن کانتینرِ ریشه‌ی جدید الان یا با drag یک آیتم
// از پنل «عناصر» روی کانواس انجام می‌شود (addContainer() در pagebuilder.js،
// فقط از مسیر drop)، یا با همون جریان دو-مرحله‌ایِ drop-zone پایین کانواس
// (`.pb-empty-canvas-add` → نوع چیدمان → `.pb-chooser-preset`) که
// before-canvas-verification.spec.mjs هم استفاده می‌کند — این کمک‌تابع
// همون جریان واقعی و فعلی را شبیه‌سازی می‌کند.
async function addRootContainerViaDropzone(page, layoutLabel, presetId) {
    const zone = page.locator('#pb-canvas > .pb-empty-canvas.pb-between-containers').last();
    await zone.locator('.pb-empty-canvas-add').click();
    await zone.locator('.pb-layout-type-option', { hasText: layoutLabel }).click();
    await expect(zone.locator('.pb-chooser-preset').first()).toBeVisible();
    await zone.locator(`.pb-chooser-preset[data-preset-id="${presetId}"]`).click();
    const containers = (await rootData(page)).containers;
    const newId = containers[containers.length - 1].id;
    // dropZoneChooseFlexPreset()/dropZoneChooseGridPreset() auto-select the
    // new container ($nextTick(() => selectContainer(...))) — callers that
    // need a genuinely non-selected "at rest" state must deselect first.
    await page.evaluate(() => { Alpine.$data(document.querySelector('[x-data]')).selected = null; });
    return newId;
}

function menuItemByLabel(scope, label) {
    return scope.locator(`.pb-context-menu-item:has(.pb-context-menu-label:text-is("${label}"))`);
}

test('Phase 1.4 — structure preset assigns % widths to children', async ({ page }) => {
    await gotoFresh(page);
    const beforeN = await containerCount(page);

    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '33-66');
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    // 2 children rendered as nested .pb-container-wrapper elements is the real
    // signal that Alpine finished pushing the preset's children into the tree.
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);

    const after = await rootData(page);
    assert.equal(after.containers.length, beforeN + 1, 'expected one new top-level container');
    const created = after.containers[after.containers.length - 1];
    assert.equal(created.children.length, 2, 'expected 2 children from 33/66 preset');
    assert.equal(created.children[0].layout.width.value, 33.33);
    assert.equal(created.children[0].layout.width.unit, '%');
    assert.equal(created.children[1].layout.width.value, 66.67);
    assert.equal(created.children[1].layout.width.unit, '%');
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر «این دو تست رو بررسی کن»،
// ۲۰۲۶-۱۰-۲۰): از زمانی که این تست نوشته شده، مکانیزم مخفی/نمایان‌کردنِ
// `.pb-container-overlay` از toggleِ `display:none/flex` به
// `opacity:0/1` + `pointer-events:none/auto` عوض شده (برای transition
// نرم، index.blade.php) — `display` همیشه `flex` است، فقط opacity صفره.
// `pointer-events` باینریه (بدون transition)، پس چک قابل‌اعتمادتریه.
test('Phase 2.2 — element label hidden at rest, shown on hover/select', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const overlay = wrapper.locator('.pb-container-overlay').first();
    await expect(overlay).toHaveCSS('pointer-events', 'none');
    await wrapper.hover();
    await expect(overlay).toHaveCSS('pointer-events', 'auto');
});

// ============================================================
// PHASE 2 — canvas visuals (colors, labels, cursor, settings handle)
// ============================================================
// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): فرض اصلیِ (a)
// برعکسِ طراحیِ فعلی (و مطابق کامنت خودِ container-node.blade.php،
// عمداً) بود: `.pb-handle-chip` همیشه دقیقاً برای کانتینر مادر (depth-0)
// در DOM وجود دارد (فقط در حالت استراحت با pointer-events:none
// غیرقابل‌کلیکه، نه غایب) — این دستگیره‌ی مخصوص عمق تودرتو
// (`.pb-corner-settings`) است که اصلاً برای مادر رندر نمی‌شود، نه برعکس.
// ضمناً لیبلِ متنیِ قدیمیِ ذکرشده در کامنت پایین («also carries the
// element-type label») هم طبق کامنت خودِ کد («label removed») حذف شده.
test('Phase 2.3(a) — settings handle chip on the mother container is present but non-interactive at rest', async ({ page }) => {
    await gotoFresh(page);
    const mother = page.locator('.pb-container-wrapper').first();
    const chip = mother.locator('.pb-handle-chip');
    await expect(chip).toHaveCSS('pointer-events', 'none');
    await mother.hover();
    await expect(chip).toHaveCSS('pointer-events', 'auto');
});

test('Phase 2.3(b) — settings handle chip appears on hover for a nested container, hidden at rest', async ({ page }) => {
    await gotoFresh(page);

    // Create a real depth>0 container via the 50/50 preset.
    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '50-50');
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    // The preset button the mouse just clicked no longer exists — the new
    // children now occupy that screen position, so the cursor is still
    // physically resting over the first child's box, leaving it genuinely
    // :hover'd by the real cursor position. Move away first so "hidden at
    // rest" reflects an actually-unhovered state, not this artifact.
    await page.mouse.move(0, 0);

    const child = newWrapper.locator('.pb-container-wrapper').first();
    // 🐛 رفع باگ واقعی: نسخه‌ی فعلی برای کانتینرهای تودرتو (عمق>۰)
    // `.pb-handle-chip` (مخصوص عمق ۰) ندارد؛ معادلش `.pb-corner-settings`
    // است (یک مربع کوچیک درگ+تنظیمات، بدون آیکون/لیبل) — این یکی هنوز با
    // display:none/flex مخفی می‌شود (نه opacity)، پس toBeHidden/toBeVisible
    // درست کار می‌کند.
    const chip = child.locator('.pb-corner-settings');
    await expect(chip).toBeHidden();
    await child.hover();
    await expect(chip).toBeVisible();

    // Clicking the chip both selects the node and switches to the settings
    // ("ویرایش") tab — item 3's "opens its settings panel".
    await chip.click();
    await expect(child).toHaveClass(/pb-selected/);
    await expect(page.locator('#pb-tab-edit')).toHaveClass(/active/);
});

// Definition-of-done spec (c): a non-selected, non-hovered container never
// shows a solid, saturated-colored border — only ever transparent (mother,
// or a non-empty nested column) or a faint gray DASHED hint (an empty
// nested column) — never the mother's own #2084ff.
//
// 🐛 رفع ۲ باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰):
// ۱) این تست روی کانتینر مادرِ fixture مشترکِ همین فایل (SCRATCH_CONFIG)
//    چک می‌کرد، ولی خودِ آن fixture عمداً یک حاشیه‌ی واقعی و solid دارد
//    (`border.type:'solid', color:'#e5e7eb', width:3px` — برای تست‌های
//    دیگرِ همین فایل مثل Phase 6.4 که به یک حاشیه‌ی از قبل موجود نیاز
//    دارن)، نه یک کانتینر واقعاً «بدون حاشیه». رفع: یک کانتینر تازه با
//    تنظیمات پیش‌فرض واقعی (`border.type:'none'`، طبق defaultContainer()
//    در pagebuilder.js) ساخته می‌شود.
// ۲) حتی با کانتینرِ تازه، چکِ قدیمی (فقط style+color) باز هم اشتباهاً
//    fail می‌شد — چون Tailwind preflight (`*,::before,::after{border-
//    width:0;border-style:solid;border-color:#e5e7eb}`) این style/color
//    رو به‌صورت یک reset سراسری روی **همه‌ی** المان‌ها می‌گذاره، صرف‌نظر
//    از اینکه حاشیه‌ی واقعی تنظیم شده باشه یا نه. با width:0px، این
//    حاشیه اصلاً دیده نمی‌شه — تأیید مستقیم با بازرسی document.styleSheets.
//    چک درست باید width رو هم در نظر بگیره.
test('Phase 2.1 — non-selected containers show no solid colored border at rest', async ({ page }) => {
    await gotoFresh(page);

    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '50-50');
    const mother = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    const motherStyle = await mother.evaluate(el => {
        const cs = getComputedStyle(el);
        return { style: cs.borderTopStyle, color: cs.borderTopColor, width: cs.borderTopWidth };
    });
    console.log(`[Phase2.1] mother border at rest: ${JSON.stringify(motherStyle)}`);
    assert.ok(
        motherStyle.width === '0px' || motherStyle.color === 'rgba(0, 0, 0, 0)' || motherStyle.style !== 'solid',
        'mother container must not show a solid, colored border at rest'
    );

    const newWrapper = mother;
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    // See Phase 2.3(b)'s comment: the click leaves the cursor genuinely
    // :hover'd over the first child's new position, which would falsely
    // read as a hover-state border here.
    await page.mouse.move(0, 0);
    const child = newWrapper.locator('.pb-container-wrapper').first();
    const childStyle = await child.evaluate(el => {
        const cs = getComputedStyle(el);
        return { style: cs.borderTopStyle, color: cs.borderTopColor, width: cs.borderTopWidth };
    });
    console.log(`[Phase2.1] nested empty child border at rest: ${JSON.stringify(childStyle)}`);
    assert.ok(
        childStyle.width === '0px' || childStyle.style !== 'solid',
        'nested column must not show a SOLID border at rest'
    );
    assert.notEqual(childStyle.color, 'rgb(32, 132, 255)', 'nested column must never use the mother\'s #2084ff');
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): از زمانی که
// این تست نوشته شده، یک منوی زمینه‌ی دومِ مخصوص ویجت‌ها
// (`x-show="widgetContextMenu.show"`) هم با همون کلاس `.pb-context-menu`
// اضافه شده — یعنی `page.locator('.pb-context-menu')` همیشه به ۲ المان
// resolve می‌شه (strict mode violation)، حتی وقتی فقط یکیشون واقعاً
// نمایان است. فیلتر `:visible` دقیقاً همونی رو که راست‌کلیک روی یک
// کانتینر واقعاً باز می‌کنه برمی‌گردونه.
test('Phase 3.1 — context menu closes on outside-click and Escape', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const menu = page.locator('.pb-context-menu:visible');

    await wrapper.click({ button: 'right' });
    await expect(menu).toBeVisible();

    await page.mouse.click(5, 5); // outside click
    await expect(menu).toBeHidden();

    await wrapper.click({ button: 'right' });
    await expect(menu).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
});

test('Phase 3.2 — Paste disabled until Copy; Paste != Duplicate', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    // See Phase 3.1's comment on the :visible filter (widgetContextMenu
    // ambiguity).
    const menu = page.locator('.pb-context-menu:visible');

    // 1) Paste is disabled with empty clipboard, and a forced click is a no-op
    await wrapper.click({ button: 'right' });
    const pasteItem = menuItemByLabel(menu, 'چسباندن');
    await expect(pasteItem).toHaveClass(/disabled/);
    const n0 = await containerCount(page);
    // dispatchEvent('click') resolves only after Alpine's synchronous handler
    // has run, so the guard's no-op is already reflected — no extra wait needed.
    await pasteItem.dispatchEvent('click'); // bypass pointer-events:none, hit the JS guard directly
    assert.equal(await containerCount(page), n0, 'paste with empty clipboard must not mutate the tree');
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();

    // 2) Duplicate clones the right-clicked node in place
    const before = await rootData(page);
    const targetId = before.containers[0].id;
    await wrapper.click({ button: 'right' });
    await menu.locator('.pb-context-menu-item', { hasText: 'تکثیر' }).click();
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(n0 + 1);
    const afterDup = await rootData(page);
    assert.equal(afterDup.containers.length, n0 + 1, 'duplicate should add exactly one container');
    assert.equal(afterDup.containers[0].id, targetId, 'original stays at index 0');
    assert.notEqual(afterDup.containers[1].id, targetId, 'clone must have a regenerated id');

    // 3) Copy then Paste: clipboard gets populated, paste becomes enabled, inserts clipboard content
    await wrapper.click({ button: 'right' });
    // 🐛 رفع باگ واقعی: «کپی استایل» هم بعداً اضافه شده (مثل «چسباندن
    // استایل»، طبق کامنت menuItemByLabel بالاتر همین فایل) — «کپی» substring
    // هر دو رو می‌گرفت (strict mode violation)؛ تطابق دقیق لازمه.
    await menuItemByLabel(menu, 'کپی').click();
    await expect.poll(async () => (await rootData(page)).clipboard).not.toBeNull();
    const clipboardState = (await rootData(page)).clipboard;
    assert.equal(clipboardState.id, targetId, 'clipboard should hold the copied container (pre-regeneration)');

    await wrapper.click({ button: 'right' });
    const pasteItem2 = menuItemByLabel(menu, 'چسباندن');
    await expect(pasteItem2).not.toHaveClass(/disabled/);
    await pasteItem2.click();
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(n0 + 2);
    const afterPaste = await rootData(page);
    assert.equal(afterPaste.containers.length, n0 + 2, 'paste should add exactly one more container');
});

test('Phase 4.2 — link toggle mirrors one side to all four; unlink lets them diverge', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    // layoutAdvanced accordion is open by default; padding is .pb-4-grid index 1
    // (margin=0, padding=1). Selected by the shared .pb-link-btn class, not by
    // title text — Phase 4.2 gives the button two state-dependent tooltips
    // ("اتصال مقادیر" / "جدا کردن مقادیر") instead of one static title, so a
    // single fixed title string no longer identifies it.
    const linkBtn = page.locator('.pb-accordion-body .pb-link-btn').nth(1);
    const grid = page.locator('.pb-accordion-body .pb-4-grid').nth(1);
    const inputs = grid.locator('input');

    // ensure linked = true
    const data0 = await rootData(page);
    if (!data0.containers[0].advanced.padding.linked) await linkBtn.click();
    await inputs.nth(0).fill('10');
    await inputs.nth(0).dispatchEvent('input');
    // waiting for the mirrored side to pick up the value is the real signal
    // that Alpine's watch-driven mirroring has run.
    await expect(inputs.nth(1)).toHaveValue('10');
    const linkedVals = await Promise.all([0, 1, 2, 3].map(i => inputs.nth(i).inputValue()));
    assert.deepEqual(linkedVals, ['10', '10', '10', '10'], 'all four sides should mirror when linked');

    // unlink and diverge
    await linkBtn.click();
    await inputs.nth(3).fill('20'); // left = index 3 (بالا/راست/پایین/چپ)
    await inputs.nth(3).dispatchEvent('input');
    await expect(inputs.nth(3)).toHaveValue('20');
    const unlinkedVals = await Promise.all([0, 1, 2, 3].map(i => inputs.nth(i).inputValue()));
    assert.equal(unlinkedVals[0], '10', 'top untouched by the unlinked edit');
    assert.equal(unlinkedVals[3], '20', 'only left changed');
});

test('Phase 4.3 — changing unit selector does not convert the numeric value', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    const unitSelect = page.locator('.pb-accordion-body select.pb-select').nth(1); // padding unit
    const grid = page.locator('.pb-accordion-body .pb-4-grid').nth(1);
    const topInput = grid.locator('input').nth(0);

    const before = await topInput.inputValue(); // default padding.top = 40
    await unitSelect.selectOption('em');
    // toHaveValue polls, so this proves the value is (and stays) unchanged
    // rather than just sampling once after an arbitrary delay.
    await expect(topInput).toHaveValue(before);
});

// 🐛 رفع ۲ باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰):
// ۱) آکاردئون «طرح‌بندی پیشرفته» از قبل باز نیست (فقط با کلیک باز می‌شه،
//    طبق openAccordion() بالاتر همین فایل) — این تست هیچ‌وقت بازش نمی‌کرد.
// ۲) سوییچر قدیمیِ flat سه‌دکمه‌ای (`.pb-bp-switcher`) از UI کامل حذف
//    شده (فقط یک قانون CSS مرده ازش باقی مونده) — جایگزینش یک دراپ‌داون
//    کوچیک (`.pb-bp-dropdown`) است که روی همون state سراسریِ activeBreakpoint
//    کار می‌کنه (دقیقاً همون چیزی که سوییچر بالای کل کانواس هم تغییر می‌ده).
test('Phase 5.3 — per-device padding: mobile edit does not affect desktop, and persists', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    // toggleSection('layoutAdvanced') via UI click risked a Persian
    // ZWNJ/text mismatch against the accordion header's exact label; setting
    // the same Alpine state it toggles directly is equally real and robust.
    await page.evaluate(() => { Alpine.$data(document.querySelector('[x-data]')).activeSidebarSections.layoutAdvanced = true; });
    const paddingField = page.locator('.pb-accordion-body .pb-field', { has: page.locator('label', { hasText: 'فاصله داخلی' }) });
    const grid = paddingField.locator('.pb-4-grid');
    const bpDropdownBtn = paddingField.locator('.pb-bp-dropdown-btn');
    const topInput = grid.locator('input').nth(0);

    const desktopBefore = await topInput.inputValue();
    await bpDropdownBtn.click();
    await paddingField.locator('.pb-bp-dropdown-menu button[title="موبایل"]').click();
    await expect(bpDropdownBtn).toHaveAttribute('title', 'موبایل');
    await topInput.fill('91');
    await topInput.dispatchEvent('input');
    await expect(topInput).toHaveValue('91');

    await bpDropdownBtn.click();
    await paddingField.locator('.pb-bp-dropdown-menu button[title="دسکتاپ"]').click();
    await expect(bpDropdownBtn).toHaveAttribute('title', 'دسکتاپ');
    const desktopAfter = await topInput.inputValue();
    assert.equal(desktopAfter, desktopBefore, 'desktop value must be unaffected by mobile edit');

    await bpDropdownBtn.click();
    await paddingField.locator('.pb-bp-dropdown-menu button[title="موبایل"]').click();
    await expect(bpDropdownBtn).toHaveAttribute('title', 'موبایل');
    await expect(topInput).toHaveValue('91');
});

// Definition-of-done spec (c): the PUBLIC frontend render — not the editor —
// must emit a mobile-only padding value inside the correct @media query.
// Uses its own disposable page (not the shared PAGE_ID fixture) since it
// needs a specific advanced.padding/padding_mobile shape the SCRATCH_CONFIG
// baseline doesn't have, and visits the real public URL a site visitor
// would see, not the editor.
test('Phase 5.4(c) — frontend style output for mobile-only padding lands inside a max-width:767px media query', async ({ page }) => {
    const config = JSON.parse(JSON.stringify(SCRATCH_CONFIG));
    const container = config.containers[0];
    const containerId = container.id;
    // Phase 4 default shape: desktop padding empty, only the mobile
    // override actually set.
    container.advanced.padding = { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
    container.advanced.padding_mobile = { top: '55', right: '', bottom: '', left: '', unit: 'px', linked: true };

    const configJson = JSON.stringify(config).replace(/'/g, "\\'");
    const slug = `pw-builder-verify-mobile-${Date.now()}`;
    const stdout = await tinker(`
        $p = \\App\\Models\\Page::create([
            'title' => 'PW-BUILDER-VERIFY-MOBILE-PADDING',
            'slug' => '${slug}',
            'content' => '',
            'config' => json_decode('${configJson}', true),
            'status' => 'draft',
        ]);
        echo $p->id;
    `);
    const disposablePageId = stdout.trim().match(/\d+/)[0];

    try {
        const response = await page.goto(`/page/${slug}`, { waitUntil: 'networkidle', timeout: 15000 });
        expect(response.status()).toBe(200);
        const html = await page.content();

        // padding-top:55px must appear specifically INSIDE the mobile
        // @media block for this container's own data-container-id — not
        // just anywhere on the page (e.g. leaked into the desktop inline
        // style, which would mean the cascade/scoping is wrong).
        const mediaRe = new RegExp(
            `@media \\(max-width:767px\\)\\{\\[data-container-id="${containerId}"\\]\\{[^}]*padding-top:55px[^}]*\\}\\}`
        );
        console.log(`[5.4c] media query present: ${mediaRe.test(html)}`);
        expect(html).toMatch(mediaRe);

        // And NOT present in the container's own desktop inline style.
        const inlineStyleMatch = html.match(new RegExp(`data-container-id="${containerId}"[^>]*style="([^"]*)"`));
        console.log(`[5.4c] desktop inline style: ${inlineStyleMatch ? inlineStyleMatch[1] : '(not found)'}`);
        if (inlineStyleMatch) {
            expect(inlineStyleMatch[1]).not.toContain('padding-top:55px');
        }
    } finally {
        await tinker(`\\App\\Models\\Page::find(${disposablePageId})?->delete(); echo 'deleted';`);
    }
});

test('Phase 6.5a — shape divider top/bottom position mapping is correct (not swapped)', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'استایل');
    await openAccordion(page, 'جدا کننده');
    const dividerBody = accordionBodyFor(page, 'جدا کننده');
    const dividerHtml = page.locator('.pb-container-wrapper').first().locator('[x-html]').first();

    // dividerTab defaults to 'top'; pick shape index 1 ('wave', index 0 is 'none')
    const shapeGrid = dividerBody.locator('div[style*="grid-template-columns"]').first();
    await shapeGrid.locator('button').nth(1).click();
    await expect.poll(() => dividerHtml.innerHTML()).toMatch(/top:\s*0/);
    const topHtml = await dividerHtml.innerHTML();
    assert.doesNotMatch(topHtml, /bottom:\s*0/, 'top divider should not render with bottom:0');

    // switch to bottom tab, pick a shape there too
    await dividerBody.locator('button', { hasText: 'پایین' }).click();
    await shapeGrid.locator('button').nth(1).click();
    await expect.poll(() => dividerHtml.innerHTML()).toMatch(/bottom:\s*0/);
});

// Phase 7.2b — rewritten for the icon toggle BUTTONS this phase replaced the
// checkbox-slider control with (fa-left-right / fa-up-down, per the plan);
// the old test's xpath targeted the now-removed label.pb-toggle structure.
test('Phase 7.2b — flip H/V toggle buttons exist and apply scaleX(-1)/scaleY(-1)', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    await openAccordion(page, 'تبدیل');

    const inner = page.locator('.pb-container-wrapper').first().locator('.pb-container-inner').first();
    const before = await inner.evaluate(el => el.style.transform || '');
    assert.doesNotMatch(before, /scaleX|scaleY/, 'no flip transform should be applied initially');

    const flipHBtn = page.locator('button[title="برگردان افقی"]');
    const flipVBtn = page.locator('button[title="برگردان عمودی"]');
    await expect(flipHBtn.locator('i.fa-left-right')).toBeAttached();
    await expect(flipVBtn.locator('i.fa-up-down')).toBeAttached();

    await flipHBtn.click();
    await expect(inner).toHaveAttribute('style', /scaleX\(-1\)/);
    await expect(flipHBtn).toHaveClass(/active/);

    await flipVBtn.click();
    await expect(inner).toHaveAttribute('style', /scaleY\(-1\)/);
    await expect(flipVBtn).toHaveClass(/active/);

    // Toggleable off (per the plan: "Toggleable off").
    await flipHBtn.click();
    await expect(inner).not.toHaveAttribute('style', /scaleX\(-1\)/);
    await expect(flipHBtn).not.toHaveClass(/active/);
});

// Phase 7.2a — closed-by-default, pencil-click expand, one row at a time.
test('Phase 7.2a — transform row is collapsed by default and expands on pencil click', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    await openAccordion(page, 'تبدیل');
    const body = accordionBodyFor(page, 'تبدیل');

    // Collapsed by default: none of the rotate/skew/scale/offset inputs exist in the DOM yet.
    await expect(body.locator('input[type=number]')).toHaveCount(0);

    const rotatePencil = body.locator('button[title="ویرایش چرخش"]');
    await rotatePencil.click();
    await expect(body.locator('input[type=number]')).toHaveCount(3); // rotate, rotateX, rotateY

    // Opening a different row's pencil closes the first (single transformRowOpen value).
    const skewPencil = body.locator('button[title="ویرایش انحراف"]');
    await skewPencil.click();
    await expect(body.locator('input[type=number]')).toHaveCount(2); // skewX, skewY only

    // Clicking the same pencil again collapses it back to zero.
    await skewPencil.click();
    await expect(body.locator('input[type=number]')).toHaveCount(0);
});

// Phase 7.3 — custom attributes textarea: "key|value" per line, key used
// verbatim (no auto "data-" prefix) as the rendered attribute on the
// container's own DOM node.
test('Phase 7.3 — custom attribute "data-test|hello" renders as data-test="hello" on the container', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    await openAccordion(page, 'دلخواه');
    const body = accordionBodyFor(page, 'دلخواه');

    const textarea = body.locator('textarea');
    await textarea.fill('data-test|hello');
    await textarea.dispatchEvent('input');

    const inner = page.locator('.pb-container-wrapper').first().locator('.pb-container-inner').first();
    await expect(inner).toHaveAttribute('data-test', 'hello');
});

test('Phase 7.4a — particles layer is a descendant of its own container, not page/body level', async ({ page }) => {
    await gotoFresh(page);
    const data0 = await rootData(page);
    const containerId = data0.containers[0].id;

    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    await openAccordion(page, 'ذرات'); // label has a ZWNJ in "پس‌زمینه"; match the unambiguous prefix
    // .pb-toggle input is opacity:0/width:0/height:0 — click the visible slider instead
    const enableSlider = accordionBodyFor(page, 'ذرات').locator('.pb-toggle-slider').first();
    await enableSlider.click();

    const particlesElId = 'particles-' + containerId;
    // tsParticles injects a <canvas> once it finishes loading (debounced +
    // async) — waiting for that canvas is the real completion signal, not a
    // guessed "debounce + load time" duration.
    await expect(page.locator(`#${particlesElId} canvas`)).toBeAttached({ timeout: 5000 });

    const count = await page.locator(`#${particlesElId}`).count();
    assert.equal(count, 1, 'expected exactly one particles layer element for this container');

    const isDescendant = await page.evaluate((id) => {
        const wrapper = document.querySelector(`.pb-container-wrapper[data-container-id="${id}"]`);
        const particlesEl = document.getElementById('particles-' + id);
        return !!(wrapper && particlesEl && wrapper.contains(particlesEl));
    }, containerId);
    assert.equal(isDescendant, true, 'particles element must be inside its own container wrapper');

    const isBodyDirectChild = await page.evaluate((id) => {
        const particlesEl = document.getElementById('particles-' + id);
        return particlesEl ? particlesEl.parentElement === document.body : false;
    }, containerId);
    assert.equal(isBodyDirectChild, false, 'particles element must NOT be attached directly to <body>');

    // tsParticles itself injects a <canvas> — confirm that canvas also lands inside the container
    await page.evaluate((id) => {
        const wrapper = document.querySelector(`.pb-container-wrapper[data-container-id="${id}"]`);
        const canvas = document.querySelector(`#particles-${id} canvas`);
        return !!(wrapper && canvas && wrapper.contains(canvas));
    }, containerId);
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): فیلد رنگ حاشیه
// از یک `.pb-color-row input[type=text]` ساده به یک دکمه‌ی سواچ
// (`.pb-color-preview`) تغییر کرده که یک color-picker سراسریِ popup
// (`.pb-color-picker`، یک نمونه‌ی مشترک برای کل صفحه، نه داخل خودِ
// accordion) باز می‌کنه — هگز از `.pb-cp-hex-input` با blur/Enter اعمال
// می‌شه (نه @input زنده).
test('Phase 6.4 — border renders with box-sizing:border-box and correct sides/color', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'استایل');
    await openAccordion(page, 'حاشیه');
    // "background" section is open by default too, so scope strictly to the border body
    const borderBody = accordionBodyFor(page, 'حاشیه');

    const typeSelect = borderBody.locator('select.pb-select').first();
    await typeSelect.selectOption('solid');

    await borderBody.locator('.pb-color-preview').first().click();
    const hexInput = page.locator('.pb-color-picker .pb-cp-hex-input');
    await expect(hexInput).toBeVisible();
    await hexInput.fill('ff0000');
    await hexInput.press('Enter');
    await page.keyboard.press('Escape');

    // width.linked is true by default on a fresh container -> setting "top" mirrors all sides
    const widthInputs = borderBody.locator('.pb-4-grid').first().locator('input');
    await widthInputs.nth(0).fill('3');
    await widthInputs.nth(0).dispatchEvent('input');

    const inner = page.locator('.pb-container-wrapper').first().locator('.pb-container-inner').first();
    // computed border-top-width settling to 3px is the real signal that the
    // reactive style re-render (type + color + all four widths) has finished.
    await expect(inner).toHaveCSS('border-top-width', '3px');
    const style = await inner.evaluate(el => {
        const c = getComputedStyle(el);
        return {
            boxSizing: c.boxSizing,
            top: c.borderTopWidth, right: c.borderRightWidth, bottom: c.borderBottomWidth, left: c.borderLeftWidth,
            topStyle: c.borderTopStyle,
            color: c.borderTopColor,
        };
    });
    assert.equal(style.boxSizing, 'border-box', 'container must be box-sizing:border-box');
    assert.equal(style.top, '3px'); assert.equal(style.right, '3px');
    assert.equal(style.bottom, '3px'); assert.equal(style.left, '3px');
    assert.equal(style.topStyle, 'solid');
    assert.equal(style.color, 'rgb(255, 0, 0)');
});

// Definition-of-done spec (b): every choice in the shape-divider grid is
// toggleable — clicking the currently-selected shape deselects it back to
// 'none', rather than being permanently stuck once chosen (BUILDER-AUDIT.md
// 6.5b, "the biggest problem": selection could never be cleared).
test('Phase 6.5(b) — clicking an already-selected shape divider deselects it back to none', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'استایل');
    await openAccordion(page, 'جدا کننده');
    const dividerBody = accordionBodyFor(page, 'جدا کننده');
    const shapeGrid = dividerBody.locator('div[style*="grid-template-columns"]').first();

    // Index 0 is "none"; index 1 is the first real shape.
    await shapeGrid.locator('button').nth(1).click();
    let type = (await rootData(page)).containers[0].style.shapeDividers.top.type;
    console.log(`[6.5b] shape type after first click: ${type}`);
    expect(type).not.toBe('none');

    // Clicking the SAME shape again must deselect it, not re-select it.
    await shapeGrid.locator('button').nth(1).click();
    type = (await rootData(page)).containers[0].style.shapeDividers.top.type;
    console.log(`[6.5b] shape type after clicking the same shape again: ${type}`);
    expect(type).toBe('none');
});

// Definition-of-done spec (d): "فضابندی بین فرزندان" (gap) belongs only in
// the Layout tab — confirms no duplicate gap control exists in the Style
// tab's DOM (Phase 6.7). Unlike padding/margin (Phase 4, which deliberately
// kept both a Style-tab and an Advanced-tab copy working), gap has never had
// a second copy anywhere in this codebase — this test locks that in.
test('Phase 6.7(d) — gap control exists only in the Layout tab, absent from the Style tab DOM', async ({ page }) => {
    await gotoFresh(page);
    // The gap control only renders for flex containers (it's hidden behind
    // `x-if="selected.layout.containerType !== 'grid'"` — gap doesn't apply
    // to a grid, which uses gridColGap/gridRowGap instead), and the shared
    // fixture's own container is a grid — add a plain flex container instead.
    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '50-50');
    await page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`).click();
    await page.locator('#pb-tab-edit').click();

    // Counts LIVE (rendered) elements only, via the real DOM tree — NOT via
    // page.content()'s serialized HTML, which also includes the raw,
    // unprocessed markup still sitting inside every inert <template x-if="...">
    // tag regardless of which branch is currently active (that's how Alpine's
    // x-if works: the <template> itself always stays in the document, only
    // its rendered clone toggles), so a plain string search over
    // page.content() would "find" the Layout tab's markup even while the
    // Style tab is showing. document.querySelectorAll('*') correctly does
    // NOT descend into <template> contents, so this only sees what's
    // actually rendered. Also side-steps Alpine directive modifiers
    // (x-model.number) being part of the literal attribute NAME, which a
    // plain CSS attribute-value selector can't match across every modifier
    // combination used in this codebase.
    //
    // 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): gap از دسترسی
    // مستقیم `selected.layout.gap.X` به getResponsiveField/setResponsiveField(selected,
    // 'layout.gap') تغییر کرده (طبق قانون فیلد ریسپانسیو، RULES.md ۲.۱) —
    // رشته‌ی لیترال «selected.layout.gap.» دیگه هیچ‌جا وجود نداره؛ «layout.gap»
    // (بدون پیشوند/نقطه‌ی انتهایی) هم فراخوانی قدیمی هم جدید رو می‌گیره.
    const countGapBoundElements = () => page.evaluate(() => {
        return Array.from(document.querySelectorAll('*')).filter(el =>
            Array.from(el.attributes).some(attr => attr.value.includes('layout.gap'))
        ).length;
    });

    const layoutTab = page.locator('.pb-sidebar-tab').nth(0); // always first/leftmost
    await layoutTab.click();
    await expect(layoutTab).toHaveClass(/active/);
    // Gap lives inside the "items" accordion ("موارد")، which is collapsed
    // by default (toggleSection('items') in index.blade.php) — must be
    // expanded before its fields exist in the DOM at all.
    await page.evaluate(() => { Alpine.$data(document.querySelector('[x-data]')).activeSidebarSections.items = true; });
    const gapInLayout = await countGapBoundElements();
    console.log(`[6.7d] rendered gap-bound elements with Layout tab active: ${gapInLayout}`);
    expect(gapInLayout).toBeGreaterThan(0);

    // Style tab: gap control absent from the DOM entirely, not just hidden
    // (x-if unmounts the whole Layout-tab block when activeTab !== 'layout').
    await openSidebarTab(page, 'استایل');
    const gapInStyle = await countGapBoundElements();
    console.log(`[6.7d] rendered gap-bound elements with Style tab active: ${gapInStyle}`);
    expect(gapInStyle).toBe(0);
});

// Rewritten for Phase 2's explicit cursor contract (supersedes the pre-Phase-2
// audit finding of cursor:grab): the settings/drag handle is cursor:move, not
// grab or pointer.
//
// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): طبق همون رفعِ
// Phase 2.3(a)، `.pb-drag-handle` (داخل `.pb-handle-chip`) روی مادر عمداً
// همیشه در DOM وجود دارد (count=0 فرض اشتباهی بود)، فقط در حالت استراحت
// غیرقابل‌کلیکه. نسخه‌ی مخصوص عمق تودرتو هم `.pb-corner-settings`ه، نه
// `.pb-handle-chip`.
test('Phase 2.4 — cursor:pointer only on interactive affordances; drag handle is cursor:move', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const wrapperCursor = await wrapper.evaluate(el => getComputedStyle(el).cursor);
    assert.notEqual(wrapperCursor, 'pointer', 'generic wrapper area should not be cursor:pointer');
    const motherHandle = wrapper.locator('.pb-drag-handle');
    await expect(motherHandle).toHaveCount(1);
    const motherHandleCursor = await motherHandle.evaluate(el => getComputedStyle(el).cursor);
    assert.equal(motherHandleCursor, 'move', 'mother drag handle should be cursor:move');

    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '50-50');
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    const handle = newWrapper.locator('.pb-container-wrapper').first().locator('.pb-corner-settings');
    const handleCursor = await handle.evaluate(el => getComputedStyle(el).cursor);
    assert.equal(handleCursor, 'move', 'nested drag handle should be cursor:move');
});

// 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): هدفِ «تکثیر»
// این تست یک کانتینر تودرتو (depth>0) است، ولی `.pb-overlay-btn` فقط
// داخل `.pb-container-overlay` وجود دارد که `x-if="depth === 0"` است —
// یعنی هیچ‌وقت برای یک فرزند وجود نداشته (نه الان، نه قبلاً). راه واقعیِ
// تکثیرِ یک کانتینر تودرتو منوی راست‌کلیک است (دقیقاً همون مکانیزم Phase
// 3.2، که روی هر عمقی کار می‌کنه چون openContextMenu() خودِ wrapper
// بیرونی رو می‌گیره، نه چیزی مخصوص depth-0).
test('Phase 3.5 — duplicate clone is axis-aligned with source and inherits identical settings', async ({ page }) => {
    await gotoFresh(page);
    // Anchor on id, not `.last()` — see Phase 1.4 for why a positional
    // locator drifts once children (also .pb-container-wrapper) exist.
    const newId = await addRootContainerViaDropzone(page, 'فلکس باکس', '50-50'); // row direction
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);

    const data0 = await rootData(page);
    const parent = data0.containers.find(c => c.id === newId);
    const child0Id = parent.children[0].id;
    const child0Snapshot = JSON.parse(JSON.stringify(parent.children[0]));
    delete child0Snapshot.id;

    const child0Wrapper = page.locator(`.pb-container-wrapper[data-container-id="${child0Id}"]`);
    await child0Wrapper.click({ button: 'right' });
    const menu = page.locator('.pb-context-menu:visible');
    await menu.locator('.pb-context-menu-item', { hasText: 'تکثیر' }).click();
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(3);

    const data1 = await rootData(page);
    const parentAfter = data1.containers.find(c => c.id === parent.id);
    assert.equal(parentAfter.children.length, 3, 'expected one clone added among the 2 preset children');
    const clone = parentAfter.children[1]; // spliced at idx+1
    const cloneSnapshot = JSON.parse(JSON.stringify(clone));
    delete cloneSnapshot.id;
    // 🐛 رفع باگ واقعی (یافت‌شده با گزارش کاربر، ۲۰۲۶-۱۰-۲۰): duplicateContainer()
    // عمداً عرض همه‌ی فرزندهای یک ردیفِ flex رو بعد از تکثیر دوباره توزیع
    // می‌کنه (100/N%، pagebuilder.js) تا سه ستون همچنان کل عرض رو پر کنن —
    // این یک فیچر واقعی و دیده‌بانی‌شده‌ست (مثل المنتور)، نه باگ؛ پس width/
    // flexGrow رو جدا از بقیه‌ی layout چک می‌کنیم.
    const { width: cloneWidth, flexGrow: cloneFlexGrow, ...cloneLayoutRest } = cloneSnapshot.layout;
    const { width: srcWidth, flexGrow: srcFlexGrow, ...srcLayoutRest } = child0Snapshot.layout;
    assert.deepEqual(cloneLayoutRest, srcLayoutRest, 'clone layout (minus the deliberately-rebalanced width) must match source');
    assert.ok(Math.abs(cloneWidth.value - 100 / 3) < 0.1, 'clone width should be rebalanced to ~33.33% among 3 siblings');
    assert.deepEqual(cloneSnapshot.style, child0Snapshot.style, 'clone style must match source');
    assert.deepEqual(cloneSnapshot.advanced, child0Snapshot.advanced, 'clone advanced settings must match source');

    const cloneWrapper = page.locator(`.pb-container-wrapper[data-container-id="${clone.id}"]`);
    const srcBox = await child0Wrapper.boundingBox();
    const cloneBox = await cloneWrapper.boundingBox();
    assert.ok(srcBox && cloneBox, 'both boxes must be measurable');
    const topDiff = Math.abs(srcBox.y - cloneBox.y); // boundingBox() returns {x,y,width,height}, not {top,left}
    const heightDiff = Math.abs(srcBox.height - cloneBox.height);
    assert.ok(topDiff <= 1, `expected same top (row direction), diff=${topDiff}`);
    assert.ok(heightDiff <= 1, `expected same height (row direction), diff=${heightDiff}`);
});
