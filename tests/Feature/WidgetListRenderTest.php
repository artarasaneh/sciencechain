<?php

use App\Models\Widget;

/**
 * widgets.list (ستون‌های پاورقی/نوار کناری تم bootstrap-classic) و widgets.footer-columns باید همون
 * ۴ سوییچ مشترک widgets.zone رو روی سایت اعمال کنه.
 */
test('footer/sidebar widget list applies the shared toggles like widget zones do', function () {
    $w = Widget::create(['title' => 'عنوان تست', 'type' => 'html', 'content' => '<p>x</p>', 'is_active' => true,
        'settings' => ['hideTitle' => true, 'removeContainer' => true, 'centerMobile' => true, 'hideMobile' => true]]);

    $html = view('widgets.list', ['widgets' => collect([$w])])->render();

    expect($html)->toContain('pbc-widget-bare')
        ->and($html)->toContain('pbc-widget-center-mobile')
        ->and($html)->toContain('pbc-widget-hide-mobile')
        ->and($html)->toContain('style="display:none"');
});

test('footer columns grid applies the shared toggles like widget zones do', function () {
    $w = Widget::create(['title' => 'عنوان تست', 'type' => 'html', 'content' => '<p>x</p>', 'is_active' => true,
        'settings' => ['centerMobile' => true, 'hideMobile' => true]]);

    $html = view('widgets.footer-columns', ['columns' => collect([['widgets' => collect([$w])]])])->render();

    expect($html)->toContain('pbc-widget-center-mobile')->and($html)->toContain('pbc-widget-hide-mobile');
});
