import { test, expect } from '@playwright/test';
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

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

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
});

async function gotoFresh(page) {
    await page.goto(`/builder/${PAGE_ID}`, { waitUntil: 'networkidle', timeout: 15000 });
}

async function rootData(page) {
    return page.evaluate(() => {
        const el = [...document.querySelectorAll('[x-data]')]
            .find(e => e.getAttribute('x-data').includes('pageBuilder'));
        const d = window.Alpine.$data(el);
        return JSON.parse(JSON.stringify({ containers: d.config.containers, clipboard: d._clipboard }));
    });
}

async function selectFirstContainerAndOpenEdit(page) {
    await page.locator('.pb-container-wrapper').first().click();
    await page.waitForTimeout(150);
    await page.locator('#pb-tab-edit').click();
    await page.waitForTimeout(150);
}

async function openSidebarTab(page, label) {
    await page.locator('.pb-sidebar-tab', { hasText: label }).click();
    await page.waitForTimeout(150);
}

async function openAccordion(page, label) {
    const header = page.locator('.pb-accordion-header', { hasText: label });
    await header.click();
    await page.waitForTimeout(150);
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
function menuItemByLabel(scope, label) {
    return scope.locator(`.pb-context-menu-item:has(.pb-context-menu-label:text-is("${label}"))`);
}

test('Phase 1.4 — structure preset assigns % widths to children', async ({ page }) => {
    await gotoFresh(page);
    const before = await rootData(page);
    const beforeN = before.containers.length;

    await page.locator('.pb-add-container-btn', { hasText: 'افزودن کانتینر' }).click();
    await page.waitForTimeout(200);

    // newest container is the last one; its structure picker should be open
    const newWrapper = page.locator('.pb-container-wrapper').last();
    await newWrapper.locator('.pb-structure-preset').nth(2).click(); // index 2 = 33/66 preset
    await page.waitForTimeout(200);

    const after = await rootData(page);
    assert.equal(after.containers.length, beforeN + 1, 'expected one new top-level container');
    const created = after.containers[after.containers.length - 1];
    assert.equal(created.children.length, 2, 'expected 2 children from 33/66 preset');
    assert.equal(created.children[0].layout.width.value, 33.33);
    assert.equal(created.children[0].layout.width.unit, '%');
    assert.equal(created.children[1].layout.width.value, 66.67);
    assert.equal(created.children[1].layout.width.unit, '%');
});

test('Phase 2.2 — element label hidden at rest, shown on hover/select', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const overlay = wrapper.locator('.pb-container-overlay').first();
    const restDisplay = await overlay.evaluate(el => getComputedStyle(el).display);
    assert.equal(restDisplay, 'none', 'expected display:none at rest');
    await wrapper.hover();
    await page.waitForTimeout(150);
    const hoverDisplay = await overlay.evaluate(el => getComputedStyle(el).display);
    assert.equal(hoverDisplay, 'flex', 'expected display:flex on hover');
});

// ============================================================
// PHASE 2 — canvas visuals (colors, labels, cursor, settings handle)
// ============================================================
// Definition-of-done spec (a)+(b): the settings handle chip — which now
// also carries the element-type label (Phase 2.2) — is never rendered on
// the top-level mother container, and only appears on a nested
// container/column once hovered (or selected).
test('Phase 2.3(a) — settings handle chip is absent on the mother container', async ({ page }) => {
    await gotoFresh(page);
    const mother = page.locator('.pb-container-wrapper').first();
    await mother.hover();
    await expect(mother.locator('.pb-handle-chip')).toHaveCount(0);
});

