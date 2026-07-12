import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// Footer: "Social Networks" widget + Newsletter removal.
// Requires: `php artisan serve` on 127.0.0.1:8000 (see playwright.config.mjs baseURL).

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = path.resolve(__dirname, '..');
const RUN = Date.now();

async function tinker(phpCode) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', phpCode], {
        cwd: PROJECT_ROOT,
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
    });

    return stdout;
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

let fixtures;
let widgetId;

test.describe.configure({ mode: 'serial' });

test.beforeAll(async () => {
    const php = `
        \\App\\Models\\WidgetZone::firstOrCreate(
            ['name' => 'footer-social'],
            ['label' => 'فوتر — شبکه‌های اجتماعی', 'description' => 'جایگاه شبکه‌های اجتماعی در فوتر']
        );

        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-widget-admin-${RUN}@test.local']);
        $admin->assignRole('admin');

        echo json_encode([
            'admin_email' => $admin->email,
            'admin_id'    => $admin->id,
        ]);
    `;

    const out = await tinker(php);
    fixtures = JSON.parse(out.trim());
});

test.afterAll(async () => {
    await tinker(`
        $widget = \\App\\Models\\Widget::where('title', 'like', 'e2e Social ${RUN}%')->first();
        if ($widget) {
            $widget->zones()->detach();
            $widget->delete();
        }
        \\App\\Models\\User::where('id', ${fixtures.admin_id})->delete();
        echo 'cleaned';
    `);
});

test('1. admin: create Social Networks widget with 3 rows, save, values persist', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);

    await page.goto('/admin/widgets/create');
    await page.fill('input[name="title"]', `e2e Social ${RUN}`);
    await page.selectOption('select[name="type"]', 'social');

    const repeater = page.locator('#social-repeater');
    await expect(repeater).toBeVisible();

    const rows = [
        { icon: 'fab fa-instagram', label: 'Instagram', url: 'https://instagram.com/e2e' },
        { icon: 'fab fa-twitter', label: 'Twitter', url: 'https://twitter.com/e2e' },
        { icon: 'fab fa-youtube', label: 'YouTube', url: 'https://youtube.com/e2e' },
    ];

    for (const row of rows) {
        await repeater.locator('button:has-text("افزودن ردیف")').click();
    }

    const lis = repeater.locator('li[data-social-row]');
    await expect(lis).toHaveCount(3);

    for (let i = 0; i < rows.length; i++) {
        const li = lis.nth(i);
        await li.locator('input[placeholder*="fab fa-instagram"]').fill(rows[i].icon);
        await li.locator('input[placeholder*="برچسب"]').fill(rows[i].label);
        await li.locator('input[placeholder*="آدرس URL"]').fill(rows[i].url);
    }

    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره ویجت")'),
    ]);

    expect(page.url()).toContain('/admin/widgets');

    const dump = await tinker(`
        $w = \\App\\Models\\Widget::where('title', 'e2e Social ${RUN}')->first();
        echo json_encode(['id' => $w->id, 'content' => json_decode($w->content, true)]);
    `);
    const saved = JSON.parse(dump.trim());
    widgetId = saved.id;

    expect(saved.content).toHaveLength(3);
    expect(saved.content.map((r) => r.icon)).toEqual(rows.map((r) => r.icon));
    expect(saved.content.map((r) => r.url)).toEqual(rows.map((r) => r.url));
});

