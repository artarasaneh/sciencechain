import { test, expect } from './_fixtures.mjs';

const BUILDER_URL = '/builder/6?canvas=v1';
const HANDLE_WIDTH = 8;

async function waitForBuilder(page) {
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

function alpine(page) {
    return page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el);
    });
}

async function clearContainers(page) {
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.config.containers = [];
        data.selected = null;
        data.isDirty = false;
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);
}

async function addContainerAndPickPreset(page, presetIndex) {
    // The container-id read right after is a plain evaluate() in the same
    // synchronous chain as addContainer(), so there's no gap to wait out.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addContainer();
    });

    const containerId = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers;
        return c[c.length - 1].id;
    });

    await page.evaluate(({ id, idx }) => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).applyStructurePreset(id, idx);
    }, { id: containerId, idx: presetIndex });
    // Wait for the children Alpine actually created (works for every preset,
    // including the single-column one that has no resize handle at all).
    await page.waitForFunction(({ id }) => {
        const find = (list) => {
            for (const c of list) {
                if (c.id === id) return c;
                const found = find(c.children || []);
                if (found) return found;
            }
            return null;
        };
        const el = document.querySelector('[x-data]');
        const container = find(Alpine.$data(el).config.containers);
        return container && container.children.length > 0;
    }, { id: containerId });

    return containerId;
}

async function measureColumns(page, parentId) {
    return page.evaluate((pid) => {
        const parentEl = document.querySelector(`[data-container-id="${pid}"]`);
        const childrenArea = parentEl.querySelector('.pb-children-area');
        const parentWidth = childrenArea.offsetWidth;

        const wrappers = [];
        const handles = [];
        for (const child of childrenArea.querySelectorAll('*')) {
            if (child.classList.contains('pb-container-wrapper')) wrappers.push(child);
            if (child.classList.contains('pb-resize-handle')) handles.push(child);
        }

        return {
            parentWidth,
            wrapperCount: wrappers.length,
            handleCount: handles.length,
            wrapperWidths: wrappers.map(w => Math.round(w.offsetWidth * 10) / 10),
            wrapperTops: wrappers.map(w => Math.round(w.getBoundingClientRect().top)),
            handleWidths: handles.map(h => h.offsetWidth),
            totalUsed: wrappers.reduce((s, w) => s + w.offsetWidth, 0) + handles.reduce((s, h) => s + h.offsetWidth, 0),
        };
    }, parentId);
}

// ═════════════════════════════════════════════════════════════════
// TEST 1: Two equal columns (50/50) — preset index 0
// ═════════════════════════════════════════════════════════════════
test('2 columns: each ~50% minus half handle, side by side', async ({ page }) => {
    await page.goto(BUILDER_URL);
    await waitForBuilder(page);
    await clearContainers(page);

    const containerId = await addContainerAndPickPreset(page, 0);
    const m = await measureColumns(page, containerId);

    console.log('=== 2 COLUMNS (50/50) ===');
    console.log('Parent width:', m.parentWidth);
    console.log('Wrapper widths:', m.wrapperWidths);
    console.log('Handle widths:', m.handleWidths);
    console.log('Total used:', Math.round(m.totalUsed));

    expect(m.wrapperCount).toBe(2);
    expect(m.handleCount).toBe(1);

    // deduction = ((N-1)*handleWidth + (2N-2)*gap_col) / N
    // For 2 cols with gap=20: (1*8 + 2*20) / 2 = 24
    const N = 2;
    const GAP_COL = 20;
    const deduction = ((N - 1) * HANDLE_WIDTH + (2 * N - 2) * GAP_COL) / N;
    const expectedW = (m.parentWidth * 50 / 100) - deduction;
    for (const w of m.wrapperWidths) {
        expect(w).toBeGreaterThan(expectedW - 5);
        expect(w).toBeLessThan(expectedW + 5);
    }

    expect(Math.abs(m.wrapperTops[0] - m.wrapperTops[1])).toBeLessThan(5);
    expect(m.totalUsed).toBeLessThanOrEqual(m.parentWidth + 1);
});

// ═════════════════════════════════════════════════════════════════
// TEST 2: Three equal columns (33/33/34) — preset index 1
// ═════════════════════════════════════════════════════════════════
test('3 columns: each ~33% minus handle share, side by side', async ({ page }) => {
    await page.goto(BUILDER_URL);
    await waitForBuilder(page);
    await clearContainers(page);

    const containerId = await addContainerAndPickPreset(page, 1);
    const m = await measureColumns(page, containerId);

    console.log('\n=== 3 COLUMNS (33/33/34) ===');
    console.log('Parent width:', m.parentWidth);
    console.log('Wrapper widths:', m.wrapperWidths);
    console.log('Handle widths:', m.handleWidths);
    console.log('Total used:', Math.round(m.totalUsed));

    expect(m.wrapperCount).toBe(3);
    expect(m.handleCount).toBe(2);

    // deduction = ((N-1)*8 + (2N-2)*20) / N = (2*8 + 4*20)/3 = 32
    const N3 = 3, GAP3 = 20;
    const deduction = ((N3 - 1) * HANDLE_WIDTH + (2 * N3 - 2) * GAP3) / N3;
    for (let i = 0; i < m.wrapperWidths.length; i++) {
        const nominalPct = i < 2 ? 33.33 : 33.34;
        const expectedW = (m.parentWidth * nominalPct / 100) - deduction;
        expect(m.wrapperWidths[i]).toBeGreaterThan(expectedW - 5);
        expect(m.wrapperWidths[i]).toBeLessThan(expectedW + 5);
    }

    const baseTop = m.wrapperTops[0];
    for (const t of m.wrapperTops) {
        expect(Math.abs(t - baseTop)).toBeLessThan(5);
    }

    expect(m.totalUsed).toBeLessThanOrEqual(m.parentWidth + 1);
});

