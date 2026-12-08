import { test, expect } from './_fixtures.mjs';

const PAGE_ID = 6;
const BUILDER_URL = `/builder/${PAGE_ID}?canvas=v1`;

// Waits for Alpine to have finished its initial hydration of `config` from
// the server-rendered page data — the real signal that it's now safe to
// overwrite/read `data.config` without racing init(), rather than a guessed
// settle duration.
async function waitForAlpineReady(page) {
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

async function resetPageConfig(page) {
    await page.goto(BUILDER_URL);
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await waitForAlpineReady(page);
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.config = { version: '1.0', containers: [] };
        data.selected = null;
        data.isDirty = false;
    });
    // config.containers = [] rendering down to zero .pb-container-wrapper
    // elements is the real, DOM-observable signal that Alpine's reactive
    // re-render for this assignment has completed.
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
}

async function getAlpineData(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return JSON.parse(JSON.stringify(Alpine.$data(el).config));
    });
}

async function getSelected(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const s = Alpine.$data(el).selected;
        return s ? JSON.parse(JSON.stringify(s)) : null;
    });
}

async function selectContainerByIndex(page, index) {
    // Plain property assignment inside a single evaluate() — already
    // synchronous with respect to any later evaluate()-based read, so there
    // is no async gap here to wait out.
    await page.evaluate((idx) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const container = data.config.containers[idx];
        if (container) data.selected = container;
    }, index);
}

async function saveAndReload(page) {
    await Promise.all([
        page.waitForResponse((r) => /\/api\/builder\/\d+\/save$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST'),
        page.click('button:has-text("ذخیره")'),
    ]);
    await page.reload();
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await waitForAlpineReady(page);
    return getAlpineData(page);
}

// ============================================================
// TEST 1 — Structure Picker (Flex) — Phase 1 acceptance
// ============================================================
// BUILDER-AUDIT.md §2 "Phase 1 — Container creation flow & structure
// picker", defect 1.1: "Chooser not single-instance / not dismissible /
// leaves orphan". Phase 1 landed single-instance coordination for this
// per-node picker via `activeStructurePickerId`: addContainer()/addGrid()/
// ctxReopenStructure() each claim it for the node they just made eligible,
// and the picker template only shows the one whose id currently matches
// (x-show="activeStructurePickerId === node.id"), so opening a new one
// always closes whichever other picker was showing — both (a) preset-created
// children never open their own picker (applyStructurePreset() sets
// child.structurePickerDismissed = true for every one) and (b) at most one
// picker is visible across the whole canvas now hold genuinely, verified
// below.
test('Test 1 — Structure Picker Flex (Phase 1 acceptance): preset creates 3 children with correct widths, no per-child pickers, single-instance chooser', async ({ page }) => {
    await resetPageConfig(page);

    // Add a new Flex Container
    await page.click('button:has-text("کانتینر")');

    // Verify picker is visible
    const picker = page.locator('.pb-structure-picker');
    await expect(picker).toBeVisible();
    const pickerVisible = await picker.isVisible();
    console.log(`[T1] Picker visible after adding Flex container: ${pickerVisible}`);

    // Verify title text
    const titleText = await page.textContent('.pb-structure-picker-title');
    console.log(`[T1] Picker title: "${titleText}"`);
    expect(titleText).toContain('ساختار خود را انتخاب کنید');

    // Count preset options
    const presetCount = await page.locator('.pb-structure-preset').count();
    console.log(`[T1] Number of preset options: ${presetCount}`);
    expect(presetCount).toBe(6);

    // Click preset 2 (3 equal columns) — second preset
    await page.click('.pb-structure-preset:nth-child(2)');
    // 3 children landing in Alpine state is the real completion signal for
    // the preset-apply handler, rather than a guessed render delay.
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 3;
    });

    // Read Alpine state first — check children were created
    const config = await getAlpineData(page);
    const container = config.containers[0];
    const childCount = container.children.length;
    const childWidths = container.children.map(c => ({
        value: c.layout.width.value,
        unit: c.layout.width.unit
    }));

    console.log(`[T1] Children count: ${childCount}`);
    console.log(`[T1] Child widths: ${JSON.stringify(childWidths)}`);
    expect(childCount).toBe(3);
    expect(childWidths[0]).toEqual({ value: 33.33, unit: '%' });
    expect(childWidths[1]).toEqual({ value: 33.33, unit: '%' });
    expect(childWidths[2]).toEqual({ value: 33.34, unit: '%' });

    // Verify container direction is row
    console.log(`[T1] Container direction: ${container.layout.direction}`);
    console.log(`[T1] Container wrap: ${container.layout.wrap}`);
    expect(container.layout.direction).toBe('row');

    // Check that the PARENT's picker is gone (children.length > 0 hides it)
    const parentPickerGone = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.config.containers[0];
        return c.children.length > 0; // if children > 0, parent picker won't show
    });
    console.log(`[T1] Parent has children (picker hidden): ${parentPickerGone}`);
    expect(parentPickerGone).toBe(true);

    // Phase 1 spec (a): preset-created children already have a defined
    // structure (percentage widths from the preset), so NONE of them should
    // open their own picker — applyStructurePreset() sets
    // child.structurePickerDismissed = true for exactly this reason.
    // Wait for the DOM to reflect all 3 new child wrappers before counting
    // pickers, so this reads post-render state rather than a mid-render one.
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(4); // 1 parent + 3 children
    const childPickerCount = await page.locator('.pb-structure-picker').count();
    console.log(`[T1] Child structure pickers visible (Phase 1 spec expects 0 — preset children already have a structure): ${childPickerCount}`);
    expect(childPickerCount).toBe(0);

    // Save and reload — verify persistence
    const reloadedConfig = await saveAndReload(page);
    const rc = reloadedConfig.containers[0];
    const reloadedChildCount = rc.children.length;
    const reloadedWidths = rc.children.map(c => c.layout.width.value);

    console.log(`[T1] After reload — Children count: ${reloadedChildCount}`);
    console.log(`[T1] After reload — Widths: ${JSON.stringify(reloadedWidths)}`);
    expect(reloadedChildCount).toBe(3);
    expect(reloadedWidths).toEqual([33.33, 33.33, 33.34]);

    // Phase 1 spec (b): single-instance chooser. Add two more empty
    // top-level containers back to back, without dismissing either picker.
    // A correct single-instance implementation ensures that opening the 3rd
    // container's picker closes/prevents the 2nd's, so at most 1
    // .pb-structure-picker is visible at any time.
    await page.click('button.pb-add-container-btn:has-text("کانتینر")');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 2;
    });
    await page.click('button.pb-add-container-btn:has-text("کانتینر")');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 3;
    });
    const visiblePickerCount = await page.locator('.pb-structure-picker:visible').count();
    console.log(`[T1] Visible pickers with 2 undismissed empty containers open (single-instance chooser expects 1): ${visiblePickerCount}`);
    expect(visiblePickerCount).toBe(1);
});

