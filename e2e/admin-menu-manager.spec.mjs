import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// PHASE 2 — Admin Menu Manager (see MENU_AUDIT.md for background: MenuService
// already read from the `menus` table with a hardcoded fallback; this phase
// adds the missing admin CRUD + drag/drop tree editor over that same table).
// Requires: `php artisan serve` on 127.0.0.1:8000 (playwright.config.mjs baseURL).

const execFileAsync = promisify(execFile);

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
    });
    return stdout;
}

async function setModule(slug, active) {
    await tinker(`
        app(\\App\\Modules\\ModuleManager::class)->${active ? 'activate' : 'deactivate'}('${slug}');
        echo 'ok';
    `);
}

async function loginViaUi(page, email, password = 'password') {
    await page.goto('/login');
    await page.fill('#signin-email', email);
    await page.fill('#signin-password', password);
    await Promise.all([
        page.waitForNavigation(),
        page.click('form:has(#signin-email) button[type="submit"]'),
    ]);
}

async function waitForItemsSave(page, action) {
    await Promise.all([
        page.waitForResponse((r) => r.request().method() === 'PUT' && /\/admin\/menus\/\d+\/items$/.test(new URL(r.url()).pathname)),
        action(),
    ]);
}

/** فرم افزودن آیتم (سطح اصلی یا زیرمنوی یک گره) را پر و ذخیره می‌کند */
async function addItem(page, { label, url, parentDataPath = null }) {
    if (parentDataPath) {
        await page.locator(`li[data-path='${JSON.stringify(parentDataPath)}'] > div > button.btn-add-child`).click();
    } else {
        await page.locator('[data-testid="menu-item-add-root"]').click();
    }
    await page.locator('[data-testid="menu-item-label"]').fill(label);
    await page.locator('[data-testid="menu-item-url"]').fill(url);
    await waitForItemsSave(page, () => page.locator('[data-testid="menu-item-save"]').click());
}

async function dragNode(page, fromDataPath, toDataPath) {
    const handle = page.locator(`li[data-path='${JSON.stringify(fromDataPath)}'] > div > .drag-handle`).first();
    const target = page.locator(`li[data-path='${JSON.stringify(toDataPath)}'] > div > .drag-handle`).first();

    const handleBox = await handle.boundingBox();
    const targetBox = await target.boundingBox();

    await waitForItemsSave(page, async () => {
        await page.mouse.move(handleBox.x + handleBox.width / 2, handleBox.y + handleBox.height / 2);
        await page.mouse.down();
        await page.mouse.move(targetBox.x + targetBox.width / 2, targetBox.y + targetBox.height / 2 - 4, { steps: 10 });
        await page.mouse.move(targetBox.x + targetBox.width / 2, targetBox.y + targetBox.height / 2 - 4, { steps: 5 });
        await page.mouse.up();
    });
}

let adminEmail;
let backupMainMenu = null; // { name, items } of any pre-existing main_menu row
let testMenuId = null;

