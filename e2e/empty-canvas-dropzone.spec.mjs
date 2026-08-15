import { test, expect } from './_fixtures.mjs';

// Covers arta-builder-dropzone-implementation.txt (original popup-based drop
// zone) as superseded by the inline redesign: the empty-canvas creation flow
// (layout type -> flex/grid structure presets) now renders entirely INSIDE
// .pb-empty-canvas via dropZoneStep, no overlay/backdrop. The overlay-based
// .pb-container-chooser (Popup 2A/2B) still exists for the toolbar "+" and
// insert-before/after zones — untouched, and asserted absent here.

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
        data.dropZoneStep = 'initial';
        data.dropZoneDirection = 'row';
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

async function getDropZoneStep(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).dropZoneStep;
    });
}

// No full-screen overlay ever renders for the empty-canvas flow — asserted
// after every state transition below, not just once.
async function expectNoOverlay(page) {
    await expect(page.locator('.pb-container-chooser-backdrop:visible')).toHaveCount(0);
    await expect(page.locator('.pb-container-chooser:visible')).toHaveCount(0);
}

// ============================================================
// TEST 1 — Drop zone visible with "+" button (STATE 1)
// ============================================================
test('Test 1 — Empty canvas shows the drop zone in its initial state with a "+" button and helper text', async ({ page }) => {
    await resetPageConfig(page);

    expect(await getDropZoneStep(page)).toBe('initial');
    await expect(page.locator('.pb-dropzone-state-initial')).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-layout')).toBeHidden();
    await expect(page.locator('.pb-dropzone-state-presets')).toBeHidden();

    const addBtn = page.locator('.pb-empty-canvas-add');
    await expect(addBtn).toBeVisible();
    await expect(addBtn.locator('i.fa-plus')).toHaveCount(1);

    const helperText = await page.locator('.pb-dropzone-state-initial p').textContent();
    console.log(`[T1] helper text: "${helperText}"`);
    expect(helperText.trim()).toBe('آیتم مورد نظر خود را اینجا کشیده و رها کنید');

    await expectNoOverlay(page);
});

// ============================================================
// TEST 2 — Click "+" -> layout type options appear INSIDE the drop zone
// ============================================================
test('Test 2 — Click "+" shows the layout-type options inside the drop zone itself, not as a modal', async ({ page }) => {
    await resetPageConfig(page);

    await page.click('.pb-empty-canvas-add');
    expect(await getDropZoneStep(page)).toBe('layout-type');

    // Still the same .pb-empty-canvas box — just a different internal state.
    const dropZone = page.locator('.pb-empty-canvas');
    await expect(dropZone).toBeVisible();
    const layoutState = dropZone.locator('.pb-dropzone-state-layout');
    await expect(layoutState).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-initial')).toBeHidden();

    const title = await layoutState.locator('.pb-chooser-title').textContent();
    console.log(`[T2] title: "${title}"`);
    expect(title.trim()).toBe('از کدام چیدمان می‌خواهید استفاده کنید؟');

    const flexOpt = layoutState.locator('.pb-layout-type-option[data-layout-type="flex"]');
    const gridOpt = layoutState.locator('.pb-layout-type-option[data-layout-type="grid"]');
    await expect(flexOpt).toBeVisible();
    await expect(gridOpt).toBeVisible();
    await expect(flexOpt).toContainText('فلکس باکس');
    await expect(gridOpt).toContainText('شبکه‌ای');
    await expect(flexOpt.locator('svg')).toHaveCount(1);
    await expect(gridOpt.locator('svg')).toHaveCount(1);

    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 3 — No full-screen overlay/backdrop exists after clicking "+"
// ============================================================
test('Test 3 — No full-screen overlay or backdrop is ever rendered for the empty-canvas flow', async ({ page }) => {
    await resetPageConfig(page);

    await expectNoOverlay(page);
    await page.click('.pb-empty-canvas-add');
    expect(await getDropZoneStep(page)).toBe('layout-type');
    await expectNoOverlay(page);

    // Body scroll/interaction isn't blocked by a backdrop — the canvas
    // beneath is still directly clickable/visible, unlike an overlay modal.
    const backdropExists = await page.locator('.pb-container-chooser-backdrop').count();
    console.log(`[T3] backdrop elements in DOM: ${backdropExists}`);
});

// ============================================================
// TEST 4 — "×" returns to STATE 1 (initial)
// ============================================================
test('Test 4 — Closing the layout-type step via "×" returns to the initial state with zero tree artifacts', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    expect(await getDropZoneStep(page)).toBe('layout-type');

    await page.click('.pb-dropzone-state-layout .pb-chooser-close');

    expect(await getDropZoneStep(page)).toBe('initial');
    await expect(page.locator('.pb-dropzone-state-initial')).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-layout')).toBeHidden();
    await expect(page.locator('.pb-empty-canvas')).toBeVisible();

    const config = await getAlpineData(page);
    console.log(`[T4] containers after close: ${config.containers.length}`);
    expect(config.containers.length).toBe(0);
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
    await expectNoOverlay(page);
});

// ============================================================
// TEST 5 — "فلکس باکس" -> flex presets appear INSIDE the drop zone
// ============================================================
test('Test 5 — Choosing "فلکس باکس" shows the flex presets + direction toggle inline, inside the drop zone', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="flex"]');

    expect(await getDropZoneStep(page)).toBe('flex-presets');
    const presetsState = page.locator('.pb-dropzone-state-presets');
    await expect(presetsState).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-layout')).toBeHidden();

    const directionToggle = presetsState.locator('.pb-chooser-direction-toggle');
    await expect(directionToggle).toBeVisible();
    await expect(directionToggle.locator('button')).toHaveCount(2);
    await expect(directionToggle.locator('button').first()).toHaveClass(/active/);

    const presetCount = await presetsState.locator('.pb-chooser-preset').count();
    console.log(`[T5] flex preset count: ${presetCount}`);
    expect(presetCount).toBe(12);

    await expectNoOverlay(page);
});