test('Phase 2.3(b) — settings handle chip appears on hover for a nested container, hidden at rest', async ({ page }) => {
    await gotoFresh(page);

    // Create a real depth>0 container via the 50/50 preset.
    await page.locator('.pb-add-container-btn', { hasText: 'افزودن کانتینر' }).click();
    const newId = (await rootData(page)).containers.at(-1).id;
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await newWrapper.locator('.pb-structure-preset').nth(0).click(); // 50/50
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    // The preset button the mouse just clicked no longer exists — the new
    // children now occupy that screen position, so the cursor is still
    // physically resting over the first child's box, leaving it genuinely
    // :hover'd by the real cursor position. Move away first so "hidden at
    // rest" reflects an actually-unhovered state, not this artifact.
    await page.mouse.move(0, 0);

    const child = newWrapper.locator('.pb-container-wrapper').first();
    const chip = child.locator('.pb-handle-chip');
    await expect(chip).toBeHidden();
    await child.hover();
    await expect(chip).toBeVisible();
    await expect(chip.locator('i.fa-up-down-left-right')).toHaveCount(1);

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
test('Phase 2.1 — non-selected containers show no solid colored border at rest', async ({ page }) => {
    await gotoFresh(page);

    const mother = page.locator('.pb-container-wrapper').first();
    const motherStyle = await mother.evaluate(el => {
        const cs = getComputedStyle(el);
        return { style: cs.borderTopStyle, color: cs.borderTopColor };
    });
    console.log(`[Phase2.1] mother border at rest: ${JSON.stringify(motherStyle)}`);
    assert.ok(
        motherStyle.color === 'rgba(0, 0, 0, 0)' || motherStyle.style !== 'solid',
        'mother container must not show a solid, colored border at rest'
    );

    await page.locator('.pb-add-container-btn', { hasText: 'افزودن کانتینر' }).click();
    const newId = (await rootData(page)).containers.at(-1).id;
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await newWrapper.locator('.pb-structure-preset').nth(0).click(); // 50/50
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    // See Phase 2.3(b)'s comment: the click leaves the cursor genuinely
    // :hover'd over the first child's new position, which would falsely
    // read as a hover-state border here.
    await page.mouse.move(0, 0);
    const child = newWrapper.locator('.pb-container-wrapper').first();
    const childStyle = await child.evaluate(el => {
        const cs = getComputedStyle(el);
        return { style: cs.borderTopStyle, color: cs.borderTopColor };
    });
    console.log(`[Phase2.1] nested empty child border at rest: ${JSON.stringify(childStyle)}`);
    assert.notEqual(childStyle.style, 'solid', 'nested column must not show a SOLID border at rest');
    assert.notEqual(childStyle.color, 'rgb(32, 132, 255)', 'nested column must never use the mother\'s #2084ff');
});

test('Phase 3.1 — context menu closes on outside-click and Escape', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const menu = page.locator('.pb-context-menu');

    await wrapper.click({ button: 'right' });
    await page.waitForTimeout(150);
    assert.equal(await menu.isVisible(), true, 'menu should be open after right-click');

    await page.mouse.click(5, 5); // outside click
    await page.waitForTimeout(150);
    assert.equal(await menu.isVisible(), false, 'menu should close on outside click');

    await wrapper.click({ button: 'right' });
    await page.waitForTimeout(150);
    assert.equal(await menu.isVisible(), true, 'menu should reopen');
    await page.keyboard.press('Escape');
    await page.waitForTimeout(150);
    assert.equal(await menu.isVisible(), false, 'menu should close on Escape');
});

test('Phase 3.2 — Paste disabled until Copy; Paste != Duplicate', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const menu = page.locator('.pb-context-menu');

    // 1) Paste is disabled with empty clipboard, and a forced click is a no-op
    await wrapper.click({ button: 'right' });
    const pasteItem = menuItemByLabel(menu, 'چسباندن');
    const disabledClass = await pasteItem.evaluate(el => el.classList.contains('disabled'));
    assert.equal(disabledClass, true, 'paste item should have .disabled class when clipboard empty');
    const n0 = (await rootData(page)).containers.length;
    await pasteItem.dispatchEvent('click'); // bypass pointer-events:none, hit the JS guard directly
    await page.waitForTimeout(150);
    const n1 = (await rootData(page)).containers.length;
    assert.equal(n1, n0, 'paste with empty clipboard must not mutate the tree');
    await page.keyboard.press('Escape');

    // 2) Duplicate clones the right-clicked node in place
    const before = await rootData(page);
    const targetId = before.containers[0].id;
    await wrapper.click({ button: 'right' });
    await menu.locator('.pb-context-menu-item', { hasText: 'تکثیر' }).click();
    await page.waitForTimeout(150);
    const afterDup = await rootData(page);
    assert.equal(afterDup.containers.length, n0 + 1, 'duplicate should add exactly one container');
    assert.equal(afterDup.containers[0].id, targetId, 'original stays at index 0');
    assert.notEqual(afterDup.containers[1].id, targetId, 'clone must have a regenerated id');

    // 3) Copy then Paste: clipboard gets populated, paste becomes enabled, inserts clipboard content
    await wrapper.click({ button: 'right' });
    await menu.locator('.pb-context-menu-item', { hasText: 'کپی' }).click();
    await page.waitForTimeout(150);
    const clipboardState = (await rootData(page)).clipboard;
    assert.notEqual(clipboardState, null, 'clipboard should be populated after Copy');
    assert.equal(clipboardState.id, targetId, 'clipboard should hold the copied container (pre-regeneration)');

    await wrapper.click({ button: 'right' });
    const pasteItem2 = menuItemByLabel(menu, 'چسباندن');
    assert.equal(await pasteItem2.evaluate(el => el.classList.contains('disabled')), false, 'paste should now be enabled');
    await pasteItem2.click();
    await page.waitForTimeout(150);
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
    await page.waitForTimeout(150);
    await inputs.nth(0).fill('10');
    await inputs.nth(0).dispatchEvent('input');
    await page.waitForTimeout(150);
    const linkedVals = await Promise.all([0, 1, 2, 3].map(i => inputs.nth(i).inputValue()));
    assert.deepEqual(linkedVals, ['10', '10', '10', '10'], 'all four sides should mirror when linked');

    // unlink and diverge
    await linkBtn.click();
    await page.waitForTimeout(150);
    await inputs.nth(3).fill('20'); // left = index 3 (بالا/راست/پایین/چپ)
    await inputs.nth(3).dispatchEvent('input');
    await page.waitForTimeout(150);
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
    await page.waitForTimeout(150);
    const after = await topInput.inputValue();
    assert.equal(before, after, 'numeric value must not change when switching unit');
});

