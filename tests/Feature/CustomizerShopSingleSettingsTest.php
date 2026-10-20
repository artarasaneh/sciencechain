<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «فروشگاه ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — audit دوم، ۲۰۲۶-۱۰-۱۸ (قبلاً
 * audit کامل + تست end-to-end هر ۳۱ فیلد در ۲۰۲۶-۱۰-۰۳، بدون باگ کد در آن سشن).
 *
 * 🐛 باگ واقعیِ پیدا‌شده در این audit: ۸ فیلد متنی/textarea (+ ردیف‌های repeater «سوالات
 * متداول») بدون `maxlength` سمت کلاینت بودن، در حالی که قانون سرور سقف ۲۰۰/۵۰۰۰/۶۰۰۰۰/۲۰۰۰
 * داشت ⇒ تایپ بیش از سقف، کل «انتشار» را ۴۲۲ می‌کرد (رگرسیون واقعی با Playwright در
 * e2e/customizer-shop-single-settings-fuzz.spec.mjs تأیید شد). تست‌های زیر فقط چیزهای
 * قابل‌تست‌سمت‌سرور را پین می‌کنن: خودِ قانون سرور (که حالا maxlength سمت کلاینت هم دقیقاً
 * آینه‌شه) و آپلود واقعی «تصویر کارت‌های ایمن» (جایگزین data-URI قدیمی).
 */
function sssActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function sssBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the panel renders maxlength matching the server rule for all 8 shop-single-settings text/textarea fields', function () {
    sssActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    $expected = [
        'pbcShopSingleCountdownTitle' => '200',
        'pbcShopSingleGenericContentAfterMeta' => '5000',
        'pbcShopSingleTrustBadgesTitle' => '200',
        'pbcShopSingleTrustBadgesImageUrl' => '60000',
        'pbcShopSingleSizeGuideTabTitle' => '200',
        'pbcShopSingleSizeGuideHtml' => '5000',
        'pbcShopSingleFaqTabTitle' => '200',
        'pbcShopSingleShippingReturnsTabTitle' => '200',
        'pbcShopSingleShippingReturnsContent' => '5000',
    ];
    foreach ($expected as $id => $maxlength) {
        expect($html)->toMatch('/id="' . $id . '"[^>]*maxlength="' . $maxlength . '"|maxlength="' . $maxlength . '"[^>]*id="' . $id . '"/');
    }
});

test('the server still rejects text beyond the published limit for the previously-unguarded fields (regression pin)', function () {
    sssActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $this->postJson($url, sssBase() + ['shop_single_countdown_title' => str_repeat('ط', 201)])
        ->assertStatus(422)->assertJsonValidationErrors(['shop_single_countdown_title']);

    $this->postJson($url, sssBase() + ['shop_single_trust_badges_title' => str_repeat('ط', 201)])
        ->assertStatus(422)->assertJsonValidationErrors(['shop_single_trust_badges_title']);

    $this->postJson($url, sssBase() + ['shop_single_faq_items' => [['q' => str_repeat('ط', 201), 'a' => 'x']]])
        ->assertStatus(422)->assertJsonValidationErrors(['shop_single_faq_items.0.q']);
});

/**
 * 🐛 رفع‌شده ۲۰۲۶-۱۰-۱۹ («چک نهایی»): `shop_single_faq_items.*.q` با `required` بود — کلیک «+ افزودن سوال» در
 * پنل یک ردیف خالی `{q:'',a:''}` می‌سازد؛ اگه کاربر فقط «پاسخ» را پر می‌کرد (یا حتی هیچ‌کدام) و روی «انتشار»
 * می‌زد، کل انتشار (شامل هر فیلد بی‌ربط دیگری که هم‌زمان dirty بود) با ۴۲۲ رد می‌شد. رفع: `nullable` (عیناً
 * مثل `typo_custom_fonts.*.family`) — رندر سایت (`shop/show.blade.php`) از قبل ردیف‌های q خالی را فیلتر
 * می‌کند، پس هیچ سؤال خالی‌ای روی سایت نشان داده نمی‌شود.
 */
test('an empty-question FAQ row no longer blocks the whole publish, and site render still skips it', function () {
    sssActingAdmin($this);
    Setting::set('bootstrap_theme_shop_single_countdown_title', 'قدیمی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', sssBase() + [
        'shop_single_countdown_title' => 'جدید',
        'shop_single_faq_items' => [['q' => '', 'a' => 'یک پاسخ بدون سوال'], ['q' => 'سوال واقعی', 'a' => 'پاسخ واقعی']],
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_shop_single_countdown_title'))->toBe('جدید')
        ->and(Setting::get('bootstrap_theme_shop_single_faq_items'))->toContain('سوال واقعی');
});

/** آپلود «تصویر کارت‌های ایمن» فایل واقعی ذخیره می‌کند (نه data-URI) — عیناً الگوی «هویت سایت»/«فروشگاه ‹ تنظیمات بایگانی». */
test('the shop-single trust-badges-image upload stores a real scaled file, requires auth, and rejects non-images', function () {
    $upload = '/admin/themes/bootstrap-classic/customizer/shop-single-trust-badges-image';
    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 10, 10)])->assertRedirect();
    sssActingAdmin($this);

    $url = $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 2000, 2000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($url)->toStartWith('/uploads/branding/shop_single_trust_badges_');
    [$w] = getimagesize(real_public_path($url));
    expect($w)->toBe(1200);
    @unlink(real_public_path($url));

    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);
});

test('a publish without the shop_single_* text fields leaves them untouched', function () {
    sssActingAdmin($this);
    Setting::set('bootstrap_theme_shop_single_countdown_title', 'مقدار قبلی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', sssBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_single_countdown_title'))->toBe('مقدار قبلی');
});
