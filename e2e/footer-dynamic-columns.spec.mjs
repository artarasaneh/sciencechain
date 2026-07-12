import { test, expect } from './_fixtures.mjs';
import { execFile } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// Dynamic footer widget columns (footer-col-*).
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

test.describe.configure({ mode: 'serial' });

// zone keys must end in a pure numeric suffix — that's what WidgetManager sorts by
const zoneNames = [3, 4, 5].map((n) => `footer-col-${RUN}${n}`);

const widgetIds = {};

test.afterAll(async () => {
    const ids = Object.values(widgetIds).join(',');
    await tinker(`
        if ('${ids}' !== '') {
            \\App\\Models\\Widget::whereIn('id', [${ids || 0}])->each(function (\$w) {
                \$w->zones()->detach();
                \$w->delete();
            });
        }
        \\App\\Models\\WidgetZone::whereIn('name', ${JSON.stringify(zoneNames)})->delete();
        \\App\\Models\\Widget::whereHas('zones', fn (\$q) => \$q->whereIn('name', ['footer-col-1', 'footer-col-2']))
            ->update(['is_active' => true]);
        echo 'cleaned';
    `);
});

async function gridInfo(page) {
    await page.goto('/');
    const grid = page.locator('.site-footer__widgets-grid');
    const exists = (await grid.count()) > 0;
    if (!exists) {
        return { exists: false, columns: 0, style: null };
    }
    const style = await grid.evaluate((el) => getComputedStyle(el).gridTemplateColumns);
    const columns = await grid.locator('.site-footer__widgets-grid-col').count();
    return { exists: true, columns, style };
}

test('1. exactly 2 zones with widgets => 2 even full-width columns, no third column', async ({ page }) => {
    // footer-col-1/footer-col-2 already have (now-active) sample widgets from the previous
    // feature session; re-activate them for this scenario only.
    await tinker(`
        \\App\\Models\\Widget::whereHas('zones', fn (\$q) => \$q->whereIn('name', ['footer-col-1', 'footer-col-2']))
            ->update(['is_active' => true]);
        echo 'ok';
    `);

    const { exists, columns, style } = await gridInfo(page);
    expect(exists).toBe(true);
    expect(columns).toBe(2);

    const tracks = style.trim().split(/\s+/);
    expect(tracks).toHaveLength(2);
    expect(tracks[0]).toBe(tracks[1]); // even distribution
});

test('2. adding a widget to a new footer-col-* zone shows 3 even columns, no code change', async ({ page }) => {
    const out = await tinker(`
        \\App\\Models\\WidgetZone::firstOrCreate(['name' => '${zoneNames[0]}'], ['label' => 'ستون سه تستی']);
        \$w = \\App\\Models\\Widget::create(['title' => 'e2e col3 ${RUN}', 'type' => 'text', 'content' => 'محتوای ستون سه', 'is_active' => true, 'order' => 0]);
        \$w->zones()->attach('${zoneNames[0]}', ['order' => 1]);
        echo json_encode(['id' => \$w->id]);
    `);
    widgetIds.col3 = JSON.parse(out.trim()).id;

    const { columns, style } = await gridInfo(page);
    expect(columns).toBe(3);
    const tracks = style.trim().split(/\s+/);
    expect(tracks).toHaveLength(3);
    expect(new Set(tracks).size).toBe(1); // all 3 tracks identical width
});

test('3. two more footer-col-* zones with widgets => 5 even columns', async ({ page }) => {
    const out = await tinker(`
        \\App\\Models\\WidgetZone::firstOrCreate(['name' => '${zoneNames[1]}'], ['label' => 'ستون چهار تستی']);
        \\App\\Models\\WidgetZone::firstOrCreate(['name' => '${zoneNames[2]}'], ['label' => 'ستون پنج تستی']);

        \$w4 = \\App\\Models\\Widget::create(['title' => 'e2e col4 ${RUN}', 'type' => 'text', 'content' => 'محتوای ستون چهار', 'is_active' => true, 'order' => 0]);
        \$w5 = \\App\\Models\\Widget::create(['title' => 'e2e col5 ${RUN}', 'type' => 'text', 'content' => 'محتوای ستون پنج', 'is_active' => true, 'order' => 0]);

        \$w4->zones()->attach('${zoneNames[1]}', ['order' => 1]);
        \$w5->zones()->attach('${zoneNames[2]}', ['order' => 1]);

        echo json_encode(['id4' => \$w4->id, 'id5' => \$w5->id]);
    `);
    const ids = JSON.parse(out.trim());
    widgetIds.col4 = ids.id4;
    widgetIds.col5 = ids.id5;

    const { columns, style } = await gridInfo(page);
    expect(columns).toBe(5);
    const tracks = style.trim().split(/\s+/);
    expect(tracks).toHaveLength(5);
    expect(new Set(tracks).size).toBe(1);
});

test('4. removing all widgets from one zone: that column disappears, remaining 4 redistribute', async ({ page }) => {
    await tinker(`
        \\App\\Models\\Widget::find(${widgetIds.col3})->update(['is_active' => false]);
        echo 'ok';
    `);

    const { columns, style } = await gridInfo(page);
    expect(columns).toBe(4);
    const tracks = style.trim().split(/\s+/);
    expect(tracks).toHaveLength(4);
    expect(new Set(tracks).size).toBe(1);

    const text = await page.locator('.site-footer__widgets-grid').innerText();
    expect(text).not.toContain('محتوای ستون سه');
});

test('5. DOM structural assertions + curl 200 on homepage', async ({ page }) => {
    await page.goto('/');

    const grid = page.locator('.site-footer__widgets-grid');
    await expect(grid).toBeVisible();
    await expect(grid.locator('.site-footer__widgets-grid-col')).toHaveCount(4);

    const { stdout } = await execFileAsync('curl', ['-s', '-o', '/dev/null', '-w', '%{http_code}', 'http://127.0.0.1:8000/']);
    expect(stdout.trim()).toBe('200');
});
