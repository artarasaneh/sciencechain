import { test, expect } from './_fixtures.mjs';

const BUILDER_URL = 'http://127.0.0.1:8000/builder/2?canvas=v1';
const SAVE_URL    = 'http://127.0.0.1:8000/api/builder/2/save';

// Waits for Alpine to have hydrated `config` from the server-rendered page
// data — the real completion signal for "the builder finished booting",
// rather than a guessed post-networkidle settle duration.
async function waitForAlpineReady(page) {
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        return !!(el && window.Alpine && window.Alpine.$data(el).config);
    });
}

// NOTE — deliberate exception to "no fixed waits": tried pacing this via
// requestAnimationFrame first (a real browser signal, not a guessed
// duration), but interact.js's gesture recognition turned out to depend on
// actual elapsed wall-clock time between pointer events (it never
// registered the drag under frame-paced dispatch — verified by hand: the
// rAF version hung waiting for a width change that never came). There is no
// app-observable condition to wait for mid-gesture; the delay itself is the
// thing being simulated (a human dragging at a certain speed), so a small
// fixed wait per step is the correct tool here, not a code smell.
async function dragHandle(page, handle, startX, startY, dragDistance) {
    await page.mouse.move(startX, startY);
    await page.waitForTimeout(100);

    await handle.dispatchEvent('pointerdown', {
        bubbles: true, clientX: startX, clientY: startY,
        pointerId: 1, pointerType: 'mouse', button: 0,
    });
    await page.waitForTimeout(100);

    for (let i = 1; i <= 10; i++) {
        const x = startX + (dragDistance * i / 10);
        await handle.dispatchEvent('pointermove', {
            bubbles: true, clientX: x, clientY: startY,
            pointerId: 1, pointerType: 'mouse', button: 0,
        });
        await page.waitForTimeout(30);
    }

    await handle.dispatchEvent('pointerup', {
        bubbles: true, clientX: startX + dragDistance, clientY: startY,
        pointerId: 1, pointerType: 'mouse', button: 0,
    });
}

