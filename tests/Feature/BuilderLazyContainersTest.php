<?php

use App\Models\Setting;
use App\Support\BuilderLazyContainers;

/**
 * «عناصر سازنده صفحه بدون سئو» (App\Support\BuilderLazyContainers) — فرزندان
 * کانتینرهای آرت‌منتور با سوییچ «رندر با تأخیر (بدون سئو)» داخل <template>.
 */

beforeEach(function () {
    // تعریف توابع رندر آرت‌منتور (renderContainer) — همون partialی که render.blade.php include می‌کنه
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

function lzContainer(bool $lazy): array
{
    return ['id' => 'c_lz', 'type' => 'container', 'layout' => [], 'style' => [],
        'advanced' => $lazy ? ['lazyRender' => true] : [],
        'children' => [['id' => 'w_lz', 'type' => 'widget', 'widget' => 'html', 'content' => ['html' => '<p>LZCHILD</p>'], 'style' => [], 'advanced' => []]]];
}

test('without the global switch a flagged container renders normally', function () {
    $html = renderContainer(lzContainer(true));
    expect($html)->toContain('LZCHILD')->not->toContain('pb-lazy-tpl')->not->toContain('bsOnNearViewport');
});

test('with the global switch only flagged containers defer their children, the container itself stays live', function () {
    Setting::set('bootstrap_theme_speed_delay_page_builder_elements_no_seo', '1');

    $lazy = renderContainer(lzContainer(true));
    expect($lazy)->toMatch('#<div data-container-id="c_lz" class="pb-c"[^>]*>.*<template class="pb-lazy-tpl"><div class="pb-ci".*LZCHILD.*</template></div>\s*<script>#s')
        ->toContain('bsOnNearViewport(c, build)')->toContain('pbInitScope');

    expect(renderContainer(lzContainer(false)))->not->toContain('pb-lazy-tpl');
    expect(BuilderLazyContainers::deferred(lzContainer(false)))->toBeFalse()
        ->and(BuilderLazyContainers::deferred(lzContainer(true)))->toBeTrue();
});

test('the render runtime registers every initial scan with pbOnScope', function () {
    // runtime از render.blade.php به partial مشترک و از ۲۰۲۶-۱۱-۱۰ به فایل‌های استاتیک public/js/artmentor منتقل شد
    $runtime = file_get_contents(public_path('js/artmentor/runtime-core.js')) . file_get_contents(public_path('js/artmentor/runtime-widgets.js'));
    // هیچ اسکن اولیه‌ی سطح بالایی (ستون صفر فایل) مستقیم روی document نمونده
    expect(preg_match('/^document\.querySelectorAll\(/m', $runtime))->toBe(0)
        ->and($runtime)->toContain('window.pbInitScope = function (root)')->toContain('pbOnScope(pbSlidesInitAll)');
});