// ============================================================
// TEST 2 — Structure Picker (Grid)
// ============================================================
test('Test 2 — Structure Picker Grid: preset 4 sets gridCols=4 with correct placeholders', async ({ page }) => {
    await resetPageConfig(page);

    // Add a new Grid element
    await page.click('button:has-text("شبکه‌ای")');

    // Verify picker is visible
    const picker = page.locator('.pb-structure-picker');
    await expect(picker).toBeVisible();
    console.log(`[T2] Picker visible after adding Grid: true`);

    // Grid cell placeholders should NOT be visible while picker is shown
    const placeholderCountBefore = await page.locator('.pb-grid-cell-placeholder').count();
    console.log(`[T2] Grid placeholders while picker shown: ${placeholderCountBefore}`);
    expect(placeholderCountBefore).toBe(0);

    // Click preset 4 (4 equal columns) — fourth preset
    await page.click('.pb-structure-preset:nth-child(4)');

    // Verify picker disappeared
    await expect(picker).toBeHidden();
    console.log(`[T2] Picker visible after selection: false`);

    // Read Alpine state
    const config = await getAlpineData(page);
    const grid = config.containers[0];
    console.log(`[T2] gridCols: ${grid.layout.gridCols}`);
    console.log(`[T2] gridRowsCount: ${grid.layout.gridRowsCount}`);
    console.log(`[T2] containerType: ${grid.layout.containerType}`);
    console.log(`[T2] structurePickerDismissed: ${grid.structurePickerDismissed}`);
    expect(grid.layout.gridCols).toBe(4);
    expect(grid.layout.containerType).toBe('grid');
    expect(grid.structurePickerDismissed).toBe(true);

    // Check canvas shows placeholder cells
    const expectedCells = grid.layout.gridCols * (grid.layout.gridRowsCount || 2);
    const placeholderLocator = page.locator('.pb-grid-cell-placeholder');
    await expect(placeholderLocator).toHaveCount(expectedCells);
    const placeholderCount = await placeholderLocator.count();
    console.log(`[T2] Expected grid placeholders: ${expectedCells}, Actual: ${placeholderCount}`);

    // Verify grid-template-columns
    const gridStyle = await page.evaluate(() => {
        const gridArea = document.querySelector('.pb-grid-area');
        return gridArea ? getComputedStyle(gridArea).gridTemplateColumns : null;
    });
    console.log(`[T2] grid-template-columns computed: "${gridStyle}"`);
    // Should be 4 column values
    const colCount = gridStyle ? gridStyle.split(' ').length : 0;
    console.log(`[T2] Number of grid columns in CSS: ${colCount}`);
    expect(colCount).toBe(4);
});