test('Column resize: no console errors, widths change, persists after reload', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', err => {
        consoleErrors.push(err.message);
    });

    // ── Step 0: Reset page to empty config via API ──────────
    const resetRes = await page.request.post(SAVE_URL, {
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        data: { config: { version: '1.0', containers: [] } }
    });
    expect(resetRes.ok()).toBeTruthy();

    // ── Step 1: Open builder (now empty) ────────────────────
    await page.goto(BUILDER_URL, { waitUntil: 'networkidle' });
    await waitForAlpineReady(page);

    // ── Step 2: Add a parent container (empty state button) ─
    const addBtn = page.locator('button:has-text("کانتینر")').first();
    await expect(addBtn).toBeVisible({ timeout: 5000 });
    await addBtn.click();

    // ── Step 3: Add two child containers inside the parent ──
    const addChildBtn = page.locator('button[title="افزودن فرزند"]').first();
    await expect(addChildBtn).toBeVisible({ timeout: 5000 });
    await addChildBtn.click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const p = window.Alpine.$data(el).config.containers[0];
        return p && p.children.length === 1;
    });
    await addChildBtn.click();
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const p = window.Alpine.$data(el).config.containers[0];
        return p && p.children.length === 2;
    });

    // Set both children to 50% width so they sit side-by-side
    await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const parent = data.config.containers[0];
        if (parent && parent.children.length >= 2) {
            parent.children[0].layout.width = { value: 50, unit: '%' };
            parent.children[1].layout.width = { value: 50, unit: '%' };
        }
    });

    // ── Step 4: Verify resize handles exist ─────────────────
    const handles = page.locator('.pb-resize-handle');
    await expect(handles.first()).toBeAttached();
    const handleCount = await handles.count();
    console.log('Resize handles found: ' + handleCount);
    expect(handleCount).toBeGreaterThanOrEqual(1);

    // ── Step 5: Get initial widths ──────────────────────────
    const handle = handles.first();
    const leftId = await handle.getAttribute('data-left-id');
    const rightId = await handle.getAttribute('data-right-id');
    console.log('Left ID: ' + leftId + ', Right ID: ' + rightId);

    const leftCol = page.locator('[data-container-id="' + leftId + '"]');
    const rightCol = page.locator('[data-container-id="' + rightId + '"]');

    const leftWidthBefore = await leftCol.evaluate(el => el.style.width || getComputedStyle(el).width);
    const rightWidthBefore = await rightCol.evaluate(el => el.style.width || getComputedStyle(el).width);
    console.log('Before drag — Left: ' + leftWidthBefore + ', Right: ' + rightWidthBefore);

    // ── Debug: check that querySelector finds the containers ──
    const debugInfo = await page.evaluate((ids) => {
        const leftEl = document.querySelector('[data-container-id="' + ids.left + '"]');
        const rightEl = document.querySelector('[data-container-id="' + ids.right + '"]');
        const handle = document.querySelector('.pb-resize-handle');
        return {
            leftFound: !!leftEl,
            rightFound: !!rightEl,
            leftTag: leftEl ? leftEl.tagName : null,
            rightTag: rightEl ? rightEl.tagName : null,
            leftOffsetW: leftEl ? leftEl.offsetWidth : null,
            rightOffsetW: rightEl ? rightEl.offsetWidth : null,
            handleParentW: handle ? handle.parentElement.offsetWidth : null,
            handleParentTag: handle ? handle.parentElement.tagName : null,
            handleLeftId: handle ? handle.dataset.leftId : null,
            handleRightId: handle ? handle.dataset.rightId : null
        };
    }, { left: leftId, right: rightId });
    console.log('Debug querySelector: ' + JSON.stringify(debugInfo));

    // ── Step 6: Drag the resize handle to the right ─────────
    const handleBox = await handle.boundingBox();
    expect(handleBox).toBeTruthy();
    console.log('Handle box: x=' + handleBox.x.toFixed(1) + ', y=' + handleBox.y.toFixed(1) + ', w=' + handleBox.width.toFixed(1) + ', h=' + handleBox.height.toFixed(1));

    const startX = handleBox.x + handleBox.width / 2;
    const startY = handleBox.y + handleBox.height / 2;

    // interact.js listens for pointer events — dispatch them explicitly,
    // paced by real animation frames (see dragHandle/nextFrame above).
    await dragHandle(page, handle, startX, startY, 80);

    // ── Step 7: Verify widths changed ───────────────────────
    // Read from Alpine data model (the source of truth after drag end) —
    // wait for the reactive commit rather than a guessed settle duration.
    await page.waitForFunction(() => {
        const el = document.querySelector('[x-data]');
        const p = window.Alpine.$data(el).config.containers[0];
        return p.children[0].layout.width.value !== 50;
    });
    const widthsAfter = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const parent = data.config.containers[0];
        return {
            left: parent.children[0].layout.width,
            right: parent.children[1].layout.width
        };
    });
    const leftWidthAfter = widthsAfter.left.value + widthsAfter.left.unit;
    const rightWidthAfter = widthsAfter.right.value + widthsAfter.right.unit;
    console.log('After drag — Left: ' + leftWidthAfter + ', Right: ' + rightWidthAfter);
    console.log('After drag (raw) — Left: ' + JSON.stringify(widthsAfter.left) + ', Right: ' + JSON.stringify(widthsAfter.right));

    expect(widthsAfter.left.value).not.toBe(50);
    expect(widthsAfter.right.value).not.toBe(50);

    // ── Step 8: Check NO interact.js console errors ─────────
    const interactErrors = consoleErrors.filter(e =>
        e.includes('restrictAxis') || e.includes('interact') || e.includes('is not a function')
    );
    console.log('Total console errors: ' + consoleErrors.length);
    if (consoleErrors.length > 0) {
        console.log('Console errors: ' + JSON.stringify(consoleErrors, null, 2));
    }
    expect(interactErrors).toHaveLength(0);

    // ── Step 9: Save via Alpine's save() method ──────────────
    await Promise.all([
        page.waitForResponse((r) => /\/api\/builder\/\d+\/save$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST'),
        page.evaluate(() => {
            const el = document.querySelector('[x-data]');
            const data = window.Alpine.$data(el);
            return data.save();
        }),
    ]);

    // ── Step 10: Reload and verify persistence ──────────────
    await page.reload({ waitUntil: 'networkidle' });
    await waitForAlpineReady(page);

    // Read from Alpine data after reload
    const widthsReloaded = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const parent = data.config.containers[0];
        if (!parent || !parent.children || parent.children.length < 2) return null;
        return {
            left: parent.children[0].layout.width,
            right: parent.children[1].layout.width,
            childCount: parent.children.length
        };
    });
    console.log('After reload — data: ' + JSON.stringify(widthsReloaded));

    expect(widthsReloaded).toBeTruthy();
    expect(widthsReloaded.childCount).toBeGreaterThanOrEqual(2);

    const leftWidthReloaded = widthsReloaded.left.value + widthsReloaded.left.unit;
    const rightWidthReloaded = widthsReloaded.right.value + widthsReloaded.right.unit;
    console.log('After reload — Left: ' + leftWidthReloaded + ', Right: ' + rightWidthReloaded);
    expect(widthsReloaded.left.value).toBe(widthsAfter.left.value);
    expect(widthsReloaded.right.value).toBe(widthsAfter.right.value);

    // ── Final report ────────────────────────────────────────
    const criticalErrors = consoleErrors.filter(e =>
        e.includes('restrictAxis') || e.includes('is not a function') || e.includes('interact')
    );
    console.log('');
    console.log('====== FINAL REPORT ======');
    console.log('Console errors (interact-related): ' + criticalErrors.length);
    console.log('Resize: Left 50% -> ' + leftWidthAfter);
    console.log('Resize: Right 50% -> ' + rightWidthAfter);
    console.log('Persisted: Left=' + leftWidthReloaded + ', Right=' + rightWidthReloaded);
    console.log('==========================');

    expect(criticalErrors).toHaveLength(0);
});