// ═════════════════════════════════════════════════════════════════
// TEST 3: Four equal columns (25/25/25/25) — preset index 3
// ═════════════════════════════════════════════════════════════════
test('4 columns: each ~25% minus handle share, side by side', async ({ page }) => {
    await page.goto(BUILDER_URL);
    await waitForBuilder(page);
    await clearContainers(page);

    const containerId = await addContainerAndPickPreset(page, 3);
    const m = await measureColumns(page, containerId);

    console.log('\n=== 4 COLUMNS (25/25/25/25) ===');
    console.log('Parent width:', m.parentWidth);
    console.log('Wrapper widths:', m.wrapperWidths);
    console.log('Handle widths:', m.handleWidths);
    console.log('Total used:', Math.round(m.totalUsed));

    expect(m.wrapperCount).toBe(4);
    expect(m.handleCount).toBe(3);

    // deduction = ((N-1)*8 + (2N-2)*20) / N = (3*8 + 6*20)/4 = 36
    const N4 = 4, GAP4 = 20;
    const deduction = ((N4 - 1) * HANDLE_WIDTH + (2 * N4 - 2) * GAP4) / N4;
    const expectedW = (m.parentWidth * 25 / 100) - deduction;
    for (const w of m.wrapperWidths) {
        expect(w).toBeGreaterThan(expectedW - 5);
        expect(w).toBeLessThan(expectedW + 5);
    }

    const baseTop = m.wrapperTops[0];
    for (const t of m.wrapperTops) {
        expect(Math.abs(t - baseTop)).toBeLessThan(5);
    }

    expect(m.totalUsed).toBeLessThanOrEqual(m.parentWidth + 1);
});

// ═════════════════════════════════════════════════════════════════
// TEST 4: Gap is visible between columns in canvas
// ═════════════════════════════════════════════════════════════════
test('gap between columns is visible in canvas', async ({ page }) => {
    await page.goto(BUILDER_URL);
    await waitForBuilder(page);
    await clearContainers(page);

    const containerId = await addContainerAndPickPreset(page, 0);

    const gapInfo = await page.evaluate((parentId) => {
        const parentEl = document.querySelector(`[data-container-id="${parentId}"]`);
        const childrenArea = parentEl.querySelector('.pb-children-area');
        const style = window.getComputedStyle(childrenArea);
        return {
            gap: style.gap,
            rowGap: style.rowGap,
            columnGap: style.columnGap,
            inlineStyle: childrenArea.getAttribute('style') || '',
        };
    }, containerId);

    console.log('\n=== GAP TEST ===');
    console.log('Gap:', gapInfo.gap);
    console.log('Row gap:', gapInfo.rowGap);
    console.log('Column gap:', gapInfo.columnGap);
    console.log('Children area style:', gapInfo.inlineStyle);

    expect(gapInfo.columnGap).toBe('20px');
    expect(gapInfo.rowGap).toBe('20px');
});

// ═════════════════════════════════════════════════════════════════
// TEST 5: Regression — single column and grid containers unchanged
// ═════════════════════════════════════════════════════════════════
test('regression: single container and grid work correctly', async ({ page }) => {
    await page.goto(BUILDER_URL);
    await waitForBuilder(page);
    await clearContainers(page);

    // Single full-width column (preset 4)
    await addContainerAndPickPreset(page, 4);

    // Grid container
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addGrid();
    });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return Alpine.$data(el).config.containers.length === 2;
    });

    const results = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const containers = data.config.containers;

        return containers.map(c => {
            const domEl = document.querySelector(`[data-container-id="${c.id}"]`);
            if (!domEl) return { id: c.id, type: c.layout.containerType, found: false };
            const inner = domEl.querySelector('.pb-container-inner');
            const childrenArea = domEl.querySelector('.pb-children-area');
            return {
                id: c.id,
                type: c.layout.containerType,
                found: true,
                wrapperWidth: domEl.offsetWidth,
                innerWidth: inner ? inner.offsetWidth : null,
                innerDisplay: inner ? window.getComputedStyle(inner).display : null,
                childrenAreaDisplay: childrenArea ? window.getComputedStyle(childrenArea).display : null,
            };
        });
    });

    console.log('\n=== REGRESSION TEST ===');
    for (const r of results) {
        console.log(`${r.type}: wrapper=${r.wrapperWidth}px, inner=${r.innerWidth}px, innerDisplay=${r.innerDisplay}, childrenDisplay=${r.childrenAreaDisplay}`);
    }

    for (const r of results) {
        expect(r.found).toBe(true);
        expect(r.innerDisplay).toBe('block');
        expect(r.innerWidth).toBeGreaterThan(0);
        expect(Math.abs(r.wrapperWidth - r.innerWidth)).toBeLessThan(10);

        if (r.type === 'grid') {
            expect(r.childrenAreaDisplay).toBe('grid');
        } else {
            expect(r.childrenAreaDisplay).toBe('flex');
        }
    }
});
