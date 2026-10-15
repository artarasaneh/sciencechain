<?php

use App\Models\Page;
use App\Models\Widget;

/**
 * ابزارک «کتابخانه آرت منتور» (type=artmentor-library) — محتوای الگوی انتخاب‌شده با همون
 * موتور مشترک «الگوی دلخواه» (App\Support\PatternPage). در محیط تست ماژول آرت‌منتور فعال
 * نیست، پس مسیر برگه‌ی ساده (content) تست می‌شه؛ مسیر آرت‌منتوری همون PatternPage ِ از قبل
 * تست‌شده‌ست.
 */
function wamlRender(?array $content): string
{
    $widget = Widget::create(['title' => 'کتابخانه', 'type' => 'artmentor-library', 'content' => $content === null ? null : json_encode($content), 'is_active' => true]);

    return view('widgets.types.artmentor-library', ['widget' => $widget])->render();
}

test('no pattern selected ("— منوی بازشو —") renders no content (Honest Gap)', function () {
    $html = wamlRender(['pattern' => '']);

    expect($html)->toContain('data-widget-type="artmentor-library"')
        ->and($html)->not->toContain('data-widget-content')
        ->and(wamlRender(null))->not->toContain('data-widget-content');
});

test('the selected published pattern is rendered inside the widget', function () {
    $page = Page::create(['title' => 'الگوی تست', 'slug' => 'waml-' . uniqid(), 'content' => '<p>محتوای-الگو</p>', 'status' => 'published']);

    $html = wamlRender(['pattern' => 'page:' . $page->id]);

    expect($html)->toContain('data-widget-content')->and($html)->toContain('<p>محتوای-الگو</p>');
});

test('an unpublished or deleted pattern renders nothing', function () {
    $draft = Page::create(['title' => 'پیش‌نویس', 'slug' => 'waml-' . uniqid(), 'content' => '<p>پنهان</p>', 'status' => 'draft']);

    expect(wamlRender(['pattern' => 'page:' . $draft->id]))->not->toContain('پنهان')
        ->and(wamlRender(['pattern' => 'page:999999']))->not->toContain('data-widget-content');
});
