<?php

use App\Models\Setting;
use App\Support\ProductTabs;

/**
 * «تب‌های مخفی محصولات» (App\Support\ProductTabs) — تأخیر رندر محتوای زبانه‌های
 * غیرفعال صفحه‌ی محصول. ماژول Shop در RefreshDatabase تست‌ها نصب نیست ⇒ رندر
 * کامل صفحه در E2E واقعی تست شد؛ اینجا رفتار کلاس + سیم‌کشی ویوی تم.
 */

test('without delay no pane is wrapped', function () {
    expect(ProductTabs::open(false) . ProductTabs::close(false) . ProductTabs::open(true))->toBe('');
});

test('with delay only inactive panes are wrapped, the active one never', function () {
    Setting::set('bootstrap_theme_speed_delay_hidden_product_tabs', '1');

    expect(ProductTabs::open(false))->toBe('<template class="bs-pt-tpl">')
        ->and(ProductTabs::close(false))->toBe('</template>')
        ->and(ProductTabs::open(true) . ProductTabs::close(true))->toBe('');
});

test('the theme product view wraps every hidden pane and loads the build script', function () {
    $view = file_get_contents(resource_path('themes/bootstrap-classic/views/vendor/shop/front/shop/show.blade.php'));

    foreach (['ship', 'size', 'brand', 'faq'] as $tab) {
        expect($view)->toContain("ProductTabs::open(\$bsFirstTab === '{$tab}')")
            ->toContain("ProductTabs::close(\$bsFirstTab === '{$tab}')");
    }
    expect($view)->toContain("@include('frontend.partials._product_tabs_assets')")
        ->and(file_get_contents(resource_path('themes/bootstrap-classic/views/frontend/partials/_product_tabs_assets.blade.php')))
        ->toContain("addEventListener('show.bs.tab'")->toContain('bsOnFirstInteraction(hydrate)');
});