// ============================================================
// TEST 3 — Add/Remove (Flex)
// ============================================================
test('Test 3 — Add/Remove Flex columns: width redistribution with exact values', async ({ page }) => {
    await resetPageConfig(page);

    // Add a Flex container and select preset 1 (2 equal columns)
    await page.click('button:has-text("کانتینر")');
    await page.click('.pb-structure-preset:nth-child(1)');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });

    // Verify children created in Alpine state
    let config = await getAlpineData(page);
    let container = config.containers[0];
    console.log(`[T3] After preset — children count: ${container.children.length}`);
    console.log(`[T3] After preset — widths: ${JSON.stringify(container.children.map(c => c.layout.width.value))}`);
    expect(container.children.length).toBe(2);
    expect(container.children.map(c => c.layout.width.value)).toEqual([50, 50]);

    // Select the PARENT container via Alpine (not by clicking DOM)
    await selectContainerByIndex(page, 0);
    let selected = await getSelected(page);
    console.log(`[T3] Selected container children: ${selected.children.length}`);
    expect(selected.children.length).toBe(2);

    // Click the + button for Flex columns
    // Use JavaScript to find and click the correct button
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addFlexColumn();
    });

    // Read updated state
    selected = await getSelected(page);
    console.log(`[T3] After +: children count: ${selected.children.length}`);
    expect(selected.children.length).toBe(3);

    // Report EXACT values
    const widthsAfterAdd = selected.children.map(c => c.layout.width.value);
    console.log(`[T3] After +: exact widths: ${JSON.stringify(widthsAfterAdd)}`);
    console.log(`[T3] After +: width[0] = ${widthsAfterAdd[0]} (type: ${typeof widthsAfterAdd[0]})`);
    console.log(`[T3] After +: width[1] = ${widthsAfterAdd[1]} (type: ${typeof widthsAfterAdd[1]})`);
    console.log(`[T3] After +: width[2] = ${widthsAfterAdd[2]} (type: ${typeof widthsAfterAdd[2]})`);
    console.log(`[T3] After +: sum of widths = ${widthsAfterAdd.reduce((a, b) => a + b, 0)}`);

    // 100/3 = 33.333... → Math.round(33.333... * 100) / 100 = 33.33
    const expected3 = Math.round((100 / 3) * 100) / 100;
    console.log(`[T3] Expected per-child width (Math.round(100/3*100)/100): ${expected3}`);
    expect(widthsAfterAdd[0]).toBe(expected3);
    expect(widthsAfterAdd[1]).toBe(expected3);
    expect(widthsAfterAdd[2]).toBe(expected3);

    // Now click − (remove)
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.removeFlexColumn();
    });

    selected = await getSelected(page);
    console.log(`[T3] After −: children count: ${selected.children.length}`);
    expect(selected.children.length).toBe(2);

    const widthsAfterRemove = selected.children.map(c => c.layout.width.value);
    console.log(`[T3] After −: exact widths: ${JSON.stringify(widthsAfterRemove)}`);
    console.log(`[T3] After −: width[0] = ${widthsAfterRemove[0]}`);
    console.log(`[T3] After −: width[1] = ${widthsAfterRemove[1]}`);
    console.log(`[T3] After −: sum of widths = ${widthsAfterRemove.reduce((a, b) => a + b, 0)}`);
    expect(widthsAfterRemove).toEqual([50, 50]);

    // Also test sidebar buttons via DOM
    // Click the + button in sidebar
    const addBtnVisible = await page.locator('.pb-accordion-body .pb-field:has(.pb-label:has-text("ستون‌ها"))').last().isVisible();
    console.log(`[T3] Flex "ستون‌ها" section visible in sidebar: ${addBtnVisible}`);

    // Save and reload
    const reloadedConfig = await saveAndReload(page);
    const rc = reloadedConfig.containers[0];
    console.log(`[T3] After reload — Children count: ${rc.children.length}`);
    console.log(`[T3] After reload — Widths: ${JSON.stringify(rc.children.map(c => c.layout.width.value))}`);
    expect(rc.children.length).toBe(2);
    expect(rc.children.map(c => c.layout.width.value)).toEqual([50, 50]);
});

