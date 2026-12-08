import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

// باگ باز اولویت‌بالای CLAUDE.md «آپلود تصویر: CORS بین localhost:8000 و
// 127.0.0.1:8000» — بازتولید واقعی (Playwright، لاگین واقعی، XHR دقیقاً مثل
// pbMediaPickerUpload در pagebuilder.js): روی صفحه‌ای که از `localhost:8000`
// باز شده بود، `/api/builder/media-upload` همیشه URL با origin `127.0.0.1:8000`
// برمی‌گرداند (از `config('filesystems.disks.public.url')` که APP_URL ثابت
// را بی‌قید به URL تبدیل می‌کرد) — یک origin واقعاً متفاوت از خودِ صفحه.
// رفع: حذف کلید `url` از دیسک public در `config/filesystems.php` — Laravel
// خودش مسیر نسبی host-agnostic برمی‌گرداند.
// اجرا: npx playwright test e2e/artmentor-media-upload-host-agnostic.spec.mjs

const execFileAsync = promisify(execFile);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const BASE = process.env.E2E_BASE_URL ?? 'http://localhost:8000';

async function tinker(php) {
    const { stdout } = await execFileAsync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    return stdout.trim();
}

let adminEmail;
let pageId;

test.beforeAll(async () => {
    const out = await tinker(`
        $admin = \\App\\Models\\User::factory()->create(['email' => 'e2e-upload-host-${Date.now()}@test.local']);
        $admin->assignRole('admin');
        $page = \\App\\Models\\Page::create(['title' => 'E2E media-upload host test', 'slug' => 'e2e-upload-host-${Date.now()}', 'content' => '', 'status' => 'published', 'config' => ['containers' => []]]);
        echo json_encode(['admin_email' => $admin->email, 'page_id' => $page->id]);
    `);
    const jsonLine = out.split('\n').pop();
    const data = JSON.parse(jsonLine);
    adminEmail = data.admin_email;
    pageId = data.page_id;
});

test.afterAll(async () => {
    await tinker(`
        \\App\\Models\\User::where('email', '${adminEmail}')->forceDelete();
        \\App\\Models\\Page::find(${pageId})?->forceDelete();
        echo 'cleaned';
    `);
});

test.setTimeout(60000);

test('media-upload returns a URL whose origin matches the current page origin, even on localhost (not a hardcoded APP_URL host)', async ({ page }) => {
    await page.goto(`${BASE}/login`);
    await page.fill('#signin-email', adminEmail);
    await page.fill('#signin-password', 'password');
    await Promise.all([
        page.waitForNavigation(),
        page.click('form:has(#signin-email) button[type="submit"]'),
    ]);

    await page.goto(`${BASE}/builder/${pageId}?canvas=v1`, { waitUntil: 'networkidle' });

    const pageOrigin = await page.evaluate(() => window.location.origin);
    expect(pageOrigin).toBe(BASE);

    const pngBytes = Array.from(Buffer.from(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        'base64',
    ));

    // دقیقاً همان XHR که pbMediaPickerUpload/pbUploadFile در pagebuilder.js
    // می‌فرستد (relative path + FormData)، نه یک absolute URL دستی.
    const result = await page.evaluate(async (bytes) => {
        const blob = new Blob([new Uint8Array(bytes)], { type: 'image/png' });
        const form = new FormData();
        form.append('file', blob, 'e2e-host-test.png');

        const m = document.documentElement.outerHTML.match(/pageBuilder\([^,]*,\s*'[^']*',\s*'[^']*',\s*'([^']*)'/);
        const token = m ? m[1] : '';

        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/api/builder/media-upload');
            xhr.setRequestHeader('Accept', 'application/json');
            if (token) xhr.setRequestHeader('X-CSRF-TOKEN', token);
            xhr.onload = () => resolve({ status: xhr.status, body: xhr.responseText });
            xhr.onerror = () => reject(new Error('xhr network/CORS error'));
            xhr.send(form);
        });
    }, pngBytes);

    expect(result.status).toBe(200);
    const body = JSON.parse(result.body);
    expect(body.success).toBe(true);

    // نکته‌ی اصلی: URL برگشتی نباید origin جدا/متفاوتی داشته باشد.
    const resolved = new URL(body.url, pageOrigin);
    expect(resolved.origin).toBe(pageOrigin);
    expect(body.url).not.toContain('127.0.0.1');

    // و فایل واقعاً روی همین origin قابل‌دسترسی است.
    const fileResponse = await page.request.get(resolved.toString());
    expect(fileResponse.status()).toBe(200);
});
