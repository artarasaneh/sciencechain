import { test, expect } from './_fixtures.mjs';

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
        data._clipboard = null;
        data.contextMenu = { show: false, x: 0, y: 0, containerId: null };
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
}

async function getAlpineData(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return JSON.parse(JSON.stringify(Alpine.$data(el).config));
    });
}

async function addContainerAndApplyPreset(page, presetIndex = 0) {
    // Add a container — the preset click below already auto-waits for the
    // picker to be actionable, so there's nothing to wait for here.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addContainer();
    });

    // Click the structure preset (index 0 = 2 equal columns)
    const presets = page.locator('.pb-structure-preset');
    await presets.nth(presetIndex).click();
    // 2 children landing in Alpine state is the real completion signal.
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });
}

// ============================================================
// TEST 1 — Fix 1: Empty nested columns have NO dashed border
// ============================================================
test('Test 1 — Fix 1: Empty nested columns have no dashed border, SortableJS still accepts drops', async ({ page }) => {
    await resetPageConfig(page);

    // Add container with 2-column preset
    await addContainerAndApplyPreset(page, 0);

    // Dismiss structure pickers inside nested columns
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const container = data.config.containers[0];
        container.children.forEach(child => {
            child.structurePickerDismissed = true;
        });
    });

    // Check: nested empty columns should have 'empty-nested' class, NOT 'empty'
    const childrenAreas = page.locator('.pb-container-wrapper .pb-container-wrapper .pb-children-area');
    await expect(childrenAreas.first()).toHaveClass(/empty-nested/);
    const count = await childrenAreas.count();
    expect(count).toBeGreaterThanOrEqual(2);

    for (let i = 0; i < count; i++) {
        const area = childrenAreas.nth(i);
        const classes = await area.getAttribute('class');
        expect(classes).toContain('empty-nested');
        expect(classes).not.toMatch(/\bempty\b(?!-nested)/);

        // Verify no dashed border via computed style
        const borderStyle = await area.evaluate(el => {
            return window.getComputedStyle(el).borderStyle;
        });
        expect(borderStyle).toBe('none');
    }

    // Verify min-height exists (SortableJS drop zone)
    const minHeight = await childrenAreas.nth(0).evaluate(el => {
        return parseInt(window.getComputedStyle(el).minHeight);
    });
    expect(minHeight).toBeGreaterThanOrEqual(40);

    // Verify SortableJS drop target works: add a widget to the first nested column
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const column = data.config.containers[0].children[0];
        data.addWidget(column.id, 'heading');
    });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const column = Alpine.$data(el).config.containers[0].children[0];
        return column.children.length === 1;
    });

    const config = await getAlpineData(page);
    expect(config.containers[0].children[0].children.length).toBe(1);
    expect(config.containers[0].children[0].children[0].widget).toBe('heading');
});

// ============================================================
// TEST 2 — Fix 1: Top-level empty container still shows dashed border
// ============================================================
test('Test 2 — Fix 1: Top-level (depth=0) empty container still has dashed border', async ({ page }) => {
    await resetPageConfig(page);

    // Add a container and dismiss structure picker
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.addContainer();
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(1);

    // Dismiss structure picker
    const skipBtn = page.locator('.pb-structure-picker-skip');
    if (await skipBtn.isVisible()) {
        await skipBtn.click();
        await expect(skipBtn).toBeHidden();
    }

    // The top-level children area should have 'empty' class (not 'empty-nested')
    const topArea = page.locator('#pb-canvas > .pb-container-wrapper > .pb-container-inner > .pb-children-area');
    const classes = await topArea.getAttribute('class');
    expect(classes).toContain('empty');
    expect(classes).not.toContain('empty-nested');

    // Verify dashed border is visible
    const borderStyle = await topArea.evaluate(el => {
        return window.getComputedStyle(el).borderStyle;
    });
    expect(borderStyle).toBe('dashed');
});

// ============================================================
// TEST 3 — Fix 2: Context menu appears with all items
// ============================================================
test('Test 3 — Fix 2: Right-click shows context menu with all items, default menu suppressed', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0);

    // Right-click at the container's CENTER (default position), not a fixed
    // corner offset. openContextMenu() pins the menu's top-left to the exact
    // click coordinates with zero offset, so right-clicking near a small
    // container's top-left corner makes the freshly-opened menu cover the
    // very pixel that was clicked — Playwright's actionability retry then
    // spins forever re-sampling that pixel. The center is far enough from
    // the container's own edges that the menu never lands back on top of it.
    const containerWrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await containerWrapper.click({ button: 'right' });

    // Context menu should be visible
    const menu = page.locator('.pb-context-menu');
    await expect(menu).toBeVisible();

    // Check every expected action item exists, by its visible text — not by
    // position. The menu also renders a conditional 8th item ("افزودن ستون")
    // via x-show when the target isn't a grid container; x-show only toggles
    // display:none, so Playwright's .count()/.nth() still see it in the DOM.
    // A fixed total-item-count or positional index is not a stable contract
    // for this menu; text identity is.
    const expectedLabels = [
        'ویرایش کانتینر',
        'تکثیر',
        'افزودن کانتینر جدید',
        'کپی',
        'چسباندن',
        'ساختار',
        'حذف',
    ];
    for (const label of expectedLabels) {
        const item = menu.locator('.pb-context-menu-item', { hasText: label });
        await expect(item).toHaveCount(1);
        await expect(item).toBeVisible();
    }

    // Check 4 separators (stable regardless of the conditional item, which
    // sits between two existing separators rather than adding one of its own)
    const separators = menu.locator('.pb-context-menu-separator');
    expect(await separators.count()).toBe(4);

    // Check paste is disabled (clipboard is empty) — selected by text
    const pasteItem = menu.locator('.pb-context-menu-item', { hasText: 'چسباندن' });
    const pasteClasses = await pasteItem.getAttribute('class');
    expect(pasteClasses).toContain('disabled');

    // Check menu position is within viewport
    const box = await menu.boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.y).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(1400);
    expect(box.y + box.height).toBeLessThanOrEqual(900);

    // Click outside to close — the assertion below already auto-retries,
    // so there's nothing to wait for beforehand.
    await page.click('#pb-canvas-wrap', { position: { x: 10, y: 10 } });
    await expect(menu).not.toBeVisible();
});