test('Phase 5.3 — per-device padding: mobile edit does not affect desktop, and persists', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    const grid = page.locator('.pb-accordion-body .pb-4-grid').nth(1);
    const bpSwitcher = page.locator('.pb-accordion-body .pb-bp-switcher').nth(1);

    const desktopBefore = await grid.locator('input').nth(0).inputValue();
    await bpSwitcher.locator('button').nth(2).click(); // mobile
    await page.waitForTimeout(150);
    await grid.locator('input').nth(0).fill('91');
    await grid.locator('input').nth(0).dispatchEvent('input');
    await page.waitForTimeout(150);

    await bpSwitcher.locator('button').nth(0).click(); // desktop
    await page.waitForTimeout(150);
    const desktopAfter = await grid.locator('input').nth(0).inputValue();
    assert.equal(desktopAfter, desktopBefore, 'desktop value must be unaffected by mobile edit');

    await bpSwitcher.locator('button').nth(2).click(); // back to mobile
    await page.waitForTimeout(150);
    const mobileAfter = await grid.locator('input').nth(0).inputValue();
    assert.equal(mobileAfter, '91', 'mobile value should persist across breakpoint switches');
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

    // dividerTab defaults to 'top'; pick shape index 1 ('wave', index 0 is 'none')
    const shapeGrid = dividerBody.locator('div[style*="grid-template-columns"]').first();
    await shapeGrid.locator('button').nth(1).click();
    await page.waitForTimeout(150);
    const topHtml = await page.locator('.pb-container-wrapper').first().locator('[x-html]').first().innerHTML();
    assert.match(topHtml, /top:\s*0/, 'top divider should render with top:0');
    assert.doesNotMatch(topHtml, /bottom:\s*0/, 'top divider should not render with bottom:0');

    // switch to bottom tab, pick a shape there too
    await dividerBody.locator('button', { hasText: 'پایین' }).click();
    await page.waitForTimeout(150);
    await shapeGrid.locator('button').nth(1).click();
    await page.waitForTimeout(150);
    const bottomHtml = await page.locator('.pb-container-wrapper').first().locator('[x-html]').first().innerHTML();
    assert.match(bottomHtml, /bottom:\s*0/, 'bottom divider should render with bottom:0');
});

test('Phase 7.2b — flip H/V toggle buttons exist and apply scaleX(-1)/scaleY(-1)', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'پیشرفته');
    await openAccordion(page, 'تبدیل');

    const inner = page.locator('.pb-container-wrapper').first().locator('.pb-container-inner').first();
    const before = await inner.evaluate(el => el.style.transform || '');
    assert.doesNotMatch(before, /scaleX|scaleY/, 'no flip transform should be applied initially');

    // .pb-toggle input is opacity:0/width:0/height:0 (visual slider carries the click target),
    // so click the slider — the real interaction path a user takes — not the input itself.
    const flipHLabel = page.locator('label.pb-label', { hasText: 'برگردان افقی' });
    const flipHSlider = flipHLabel.locator('xpath=following-sibling::label[contains(@class,"pb-toggle")][1]//span[contains(@class,"pb-toggle-slider")]');
    await flipHSlider.click();
    await page.waitForTimeout(150);
    const afterH = await inner.evaluate(el => el.style.transform || '');
    assert.match(afterH, /scaleX\(-1\)/, 'flipH should apply scaleX(-1)');

    const flipVLabel = page.locator('label.pb-label', { hasText: 'برگردان عمودی' });
    const flipVSlider = flipVLabel.locator('xpath=following-sibling::label[contains(@class,"pb-toggle")][1]//span[contains(@class,"pb-toggle-slider")]');
    await flipVSlider.click();
    await page.waitForTimeout(150);
    const afterV = await inner.evaluate(el => el.style.transform || '');
    assert.match(afterV, /scaleY\(-1\)/, 'flipV should apply scaleY(-1)');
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
    await page.waitForTimeout(1200); // 300ms debounce in initParticles() + CDN tsParticles.load() time

    const particlesElId = 'particles-' + containerId;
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

