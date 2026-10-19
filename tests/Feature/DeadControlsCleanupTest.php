<?php

use App\Models\Setting;
use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetZone;

/**
 * کنترل‌های بی‌اثر بوت‌استرپ کاستومایزر (۲۰۲۶-۱۰-۱۵): «نوار کناری» عمومی واقعی شد (مقدار «~ پیش‌فرض ~» بخش‌ها)،
 * تگ عنوان ابزارک‌ها واقعی شد؛ عرض موبایل/تبلت، «جعبه‌ای با حاشیه»، «عنوان صفحه»، «کل دلخواه»، «Download»،
 * «عنوان» ۴۰۴ و کاشی‌های «لینک‌های متا»/«دیدگاه‌ها»ی پروژه حذف شدند.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function dccActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** یک ابزارک HTML در ناحیه‌ی داده‌شده. */
function dccWidget(string $zone, string $title): Widget
{
    WidgetZone::firstOrCreate(['name' => $zone], ['label' => $zone]);
    $w = Widget::create(['title' => $title, 'type' => 'html', 'content' => '<p>x</p>', 'is_active' => true, 'order' => 1, 'settings' => []]);
    $w->zones()->attach($zone, ['order' => 1]);

    return $w;
}

test('section sidebar «~ پیش‌فرض ~» follows the global «نوار کناری»; an explicit section value wins', function () {
    dccActingAdmin($this);
    // پیش‌فرض بدون تنظیم = بدون نوار کناری (همان رفتار قبلی)
    expect($this->get('/blog')->assertOk()->getContent())->toContain('<aside class="d-none bs-sbl-col bs-sbl-right"');

    Setting::set('bootstrap_theme_sidebar_layout', 'right');
    expect($this->get('/blog')->getContent())->toContain('<aside class="col-lg-3 bs-sbl-col bs-sbl-right"');

    Setting::set('bootstrap_theme_blog_archive_sidebar', 'none');
    expect($this->get('/blog')->getContent())->toContain('<aside class="d-none bs-sbl-col bs-sbl-right"');
});

/**
 * 🐛 رفع‌شده ۲۰۲۶-۱۰-۱۹: frontend/partials/_sidebar_col.blade.php از دو طرف (راست/چپ) بدون قید
 * include می‌شد — طرفی که `d-none` بود (پنهان) هم‌چنان همون ابزارک‌ها رو واقعی رندر می‌کرد ⇒ id تکراری
 * در DOM + یک WidgetManager::getZone/WidgetCache::render اضافه و بی‌فایده. حالا فقط طرف نمایان رندر می‌شه.
 */
test('a sidebar widget renders exactly once per side; both/none behave correctly, no duplicate hidden render', function () {
    dccActingAdmin($this);
    $w = dccWidget('sidebar', 'ابزارک یکتا');

    Setting::set('bootstrap_theme_sidebar_layout', 'right');
    $html = $this->get('/blog')->assertOk()->getContent();
    expect(substr_count($html, 'data-widget-id="' . $w->id . '"'))->toBe(1)
        ->and($html)->toContain('<aside class="d-none bs-sbl-col bs-sbl-left"');
    expect(substr_count($html, 'ابزارک یکتا'))->toBe(1);

    Setting::set('bootstrap_theme_sidebar_layout', 'left');
    $html = $this->get('/blog')->getContent();
    expect(substr_count($html, 'data-widget-id="' . $w->id . '"'))->toBe(1);

    Setting::set('bootstrap_theme_sidebar_layout', 'both');
    $html = $this->get('/blog')->getContent();
    expect(substr_count($html, 'data-widget-id="' . $w->id . '"'))->toBe(2); // هر دو طرف واقعاً نمایان‌اند، تکرار عمدی

    Setting::set('bootstrap_theme_sidebar_layout', 'none');
    $html = $this->get('/blog')->getContent();
    expect(substr_count($html, 'data-widget-id="' . $w->id . '"'))->toBe(0)
        ->and($html)->toContain('<aside class="d-none bs-sbl-col bs-sbl-right"')
        ->toContain('<aside class="d-none bs-sbl-col bs-sbl-left"');
});

test('old «جعبه‌ای با حاشیه» renders as boxed; mobile/tablet width fields are gone', function () {
    dccActingAdmin($this);
    Setting::set('bootstrap_theme_layout_mode', 'boxed-bordered');
    expect($this->get('/')->assertOk()->getContent())->toMatch('/<body[^>]*class="[^"]*\blayout-boxed\b/');
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->not->toContain('pbcMobileWidthNum')->not->toContain('pbcTabletWidthNum')
        ->not->toContain('جعبه‌ای با حاشیه')->not->toContain('pbcSeoPageTitleTag')
        ->not->toContain('کل دلخواه')->not->toContain('data-share-post-type="download"')
        ->not->toContain('value="۴۰۴" disabled');
});

test('widget title tag: h5 by default, sidebar / footer tags apply separately, look stays .h5, cache keyed by tag', function () {
    dccActingAdmin($this);
    Setting::set('bootstrap_theme_sidebar_layout', 'right');
    Setting::set('bootstrap_theme_speed_cache_widgets_enabled', '1');
    dccWidget('sidebar', 'عنوان کناری');
    dccWidget('footer-col-1', 'عنوان پاورقی');

    $html = $this->get('/blog')->getContent();
    expect($html)->toContain('<h5 class="footer-contacts__title pbc-widget-title h5" >عنوان کناری</h5>')
        ->toContain('<h5 class="footer-contacts__title pbc-widget-title h5" >عنوان پاورقی</h5>');

    Setting::set('bootstrap_theme_seo_widgets_title_tag', 'p');
    Setting::set('bootstrap_theme_seo_footer_widgets_title_tag', 'div');
    $html = $this->get('/blog')->getContent();
    expect($html)->toContain('<p class="footer-contacts__title pbc-widget-title h5" >عنوان کناری</p>')
        ->toContain('<div class="footer-contacts__title pbc-widget-title h5" >عنوان پاورقی</div>');
});

test('old stored values do not block publishing (download post type, custom loader)', function () {
    dccActingAdmin($this);
    Setting::set('bootstrap_theme_share_post_types', json_encode(['post', 'download']));
    Setting::set('bootstrap_theme_page_loading_type', 'custom');
    Setting::set('bootstrap_theme_page_loading_enabled', '1');
    expect(\App\Support\PageLoading::type())->toBe('image');
    expect($this->get('/')->getContent())->toContain('<span class="bsc-pl-spin"></span>');

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('data-share-post-type="post" checked');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', [
        'primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false,
        'share_post_types' => ['post', 'download'],
    ])->assertStatus(422);
    $this->postJson('/admin/themes/bootstrap-classic/customizer', [
        'primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false,
        'share_post_types' => ['post'], 'page_loading_type' => 'image', 'layout_mode' => 'boxed', 'sidebar_layout' => 'left',
        'seo_widgets_title_tag' => 'h3', 'seo_footer_widgets_title_tag' => 'p',
    ])->assertOk();
    expect(Setting::get('bootstrap_theme_sidebar_layout'))->toBe('left')
        ->and(Setting::get('bootstrap_theme_seo_widgets_title_tag'))->toBe('h3');
});