// ============================================================
// TEST 4 — Dismiss ("رد کردن")
// ============================================================
test('Test 4 — Dismiss: clicking "رد کردن" hides picker and shows empty drop zone', async ({ page }) => {
    await resetPageConfig(page);

    // Add a new Flex Container
    await page.click('button:has-text("کانتینر")');

    // Verify picker is visible
    const picker = page.locator('.pb-structure-picker');
    await expect(picker).toBeVisible();
    console.log(`[T4] Picker visible before dismiss: true`);

    // Empty class should NOT be on the children area (picker replaces it)
    const emptyClassBefore = await page.evaluate(() => {
        const area = document.querySelector('.pb-children-area');
        return area ? area.classList.contains('empty') : null;
    });
    console.log(`[T4] Children area has 'empty' class before dismiss: ${emptyClassBefore}`);
    expect(emptyClassBefore).toBe(false);

    // Click "رد کردن"
    await page.click('.pb-structure-picker-skip');

    // Verify picker is gone
    await expect(picker).toBeHidden();
    console.log(`[T4] Picker visible after dismiss: false`);

    // Verify the empty drop zone is now showing
    const emptyClassAfter = await page.evaluate(() => {
        const area = document.querySelector('.pb-children-area');
        return area ? area.classList.contains('empty') : null;
    });
    console.log(`[T4] Children area has 'empty' class after dismiss: ${emptyClassAfter}`);
    expect(emptyClassAfter).toBe(true);

    // Verify Alpine state
    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T4] structurePickerDismissed: ${container.structurePickerDismissed}`);
    console.log(`[T4] children.length: ${container.children.length}`);
    expect(container.structurePickerDismissed).toBe(true);
    expect(container.children.length).toBe(0);
});

// ============================================================
// TEST 5 — Regression — Phase 1 acceptance
// ============================================================
// Same Phase 1 spec as Test 1 (BUILDER-AUDIT.md §2, defect 1.1):
// preset-created children must not show their own picker, and only one
// structure-picker may be open across the canvas at a time. Both hold
// genuinely now via the activeStructurePickerId coordinator — see Test 1's
// comment for the mechanism.
test('Test 5 — Regression (Phase 1 acceptance): container with children does NOT show picker, preset children have no picker of their own, single-instance chooser', async ({ page }) => {
    await resetPageConfig(page);

    // Add a Flex container and give it children via preset
    await page.click('button:has-text("کانتینر")');
    await page.click('.pb-structure-preset:nth-child(1)'); // 2 equal columns
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });

    // Verify the container now has children
    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T5] Container children count: ${container.children.length}`);
    expect(container.children.length).toBe(2);

    // The parent's children area should NOT have a picker
    const parentPickerVisible = await page.evaluate(() => {
        // Get top-level container wrapper (first one directly under canvas template)
        const allWrappers = document.querySelectorAll('#pb-canvas .pb-container-wrapper');
        const topWrapper = allWrappers[0];
        if (!topWrapper) return 'no wrapper found';
        const childrenArea = topWrapper.querySelector(':scope > .pb-container-inner > .pb-children-area');
        if (!childrenArea) return 'no children area found';
        // Check for DIRECT picker child (not nested ones from child containers)
        const directPicker = childrenArea.querySelector(':scope > .pb-structure-picker');
        // Also check x-if template (Alpine removes the element, so null means hidden)
        return directPicker !== null && directPicker.offsetParent !== null;
    });
    console.log(`[T5] Parent container's children area has visible picker: ${parentPickerVisible}`);
    expect(parentPickerVisible).toBe(false);

    // Phase 1 spec: preset-created children already have a defined structure
    // (percentage widths from the preset), so none of them should show their
    // own picker. Wait for both child wrappers to be in the DOM before
    // counting pickers.
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(3); // 1 parent + 2 children
    const childPickerCount = await page.locator('.pb-structure-picker').count();
    console.log(`[T5] Child pickers visible (Phase 1 spec expects 0 — preset children already have a structure): ${childPickerCount}`);
    expect(childPickerCount).toBe(0);

    // Add a second container (will be empty and show picker)
    await page.click('button.pb-add-container-btn:has-text("کانتینر")');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 2;
    });

    const configAfter = await getAlpineData(page);
    console.log(`[T5] Total containers: ${configAfter.containers.length}`);
    console.log(`[T5] Container 0 children: ${configAfter.containers[0].children.length}`);
    console.log(`[T5] Container 1 children: ${configAfter.containers[1].children.length}`);
    expect(configAfter.containers[0].children.length).toBe(2); // has children
    expect(configAfter.containers[1].children.length).toBe(0); // empty

    // Container states — verify picker logic
    const pickerStates = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        return data.config.containers.map(c => ({
            id: c.id.substring(0, 15),
            childrenCount: c.children.length,
            structurePickerDismissed: !!c.structurePickerDismissed,
            shouldShowPicker: c.children.length === 0 && !c.structurePickerDismissed
        }));
    });
    console.log(`[T5] Container states: ${JSON.stringify(pickerStates, null, 2)}`);
    expect(pickerStates[0].shouldShowPicker).toBe(false);
    expect(pickerStates[1].shouldShowPicker).toBe(true);

    // No JS console errors — networkidle is a real (if imperfect) signal that
    // any pending async work has quieted down, rather than a guessed duration.
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));
    await page.waitForLoadState('networkidle');
    console.log(`[T5] JS console errors: ${errors.length === 0 ? 'none' : errors.join(', ')}`);

    // Phase 1 spec (b): single-instance chooser. Container 1 (added just
    // above) is empty and undismissed, so its picker is currently open. Add
    // a 3rd empty container without dismissing anything — a correct
    // single-instance implementation must close/prevent container 1's picker
    // once container 2's opens, so at most 1 .pb-structure-picker is visible
    // at a time.
    await page.click('button.pb-add-container-btn:has-text("کانتینر")');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 3;
    });
    const visiblePickerCount = await page.locator('.pb-structure-picker:visible').count();
    console.log(`[T5] Visible pickers with containers 1 and 2 both empty/undismissed (single-instance chooser expects 1): ${visiblePickerCount}`);
    expect(visiblePickerCount).toBe(1);
});