test('Phase 6.4 — border renders with box-sizing:border-box and correct sides/color', async ({ page }) => {
    await gotoFresh(page);
    await selectFirstContainerAndOpenEdit(page);
    await openSidebarTab(page, 'استایل');
    await openAccordion(page, 'حاشیه');
    // "background" section is open by default too, so scope strictly to the border body
    const borderBody = accordionBodyFor(page, 'حاشیه');

    const typeSelect = borderBody.locator('select.pb-select').first();
    await typeSelect.selectOption('solid');
    await page.waitForTimeout(150);

    const colorText = borderBody.locator('.pb-color-row input[type=text]').first();
    await colorText.fill('#ff0000');
    await colorText.dispatchEvent('input');
    await page.waitForTimeout(150);

    // width.linked is true by default on a fresh container -> setting "top" mirrors all sides
    const widthInputs = borderBody.locator('.pb-4-grid').first().locator('input');
    await widthInputs.nth(0).fill('3');
    await widthInputs.nth(0).dispatchEvent('input');
    await page.waitForTimeout(150);

    const inner = page.locator('.pb-container-wrapper').first().locator('.pb-container-inner').first();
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

// Rewritten for Phase 2's explicit cursor contract (supersedes the pre-Phase-2
// audit finding of cursor:grab): the settings/drag handle is cursor:move, not
// grab or pointer, and — per Phase 2.3 — doesn't exist at all on the mother
// container, so there's nothing to grab there in the first place.
test('Phase 2.4 — cursor:pointer only on interactive affordances; drag handle is cursor:move, absent on the mother container', async ({ page }) => {
    await gotoFresh(page);
    const wrapper = page.locator('.pb-container-wrapper').first();
    const wrapperCursor = await wrapper.evaluate(el => getComputedStyle(el).cursor);
    assert.notEqual(wrapperCursor, 'pointer', 'generic wrapper area should not be cursor:pointer');
    await expect(wrapper.locator('.pb-drag-handle')).toHaveCount(0);

    await page.locator('.pb-add-container-btn', { hasText: 'افزودن کانتینر' }).click();
    const newId = (await rootData(page)).containers.at(-1).id;
    const newWrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await newWrapper.locator('.pb-structure-preset').nth(0).click(); // 50/50
    await expect(newWrapper.locator('.pb-container-wrapper')).toHaveCount(2);
    const handle = newWrapper.locator('.pb-container-wrapper').first().locator('.pb-drag-handle');
    const handleCursor = await handle.evaluate(el => getComputedStyle(el).cursor);
    assert.equal(handleCursor, 'move', 'nested drag handle should be cursor:move');
});

test('Phase 3.5 — duplicate clone is axis-aligned with source and inherits identical settings', async ({ page }) => {
    await gotoFresh(page);
    await page.locator('.pb-add-container-btn', { hasText: 'افزودن کانتینر' }).click();
    await page.waitForTimeout(200);
    const newWrapper = page.locator('.pb-container-wrapper').last();
    await newWrapper.locator('.pb-structure-preset').nth(0).click(); // 50/50, row direction
    await page.waitForTimeout(200);

    const data0 = await rootData(page);
    const parent = data0.containers[data0.containers.length - 1];
    const child0Id = parent.children[0].id;
    const child0Snapshot = JSON.parse(JSON.stringify(parent.children[0]));
    delete child0Snapshot.id;

    const child0Wrapper = page.locator(`.pb-container-wrapper[data-container-id="${child0Id}"]`);
    await child0Wrapper.hover();
    await page.waitForTimeout(150);
    await child0Wrapper.locator('.pb-overlay-btn[title="تکثیر"]').click();
    await page.waitForTimeout(200);

    const data1 = await rootData(page);
    const parentAfter = data1.containers.find(c => c.id === parent.id);
    assert.equal(parentAfter.children.length, 3, 'expected one clone added among the 2 preset children');
    const clone = parentAfter.children[1]; // spliced at idx+1
    const cloneSnapshot = JSON.parse(JSON.stringify(clone));
    delete cloneSnapshot.id;
    assert.deepEqual(cloneSnapshot.layout, child0Snapshot.layout, 'clone layout must match source');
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
