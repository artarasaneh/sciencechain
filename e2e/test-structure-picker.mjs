import { chromium } from 'playwright';

const BASE = 'http://127.0.0.1:8000';

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();

    // Login
    await page.goto(`${BASE}/login`);
    const token = await page.locator('form[action*="login"] input[name="_token"]').first().inputValue();
    const loginResp = await page.request.post(`${BASE}/login`, {
        form: { _token: token, email: 'admin@example.com', password: 'test1234' }
    });
    console.log('   Login response:', loginResp.status());
    await page.goto(`${BASE}/admin/pages`);
    const loggedIn = !page.url().includes('login');
    console.log(`✅ Login ${loggedIn ? 'OK' : 'FAILED'}, URL: ${page.url()}`);

    // Go to Alpine builder for test-page (id=6, reset to empty)
    await page.goto(`${BASE}/builder/6?canvas=v1`);
    await page.waitForSelector('#pb-canvas', { timeout: 10000 });
    await page.waitForTimeout(1000);
    console.log('✅ Builder loaded');

    // ── TEST 1: Add root container → should show picker ──
    console.log('\n═══ TEST 1: Root container picker ═══');
    const addContainerBtn = page.locator('text=کانتینر').first();
    await addContainerBtn.click();
    await page.waitForTimeout(500);

    let pickerCount = await page.locator('.pb-structure-picker').count();
    console.log(`   Pickers visible: ${pickerCount}`);
    console.log(`   Root has picker? ${pickerCount === 1 ? '✅ PASS' : '❌ FAIL'}`);

    await page.screenshot({ path: 'e2e/ss-01-root-picker.png', fullPage: true });

    // ── TEST 2: Click "2 columns" → children should NOT have picker ──
    console.log('\n═══ TEST 2: After applying 2-column preset ═══');
    await page.locator('.pb-structure-preset').first().click();
    await page.waitForTimeout(700);

    pickerCount = await page.locator('.pb-structure-picker').count();
    const childWrappers = await page.locator('.pb-container-wrapper .pb-container-wrapper').count();
    console.log(`   Child containers: ${childWrappers}`);
    console.log(`   Pickers visible: ${pickerCount}`);
    console.log(`   Children have NO picker? ${pickerCount === 0 ? '✅ PASS' : '❌ FAIL (found ' + pickerCount + ')'}`);

    await page.screenshot({ path: 'e2e/ss-02-after-preset.png', fullPage: true });

    // ── TEST 3: Add manual child inside first column → should show picker ──
    console.log('\n═══ TEST 3: Manual child container inside column ═══');
    // Hover over first child to reveal overlay
    const firstChild = page.locator('.pb-container-wrapper .pb-container-wrapper').first();
    await firstChild.hover();
    await page.waitForTimeout(300);

    // Click the "add child" button
    const addChildBtn = firstChild.locator('.pb-overlay-btn[title="افزودن فرزند"]').first();
    const addChildVisible = await addChildBtn.isVisible().catch(() => false);
    console.log(`   Add-child button visible? ${addChildVisible}`);

    if (addChildVisible) {
        await addChildBtn.click();
        await page.waitForTimeout(700);

        pickerCount = await page.locator('.pb-structure-picker').count();
        console.log(`   Pickers visible: ${pickerCount}`);
        console.log(`   Manual child has picker? ${pickerCount >= 1 ? '✅ PASS' : '❌ FAIL'}`);
    } else {
        console.log('   ⚠️ Could not find add-child button, trying click approach');
        await firstChild.click();
        await page.waitForTimeout(300);
        // Use evaluate to call addChildContainer
        await page.evaluate(() => {
            const containers = document.querySelectorAll('.pb-container-wrapper .pb-container-wrapper');
            if (containers[0]) {
                const id = containers[0].getAttribute('data-container-id') ||
                           containers[0].__x_dataStack?.[0]?.id;
                window.pbAddChild?.(id);
            }
        });
        await page.waitForTimeout(700);
        pickerCount = await page.locator('.pb-structure-picker').count();
        console.log(`   Pickers after JS call: ${pickerCount}`);
        console.log(`   Manual child has picker? ${pickerCount >= 1 ? '✅ PASS' : '❌ FAIL'}`);
    }

    await page.screenshot({ path: 'e2e/ss-03-manual-child.png', fullPage: true });

    // ── TEST 4: Context menu → "ساختار" → picker should reappear ──
    console.log('\n═══ TEST 4: Context menu reopen structure ═══');
    // Right-click on root container
    const rootContainer = page.locator('#pb-canvas > .pb-container-wrapper').first();
    await rootContainer.click({ button: 'right' });
    await page.waitForTimeout(500);

    const ctxMenu = page.locator('.pb-context-menu');
    const ctxVisible = await ctxMenu.isVisible().catch(() => false);
    console.log(`   Context menu visible? ${ctxVisible}`);

    if (ctxVisible) {
        await page.screenshot({ path: 'e2e/ss-04-context-menu.png', fullPage: true });
        // Find and click "ساختار" option
        const structureItem = ctxMenu.locator('text=ساختار');
        const structureVisible = await structureItem.isVisible().catch(() => false);
        console.log(`   "ساختار" option visible? ${structureVisible}`);
        if (structureVisible) {
            await structureItem.click();
            await page.waitForTimeout(500);
            // If confirm dialog appears, accept it
            page.on('dialog', dialog => dialog.accept());
            await page.waitForTimeout(500);
            pickerCount = await page.locator('.pb-structure-picker').count();
            console.log(`   Picker reappeared? ${pickerCount >= 1 ? '✅ PASS' : '❌ FAIL'}`);
        }
    } else {
        console.log('   ⚠️ Context menu did not appear');
    }

    await page.screenshot({ path: 'e2e/ss-05-final.png', fullPage: true });

    await browser.close();
    console.log('\n🏁 All tests complete');
})();