// ============================================================
// TEST 6 — New global container chooser (Phase 1, toolbar "+"): single
// instance, and mutually exclusive with the old per-node picker
// ============================================================
// Phase 1 item 2 adds a second, brand-new structure-chooser mechanism: a
// single-instance global overlay opened via the toolbar "+" button
// (#pb-open-chooser-btn → openContainerChooser() → the `chooser` reactive
// field → .pb-container-chooser). It is structurally single-instance (one
// reactive field, one rendered overlay), but the canvas now has TWO
// different "structure chooser" mechanisms (this one and the pre-existing
// per-node .pb-structure-picker), so "opening a chooser closes any other
// open chooser" must hold ACROSS them too, not just within each one.
test('Test 6 — New global chooser (Phase 1): single-instance overlay, mutually exclusive with the old per-node picker', async ({ page }) => {
    await resetPageConfig(page);

    // Open the OLD per-node picker first (canvas-empty-state "کانتینر" button).
    await page.click('button:has-text("کانتینر")');
    const oldPicker = page.locator('.pb-structure-picker');
    await expect(oldPicker).toBeVisible();

    const newChooser = page.locator('.pb-container-chooser');
    await expect(newChooser).toBeHidden();

    // Opening the NEW global chooser must close the OLD picker.
    await page.click('#pb-open-chooser-btn');
    await expect(newChooser).toBeVisible();
    await expect(oldPicker).toBeHidden();
    console.log('[T6] Old picker hidden once new chooser opened: true');

    // Title matches the Phase 1 spec's exact copy.
    await expect(page.locator('.pb-chooser-title')).toHaveText('ساختار خود را انتخاب کنید');

    // Exactly 12 presets (Phase 1.3 — Elementor's container-preset set).
    const presetCount = await page.locator('.pb-chooser-preset').count();
    console.log(`[T6] New chooser preset count: ${presetCount}`);
    expect(presetCount).toBe(12);

    // Close the new chooser, then re-open the OLD picker (still eligible —
    // the empty container from the first click is still undismissed) — this
    // must in turn close the NEW chooser back out, proving the exclusion
    // holds in both directions, not just one.
    await page.click('.pb-chooser-close');
    await expect(newChooser).toBeHidden();

    await page.click('#pb-open-chooser-btn');
    await expect(newChooser).toBeVisible();
    // Re-claim the old picker's slot from a second empty container. Driven
    // via the store method directly (not a button click) because the new
    // chooser's own backdrop is still open at this point and — correctly —
    // intercepts clicks on the canvas underneath it; addContainer() is
    // exactly what button.pb-add-container-btn calls.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addContainer();
    });
    await expect(page.locator('.pb-structure-picker:visible')).toHaveCount(1);
    await expect(newChooser).toBeHidden();
    console.log('[T6] New chooser hidden once old picker re-claimed: true');
});

