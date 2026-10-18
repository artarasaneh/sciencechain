<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\Product;

/**
 * «فروشگاه ‹ تسویه حساب» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این بخش قبلاً audit کامل + یک باگ رفع‌شده (`[privacy_policy]` هیچ‌وقت لینک
 * نمی‌شد) + سطح ۴.۸ (PHP سه‌متدی + Blade partial) داشت، ۲۰۲۶-۱۰-۰۳؛ سمت JS هنوز داخل
 * مونولیت بود (هیچ GSE_TARGETS ندارد، sendShopCheckoutPreview مشترک چندبخشی است). هیچ تست
 * Pest تا این لحظه برای این بخش نوشته نشده بود.
 */
function scoActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function scoBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

function scoEnsureShopModule(): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('addresses')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
}

function scoCustomerWithCartItem(): User
{
    scoEnsureShopModule();
    $customer = User::factory()->create();
    $product  = Product::create(['title' => 'محصول تست تسویه‌حساب', 'slug' => 'sco-product-' . uniqid(), 'price' => 20000, 'status' => 'published', 'manage_stock' => false]);
    test()->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

    return $customer;
}

test('the customizer panel page loads with all 8 shop-checkout fields', function () {
    scoActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-checkout"')
        ->and($html)->toContain('id="pbcShopCheckoutCompanyBtn"')
        ->and($html)->toContain('id="pbcShopCheckoutAddress2Btn"')
        ->and($html)->toContain('id="pbcShopCheckoutPhoneBtn"')
        ->and($html)->toContain('id="pbcShopCheckoutHighlightRequired"')
        ->and($html)->toContain('id="pbcShopCheckoutPrivacyPage"')
        ->and($html)->toContain('id="pbcShopCheckoutTermsPage"')
        ->and($html)->toContain('id="pbcShopCheckoutPrivacyText" maxlength="2000"')
        ->and($html)->toContain('id="pbcShopCheckoutTermsText" maxlength="2000"');
});

test('publishing privacy/terms text up to 2000 chars succeeds, beyond it is rejected (422)', function () {
    scoActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scoBase() + [
        'shop_checkout_privacy_text' => str_repeat('a', 2000),
        'shop_checkout_terms_text'   => str_repeat('b', 2000),
    ])->assertOk();

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scoBase() + [
        'shop_checkout_privacy_text' => str_repeat('a', 2001),
    ])->assertStatus(422)->assertJsonValidationErrors('shop_checkout_privacy_text');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scoBase() + [
        'shop_checkout_terms_text' => str_repeat('b', 2001),
    ])->assertStatus(422)->assertJsonValidationErrors('shop_checkout_terms_text');
});

test('field modes (required/hidden/optional) and the required-star render correctly on the real checkout address page', function () {
    $customer = scoCustomerWithCartItem();

    Setting::set('bootstrap_theme_shop_checkout_field_company', 'required');
    Setting::set('bootstrap_theme_shop_checkout_field_address2', 'hidden');
    Setting::set('bootstrap_theme_shop_checkout_field_phone', 'optional');
    Setting::set('bootstrap_theme_shop_checkout_highlight_required', '1');

    $html = $this->actingAs($customer)->get(route('shop.checkout.address'))->assertOk()->getContent();

    preg_match('/<input type="text" name="company"[^>]*>/', $html, $companyInput);
    preg_match('/<div id="bsFieldAddress2"[^>]*>/', $html, $addr2Tag);
    preg_match('/<input type="text" name="phone"[^>]*>/', $html, $phoneInput);

    expect($companyInput[0] ?? null)->toContain('required')
        ->and($addr2Tag[0] ?? null)->toContain('style="display:none"')
        ->and($phoneInput[0] ?? null)->not->toContain('required');

    Setting::set('bootstrap_theme_shop_checkout_highlight_required', '0');
    $html = $this->actingAs($customer)->get(route('shop.checkout.address'))->assertOk()->getContent();
    expect($html)->toContain('class="bs-req-star text-danger" style="display:none"');
});

test('the privacy policy placeholder is replaced with a real link to the configured page (no honest gap, regression for the 2026-10-03 fix)', function () {
    $customer = scoCustomerWithCartItem();
    $page = Page::create(['title' => 'حریم خصوصی تست', 'slug' => 'sco-privacy-' . uniqid(), 'status' => 'published', 'content' => '']);
    $address = Address::create([
        'user_id' => $customer->id, 'title' => 'خانه', 'receiver_name' => 'تست', 'phone' => '09120000000',
        'province' => 'تهران', 'city' => 'تهران', 'address' => 'آدرس تست',
    ]);

    Setting::set('bootstrap_theme_shop_checkout_privacy_page', 'page:' . $page->id);
    Setting::set('bootstrap_theme_shop_checkout_privacy_text', 'متن تست حریم خصوصی [privacy_policy] پایان.');

    $html = $this->actingAs($customer)->withSession(['checkout.address_id' => $address->id])
        ->get(route('shop.checkout.review'))->assertOk()->getContent();
    preg_match('/<div id="bsPrivacyBlock"[^>]*>.*?<\/div>/s', $html, $privacyBlock);
    $block = $privacyBlock[0] ?? '';

    expect($block)->not->toBe('')
        ->and($block)->not->toContain('[privacy_policy]')
        ->and($block)->toContain('href="' . url($page->slug) . '"')
        ->and($block)->toContain('سیاست حفظ حریم خصوصی');
});

test('a publish without the shop_checkout_* keys leaves them untouched', function () {
    scoActingAdmin($this);
    Setting::set('bootstrap_theme_shop_checkout_field_phone', 'hidden');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scoBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_checkout_field_phone'))->toBe('hidden');
});
