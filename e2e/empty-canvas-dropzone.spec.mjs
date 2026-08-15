import { test, expect } from './_fixtures.mjs';

// Covers arta-builder-dropzone-implementation.txt — the redesigned empty
// canvas drop zone + the three-popup structure-type flow (Popup 1: layout
// type → Popup 2A: flex presets / Popup 2B: grid presets) and the
// auto-single-column drag & drop path onto a fully empty canvas.

const PAGE_ID = 6;
const BUILDER_URL = `/builder/${PAGE_ID}`;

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
        data.chooser = { open: false, insertion: null, direction: 'row' };
        data.gridChooser = { open: false, insertion: null };
        data.layoutTypeChooser = { open: false, insertion: null };
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
    await expect(page.locator('.pb-empty-canvas')).toBeVisible();
}

async function getAlpineData(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return JSON.parse(JSON.stringify(Alpine.$data(el).config));
    });
}

async function openLayoutTypeChooser(page) {
    await page.click('.pb-empty-canvas-add');
    await expect(page.locator('.pb-layout-type-chooser')).toBeVisible();
}

// ============================================================
// TEST 1 — Empty canvas drop zone: ~60% width, dashed border, centered
// ============================================================
test('Test 1 — Empty canvas shows a centered ~60%-width drop zone with a dashed border, "+" button and helper text', async ({ page }) => {
    await resetPageConfig(page);

    const dropZone = page.locator('.pb-empty-canvas');
    await expect(dropZone).toBeVisible();

    await expect(dropZone).toHaveCSS('border-style', 'dashed');
    await expect(dropZone).toHaveCSS('border-top-width', '2px');
    await expect(dropZone).toHaveCSS('border-top-color', 'rgb(209, 209, 209)');
    await expect(dropZone).toHaveCSS('border-radius', '12px');

    const minHeight = await dropZone.evaluate(el => parseFloat(getComputedStyle(el).minHeight));
    console.log(`[T1] drop zone min-height: ${minHeight}`);
    expect(minHeight).toBeGreaterThanOrEqual(200);

    // ~60% of the canvas width, centered (equal left/right margins).
    const ratio = await dropZone.evaluate(el => {
        const canvas = document.getElementById('pb-canvas');
        return el.getBoundingClientRect().width / canvas.getBoundingClientRect().width;
    });
    console.log(`[T1] drop zone / canvas width ratio: ${ratio}`);
    expect(ratio).toBeGreaterThan(0.55);
    expect(ratio).toBeLessThan(0.65);

    const margins = await dropZone.evaluate(el => {
        const cs = getComputedStyle(el);
        return { left: parseFloat(cs.marginLeft), right: parseFloat(cs.marginRight) };
    });
    console.log(`[T1] drop zone margins: ${JSON.stringify(margins)}`);
    expect(Math.abs(margins.left - margins.right)).toBeLessThan(1);

    const addBtn = page.locator('.pb-empty-canvas-add');
    await expect(addBtn).toBeVisible();
    await expect(addBtn.locator('i.fa-plus')).toHaveCount(1);

    const helperText = await page.locator('.pb-empty-canvas p').textContent();
    console.log(`[T1] helper text: "${helperText}"`);
    expect(helperText.trim()).toBe('آیتم مورد نظر خود را اینجا کشیده و رها کنید');
});

