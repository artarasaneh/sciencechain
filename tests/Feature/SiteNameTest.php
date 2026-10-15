<?php

use App\Models\Setting;

/**
 * نام سایتِ «تنظیمات ‹ نام سایت» (site_name()) باید همه‌جای عمومی دیده شود، نه APP_NAME نصب.
 */

test('RSS feed title is the admin site name (old code read a non-existent site_title key)', function () {
    Setting::set('site_name', 'فروشگاه نمونه');
    $xml = $this->get('/feed')->assertOk()->getContent();
    expect($xml)->toContain('<title><![CDATA[فروشگاه نمونه]]></title>');
});

test('no public view reads config(app.name) directly', function () {
    $dirs = [resource_path('views'), resource_path('themes'), base_path('modules')];
    $hits = [];
    foreach ($dirs as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = $file->getPathname();
            if (! str_ends_with($path, '.blade.php') || preg_match('#[/\\\\]admin[/\\\\]|[/\\\\]emails?[/\\\\]admin#', $path)) {
                continue;
            }
            foreach (file($path) as $n => $line) {
                // تنها استثنا: fallback داخل catch ویرایشگر آرت‌منتور (وقتی site_name() خطا بدهد)
                if (str_contains($line, "config('app.name')") && ! str_contains($line, '$pbSiteName = config')) {
                    $hits[] = str_replace(base_path() . '/', '', $path) . ':' . ($n + 1);
                }
            }
        }
    }
    expect($hits)->toBe([]);
});
