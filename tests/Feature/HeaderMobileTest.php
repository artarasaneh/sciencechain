<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (موبایل)» — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */
test('the offcanvas search form has a search icon and its «آیکون جستجو» tile styles it', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_mobile_above_search_icon_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 24, 'unit' => 'px']]]]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toMatch('#<form action="[^"]*" method="GET" class="d-flex mb-3 bs-mm-search" role="search"\s*>\s*<input type="search" name="q" class="form-control" placeholder="جستجو...">\s*<button type="submit" class="btn btn-outline-secondary flex-shrink-0 ms-2 bs-mm-search-icon" aria-label="جستجو"><i class="fa-solid fa-magnifying-glass"></i></button>\s*</form>#')
        ->toContain('.bs-mm-search .bs-mm-search-icon{font-size:24px}')
        ->toContain('"mobile_above_search_icon_style":".bs-mm-search .bs-mm-search-icon"');
});