// ============================================================
// TEST 2 — Click "+" opens Popup 1 (layout type) with two options
// ============================================================
test('Test 2 — Click "+" opens Popup 1 with exactly two layout-type options (flex / grid)', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);

    const title = await page.locator('.pb-layout-type-chooser .pb-chooser-title').textContent();
    console.log(`[T2] Popup 1 title: "${title}"`);
    expect(title.trim()).toBe('از کدام چیدمان می‌خواهید استفاده کنید؟');

    const options = page.locator('.pb-layout-type-option');
    await expect(options).toHaveCount(2);

    const flexOpt = page.locator('.pb-layout-type-option[data-layout-type="flex"]');
    const gridOpt = page.locator('.pb-layout-type-option[data-layout-type="grid"]');
    await expect(flexOpt).toBeVisible();
    await expect(gridOpt).toBeVisible();
    await expect(flexOpt).toContainText('فلکس باکس');
    await expect(gridOpt).toContainText('شبکه‌ای');

    // Both icons are inline SVG, no external images.
    await expect(flexOpt.locator('svg')).toHaveCount(1);
    await expect(gridOpt.locator('svg')).toHaveCount(1);

    // Nothing written to the tree yet.
    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 3 — "×" in Popup 1 closes everything, drop zone remains
// ============================================================
test('Test 3 — Closing Popup 1 via "×" dismisses it with zero tree artifacts and leaves the drop zone visible', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);

    await page.click('.pb-layout-type-chooser .pb-chooser-close');
    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();

    await expect(page.locator('.pb-empty-canvas')).toBeVisible();
    const config = await getAlpineData(page);
    console.log(`[T3] containers after close: ${config.containers.length}`);
    expect(config.containers.length).toBe(0);
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
});

// ============================================================
// TEST 4 — "فلکس باکس" opens Popup 2A with presets + direction toggle
// ============================================================
test('Test 4 — Choosing "فلکس باکس" opens Popup 2A with 12 flex presets and a direction toggle', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);

    await page.click('.pb-layout-type-option[data-layout-type="flex"]');
    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();

    const flexChooser = page.locator('.pb-container-chooser:visible');
    await expect(flexChooser).toBeVisible();

    const directionToggle = flexChooser.locator('.pb-chooser-direction-toggle');
    await expect(directionToggle).toBeVisible();
    await expect(directionToggle.locator('button')).toHaveCount(2);

    const presetCount = await flexChooser.locator('.pb-chooser-preset').count();
    console.log(`[T4] flex preset count: ${presetCount}`);
    expect(presetCount).toBe(12);

    // Default direction is row.
    await expect(directionToggle.locator('button').first()).toHaveClass(/active/);
});

// ============================================================
// TEST 5 — "›" in Popup 2A goes back to Popup 1
// ============================================================
test('Test 5 — Back button in Popup 2A (flex) returns to Popup 1, Popup 2A hidden', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);
    await page.click('.pb-layout-type-option[data-layout-type="flex"]');
    await expect(page.locator('.pb-container-chooser:visible')).toBeVisible();

    await page.click('.pb-chooser-back:visible');

    await expect(page.locator('.pb-layout-type-chooser')).toBeVisible();
    await expect(page.locator('.pb-container-chooser:visible:not(.pb-layout-type-chooser)')).toHaveCount(0);

    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 6 — Flex preset click creates the container, closes all popups
