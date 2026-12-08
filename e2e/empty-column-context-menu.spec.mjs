import { test, expect } from './_fixtures.mjs';

const PAGE_ID = 6;
const BUILDER_URL = `/builder/${PAGE_ID}?canvas=v1`;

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
        // Phase 3.2: the clipboard now also persists to localStorage — clear
        // it here too so a Paste-disabled assertion isn't defeated by a
        // leftover clipboard from an earlier action within the same test.
        localStorage.removeItem('artabuilder_clipboard');
        data.contextMenu = { show: false, x: 0, y: 0, containerId: null };
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
}

// Exact match on the inner label span (Phase 3.3 added "چسباندن استایل"
// alongside "چسباندن" — a menu item's full text also concatenates its
// shortcut hint, e.g. "چسباندنCtrl+V", and "چسباندن" is a genuine substring
// of "چسباندن استایل", so a plain hasText/text substring match on the whole
// item would ambiguously resolve to both).
function menuItemByLabel(scope, label) {
    return scope.locator(`.pb-context-menu-item:has(.pb-context-menu-label:text-is("${label}"))`);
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
    // corner offset. openContextMenu() pins the menu's top-left to within
    // 2px of the click coordinates (Phase 3.9), so right-clicking near a
    // small container's top-left corner makes the freshly-opened menu cover
    // the very pixel that was clicked — Playwright's actionability retry
    // then spins forever re-sampling that pixel. The center is far enough
    // from the container's own edges that the menu never lands back on top
    // of it.
    const containerWrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await containerWrapper.click({ button: 'right' });

    // Context menu should be visible
    const menu = page.locator('.pb-context-menu');
    await expect(menu).toBeVisible();

    // Check every expected action item exists, by its label text — not by
    // position, since neither is a stable contract for this menu. "افزودن
    // ستون" (Add Column) was removed entirely in Phase 3.7 — not listed
    // here, and separately asserted absent below. "چسباندن استایل" (Paste
    // Style) is Phase 3.3's new item.
    const expectedLabels = [
        'ویرایش کانتینر',
        'تکثیر',
        'افزودن کانتینر جدید',
        'کپی',
        'چسباندن',
        'چسباندن استایل',
        'ساختار',
        'حذف',
    ];
    for (const label of expectedLabels) {
        const item = menuItemByLabel(menu, label);
        await expect(item).toHaveCount(1);
        await expect(item).toBeVisible();
    }

    // Phase 3.7: "افزودن ستون" (Add Column) must be gone from the menu DOM
    // entirely, not just hidden — definition-of-done spec (e).
    await expect(menu.locator('.pb-context-menu-item', { hasText: 'افزودن ستون' })).toHaveCount(0);

    // 4 separators, stable regardless of the new Paste Style item (which
    // sits between two existing separators rather than adding one of its own)
    const separators = menu.locator('.pb-context-menu-separator');
    expect(await separators.count()).toBe(4);

    // Check paste is disabled (clipboard is empty) — selected by exact label
    const pasteItem = menuItemByLabel(menu, 'چسباندن');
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
    // Paste item should NOT be disabled now — selected by exact label (not
    // "چسباندن استایل", Phase 3.3's Paste Style item, which also matches a
    // plain substring/hasText check on "چسباندن").
    const pasteItem = menuItemByLabel(page.locator('.pb-context-menu:visible'), 'چسباندن');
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

// ============================================================
// PHASE 3 — context menu behavioral rewrite: clipboard, paste style,
// delete space redistribution, "افزودن ستون" removal, keyboard shortcuts
// ============================================================

test('Phase 3.2(a) — paste and paste-style are both disabled when the clipboard is empty', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0);
    const wrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await wrapper.click({ button: 'right' });
    const menu = page.locator('.pb-context-menu:visible');
    await expect(menuItemByLabel(menu, 'چسباندن')).toHaveClass(/disabled/);
    await expect(menuItemByLabel(menu, 'چسباندن استایل')).toHaveClass(/disabled/);
});

