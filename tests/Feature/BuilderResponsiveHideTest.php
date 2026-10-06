<?php

/**
 * 🐛 سوییچ‌های «مخفی در دسکتاپ/تبلت/موبایل» آرت‌منتور: ویرایشگر در
 * advanced.responsive.* می‌نویسه؛ رندرر سایت قبلاً فقط advanced.hide* (سطح بالا)
 * رو می‌خوند ⇒ روی سایت بی‌اثر. CSS این کلاس‌ها هم بیرون render.blade.php
 * (هدر/فوتر‌ساز) وجود نداشت.
 */

beforeEach(function () {
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

function rhContainer(array $advanced, string $id = 'c_rh'): array
{
    return ['id' => $id, 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => $advanced,
        'children' => [['id' => 'w_' . $id, 'type' => 'widget', 'widget' => 'html', 'content' => ['html' => '<p>RH</p>'], 'style' => [], 'advanced' => []]]];
}

test('toggles saved by the editor (advanced.responsive.*) now hide the container on the live site', function () {
    $html = renderContainer(rhContainer(['responsive' => ['hideDesktop' => false, 'hideTablet' => true, 'hideMobile' => true]]));
    expect($html)->toMatch('#data-container-id="c_rh" class="pb-c\s+pb-hide-tablet pb-hide-mobile"#');
});

test('legacy top-level advanced.hide* (header/footer builder seeds) still works', function () {
    expect(renderContainer(rhContainer(['hideDesktop' => true])))->toMatch('#class="pb-c\s+pb-hide-desktop"#');
});

test('no toggles means no hide classes and no extra css', function () {
    $html = renderContainer(rhContainer(['responsive' => ['hideDesktop' => false, 'hideTablet' => false, 'hideMobile' => false]]));
    expect($html)->not->toContain('pb-hide-')->not->toContain('<style>');
});

test('the hide css ships once per request with the first hidden element, so header/footer builder output works too', function () {
    $a = renderContainer(rhContainer(['responsive' => ['hideMobile' => true]], 'c1'));
    $b = renderContainer(rhContainer(['responsive' => ['hideDesktop' => true]], 'c2'));
    expect($a)->toContain('@media (max-width:767px){.pb-hide-mobile{display:none!important}}')
        ->and($b)->not->toContain('<style>');
});
