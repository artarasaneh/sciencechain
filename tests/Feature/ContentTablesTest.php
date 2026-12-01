<?php

use App\Support\ContentImages;
use App\Support\ContentTables;
use App\Support\EditorContentCss;

/**
 * جدول‌های داخل متن نوشته/برگه (۲۰۲۶-۱۲-۰۱): بوت‌استرپ ۵ بدون کلاس `.table` هیچ کادری نمی‌دهد،
 * پس جدول‌هایی که از ویرایشگر می‌آیند روی سایت بی‌خط دیده می‌شدند. حالا `ContentTables::mark()`
 * (از داخل `ContentImages::optimize()`) کلاس `ar-table` می‌گذارد — با دو استثنای تصمیم‌شده‌ی کاربر.
 */
test('a plain editor table gets the ar-table class', function () {
    $html = '<p>متن</p><table><thead><tr><th>عنوان</th></tr></thead><tbody><tr><td>مقدار</td></tr></tbody></table>';

    expect(ContentTables::mark($html))->toContain('<table class="ar-table">')
        // صفت‌های موجود حفظ می‌شوند
        ->and(ContentTables::mark('<table style="border-collapse:separate;" width="0"><tr><td>الف</td></tr></table>'))
        ->toContain('<table class="ar-table" style="border-collapse:separate;" width="0">');
});

test('a table that already has a class, or is an image-only layout table, is left alone', function () {
    $priced = '<table class="pricing-table"><tr><td>الف</td></tr></table>';
    $layout = '<table><tbody><tr><td><img src="/a.png" alt="a"><br>&nbsp;</td><td><img src="/b.png" alt="b"></td></tr></tbody></table>';
    // جدول داده‌ای که اتفاقاً یک تصویر هم دارد، چیدمانی نیست
    $withText = '<table><tbody><tr><td><img src="/a.png" alt="a"></td><td>توضیح</td></tr></tbody></table>';

    expect(ContentTables::mark($priced))->toBe($priced)
        ->and(ContentTables::mark($layout))->toBe($layout)
        ->and(ContentTables::mark($withText))->toContain('<table class="ar-table">');
});

test('the render pipeline marks tables even when the content has no image at all', function () {
    // گارد `stripos($html, "<img")` در optimize() نباید جدول‌ها را رد کند
    expect(ContentImages::optimize('<table><tr><td>بدون تصویر</td></tr></table>'))
        ->toContain('class="ar-table"');
});

test('the editor shows the same table look as the site', function () {
    $css = EditorContentCss::css('body', false);

    expect($css)->toContain('body table:not([class]) :is(th,td){border:1px solid #dee2e6;padding:.5rem .75rem;vertical-align:top}')
        ->toContain('body table:not([class]) :is(th,thead td){background-color:#f8f9fa;font-weight:600}');
});