test('Phase 3.2(b) — paste inserts the clipboard element at the correct position, not a duplicate-in-place', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0); // parent with 2 children: A, B
    const config0 = await getAlpineData(page);
    const [aId, bId] = config0.containers[0].children.map(c => c.id);

    const parentWrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();

    // Copy A.
    await parentWrapper.locator(`.pb-container-wrapper[data-container-id="${aId}"]`).click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'کپی').click();

    // Paste on B — must land right after B in B's OWN parent list, not
    // overwrite/duplicate B itself, and not re-clone B.
    await parentWrapper.locator(`.pb-container-wrapper[data-container-id="${bId}"]`).click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'چسباندن').click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].children.length === 3;
    });

    const children = (await getAlpineData(page)).containers[0].children;
    expect(children.length).toBe(3);
    expect(children[0].id).toBe(aId); // A untouched, still first
    expect(children[1].id).toBe(bId); // B untouched, still second
    expect(children[2].id).not.toBe(aId); // the paste is a fresh clone...
    expect(children[2].id).not.toBe(bId); // ...not a duplicate of the paste target
});

test("Phase 3.4/3.5 — duplicate clone follows the parent's current flex-direction and sits flush with the source", async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0); // 2 children, row direction

    const parentWrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    const firstChild = parentWrapper.locator('.pb-container-wrapper').first();
    await firstChild.click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'تکثیر').click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].children.length === 3;
    });

    // Row direction: the clone (index 1, spliced in right after the
    // original at index 0) sits side by side with it on the same row —
    // same top (flush, no stray offset). This builder's canvas is RTL, so
    // "side by side" in a row means the clone renders to the ORIGINAL's
    // LEFT, not its right (the 3rd, pre-existing child wraps to a new row
    // here since 3×50% > 100% — irrelevant to this assertion, which only
    // compares the original to its own clone).
    let boxes = await parentWrapper.locator('.pb-container-wrapper').evaluateAll(els => els.map(el => el.getBoundingClientRect()));
    console.log(`[3.4/3.5] row boxes: ${JSON.stringify(boxes.map(b => ({ top: b.top, left: b.left })))}`);
    expect(Math.abs(boxes[0].top - boxes[1].top)).toBeLessThan(2);
    expect(boxes[1].left).toBeLessThan(boxes[0].left);

    // Flip the SAME parent to column direction and duplicate again — the
    // clone must now stack instead of sitting side by side, with no
    // special-case logic tied to the original preset (Phase 3.4).
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).config.containers[0].layout.direction = 'column';
    });
    const target = parentWrapper.locator('.pb-container-wrapper').first();
    await target.click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'تکثیر').click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].children.length === 4;
    });

    boxes = await parentWrapper.locator('.pb-container-wrapper').evaluateAll(els => els.map(el => el.getBoundingClientRect()));
    console.log(`[3.4/3.5] column boxes: ${JSON.stringify(boxes.map(b => ({ top: b.top, left: b.left })))}`);
    expect(Math.abs(boxes[0].left - boxes[1].left)).toBeLessThan(2);
    expect(boxes[1].top).toBeGreaterThan(boxes[0].top);
});

test('Phase 3.3(c) — paste style transfers only style (border color), never content or structure', async ({ page }) => {
    await resetPageConfig(page);

    // Two SEPARATE top-level containers (A and B), each dismissed to plain
    // empty containers so the structure picker doesn't interfere.
    await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).addContainer());
    await page.locator('.pb-structure-picker-skip').click();
    await page.evaluate(() => Alpine.$data(document.querySelector('[x-data]')).addContainer());
    await page.locator('.pb-structure-picker-skip').last().click();

    const config0 = await getAlpineData(page);
    const [aId, bId] = config0.containers.map(c => c.id);

    // Give A a distinct border color; give B distinct content/structure
    // markers that must survive a style-only paste untouched.
    await page.evaluate(({ aId, bId }) => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.findContainer(aId).style.border.color = '#ff0000';
        const b = data.findContainer(bId);
        b.advanced.cssId = 'keep-me';
        b.layout.direction = 'column';
    }, { aId, bId });

    await page.locator(`.pb-container-wrapper[data-container-id="${aId}"]`).click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'کپی').click();

    await page.locator(`.pb-container-wrapper[data-container-id="${bId}"]`).click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'چسباندن استایل').click();
    await page.waitForFunction((id) => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).findContainer(id).style.border.color === '#ff0000';
    }, bId);

    const bAfter = (await getAlpineData(page)).containers.find(c => c.id === bId);
    expect(bAfter.style.border.color).toBe('#ff0000'); // style DID transfer
    expect(bAfter.advanced.cssId).toBe('keep-me');      // content untouched
    expect(bAfter.layout.direction).toBe('column');     // structure/layout untouched
    expect(bAfter.children.length).toBe(0);
});

