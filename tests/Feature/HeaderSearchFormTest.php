<?php

use App\Models\Setting;
use App\Support\HeaderSearchForm;

/**
 * «فرم جستجوی سربرگ» (App\Support\HeaderSearchForm) — تأخیر رندر فقط برای
 * فرم‌های مخفی (کشویی المان «جستجو» + منوی موبایل).
 */

function hsEl(string $searchType): string
{
    return bs_render_topbar_element(['id' => 's', 'type' => 'search', 'searchType' => $searchType, 'searchTitle' => 'دنبال چی؟',
        'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]], null, null, 'سایت');
}

test('the element form keeps its markup and placeholder', function () {
    expect(HeaderSearchForm::elementForm(['searchTitle' => 'دنبال چی؟']))
        ->toContain('class="bsc-el-search-box d-flex align-items-center gap-1" role="search"')
        ->toContain('placeholder="دنبال چی؟"')
        ->and(HeaderSearchForm::elementForm([]))->toContain('placeholder="جستجو..."');
});

test('without delay nothing is deferred', function () {
    expect(hsEl('dropdown'))->toContain('<div class="dropdown-menu p-2" style="min-width:240px"><form ')
        ->not->toContain('bs-hs-tpl');
});

test('with delay only the hidden dropdown form is deferred, visible forms are not', function () {
    Setting::set('bootstrap_theme_speed_delay_header_search_form', '1');

    expect(hsEl('dropdown'))->toContain('style="min-width:240px"><template class="bs-hs-tpl"><form ')
        ->and(hsEl('form-1'))->not->toContain('bs-hs-tpl')->toContain('<form ')
        ->and(hsEl('form-2'))->not->toContain('bs-hs-tpl');
});

test('on the live page the mobile-menu form is deferred but the default navbar form is not', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_speed_delay_header_search_form', '1');
    $html = $this->get('/')->assertOk()->getContent();

    // فرم منوی موبایل داخل template
    expect($html)->toMatch('#<template class="bs-hs-tpl">\s*<form [^>]*bs-mm-search#')
        // فرم همیشه-دیده‌شده‌ی ناوبری پیش‌فرض بیرون از template (placeholder عرض ۱۸۰px)
        ->and(preg_match('#<template class="bs-hs-tpl">(?:(?!</template>).)*width:180px#s', $html))->toBe(0)
        ->and($html)->toContain('style="width:180px;"')
        ->toContain('var BSC_HS_DELAY = true');
});