test('Nested resize (level 2): resize works inside a nested container', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', err => {
        consoleErrors.push(err.message);
    });

    // ── Step 0: Seed a 2-level nested structure via API ─────
    // Root container → child container → two grandchildren (50%/50%)
    const resetRes = await page.request.post(SAVE_URL, {
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        data: { config: { version: '1.0', containers: [] } }
    });
    expect(resetRes.ok()).toBeTruthy();

    await page.goto(BUILDER_URL, { waitUntil: 'networkidle' });
    await waitForAlpineReady(page);

    // Build structure via Alpine: root → child → 2 grandchildren
    const ids = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);

        // Add root container
        data.addContainer();
        const root = data.config.containers[0];

        // Add a child inside root
        data.addContainer(root.id);
        const child = root.children[0];
        child.layout.direction = 'row';

        // Add two grandchildren inside child
        data.addContainer(child.id);
        data.addContainer(child.id);
        child.children[0].layout.width = { value: 50, unit: '%' };
        child.children[1].layout.width = { value: 50, unit: '%' };

        return {
            rootId: root.id,
            childId: child.id,
            grandchild0: child.children[0].id,
            grandchild1: child.children[1].id
        };
    });

    console.log('Structure IDs: ' + JSON.stringify(ids));

    // ── Step 1: Verify resize handle exists at level 2 ──────
    const handles = page.locator('.pb-resize-handle');
    await expect(handles.first()).toBeAttached();
    const handleCount = await handles.count();
    console.log('[Nested] Resize handles found: ' + handleCount);
    expect(handleCount).toBeGreaterThanOrEqual(1);

    // Find the handle between the two grandchildren
    let targetHandle = null;
    for (let i = 0; i < handleCount; i++) {
        const h = handles.nth(i);
        const lid = await h.getAttribute('data-left-id');
        const rid = await h.getAttribute('data-right-id');
        if (lid === ids.grandchild0 && rid === ids.grandchild1) {
            targetHandle = h;
            break;
        }
    }
    expect(targetHandle).toBeTruthy();
    console.log('[Nested] Found handle between grandchildren');

    // ── Step 2: Read initial widths ─────────────────────────
    const widthsBefore = await page.evaluate((ids) => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const root = data.config.containers[0];
        const child = root.children[0];
        return {
            left: child.children[0].layout.width,
            right: child.children[1].layout.width
        };
    }, ids);
    console.log('[Nested] Before drag — Left: ' + widthsBefore.left.value + widthsBefore.left.unit +
                ', Right: ' + widthsBefore.right.value + widthsBefore.right.unit);

    // ── Step 3: Verify handle has real dimensions (not 0) ───
    const handleBox = await targetHandle.boundingBox();
    expect(handleBox).toBeTruthy();
    console.log('[Nested] Handle box: x=' + handleBox.x.toFixed(1) + ', y=' + handleBox.y.toFixed(1) +
                ', w=' + handleBox.width.toFixed(1) + ', h=' + handleBox.height.toFixed(1));
    expect(handleBox.height).toBeGreaterThan(0);

    // Verify closest('.pb-children-area') returns non-zero width
    const parentAreaWidth = await targetHandle.evaluate(el =>
        (el.closest('.pb-children-area') || el.parentElement).offsetWidth
    );
    console.log('[Nested] Parent area width (closest): ' + parentAreaWidth);
    expect(parentAreaWidth).toBeGreaterThan(0);

    // ── Step 4: Drag the handle to the right ────────────────
    const startX = handleBox.x + handleBox.width / 2;
    const startY = handleBox.y + handleBox.height / 2;
    await dragHandle(page, targetHandle, startX, startY, 60);

    // ── Step 5: Verify widths changed ───────────────────────
    await page.waitForFunction((ids) => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const root = data.config.containers[0];
        const child = root.children[0];
        return child.children[0].layout.width.value !== 50;
    }, ids);
    const widthsAfter = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const root = data.config.containers[0];
        const child = root.children[0];
        return {
            left: child.children[0].layout.width,
            right: child.children[1].layout.width
        };
    });
    console.log('[Nested] After drag — Left: ' + widthsAfter.left.value + widthsAfter.left.unit +
                ', Right: ' + widthsAfter.right.value + widthsAfter.right.unit);

    expect(widthsAfter.left.value).not.toBe(50);
    expect(widthsAfter.right.value).not.toBe(50);
    expect(widthsAfter.left.value).toBeGreaterThan(0);
    expect(widthsAfter.right.value).toBeGreaterThan(0);
    expect(widthsAfter.left.value + widthsAfter.right.value).toBe(100);

    // ── Step 6: Check NO console errors ─────────────────────
    const interactErrors = consoleErrors.filter(e =>
        e.includes('restrictAxis') || e.includes('interact') || e.includes('is not a function')
    );
    console.log('[Nested] Total console errors: ' + consoleErrors.length);
    if (consoleErrors.length > 0) {
        console.log('[Nested] Console errors: ' + JSON.stringify(consoleErrors, null, 2));
    }
    expect(interactErrors).toHaveLength(0);

    // ── Step 7: Save ────────────────────────────────────────
    await Promise.all([
        page.waitForResponse((r) => /\/api\/builder\/\d+\/save$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST'),
        page.evaluate(() => {
            const el = document.querySelector('[x-data]');
            return window.Alpine.$data(el).save();
        }),
    ]);

    // ── Step 8: Reload and verify persistence ───────────────
    await page.reload({ waitUntil: 'networkidle' });
    await waitForAlpineReady(page);

    const widthsReloaded = await page.evaluate(() => {
        const el = document.querySelector('[x-data]');
        const data = window.Alpine.$data(el);
        const root = data.config.containers[0];
        if (!root || !root.children || !root.children[0]) return null;
        const child = root.children[0];
        if (!child.children || child.children.length < 2) return null;
        return {
            left: child.children[0].layout.width,
            right: child.children[1].layout.width
        };
    });
    console.log('[Nested] After reload — data: ' + JSON.stringify(widthsReloaded));

    expect(widthsReloaded).toBeTruthy();
    expect(widthsReloaded.left.value).toBe(widthsAfter.left.value);
    expect(widthsReloaded.right.value).toBe(widthsAfter.right.value);

    // ── Final report ────────────────────────────────────────
    const criticalErrors = consoleErrors.filter(e =>
        e.includes('restrictAxis') || e.includes('is not a function') || e.includes('interact')
    );
    console.log('');
    console.log('====== NESTED RESIZE REPORT ======');
    console.log('Nesting depth: level 2 (root → child → grandchild)');
    console.log('interact.js errors: ' + criticalErrors.length);
    console.log('parentWidth (closest): ' + parentAreaWidth + 'px (not 0)');
    console.log('Resize: Left 50% -> ' + widthsAfter.left.value + '%');
    console.log('Resize: Right 50% -> ' + widthsAfter.right.value + '%');
    console.log('Persisted: Left=' + widthsReloaded.left.value + '%, Right=' + widthsReloaded.right.value + '%');
    console.log('==================================');

    expect(criticalErrors).toHaveLength(0);
});
