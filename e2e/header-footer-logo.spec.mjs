import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';
import fs from 'node:fs';

const execFileAsync = promisify(execFile);

// Dynamic header & footer logo (settings-driven, public_path('uploads/branding') —
// no storage:link dependency, matches Slideshow/FlashSale upload pattern).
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

test.describe.configure({ mode: 'serial' });

let fixtures;
const tmpDir = fs.mkdtempSync(path.join(PROJECT_ROOT, 'tmp-e2e-logo-'));

// tiny valid 1x1 PNG
const pngBytes = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
    'base64'
);
const smallPngPath = path.join(tmpDir, `logo-${RUN}.png`);
fs.writeFileSync(smallPngPath, pngBytes);

const bigFilePath = path.join(tmpDir, `big-${RUN}.png`);
fs.writeFileSync(bigFilePath, Buffer.alloc(5 * 1024 * 1024 + 1, 1)); // >5MB

const txtFilePath = path.join(tmpDir, `notes-${RUN}.txt`);
fs.writeFileSync(txtFilePath, 'not an image');

test.beforeAll(async () => {
    // preserve whatever header/footer logo already existed (real site data)
    // by backing up the physical file — the tests below exercise replace/
    // remove on the SAME settings this dev DB uses, so a naive "clear to
    // empty" cleanup would permanently delete a real, pre-existing logo.
    const out = await tinker(`
        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-logo-admin-${RUN}@test.local']);
        $admin->assignRole('admin');

        $backup = ['header_logo' => null, 'footer_logo' => null];
        foreach (['header_logo', 'footer_logo'] as $key) {
            $value = \\App\\Models\\Setting::get($key);
            if ($value) {
                $src = public_path('uploads/branding/' . $value);
                if (file_exists($src)) {
                    $backupName = '${RUN}_backup_' . $value;
                    copy($src, '${tmpDir.replace(/\\/g, '\\\\')}/' . $backupName);
                    $backup[$key] = $backupName;
                }
            }
        }

        echo json_encode(['admin_email' => $admin->email, 'admin_id' => $admin->id, 'backup' => $backup]);
    `);
    fixtures = JSON.parse(out.trim());
});

test.afterAll(async () => {
    const restore = (key) => {
        const backupName = fixtures.backup[key];
        if (!backupName) {
            return `\\App\\Models\\Setting::set('${key}', '');`;
        }
        return `
        $restored = '${key}_restored_' . time() . '_' . uniqid() . '.' . pathinfo('${backupName}', PATHINFO_EXTENSION);
        copy('${tmpDir.replace(/\\/g, '\\\\')}/${backupName}', public_path('uploads/branding/' . $restored));
        \\App\\Models\\Setting::set('${key}', $restored);
        `;
    };

    await tinker(`
        // پاک کردن فایل‌های ساخته‌شده توسط این تست‌ها قبل از بازگردانی نسخه‌ی اصلی
        foreach (['header_logo', 'footer_logo'] as $key) {
            $current = \\App\\Models\\Setting::get($key);
            if ($current) {
                $p = public_path('uploads/branding/' . $current);
                if (file_exists($p)) unlink($p);
            }
        }
        ${restore('header_logo')}
        ${restore('footer_logo')}
        \\App\\Models\\User::where('id', ${fixtures.admin_id})->delete();
        echo 'cleaned';
    `);
    fs.rmSync(tmpDir, { recursive: true, force: true });
});

test('1. admin uploads header logo -> saved, preview shown, header <img src> updates on frontend', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);
    await page.goto('/admin/settings/footer');

    await page.setInputFiles('#header_logo', smallPngPath);
    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تنظیمات")'),
    ]);

    await expect(page.locator('img[alt="لوگوی فعلی هدر"]')).toBeVisible();

    await page.goto('/');
    const headerImg = page.locator('.header__logo a.logo img');
    await expect(headerImg).toBeVisible();
    const src = await headerImg.getAttribute('src');
    expect(src).toContain('/uploads/branding/header_logo_');

    const res = await page.request.get(src);
    expect(res.status()).toBe(200);
});

test('2. admin uploads footer logo -> saved, preview shown, footer <img src> updates on frontend', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);
    await page.goto('/admin/settings/footer');

    await page.setInputFiles('#footer_logo', smallPngPath);
    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تنظیمات")'),
    ]);

    await expect(page.locator('img[alt="لوگوی فعلی فوتر"]')).toBeVisible();

    await page.goto('/');
    const footerImg = page.locator('.footer-contacts__logo img');
    await expect(footerImg).toBeVisible();
    const src = await footerImg.getAttribute('src');
    expect(src).toContain('/uploads/branding/footer_logo_');

    const res = await page.request.get(src);
    expect(res.status()).toBe(200);
});

test('3. removing header logo falls back to default theme logo, no broken image', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);
    await page.goto('/admin/settings/footer');

    await page.check('input[name="remove_header_logo"]');
    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تنظیمات")'),
    ]);

    await expect(page.locator('img[alt="لوگوی فعلی هدر"]')).toHaveCount(0);

    await page.goto('/');
    await expect(page.locator('.header__logo a.logo img')).toHaveCount(0);
    await expect(page.locator('.header__logo a.logo svg')).toBeVisible();
});

test('4. upload rejected for a 5MB file and for a .txt file', async ({ page }) => {
    await loginViaUi(page, fixtures.admin_email);

    const before = (await tinker(`echo \\App\\Models\\Setting::get('footer_logo');`)).trim();

    // >2MB also exceeds this environment's php.ini upload_max_filesize (2M),
    // so PHP itself may reject the upload before Laravel's own "max" message
    // renders — assert the outcome (no success flash, setting untouched)
    // rather than one specific wording.
    await page.goto('/admin/settings/footer');
    await page.setInputFiles('#footer_logo', bigFilePath);
    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تنظیمات")'),
    ]);
    await expect(page.locator('text=تنظیمات فوتر با موفقیت ذخیره شد')).toHaveCount(0);
    const afterBig = (await tinker(`echo \\App\\Models\\Setting::get('footer_logo');`)).trim();
    expect(afterBig).toBe(before);

    // .txt is well under any size limit, so this cleanly hits Laravel's
    // 'image'/'mimes' validation and shows the exact custom message.
    await page.goto('/admin/settings/footer');
    await page.setInputFiles('#footer_logo', txtFilePath);
    await Promise.all([
        page.waitForNavigation(),
        page.click('button[type="submit"]:has-text("ذخیره تنظیمات")'),
    ]);
    await expect(page.locator('text=فایل لوگو باید یک تصویر معتبر باشد').first()).toBeVisible();
    const afterTxt = (await tinker(`echo \\App\\Models\\Setting::get('footer_logo');`)).trim();
    expect(afterTxt).toBe(before);
});

test('5. curl: homepage returns 200 after all changes', async () => {
    const { stdout } = await execFileAsync('curl', ['-s', '-o', '/dev/null', '-w', '%{http_code}', 'http://127.0.0.1:8000/']);
    expect(stdout.trim()).toBe('200');
});
