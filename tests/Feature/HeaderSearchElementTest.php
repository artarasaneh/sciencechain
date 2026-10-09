<?php

use App\Models\Post;
use App\Support\HeaderSearchForm;

/**
 * المان «جستجو» نوارها — تنظیمات پنل که قبلاً فقط UI+ذخیره بودن (فقط محصولات/انتخاب دسته‌بندی/ایجکس/تعداد/بدون
 * تصویر/نگهدارنده/پرطرفدارها/تمام صفحه). مسیر فروشگاه + دسته‌ها با DB موقت فروشگاه در E2E مرورگر تست شد.
 */
test('without the shop module the form searches the whole site with live results attributes', function () {
    $form = HeaderSearchForm::elementForm(['ajaxCount' => '30', 'noImage' => true, 'placeholderIcon' => 'fa-solid fa-box"x']);

    expect($form)->toContain('action="' . route('search') . '"')->not->toContain('name="category"')
        ->toContain('data-bsc-live="1" data-products="0" data-count="20" data-noimg="1" data-ph="fa-solid fa-box&quot;x"')
        ->toContain('autocomplete="off"')->toContain('<div class="dropdown-menu bsc-el-search-results"></div>')
        ->and(HeaderSearchForm::elementForm(['ajaxSearch' => false]))->not->toContain('data-bsc-live')->not->toContain('bsc-el-search-results');
});

test('trending terms link to searches and the fullscreen type renders a modal', function () {
    expect(HeaderSearchForm::trending(['trendItems' => 'کفش، کیف', 'trendingStyling' => true]))
        ->toContain('جستجوهای پرطرفدار')->toContain('btn btn-sm btn-light rounded-pill')
        ->toContain('href="' . route('search') . '?q=' . rawurlencode('کیف') . '"')
        ->and(HeaderSearchForm::trending([]))->toBe('');

    $html = bs_render_topbar_element(['id' => 'z9', 'type' => 'search', 'searchType' => 'fullscreen'], null, null, 'سایت');
    expect($html)->toContain('data-bs-target="#bscSearchFull-z9"')->toContain('class="modal-dialog modal-fullscreen"');
});

test('live results show posts with the placeholder icon or no thumbnail at all', function () {
    Post::create(['user_id' => \App\Models\User::factory()->create()->id, 'title' => 'آموزش کفش‌دوزی', 'slug' => 'hs-shoe', 'content' => '<p>متن</p>',
        'status' => 'published', 'published_at' => now()->subDay()]);

    $withIcon = HeaderSearchForm::results('کفش', false, 5, false, 'fa-solid fa-feather');
    expect($withIcon)->toContain('آموزش کفش‌دوزی')->toContain('<i class="fa-solid fa-feather bsc-el-search-post-icon" aria-hidden="true"></i>')
        ->toContain('مشاهده‌ی همه‌ی نتایج')
        ->and(HeaderSearchForm::results('کفش', false, 5, true, ''))->not->toContain('bsc-el-search-post-icon')
        ->and(HeaderSearchForm::results('ک', false, 5, false, ''))->toBe('')
        ->and(HeaderSearchForm::results('ناموجود', false, 5, false, ''))->toContain('نتیجه‌ای پیدا نشد');

    $this->get('/_bsc/search?q=' . urlencode('کفش') . '&p=0&n=5')->assertOk()->assertSee('آموزش کفش‌دوزی', false)->assertHeader('Cache-Control', 'no-store, private');
});

test('the category, category list and post icon tiles target real elements', function () {
    $sel = bs_bar_gse_selectors();
    expect($sel['foottop_el_search_category_select_style'])->toBe('.bsc-bar-foottop .bsc-el-search-cat')
        ->and($sel['foottop_el_search_category_list_style'])->toBe('.bsc-bar-foottop .bsc-el-search-cat option')
        ->and($sel['foottop_el_search_post_icon_style'])->toBe('.bsc-bar-foottop .bsc-el-search-post-icon');
});
