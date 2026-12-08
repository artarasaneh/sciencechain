import { chromium } from 'playwright';

const BASE = 'http://127.0.0.1:8000';
let passed = 0, failed = 0;

function check(label, condition) {
    if (condition) { passed++; console.log(`  ✅ ${label}`); }
    else { failed++; console.log(`  ❌ ${label}`); }
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();

    // Accept all confirms
    page.on('dialog', d => d.accept());

    // Login
    await page.goto(`${BASE}/login`);
    const token = await page.locator('form[action*="login"] input[name="_token"]').first().inputValue();
    await page.request.post(`${BASE}/login`, {
        form: { _token: token, email: 'admin@example.com', password: 'test1234' }
    });

    // Reset test page to empty
    await page.goto(`${BASE}/builder/6?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await page.waitForTimeout(800);

    // Clear all containers via JS
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.config.containers = [];
        app.saveHistory();
    });
    await page.waitForTimeout(300);

    // ═══════════════════════════════════════════════════════
    console.log('\n═══ FIX 2: SUBTLE BORDER ON EMPTY NESTED COLUMNS ═══');
    // ═══════════════════════════════════════════════════════

    // Add container + apply 2-column preset
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.addContainer();
    });
    await page.waitForTimeout(500);

    // Apply 2-column preset
    await page.locator('.pb-structure-preset').first().click();
    await page.waitForTimeout(500);

    // Check that empty-nested class exists on children areas
    const emptyNestedCount = await page.locator('.pb-children-area.empty-nested').count();
    check('Empty nested columns have .empty-nested class', emptyNestedCount >= 1);

    // Check computed border style
    const borderStyle = await page.evaluate(() => {
        const el = document.querySelector('.pb-children-area.empty-nested');
        if (!el) return null;
        const s = window.getComputedStyle(el);
        return { border: s.border, borderStyle: s.borderStyle, borderColor: s.borderColor, minHeight: s.minHeight };
    });
    check('Border is dashed (not none)', borderStyle && borderStyle.borderStyle === 'dashed');
    check('Min-height is 60px', borderStyle && borderStyle.minHeight === '60px');
    console.log('   Computed:', JSON.stringify(borderStyle));

    await page.screenshot({ path: 'e2e/fix2-border.png', fullPage: true });

    // ═══════════════════════════════════════════════════════
    console.log('\n═══ FIX 1: CONTEXT MENU — افزودن ستون ═══');
    // ═══════════════════════════════════════════════════════

    // Right-click on root container (flex, has 2 children)
    const rootContainer = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await rootContainer.click({ button: 'right' });
    await page.waitForTimeout(300);

    const ctxMenu = page.locator('.pb-context-menu');
    check('Context menu visible', await ctxMenu.isVisible());

    // Check "افزودن ستون" exists and is visible
    const addColItem = ctxMenu.locator('text=افزودن ستون');
    const addColVisible = await addColItem.isVisible().catch(() => false);
    check('افزودن ستون visible for flex container', addColVisible);

    // Check it's not disabled (< 12 children)
    const addColDisabled = await addColItem.evaluate(el => el.classList.contains('disabled')).catch(() => true);
    check('افزودن ستون enabled (< 12 children)', !addColDisabled);

    await page.screenshot({ path: 'e2e/fix1-context-menu.png', fullPage: true });

    // Get children count before
    const childrenBefore = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers[0].children.length;
    });

    // Click it
    await addColItem.click();
    await page.waitForTimeout(500);

    const childrenAfter = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers[0].children.length;
    });
    check(`Children increased (${childrenBefore} → ${childrenAfter})`, childrenAfter === childrenBefore + 1);

    // Check menu closed
    check('Context menu closed after click', !(await ctxMenu.isVisible()));

    // Check equal widths
    const widths = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers[0].children.map(c => c.layout.width.value);
    });
    const allEqual = widths.every(w => Math.abs(w - widths[0]) < 0.1);
    check(`Widths redistributed equally: [${widths.map(w => w.toFixed(1)).join(', ')}]`, allEqual);

    // Test grid container — "افزودن ستون" should be hidden
    console.log('\n   Testing grid container...');
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.addGrid();
    });
    await page.waitForTimeout(500);

    // Right-click on the grid container (last one)
    const gridContainer = page.locator('#pb-canvas > .pb-container-wrapper').last();
    await gridContainer.click({ button: 'right' });
    await page.waitForTimeout(300);

    const addColForGrid = page.locator('.pb-context-menu >> text=افزودن ستون');
    const gridColVisible = await addColForGrid.isVisible().catch(() => false);
    check('افزودن ستون hidden for grid container', !gridColVisible);

    // Close menu
    await page.keyboard.press('Escape');
    await page.waitForTimeout(200);

    // ═══════════════════════════════════════════════════════
    console.log('\n═══ FIX 3: DUPLICATE PLACEMENT (SIBLING) ═══');
    // ═══════════════════════════════════════════════════════

    // Reset to clean state: one container with 2 children
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.config.containers = [];
        app.saveHistory();
    });
    await page.waitForTimeout(300);

    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.addContainer();
    });
    await page.waitForTimeout(300);
    await page.locator('.pb-structure-preset').first().click();
    await page.waitForTimeout(500);

    // Add a second root container
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.addContainer();
    });
    await page.waitForTimeout(300);

    // Now we have 2 root containers. Duplicate the first one.
    const rootIds = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers.map(c => c.id);
    });
    console.log(`   Root containers before: [${rootIds.join(', ')}]`);

    // Duplicate first container
    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        app.duplicateContainer(app.config.containers[0].id);
    });
    await page.waitForTimeout(300);

    const rootIdsAfter = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers.map(c => c.id);
    });
    console.log(`   Root containers after:  [${rootIdsAfter.join(', ')}]`);

    // Clone should be at index 1 (right after original at index 0)
    check('Clone is at index 1 (sibling of original)', rootIdsAfter.length === 3 && rootIdsAfter[0] === rootIds[0] && rootIdsAfter[2] === rootIds[1]);

    // All IDs unique
    const allIds = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        const ids = [];
        function collect(node) { ids.push(node.id); (node.children || []).forEach(collect); }
        app.config.containers.forEach(collect);
        return ids;
    });
    const uniqueIds = new Set(allIds);
    check(`All IDs unique (${allIds.length} total, ${uniqueIds.size} unique)`, allIds.length === uniqueIds.size);

    // Test nested duplicate — duplicate first child of first container
    const nestedBefore = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers[0].children.map(c => c.id);
    });
    console.log(`   Nested children before: [${nestedBefore.join(', ')}]`);

    await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        const firstChild = app.config.containers[0].children[0];
        app.duplicateContainer(firstChild.id);
    });
    await page.waitForTimeout(300);

    const nestedAfter = await page.evaluate(() => {
        const app = document.querySelector('[x-data]')._x_dataStack[0];
        return app.config.containers[0].children.map(c => c.id);
    });
    console.log(`   Nested children after:  [${nestedAfter.join(', ')}]`);

    check('Nested clone at index 1 (after original)', nestedAfter.length === 3 && nestedAfter[0] === nestedBefore[0] && nestedAfter[2] === nestedBefore[1]);

    await page.screenshot({ path: 'e2e/fix3-duplicate.png', fullPage: true });

    // ═══════════════════════════════════════════════════════
    console.log(`\n═══ RESULTS: ${passed} passed, ${failed} failed ═══`);
    // ═══════════════════════════════════════════════════════

    await browser.close();
})();
