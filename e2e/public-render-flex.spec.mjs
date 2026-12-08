import { test, expect } from './_fixtures.mjs';

const BUILDER_URL = '/builder/6?canvas=v1';
const PUBLIC_URL = '/test-page';

async function waitForAlpineReady(page) {
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

test('public render: flex columns are side-by-side with correct layout', async ({ page }) => {
    // Step 1: Create a page with 2-column flex layout via builder
    await page.goto(BUILDER_URL);
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await waitForAlpineReady(page);

    // Clear and create a 2-column layout with some content
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        data.config.containers = [];
        data.selected = null;
    });
    await expect(page.locator('.pb-container-wrapper')).toHaveCount(0);

    // Add container — the applyStructurePreset() call right after reads the
    // container back via its own evaluate() on the same synchronous chain,
    // so there's nothing async to wait out here.
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        Alpine.$data(el).addContainer();
    });

    // Apply 50/50 preset
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const c = data.config.containers[0];
        data.applyStructurePreset(c.id, 0);
        return c.id;
    });
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const c = Alpine.$data(el).config.containers[0];
        return c && c.children.length === 2;
    });

    // Add heading widgets to both columns so they're visible
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = Alpine.$data(el);
        const parent = data.config.containers[0];
        parent.children.forEach((col, i) => {
            col.children.push({
                id: 'w_test_' + i,
                type: 'widget',
                widget: 'heading',
                content: { text: 'Column ' + (i + 1), tag: 'h2', color: '#1e293b', align: 'center', fontSize: 24, fontWeight: 700 },
                advanced: {}
            });
        });
    });
    // Rendered heading text is the real signal the widget push reached the DOM.
    await expect(page.getByText('Column 1')).toBeVisible();
    await expect(page.getByText('Column 2')).toBeVisible();

    // Save the page
    await Promise.all([
        page.waitForResponse((r) => /\/api\/builder\/\d+\/save$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST'),
        page.click('button:has-text("ذخیره")'),
    ]);

    // Step 2: Open public URL and measure layout
    await page.goto(PUBLIC_URL);
    await page.waitForSelector('.pb-c', { timeout: 10000 });

    const measurements = await page.evaluate(() => {
        const allContainers = document.querySelectorAll('.pb-c');
        const outerContainer = allContainers[0];
        if (!outerContainer) return { error: 'No .pb-c found' };

        const outerStyle = window.getComputedStyle(outerContainer);

        // The inner wrapper is the first child div of the outer container
        // (skip overlay/divider divs — find the one with children containers)
        let innerWrapper = null;
        for (const child of outerContainer.children) {
            if (child.tagName === 'DIV' && child.querySelector('.pb-c')) {
                innerWrapper = child;
                break;
            }
        }
        if (!innerWrapper) return { error: 'No inner wrapper found', outerHTML: outerContainer.innerHTML.substring(0, 500) };

        const innerStyle = window.getComputedStyle(innerWrapper);
        const childContainers = innerWrapper.querySelectorAll(':scope > .pb-c');

        return {
            outerDisplay: outerStyle.display,
            outerWidth: outerContainer.offsetWidth,
            outerClientWidth: outerContainer.clientWidth,
            innerWidth: innerWrapper.offsetWidth,
            innerClientWidth: innerWrapper.clientWidth,
            innerDisplay: innerStyle.display,
            innerFlexDirection: innerStyle.flexDirection,
            innerFlexWrap: innerStyle.flexWrap,
            innerGap: innerStyle.gap,
            innerRowGap: innerStyle.rowGap,
            innerColumnGap: innerStyle.columnGap,
            innerJustifyContent: innerStyle.justifyContent,
            innerAlignItems: innerStyle.alignItems,
            innerInlineStyle: innerWrapper.getAttribute('style'),
            bodyWidth: document.body.clientWidth,
            childCount: childContainers.length,
            childWidths: Array.from(childContainers).map(c => c.offsetWidth),
            childComputedWidths: Array.from(childContainers).map(c => window.getComputedStyle(c).width),
            childInlineStyles: Array.from(childContainers).map(c => (c.getAttribute('style') || '').substring(0, 200)),
            childTops: Array.from(childContainers).map(c => Math.round(c.getBoundingClientRect().top)),
            childDisplays: Array.from(childContainers).map(c => window.getComputedStyle(c).display),
        };
    });

    console.log('\n=== PUBLIC RENDER FLEX LAYOUT ===');
    console.log('Body width:', measurements.bodyWidth);
    console.log('Outer container display:', measurements.outerDisplay);
    console.log('Outer container offsetWidth:', measurements.outerWidth);
    console.log('Outer container clientWidth:', measurements.outerClientWidth);
    console.log('Inner wrapper offsetWidth:', measurements.innerWidth);
    console.log('Inner wrapper clientWidth:', measurements.innerClientWidth);
    console.log('Inner wrapper display:', measurements.innerDisplay);
    console.log('Inner wrapper flex-direction:', measurements.innerFlexDirection);
    console.log('Inner wrapper flex-wrap:', measurements.innerFlexWrap);
    console.log('Inner wrapper gap:', measurements.innerGap);
    console.log('Inner wrapper inline style:', measurements.innerInlineStyle);
    console.log('Child count:', measurements.childCount);
    console.log('Child widths:', measurements.childWidths);
    console.log('Child computed widths:', measurements.childComputedWidths);
    console.log('Child inline styles:', measurements.childInlineStyles);
    console.log('Child tops:', measurements.childTops);
    console.log('Child displays:', measurements.childDisplays);

    if (measurements.error) {
        throw new Error('Setup error: ' + measurements.error);
    }

    // CRITICAL ASSERTIONS:

    // 1. Outer container should be display:block (layout moved to inner)
    expect(measurements.outerDisplay).toBe('block');

    // 2. Inner wrapper should be display:flex with row direction
    expect(measurements.innerDisplay).toBe('flex');
    expect(measurements.innerFlexDirection).toBe('row');

    // 3. Gap should be on inner wrapper (20px default)
    expect(measurements.innerColumnGap).toBe('20px');
    expect(measurements.innerRowGap).toBe('20px');

    // 4. Two child containers exist
    expect(measurements.childCount).toBe(2);

    // 5. Children are side-by-side (same top position)
    expect(Math.abs(measurements.childTops[0] - measurements.childTops[1])).toBeLessThan(5);

    // 6. Each child takes approximately half the available width (accounting for gap)
    // Available = inner wrapper client width; each = (available - gap) / 2
    const available = measurements.innerClientWidth;
    const expectedChildWidth = (available - 20) / 2;
    for (const w of measurements.childWidths) {
        expect(w).toBeGreaterThanOrEqual(expectedChildWidth - 10);
        expect(w).toBeLessThanOrEqual(expectedChildWidth + 10);
    }
});
