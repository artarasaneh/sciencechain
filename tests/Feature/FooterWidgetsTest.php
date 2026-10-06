<?php

use App\Models\Setting;
use App\Models\Widget;
use App\Models\WidgetZone;
use App\Support\FooterWidgets;

/**
 * «ابزارک‌های پاورقی» (App\Support\FooterWidgets) — تأخیر رندر ابزارک‌های
 * ستون‌های فوتر پیش‌فرض تا نزدیک شدن به دید/اولین تعامل.
 */

/** یک ابزارک html فعال در ستون اول فوتر. */
function fwWidget(): Widget
{
    $w = Widget::create(['title' => 'تست پاورقی', 'type' => 'html', 'content' => '<p class="fw-test">سلام پاورقی</p>', 'is_active' => true]);
    WidgetZone::firstOrCreate(['name' => 'footer-col-1'], ['label' => 'ستون ۱'])->widgets()->attach($w->id, ['order' => 1]);

    return $w;
}

function fwHome(): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');

    return test()->get('/')->assertOk()->getContent();
}

test('the helper tags are empty without delay and a template with it', function () {
    expect(FooterWidgets::open() . FooterWidgets::close())->toBe('');
    Setting::set('bootstrap_theme_speed_delay_footer_widgets', '1');
    expect(FooterWidgets::open())->toBe('<template class="bs-fw-tpl">')
        ->and(FooterWidgets::close())->toBe('</template>');
});

test('without delay footer widgets render live and no script is added', function () {
    fwWidget();
    $html = fwHome();

    expect($html)->toContain('class="fw-test"')
        ->not->toContain('bs-fw-tpl')
        ->not->toContain('bsFooterWidgetsHydrate');
});

test('with delay widgets sit inside a template within their column and the hydrate script follows the row', function () {
    fwWidget();
    Setting::set('bootstrap_theme_speed_delay_footer_widgets', '1');
    $html = fwHome();

    // ستون (عرض ستون‌ها/پیش‌نمایش زنده) بیرون template، محتوا داخلش
    expect($html)->toMatch('#data-fw-col="0"><template class="bs-fw-tpl">.*class="fw-test".*</template></div>#s')
        ->and(strpos($html, 'bsFooterWidgetsHydrate'))->toBeGreaterThan(strpos($html, 'id="bsFooterRow"'))
        ->and($html)->toContain("bsOnNearViewport(document.getElementById('bsFooterRow')");
});

test('with delay but no footer widgets nothing extra is rendered', function () {
    Setting::set('bootstrap_theme_speed_delay_footer_widgets', '1');
    $html = fwHome();

    expect($html)->not->toContain('bs-fw-tpl')->not->toContain('bsFooterWidgetsHydrate');
});
