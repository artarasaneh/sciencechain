const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  
  await page.goto('http://localhost:8000/builder/2', { waitUntil: 'networkidle', timeout: 15000 });
  
  // Step 1: Add a container if canvas is empty, then select it
  const isEmpty = await page.locator('.pb-empty-canvas').isVisible().catch(() => false);
  if (isEmpty) {
    await page.locator('.pb-empty-canvas').click();
    await page.waitForTimeout(500);
  } else {
    await page.locator('.pb-container-wrapper').first().click();
    await page.waitForTimeout(300);
  }

  // Click Advanced tab
  await page.locator('.pb-sidebar-tab:has-text("پیشرفته")').click();
  await page.waitForTimeout(300);

  // Step 1 verify: Check accordion header text
  const accordionHeader = await page.locator('.pb-accordion-header').first().textContent();
  console.log('STEP1 accordion header:', accordionHeader.trim());

  // Check all 11 controls are present
  const controls = [
    'حاشیه خارجی',
    'فاصله داخلی',
    'Align Self',
    'ترتیب',
    'Flex Size',
    'جایگاه',
    'Z-Index',
    'CSS ID',
    'CSS Classes',
    'نمایش شرط',
    'Overflow'
  ];
  for (const ctrl of controls) {
    const found = await page.locator(`.pb-accordion-body *`).filter({ hasText: ctrl }).count();
    console.log(`STEP1 control "${ctrl}": ${found > 0 ? 'FOUND' : 'MISSING'}`);
  }

  // Step 2: Set padding to 60px with linked
  // First enable linked
  const linkBtn = await page.locator('.pb-accordion-body button[title="اتصال/جدا کردن"]').nth(1);
  await linkBtn.click();
  await page.waitForTimeout(200);
  
  // Set padding top to 60
  const paddingInputs = await page.locator('.pb-accordion-body .pb-4-grid').nth(1).locator('input');
  await paddingInputs.nth(0).fill('60');
  await paddingInputs.nth(0).dispatchEvent('input');
  await page.waitForTimeout(300);
  
  // Check canvas style
  const containerInner = page.locator('.pb-container-inner').first();
  const paddingStyle = await containerInner.evaluate(el => el.style.padding || getComputedStyle(el).padding);
  console.log('STEP2 canvas padding after 60px:', paddingStyle);

  // Step 3: Switch to mobile breakpoint, set padding to 20px
  // Click mobile icon in the padding section
  const mobileBtn = await page.locator('.pb-accordion-body .pb-bp-switcher').nth(1).locator('button').nth(2);
  await mobileBtn.click();
  await page.waitForTimeout(200);
  
  const paddingInputsMob = await page.locator('.pb-accordion-body .pb-4-grid').nth(1).locator('input');
  await paddingInputsMob.nth(0).fill('20');
  await paddingInputsMob.nth(0).dispatchEvent('input');
  await page.waitForTimeout(200);
  
  // Switch back to desktop
  const desktopBtn = await page.locator('.pb-accordion-body .pb-bp-switcher').nth(1).locator('button').nth(0);
  await desktopBtn.click();
  await page.waitForTimeout(200);
  
  const paddingInputsDesk = await page.locator('.pb-accordion-body .pb-4-grid').nth(1).locator('input');
  const desktopPadTop = await paddingInputsDesk.nth(0).inputValue();
  console.log('STEP3 desktop padding after mobile switch:', desktopPadTop, '(should be 60)');

  // Step 4: Set position to Sticky
  const positionSelect = await page.locator('select[x-model="selected.advanced.position"]');
  await positionSelect.selectOption('sticky');
  await page.waitForTimeout(300);
  
  const stickyField = await page.locator('.pb-accordion-body').filter({ hasText: 'فاصله چسبیدن' }).count();
  console.log('STEP4 sticky offset field visible:', stickyField > 0 ? 'YES' : 'NO');
  
  // Step 5: Set CSS ID
  const cssIdInput = await page.locator('input[x-model="selected.advanced.cssId"]');
  await cssIdInput.fill('hero-section');
  await cssIdInput.dispatchEvent('input');
  await page.waitForTimeout(300);
  
  const heroId = await page.locator('#hero-section').count();
  console.log('STEP5 id=hero-section in DOM:', heroId > 0 ? 'YES' : 'NO');

  await browser.close();
})().catch(e => { console.error('ERROR:', e.message); process.exit(1); });