test('Phase 3.6(d) — deleting one child lets the remaining child fill 100% width via flex-grow (no manual recalculation)', async ({ page }) => {
    await resetPageConfig(page);

    // Built via the Phase 1 global chooser specifically, since ONLY those
    // preset-created children carry flex-basis + flex-grow:1 (the old
    // per-node picker's children use a bare width and don't redistribute).
    await page.click('#pb-open-chooser-btn');
    await page.click('.pb-chooser-preset[data-preset-id="50-50"]');
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });

    const parentWrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    const parentBox = await parentWrapper.locator(':scope > .pb-container-inner').boundingBox();

    // Delete the second (leaf, childless) child — no confirm dialog fires
    // for a childless container.
    const secondChild = parentWrapper.locator('.pb-container-wrapper').nth(1);
    await secondChild.click({ button: 'right' });
    await menuItemByLabel(page.locator('.pb-context-menu:visible'), 'حذف').click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].children.length === 1;
    });

    // The stored width on the survivor is untouched (still 50%) — it's
    // flex-grow:1 alone, with no sibling left to share the row with, that
    // expands the rendered box to fill the freed space. This is the actual
    // DOM assertion Phase 3.6 asks for: real rendered width, not the stored
    // percentage or the flex-basis string.
    const remainingChild = parentWrapper.locator('.pb-container-wrapper').first();
    const childBox = await remainingChild.boundingBox();
    console.log(`[3.6d] parent width: ${parentBox.width}, remaining child width: ${childBox.width}`);
    expect(childBox.width).toBeGreaterThan(parentBox.width * 0.9);
});

test('Phase 3.7(e) — "افزودن ستون" (Add Column) is absent from the context menu DOM entirely', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0);
    const wrapper = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await wrapper.click({ button: 'right' });
    const menu = page.locator('.pb-context-menu:visible');
    await expect(menu.locator('.pb-context-menu-item', { hasText: 'افزودن ستون' })).toHaveCount(0);
});

test('Phase 3.8 — Ctrl+C then Ctrl+V triggers copy+paste via keyboard', async ({ page }) => {
    await resetPageConfig(page);
    await addContainerAndApplyPreset(page, 0); // parent with 2 children

    // Select the first child specifically (not the parent) so the keyboard
    // shortcuts — which operate on `selected`, not a right-clicked target —
    // have an unambiguous node to act on.
    const config0 = await getAlpineData(page);
    const childId = config0.containers[0].children[0].id;
    await page.evaluate((id) => Alpine.$data(document.querySelector('[x-data]')).selectContainer(id), childId);

    await page.keyboard.press('Control+c');
    await expect.poll(() => page.evaluate(() => {
        const c = Alpine.$data(document.querySelector('[x-data]'))._clipboard;
        return c ? c.id : null;
    })).toBe(childId);

    const beforeCount = (await getAlpineData(page)).containers[0].children.length;
    await page.keyboard.press('Control+v');
    await page.waitForFunction((before) => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers[0].children.length === before + 1;
    }, beforeCount);

    const after = (await getAlpineData(page)).containers[0].children;
    expect(after.length).toBe(beforeCount + 1);
    // The pasted clone is a new node distinct from the copied source.
    expect(after.filter(c => c.id === childId).length).toBe(1);
});