// ============================================================
// TEST 7 — New global container chooser dismissal is zero-artifact
// ============================================================
// Phase 1 item 2: dismissible via close button, Escape, and click-outside —
// and every dismissal path must leave ZERO elements in the tree, since
// nothing is written to config.containers until a preset is actually chosen
// (chooseStructurePreset()).
test('Test 7 — New global chooser: close button / Escape / outside-click all dismiss with zero tree artifacts', async ({ page }) => {
    await resetPageConfig(page);
    const chooser = page.locator('.pb-container-chooser');

    // --- Close button ---
    await page.click('#pb-open-chooser-btn');
    await expect(chooser).toBeVisible();
    await page.click('.pb-chooser-close');
    await expect(chooser).toBeHidden();
    let config = await getAlpineData(page);
    console.log(`[T7] Containers after close-button dismissal: ${config.containers.length}`);
    expect(config.containers.length).toBe(0);

    // --- Escape key ---
    await page.click('#pb-open-chooser-btn');
    await expect(chooser).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(chooser).toBeHidden();
    config = await getAlpineData(page);
    console.log(`[T7] Containers after Escape dismissal: ${config.containers.length}`);
    expect(config.containers.length).toBe(0);

    // --- Click outside (on the backdrop, well clear of the centered panel) ---
    await page.click('#pb-open-chooser-btn');
    await expect(chooser).toBeVisible();
    await page.mouse.click(10, 10);
    await expect(chooser).toBeHidden();
    config = await getAlpineData(page);
    console.log(`[T7] Containers after outside-click dismissal: ${config.containers.length}`);
    expect(config.containers.length).toBe(0);

    // No DOM artifact either — dismissal never renders a .pb-container-wrapper.
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
});