test('2. admin: reorder rows via drag handle, save, new order persists after reload', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);
    await page.goto(`/admin/widgets/${widgetId}/edit`);

    const repeater = page.locator('#social-repeater');
    const lis = repeater.locator('li[data-social-row]');
    await expect(lis).toHaveCount(3);

    // drag row 3 (YouTube) to position 1
    const source = lis.nth(2).locator('.drag-handle');
    const target = lis.nth(0);

    const sourceBox = await source.boundingBox();
    const targetBox = await target.boundingBox();

    await page.mouse.move(sourceBox.x + sourceBox.width / 2, sourceBox.y + sourceBox.height / 2);
    await page.mouse.down();
    await page.mouse.move(targetBox.x + targetBox.width / 2, targetBox.y + 2, { steps: 10 });
    await page.mouse.move(targetBox.x + targetBox.width / 2, targetBox.y + 1, { steps: 5 });
    await page.mouse.up();

    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تغییرات")'),
    ]);

    const dump = await tinker(`
        $w = \\App\\Models\\Widget::find(${widgetId});
        echo json_encode(json_decode($w->content, true));
    `);
    const content = JSON.parse(dump.trim());

    expect(content[0].label).toBe('YouTube');
    expect(content.map((r) => r.label).sort()).toEqual(['Instagram', 'Twitter', 'YouTube']);
});

test('3. admin: assign widget to footer-social zone', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);
    await page.goto('/admin/widget-assignments');

    const zoneCard = page.locator('text=فوتر — شبکه‌های اجتماعی').locator('xpath=ancestor::div[contains(@class,"rounded-xl")][1]');
    await zoneCard.locator('select').selectOption(String(widgetId));
    await zoneCard.locator('button:has-text("اختصاص")').click();

    await page.waitForLoadState('networkidle');
    await expect(zoneCard.locator(`span:has-text("e2e Social ${RUN}")`)).toBeVisible();
});

test('4. public: footer renders 3 <a> tags with correct href/icon/rel/target, in saved order', async ({ page }) => {
    await page.goto('/');

    const footerSocial = page.locator('.footer-social .social-links__list');
    await expect(footerSocial).toBeVisible();

    const links = footerSocial.locator('a');
    await expect(links).toHaveCount(3);

    const expectedOrder = [
        { href: 'https://youtube.com/e2e', icon: 'fab fa-youtube' },
        { href: 'https://instagram.com/e2e', icon: 'fab fa-instagram' },
        { href: 'https://twitter.com/e2e', icon: 'fab fa-twitter' },
    ];

    for (let i = 0; i < expectedOrder.length; i++) {
        const a = links.nth(i);
        await expect(a).toHaveAttribute('href', expectedOrder[i].href);
        await expect(a).toHaveAttribute('target', '_blank');
        await expect(a).toHaveAttribute('rel', 'noopener noreferrer');
        await expect(a.locator('i')).toHaveClass(expectedOrder[i].icon);
    }
});

test('5. widget with zero rows renders no markup in footer', async ({ page }) => {
    await tinker(`
        $w = \\App\\Models\\Widget::find(${widgetId});
        $w->update(['content' => '[]']);
        echo 'ok';
    `);

    await page.goto('/');
    await expect(page.locator('.footer-social')).toHaveCount(0);
});

test('6. newsletter block is gone; footer grid has no layout gap', async ({ page }) => {
    await page.goto('/');

    await expect(page.locator('.footer-newsletter')).toHaveCount(0);
    await expect(page.locator('text=Enter your email address below')).toHaveCount(0);
    await expect(page.locator('#footer-newsletter-address')).toHaveCount(0);

    const row = page.locator('.site-footer__widgets .row').first();
    const rowBox = await row.boundingBox();
    const cols = row.locator('> div');
    const count = await cols.count();
    expect(count).toBeGreaterThanOrEqual(3);

    let totalWidth = 0;
    for (let i = 0; i < count; i++) {
        const box = await cols.nth(i).boundingBox();
        totalWidth += box.width;
    }
    // columns should span (approximately) the full row width — no leftover gap
    expect(totalWidth).toBeGreaterThan(rowBox.width * 0.9);
});

test('7. curl: homepage returns 200 and contains no newsletter markup', async () => {
    const { stdout } = await execFileAsync('curl', ['-s', '-o', '/dev/null', '-w', '%{http_code}', 'http://127.0.0.1:8000/']);
    expect(stdout.trim()).toBe('200');

    const { stdout: body } = await execFileAsync('curl', ['-s', 'http://127.0.0.1:8000/']);
    expect(body).not.toContain('footer-newsletter');
    expect(body).not.toContain('Enter your email address below');
});