// ============================================================
test('Test 6 — Clicking a flex preset creates the container with the chosen direction and closes every popup', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);
    await page.click('.pb-layout-type-option[data-layout-type="flex"]');

    await page.click('.pb-container-chooser:visible .pb-chooser-preset[data-preset-id="50-50"]');

    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 1;
    });

    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T6] children widths: ${JSON.stringify(container.children.map(c => c.layout.width))}`);
    expect(container.children.length).toBe(2);
    expect(container.children.map(c => c.layout.width.value)).toEqual([50, 50]);
    expect(container.layout.direction).toBe('row');

    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();
    await expect(page.locator('.pb-container-chooser:visible')).toHaveCount(0);
    await expect(page.locator('.pb-empty-canvas')).toBeHidden();
});

// ============================================================
// TEST 7 — "شبکه‌ای" opens Popup 2B with grid presets
// ============================================================
test('Test 7 — Choosing "شبکه‌ای" opens Popup 2B with all 6 grid presets', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);

    await page.click('.pb-layout-type-option[data-layout-type="grid"]');
    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();

    const gridChooser = page.locator('.pb-container-chooser:visible');
    await expect(gridChooser).toBeVisible();

    const presetCount = await gridChooser.locator('.pb-chooser-preset').count();
    console.log(`[T7] grid preset count: ${presetCount}`);
    expect(presetCount).toBe(6);

    const expectedIds = ['grid-1', 'grid-2', 'grid-3', 'grid-2u', 'grid-3u', 'grid-4'];
    for (const id of expectedIds) {
        await expect(gridChooser.locator(`.pb-chooser-preset[data-preset-id="${id}"]`)).toHaveCount(1);
    }

    // No direction toggle on the grid popup — that's a flex-only control.
    await expect(gridChooser.locator('.pb-chooser-direction-toggle')).toHaveCount(0);
});

// ============================================================
// TEST 8 — "›" in Popup 2B goes back to Popup 1
// ============================================================
test('Test 8 — Back button in Popup 2B (grid) returns to Popup 1, Popup 2B hidden', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);
    await page.click('.pb-layout-type-option[data-layout-type="grid"]');
    await expect(page.locator('.pb-container-chooser:visible')).toBeVisible();

    await page.click('.pb-chooser-back:visible');

    await expect(page.locator('.pb-layout-type-chooser')).toBeVisible();
    await expect(page.locator('.pb-container-chooser:visible:not(.pb-layout-type-chooser)')).toHaveCount(0);

    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 9 — Grid preset click creates the grid container, closes all popups
// ============================================================
test('Test 9 — Clicking a grid preset creates a grid container with the right column count and closes every popup', async ({ page }) => {
    await resetPageConfig(page);
    await openLayoutTypeChooser(page);
    await page.click('.pb-layout-type-option[data-layout-type="grid"]');

    await page.click('.pb-container-chooser:visible .pb-chooser-preset[data-preset-id="grid-3"]');

    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 1;
    });

    const config = await getAlpineData(page);
    const grid = config.containers[0];
    console.log(`[T9] gridCols: ${grid.layout.gridCols}, containerType: ${grid.layout.containerType}`);
    expect(grid.layout.gridCols).toBe(3);
    expect(grid.layout.containerType).toBe('grid');

    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();
    await expect(page.locator('.pb-container-chooser:visible')).toHaveCount(0);
    await expect(page.locator('.pb-empty-canvas')).toBeHidden();
});

// ============================================================
// TEST 10 — Dragging any widget onto the empty canvas auto-creates a
// single-column container with the widget inside, no popup shown
// ============================================================
test('Test 10 — Dragging a widget onto the empty canvas auto-creates a single-column container with the widget inside and shows no popup', async ({ page }) => {
    await resetPageConfig(page);

    await page.evaluate(() => {
        const item = document.querySelector('#pb-panel-elements .pb-element-item[data-widget-type="heading"]');
        const canvas = document.getElementById('pb-canvas');
        const dt = new DataTransfer();
        item.dispatchEvent(new DragEvent('dragstart', { dataTransfer: dt, bubbles: true, cancelable: true }));
        canvas.dispatchEvent(new DragEvent('drop', { dataTransfer: dt, bubbles: true, cancelable: true }));
    });

    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 1;
    });

    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T10] container children: ${container.children.length}`);
    expect(container.children.length).toBe(1);

    const column = container.children[0];
    console.log(`[T10] column children: ${JSON.stringify(column.children.map(c => ({ type: c.type, widget: c.widget })))}`);
    expect(column.children.length).toBe(1);
    expect(column.children[0].type).toBe('widget');
    expect(column.children[0].widget).toBe('heading');

    // No popup should ever have opened for this path.
    await expect(page.locator('.pb-layout-type-chooser')).toBeHidden();
    await expect(page.locator('.pb-container-chooser:visible')).toHaveCount(0);
    await expect(page.locator('.pb-empty-canvas')).toBeHidden();
});