// ============================================================
// TEST 6 — "›" in flex presets returns to layout-type selector
// ============================================================
test('Test 6 — Back button in flex presets returns to the layout-type step, presets hidden', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="flex"]');
    expect(await getDropZoneStep(page)).toBe('flex-presets');

    await page.click('.pb-dropzone-state-presets .pb-chooser-back');

    expect(await getDropZoneStep(page)).toBe('layout-type');
    await expect(page.locator('.pb-dropzone-state-layout')).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-presets')).toBeHidden();

    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 7 — Flex preset click creates the container, drop zone gone
// ============================================================
test('Test 7 — Clicking a flex preset creates the container with the chosen direction and the drop zone disappears', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="flex"]');

    await page.click('.pb-dropzone-state-presets .pb-chooser-preset[data-preset-id="50-50"]');

    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 1;
    });

    const config = await getAlpineData(page);
    const container = config.containers[0];
    console.log(`[T7] children widths: ${JSON.stringify(container.children.map(c => c.layout.width))}`);
    expect(container.children.length).toBe(2);
    expect(container.children.map(c => c.layout.width.value)).toEqual([50, 50]);
    expect(container.layout.direction).toBe('row');

    await expect(page.locator('.pb-empty-canvas')).toBeHidden();
    expect(await getDropZoneStep(page)).toBe('initial'); // reset for next time
    await expectNoOverlay(page);
});

// ============================================================
// TEST 8 — "شبکه‌ای" -> grid presets appear INSIDE the drop zone
// ============================================================
test('Test 8 — Choosing "شبکه‌ای" shows the grid presets inline, inside the drop zone', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="grid"]');

    expect(await getDropZoneStep(page)).toBe('grid-presets');
    const presetsState = page.locator('.pb-dropzone-state-presets');
    await expect(presetsState).toBeVisible();

    const presetCount = await presetsState.locator('.pb-chooser-preset').count();
    console.log(`[T8] grid preset count: ${presetCount}`);
    expect(presetCount).toBe(6);

    const expectedIds = ['grid-1', 'grid-2', 'grid-3', 'grid-2u', 'grid-3u', 'grid-4'];
    for (const id of expectedIds) {
        await expect(presetsState.locator(`.pb-chooser-preset[data-preset-id="${id}"]`)).toHaveCount(1);
    }

    // No direction toggle for the grid path — flex-only control.
    await expect(presetsState.locator('.pb-chooser-direction-toggle')).toHaveCount(0);

    await expectNoOverlay(page);
});

// ============================================================
// TEST 9 — "›" in grid presets returns to layout-type selector
// ============================================================
test('Test 9 — Back button in grid presets returns to the layout-type step, presets hidden', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="grid"]');
    expect(await getDropZoneStep(page)).toBe('grid-presets');

    await page.click('.pb-dropzone-state-presets .pb-chooser-back');

    expect(await getDropZoneStep(page)).toBe('layout-type');
    await expect(page.locator('.pb-dropzone-state-layout')).toBeVisible();
    await expect(page.locator('.pb-dropzone-state-presets')).toBeHidden();

    const config = await getAlpineData(page);
    expect(config.containers.length).toBe(0);
});

// ============================================================
// TEST 10 — Grid preset click creates the grid container, drop zone gone
// ============================================================
test('Test 10 — Clicking a grid preset creates a grid container with the right column count and the drop zone disappears', async ({ page }) => {
    await resetPageConfig(page);
    await page.click('.pb-empty-canvas-add');
    await page.click('.pb-layout-type-option[data-layout-type="grid"]');

    await page.click('.pb-dropzone-state-presets .pb-chooser-preset[data-preset-id="grid-3"]');

    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 1;
    });

    const config = await getAlpineData(page);
    const grid = config.containers[0];
    console.log(`[T10] gridCols: ${grid.layout.gridCols}, containerType: ${grid.layout.containerType}`);
    expect(grid.layout.gridCols).toBe(3);
    expect(grid.layout.containerType).toBe('grid');

    await expect(page.locator('.pb-empty-canvas')).toBeHidden();
    expect(await getDropZoneStep(page)).toBe('initial');
    await expectNoOverlay(page);
});
