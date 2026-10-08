<?php

/**
 * App\Support\BarMiniCart — «نمایش: کشویی» المان «فروشگاه (سبد خرید)» نوارها (گزینه‌ی اضافه‌ی قالب؛ ویجت
 * «سبد خرید منو» آرت‌منتور دست‌نخورده). رندر کامل با سبد واقعی در E2E مرورگر تست شد (DB تست ماژول فروشگاه نداره).
 */
test('the dropdown cart tile targets the mini cart menu in every bar', function () {
    $sel = bs_bar_gse_selectors();
    foreach (['main', 'bottombar', 'foottop', 'footbtm'] as $p) {
        expect($sel)->toHaveKey($p . '_el_shop_cart_dropdown_style', '.bsc-bar-' . $p . ' .bsc-el-cart-wrap .bsc-el-cart-dropdown');
    }
});

test('the mini cart endpoint answers without the shop module and is never cached', function () {
    expect(\App\Support\BarMiniCart::inner())->toBe('');
    $this->get('/_bsc/mini-cart')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
});
