<?php

use App\Models\Setting;
use App\Models\Widget;
use App\Models\WidgetZone;
use App\Support\FooterWidgetsLayout;

/**
 * «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها» (تصمیم کاربر ۲۰۲۶-۱۰-۱۷، رفتار مرسوم Woodmart و مشابه‌ها): الگو تعداد خونه‌ها رو تعیین
 * می‌کنه، ستون خالی جای خودش رو نگه می‌داره، ستون‌های اضافه نمایش داده نمی‌شن. «~ انتخاب ~» = همون رفتار قبلی.
 */
function fwsColumns(array $filled): void
{
    foreach ([1, 2, 3] as $n) {
        WidgetZone::firstOrCreate(['name' => 'footer-col-' . $n], ['label' => 'ستون ' . $n]);
    }
    foreach ($filled as $n) {
        $w = Widget::create(['title' => 'FWS' . $n, 'type' => 'html', 'content' => '<p>x</p>', 'settings' => [], 'is_active' => true, 'order' => 0]);
        \DB::table('widget_zone_assignments')->insert(['zone_name' => 'footer-col-' . $n, 'widget_id' => $w->id, 'order' => 0]);
    }
}

function fwsHome(string $layout): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_footer_widgets_columns', $layout);

    return test()->get('/')->assertOk()->getContent();
}

test('a layout renders exactly its slots in zone order; an empty column keeps its slot; extra columns are not shown', function () {
    fwsColumns([2, 3]); // ستون ۱ خالی
    $html = fwsHome('half-half');

    expect($html)->toContain('data-fw-col="0" data-fw-empty></div>')
        ->and($html)->toMatch('#data-fw-col="1">.*?FWS2#s')
        ->and($html)->not->toContain('FWS3')                   // ستون سوم بیرون از الگوی ۲ ستونی
        ->and(substr_count($html, 'class="col-12 col-md-6 col-lg-3 bs-fw-col"'))->toBe(2);
});

test('without a layout the old behaviour stays: only non-empty columns, in order, no empty slots', function () {
    fwsColumns([2, 3]);
    $html = fwsHome('');

    expect($html)->not->toContain('data-fw-empty></div>')
        ->and($html)->toMatch('#data-fw-col="0">.*?FWS2.*?data-fw-col="1">.*?FWS3#s');
});

test('admins get every slot for the live preview, hidden by css', function () {
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    fwsColumns([1, 3]);
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_footer_widgets_columns', 'half-half');
    $html = $this->actingAs($admin)->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'bs-fw-col" data-fw-col='))->toBe(6) // تا بیشترین خونه‌ی الگوها
        ->and($html)->toContain('FWS3')->toContain('#bsFooterRow>.bs-fw-col:nth-child(n+3){display:none}')
        ->and(FooterWidgetsLayout::visibilityCss(0))->toBe('#bsFooterRow>.bs-fw-col[data-fw-empty]{display:none}');
});

test('all slots empty shows the setup hint, as before', function () {
    fwsColumns([]);
    expect(fwsHome('third-third-third'))->toContain('محتوای فوتر از /admin/widgets قابل تنظیم است.')->not->toContain('data-fw-empty></div>');
});