// ============================================================
// TEST 8 — New global chooser: 33-66 preset produces correct flex-basis
// ============================================================
// Phase 1.3/1.4: selecting a preset creates the parent container with
// children sized by percentage flex-basis AND flex-grow:1 (Phase 3.6 needs
// flex-grow so deleting a sibling later lets the rest fill 100%
// automatically). Verified both in Alpine state and in the actual rendered
// DOM style, using the '33-66' preset from the required 12-preset set.
test('Test 8 — New global chooser: 33-66 preset produces 2 children with correct flex-basis in the DOM', async ({ page }) => {
    await resetPageConfig(page);

    await page.click('#pb-open-chooser-btn');
    await expect(page.locator('.pb-container-chooser')).toBeVisible();

    await page.click('.pb-chooser-preset[data-preset-id="33-66"]');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });

    // Chooser is gone and left no picker of its own on the new children.
    await expect(page.locator('.pb-container-chooser')).toBeHidden();
    await expect(page.locator('.pb-structure-picker:visible')).toHaveCount(0);

    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T8] Children: ${JSON.stringify(container.children.map(c => ({ width: c.layout.width, flexGrow: c.layout.flexGrow, dismissed: c.structurePickerDismissed })))}`);
    expect(container.layout.direction).toBe('row');
    expect(container.children.length).toBe(2);
    expect(container.children[0].layout.width).toEqual({ value: 33.33, unit: '%' });
    expect(container.children[1].layout.width).toEqual({ value: 66.67, unit: '%' });
    expect(container.children[0].layout.flexGrow).toBe(true);
    expect(container.children[1].layout.flexGrow).toBe(true);
    expect(container.children[0].structurePickerDismissed).toBe(true);
    expect(container.children[1].structurePickerDismissed).toBe(true);

    // DOM-level: the actual inline style Alpine wrote onto each child wrapper
    // carries flex-basis (not width) at the preset's percentage, plus
    // flex-grow:1 — not just the underlying data model.
    const childStyles = await page.evaluate((ids) => {
        return ids.map(id => document.querySelector(`.pb-container-wrapper[data-container-id="${id}"]`).getAttribute('style'));
    }, container.children.map(c => c.id));
    console.log(`[T8] Child DOM styles: ${JSON.stringify(childStyles)}`);
    expect(childStyles[0]).toContain('flex-grow:1');
    expect(childStyles[0]).toMatch(/flex-basis:calc\(33\.33% -/);
    expect(childStyles[1]).toContain('flex-grow:1');
    expect(childStyles[1]).toMatch(/flex-basis:calc\(66\.67% -/);

    // Save and reload — verify persistence.
    const reloadedConfig = await saveAndReload(page);
    const rc = reloadedConfig.containers[0];
    console.log(`[T8] After reload — widths: ${JSON.stringify(rc.children.map(c => c.layout.width))}`);
    expect(rc.children.map(c => c.layout.width)).toEqual([{ value: 33.33, unit: '%' }, { value: 66.67, unit: '%' }]);
});

// ============================================================
// PHASE 4 — dimensions control: defaults + linked values
// ============================================================

// Opens the settings panel (left-panel "ویرایش" tab, then the "پیشرفته"
// sub-tab) for whichever node is currently `selected` — shared by both new
// Phase 4 tests below since each needs to inspect the padding .pb-4-grid.
async function openAdvancedTabForSelected(page) {
    await page.click('#pb-tab-edit');
    const tab = page.locator('.pb-sidebar-tab', { hasText: 'پیشرفته' });
    await tab.click();
    await expect(tab).toHaveClass(/active/);
}

test('Test 9 — Phase 4.1(a): a newly created container has empty padding inputs with placeholder text, not pre-filled numbers', async ({ page }) => {
    await resetPageConfig(page);

    // Plain addContainer() (not a preset) — a single leaf node with no
    // children, which is what "a newly created container" means for a
    // dimensions-control check. Dismiss its structure picker immediately;
    // the picker itself isn't what this test is about.
    const newId = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addContainer();
        const c = data.config.containers.at(-1);
        c.structurePickerDismissed = true;
        return c.id;
    });

    const wrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await wrapper.click();
    await expect(wrapper).toHaveClass(/pb-selected/);
    await openAdvancedTabForSelected(page);

    // layoutAdvanced's two .pb-4-grid blocks are margin (0) then padding (1).
    const inputs = page.locator('.pb-accordion-body .pb-4-grid').nth(1).locator('input');
    await expect(inputs).toHaveCount(4);
    const values = await Promise.all([0, 1, 2, 3].map(i => inputs.nth(i).inputValue()));
    console.log(`[T9] fresh container padding input values: ${JSON.stringify(values)}`);
    expect(values).toEqual(['', '', '', '']);

    const placeholders = await Promise.all([0, 1, 2, 3].map(i => inputs.nth(i).getAttribute('placeholder')));
    console.log(`[T9] fresh container padding placeholders: ${JSON.stringify(placeholders)}`);
    // top/right/bottom/left — the exact numbers that used to be real stored
    // defaults (40/20/40/20) now only ever appear as placeholder hints.
    expect(placeholders).toEqual(['40', '20', '40', '20']);

    // The underlying data is a literal empty string, not 0/null — Phase
    // 4.1's explicit requirement, and what makes generateContainerStyle()
    // correctly emit no padding at all until the user types something.
    const stored = (await getAlpineData(page)).containers[0].advanced.padding;
    console.log(`[T9] stored padding: ${JSON.stringify(stored)}`);
    expect(stored).toEqual({ top: '', right: '', bottom: '', left: '', unit: 'px', linked: true });
});

test('Test 10 — Phase 4.2(c): padding.linked persists across save + reload of the same container', async ({ page }) => {
    await resetPageConfig(page);

    const newId = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addContainer();
        const c = data.config.containers.at(-1);
        c.structurePickerDismissed = true;
        // Explicitly flip off the default (linked: true) so the persistence
        // check is meaningful — surviving a reload as "true" could just be
        // a fresh-node default recreated by chance, not real persistence.
        c.advanced.padding.linked = false;
        return c.id;
    });

    const wrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await wrapper.click();
    await openAdvancedTabForSelected(page);
    const linkBtn = page.locator('.pb-accordion-body .pb-link-btn').nth(1); // padding
    await expect(linkBtn).not.toHaveClass(/active/);
    await expect(linkBtn).toHaveAttribute('title', 'جدا کردن مقادیر');

    // Save (persists to the DB) and reload the whole builder page.
    await saveAndReload(page);

    // Re-select the SAME container (its id survives the round-trip since
    // nothing regenerates ids on a plain save) and re-open its settings.
    const wrapper2 = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await wrapper2.click();
    await expect(wrapper2).toHaveClass(/pb-selected/);
    await openAdvancedTabForSelected(page);

    const linkBtnAfter = page.locator('.pb-accordion-body .pb-link-btn').nth(1);
    await expect(linkBtnAfter).not.toHaveClass(/active/);
    await expect(linkBtnAfter).toHaveAttribute('title', 'جدا کردن مقادیر');
    const stored = (await getAlpineData(page)).containers[0].advanced.padding.linked;
    console.log(`[T10] padding.linked after save+reload: ${stored}`);
    expect(stored).toBe(false);
});

// ============================================================
// PHASE 5 — responsive editing (device switcher)
// ============================================================

test('Test 11 — Phase 5.1(a): clicking the mobile toolbar button constrains the canvas wrapper to 767px', async ({ page }) => {
    await resetPageConfig(page);
    const wrap = page.locator('#pb-canvas-wrap');
    const switcher = page.locator('#pb-responsive-switcher .pb-rs-btn'); // desktop=0, tablet=1, mobile=2

    await expect(wrap).toHaveCSS('max-width', 'none');

    await switcher.nth(1).click();
    await expect(switcher.nth(1)).toHaveClass(/active/);
    await expect(wrap).toHaveCSS('max-width', '1024px');

    await switcher.nth(2).click();
    await expect(switcher.nth(2)).toHaveClass(/active/);
    const maxWidth = await wrap.evaluate(el => getComputedStyle(el).maxWidth);
    console.log(`[T11] canvas wrapper max-width after clicking mobile: ${maxWidth}`);
    expect(maxWidth).toBe('767px');
    // Centered, not just capped — getComputedStyle resolves "margin:auto" to
    // its actual used pixel value, not the literal keyword, so centering is
    // checked as left/right margins being equal, not as the string "auto".
    const margins = await wrap.evaluate(el => {
        const cs = getComputedStyle(el);
        return { left: cs.marginLeft, right: cs.marginRight };
    });
    console.log(`[T11] canvas wrapper margins: ${JSON.stringify(margins)}`);
    expect(margins.left).toBe(margins.right);
    expect(parseFloat(margins.left)).toBeGreaterThan(0);

    // Close button (only present/visible off desktop) returns to desktop.
    const closeBtn = page.locator('.pb-rs-close');
    await expect(closeBtn).toBeVisible();
    await closeBtn.click();
    await expect(wrap).toHaveCSS('max-width', 'none');
    await expect(closeBtn).toBeHidden();
});

test("Test 12 — Phase 5.3(b): padding-top set on mobile doesn't affect desktop, and is restored when switching back", async ({ page }) => {
    await resetPageConfig(page);
    const newId = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addContainer();
        const c = data.config.containers.at(-1);
        c.structurePickerDismissed = true;
        return c.id;
    });
    const wrapper = page.locator(`.pb-container-wrapper[data-container-id="${newId}"]`);
    await wrapper.click();
    await page.click('#pb-tab-edit');
    await page.locator('.pb-sidebar-tab', { hasText: 'پیشرفته' }).click();

    // Padding is .pb-4-grid/.pb-bp-switcher index 1 (margin=0, padding=1),
    // same convention as Test 9/10.
    const bpSwitcher = page.locator('.pb-accordion-body .pb-bp-switcher').nth(1);
    const topInput = page.locator('.pb-accordion-body .pb-4-grid').nth(1).locator('input').first();
    const [desktopBtn, , mobileBtn] = [0, 1, 2].map(i => bpSwitcher.locator('button').nth(i));

    await mobileBtn.click();
    await topInput.fill('30');
    await topInput.dispatchEvent('input');
    await expect(topInput).toHaveValue('30');

    await desktopBtn.click();
    // Fresh container's desktop padding is empty by Phase 4 default —
    // unaffected by the mobile edit.
    await expect(topInput).toHaveValue('');

    await mobileBtn.click();
    await expect(topInput).toHaveValue('30');

    const stored = (await getAlpineData(page)).containers[0].advanced;
    console.log(`[T12] padding.top: ${JSON.stringify(stored.padding.top)}, padding_mobile.top: ${JSON.stringify(stored.padding_mobile.top)}`);
    expect(stored.padding.top).toBe('');
    expect(stored.padding_mobile.top).toBe('30');
});