// ============================================================
// TEST 4 — Fix 2: Context menu actions work
// ============================================================
test('Test 4 — Fix 2: Duplicate, Copy/Paste, Delete confirmation, Structure confirmation', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0);

    // Helper to open context menu via Alpine directly (avoids overlay bar intercepting)
    async function openCtxMenu(containerIndex = 0) {
        await page.evaluate((idx) => {
            const el = document.querySelector('[x-data]');
            const data = Alpine.$data(el);
            const cid = data.config.containers[idx].id;
            data.selectContainer(cid);
            data.contextMenu = { show: true, x: 300, y: 300, containerId: cid };
        }, containerIndex);
        await expect(page.locator('.pb-context-menu')).toBeVisible();
    }

    // Helper to click a visible menu item by its label text — every item's
    // handler closes the menu as a side effect, so waiting for that close is
    // a real, shared completion signal across duplicate/copy/paste/delete/
    // structure. Selecting by text (not position) is immune to the menu's
    // conditional 8th item ("افزودن ستون", x-show'd in/out depending on
    // container type) shifting everything after it by one index.
    async function clickMenuItemByText(label) {
        const menu = page.locator('.pb-context-menu:visible');
        await menu.locator('.pb-context-menu-item', { hasText: label }).click();
        await expect(page.locator('.pb-context-menu')).toBeHidden();
    }

    // --- 4a: Duplicate ---
    const origId = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].id;
    });

    await openCtxMenu(0);
    await clickMenuItemByText('تکثیر');

    let config = await getAlpineData(page);
    expect(config.containers.length).toBe(2);
    expect(config.containers[1].id).not.toBe(origId);
    expect(config.containers[1].children[0].id).not.toBe(config.containers[0].children[0].id);

    // --- 4b: Copy + Paste ---
    await openCtxMenu(0);
    await clickMenuItemByText('کپی');

    await openCtxMenu(0);
    // Paste item should NOT be disabled now — selected by text
    const pasteItem = page.locator('.pb-context-menu:visible .pb-context-menu-item', { hasText: 'چسباندن' });
    const pasteClasses = await pasteItem.getAttribute('class');
    expect(pasteClasses).not.toContain('disabled');
    await pasteItem.click();
    await expect(page.locator('.pb-context-menu')).toBeHidden();

    config = await getAlpineData(page);
    expect(config.containers.length).toBe(3);
    const allIds = config.containers.map(c => c.id);
    const uniqueIds = new Set(allIds);
    expect(uniqueIds.size).toBe(3);

    // --- 4c: Delete with children — confirmation dialog ---
    page.on('dialog', async dialog => {
        await dialog.accept();
    });

    const containersBeforeDelete = config.containers.length;
    await openCtxMenu(0);
    await page.locator('.pb-context-menu:visible .pb-context-menu-item.danger').click();
    await page.waitForFunction((before) => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length < before;
    }, containersBeforeDelete);

    config = await getAlpineData(page);
    expect(config.containers.length).toBe(2);

    // --- 4d: Structure with children — confirmation dialog ---
    page.removeAllListeners('dialog');

    let structureDialogSeen = false;
    page.on('dialog', async dialog => {
        if (dialog.message().includes('ساختار')) {
            structureDialogSeen = true;
        }
        await dialog.accept();
    });

    await openCtxMenu(0);
    await clickMenuItemByText('ساختار');

    expect(structureDialogSeen).toBe(true);

    config = await getAlpineData(page);
    expect(config.containers[0].children.length).toBe(0);
    expect(config.containers[0].structurePickerDismissed).toBe(false);
});

// ============================================================
// TEST 5 — Regression: Grid cell placeholders unchanged
// ============================================================
test('Test 5 — Regression: Grid cell placeholders are unaffected', async ({ page }) => {
    await resetPageConfig(page);

    // Add a Grid container
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addGrid();
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(1);

    // Dismiss structure picker on grid
    const skipBtn = page.locator('.pb-structure-picker-skip');
    if (await skipBtn.isVisible()) {
        await skipBtn.click();
        await expect(skipBtn).toBeHidden();
    }

    // Grid placeholders should still have dashed border
    const placeholders = page.locator('.pb-grid-cell-placeholder');
    const count = await placeholders.count();
    expect(count).toBeGreaterThan(0);

    for (let i = 0; i < count; i++) {
        const borderStyle = await placeholders.nth(i).evaluate(el => {
            return window.getComputedStyle(el).borderStyle;
        });
        expect(borderStyle).toBe('dashed');
    }
});
