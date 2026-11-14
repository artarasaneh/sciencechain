<?php

/**
 * ۲۰۲۶-۱۱-۱۰ — ویجت «عنوان» آرت‌منتور ‹ «تگ HTML»: علاوه بر h1–h6، div/p/span (Elementor parity).
 * 🐛 داده‌ی ذخیره‌شده با tag=div/span (۱۲۸ تیتر در artarasaneh، مثل هیروی هم‌متنِ h1 روی ۵۴ برگه) قبلاً بی‌صدا h2 رندر می‌شد ⇒
 * یک h2 قبل از h1 و پرش سطح تیترها. span بلوکی رندر می‌شود چون کانواس همیشه <div> بلوکی نشان می‌دهد (قانون ۴.۲).
 */
beforeEach(function () {
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

function htoHeading(string $tag): string
{
    return renderContainer(['id' => 'c_hto', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [],
        'children' => [['id' => 'w_hto', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'HTO', 'tag' => $tag], 'style' => [], 'advanced' => []]]]);
}

test('div, p and span tags render as themselves instead of falling back to h2', function () {
    expect(htoHeading('div'))->toMatch('#<div style="[^"]*margin:0[^"]*">HTO</div>#')->not->toContain('<h2')
        ->and(htoHeading('p'))->toMatch('#<p style="[^"]*">HTO</p>#')
        ->and(htoHeading('span'))->toMatch('#<span style="display:block;[^"]*">HTO</span>#')
        ->and(htoHeading('h3'))->toMatch('#<h3 style="[^"]*">HTO</h3>#');
});

test('an unknown tag still falls back to h2', function () {
    expect(htoHeading('script'))->toMatch('#<h2 style="[^"]*">HTO</h2>#')->not->toContain('<script');
});