test.describe.serial('Admin Menu Manager', () => {
    test.beforeAll(async () => {
        const out = await tinker(`
            $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-menu-admin-${Date.now()}@test.local']);
            $admin->assignRole('admin');

            $existing = \\App\\Models\\Menu::where('location', 'main_menu')->first();

            echo json_encode([
                'admin_email' => $admin->email,
                'admin_id'    => $admin->id,
                'existing'    => $existing ? ['name' => $existing->name, 'items' => $existing->items] : null,
            ]);
        `);
        const data = JSON.parse(out.trim());
        adminEmail = data.admin_email;
        backupMainMenu = data.existing;
    });

    test.afterAll(async () => {
        // بازگردانی وضعیت main_menu به همان چیزی که قبل از این تست‌ها بود
        // (items به صورت رشته‌ی JSON پاس داده می‌شود و با json_decode در PHP
        // به آرایه تبدیل می‌شود — چون سینتکس JSON با آرایه‌ی PHP یکی نیست)
        if (backupMainMenu) {
            const itemsJsonLiteral = JSON.stringify(JSON.stringify(backupMainMenu.items ?? []));
            await tinker(`
                \\App\\Models\\Menu::updateOrCreate(
                    ['location' => 'main_menu'],
                    ['name' => ${JSON.stringify(backupMainMenu.name)}, 'items' => json_decode(${itemsJsonLiteral}, true)]
                );
                app(\\App\\Services\\MenuService::class)->clearCache('main_menu');
                echo 'restored';
            `);
        } else {
            await tinker(`
                \\App\\Models\\Menu::where('location', 'main_menu')->delete();
                app(\\App\\Services\\MenuService::class)->clearCache('main_menu');
                echo 'cleared';
            `);
        }

        await setModule('shop', true);

        await tinker(`
            \\App\\Models\\User::where('email', 'like', 'e2e-menu-admin-%@test.local')->delete();
            echo 'cleaned';
        `);
    });

    test('1. header renders the hardcoded fallback (200, no error) when the menus table has no main_menu row', async ({ page }) => {
        await tinker(`
            \\App\\Models\\Menu::where('location', 'main_menu')->delete();
            app(\\App\\Services\\MenuService::class)->clearCache('main_menu');
            echo 'ok';
        `);

        const response = await page.goto('/');
        expect(response.status()).toBe(200);

        // fallback از MenuService::defaultMainMenu() می‌آید
        const labels = await page.locator('.main-menu__list > .main-menu__item > .main-menu__link').allTextContents();
        const cleaned = labels.map((t) => t.trim());
        expect(cleaned).toContain('خانه');
        expect(cleaned).toContain('فروشگاه');
        expect(cleaned).toContain('وبلاگ');
    });

    test('2. header still renders (200) with an empty menus table AND the Shop module disabled', async ({ page }) => {
        await setModule('shop', false);

        const response = await page.goto('/');
        expect(response.status()).toBe(200);
        await expect(page.locator('header.site__header')).toHaveCount(1);
        await expect(page.locator('.main-menu__list')).toHaveCount(1);

        // بدون Shop، سبد خرید هدر دسکتاپ نباید رندر شود — گاردهای مستند در
        // MENU_AUDIT.md دست‌نخورده مانده‌اند
        await expect(page.locator('.header__indicators .dropcart')).toHaveCount(0);

        await setModule('shop', true);
    });

    test('3. admin creates a menu at main_menu, adds nested items, reorders them, and the change is visible on the public nav', async ({ page }) => {
        await loginViaUi(page, adminEmail);

        // ---- ساخت منو ----
        await page.goto('/admin/menus/create');
        await page.fill('input[name="name"]', 'منوی اصلی E2E');
        await page.fill('input[name="location"]', 'main_menu');
        await Promise.all([
            page.waitForNavigation(),
            // اسکوپ به <main> — دکمه‌ی submit فرم خروج در هدر ادمین هم
            // با button[type=submit] مچ می‌شود، اما آن فرم بیرون از <main> است
            page.click('main form button[type="submit"]'),
        ]);
        await expect(page).toHaveURL(/\/admin\/menus\/\d+\/edit$/);
        testMenuId = Number(page.url().match(/\/admin\/menus\/(\d+)\/edit$/)[1]);

        // ---- سه آیتم اصلی ----
        await addItem(page, { label: 'آیتم A', url: '/a' });
        await addItem(page, { label: 'آیتم B', url: '/b' });
        await addItem(page, { label: 'آیتم C', url: '/c' });

        await expect(page.locator('[x-ref="tree"] > li')).toHaveCount(3);

        // ---- زیرمنو زیر آیتم A (path [0]) ----
        await addItem(page, { label: 'زیرمنوی A1', url: '/a/1', parentDataPath: [0] });
        await expect(page.locator(`li[data-path='[0]'] .children-list > li`)).toHaveCount(1);

        // ---- درگ‌ودراپ: آیتم C (ایندکس ۲) را بالای آیتم A (ایندکس ۰) می‌بریم ----
        await dragNode(page, [2], [0]);

        await page.reload();
        const rootLabelsAfterDrag = await page.locator('[x-ref="tree"] > li > div .font-medium').allTextContents();
        expect(rootLabelsAfterDrag[0]).toBe('آیتم C');

        // ---- بررسی روی سایت عمومی: ساختار DOM منو، نه فقط 200 ----
        const response = await page.goto('/');
        expect(response.status()).toBe(200);

        // .main-menu__link از allTextContents (نه allInnerTexts) استفاده می‌کند
        // چون dropdown زیرمنو با CSS فقط روی hover نمایش داده می‌شود — innerText
        // برای عناصر پنهان با display خالی برمی‌گرداند، textContent نه
        const publicLabels = await page.locator('.main-menu__list > .main-menu__item > .main-menu__link').allTextContents();
        const publicCleaned = publicLabels.map((t) => t.replace(/\s+/g, ' ').trim());
        expect(publicCleaned[0]).toContain('آیتم C');
        expect(publicCleaned.some((t) => t.includes('آیتم A'))).toBe(true);
        expect(publicCleaned.some((t) => t.includes('آیتم B'))).toBe(true);

        // زیرمنوی A1 باید داخل dropdown آیتم A رندر شده باشد
        const itemAIndex = publicCleaned.findIndex((t) => t.includes('آیتم A'));
        const submenuText = await page
            .locator('.main-menu__list > .main-menu__item')
            .nth(itemAIndex)
            .locator('.main-menu__submenu .menu__link')
            .allTextContents();
        expect(submenuText.join(' ')).toContain('زیرمنوی A1');
    });

    test('4. deactivating a menu item removes it from the public nav without touching the header file', async ({ page }) => {
        await loginViaUi(page, adminEmail);
        await page.goto(`/admin/menus/${testMenuId}/edit`);

        // آیتم B را غیرفعال می‌کنیم (بعد از drag ترتیب فعلی: C, A, B → ایندکس ۲)
        await waitForItemsSave(page, () =>
            page.locator(`li[data-path='[2]'] > div > button.btn-toggle-active`).click()
        );

        const response = await page.goto('/');
        expect(response.status()).toBe(200);
        const labels = await page.locator('.main-menu__list > .main-menu__item > .main-menu__link').allTextContents();
        expect(labels.some((t) => t.includes('آیتم B'))).toBe(false);
        expect(labels.some((t) => t.includes('آیتم C'))).toBe(true);
    });

    test('5. regression: toggling a PRE-EXISTING seeded item (no target/is_active keys in its stored JSON) does not 500', async ({ page }) => {
        // این دقیقاً همان سناریویی است که باگ واقعی را لو داد: آیتم‌های
        // seed‌شده‌ی اصلی هرگز از فرم admin رد نشده‌اند، پس کلیدهای target/
        // is_active را اصلاً ندارند — sanitizeNodes() باید این حالت را درست
        // مدیریت کند نه با Undefined array key کرش کند
        const out = await tinker(`
            $menu = \\App\\Models\\Menu::updateOrCreate(
                ['location' => 'e2e-legacy-shape-${Date.now()}'],
                ['name' => 'Legacy shape test', 'items' => [
                    ['label' => 'آیتم قدیمی', 'url' => '/legacy'],
                ]]
            );
            echo $menu->id;
        `);
        const legacyMenuId = Number(out.trim());

        await loginViaUi(page, adminEmail);
        await page.goto(`/admin/menus/${legacyMenuId}/edit`);

        const [response] = await Promise.all([
            page.waitForResponse((r) => r.request().method() === 'PUT' && /\/items$/.test(new URL(r.url()).pathname)),
            page.locator(`li[data-path='[0]'] > div > button.btn-toggle-active`).click(),
        ]);
        expect(response.status()).toBe(200);
        expect((await response.json()).success).toBe(true);

        await tinker(`\\App\\Models\\Menu::find(${legacyMenuId})?->delete(); echo 'cleaned';`);
    });
});
