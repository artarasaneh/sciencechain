<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationString;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\LocaleBanner;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * بنر «پیشنهاد زبان مرورگر» — ۲۰۲۶-۱۱-۲۸.
 *
 * عمداً پیشنهاد است نه ریدایرکت، و تشخیص زبان سمت مرورگر انجام می‌شود تا خروجی صفحه برای
 * همه‌ی بازدیدکننده‌ها یکسان و کش‌شدنی بماند.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::flush();
});

function lbnModuleOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'translation'],
        ['name' => 'چندزبانگی', 'status' => 'active', 'path' => 'modules/Translation', 'activated_at' => now()]
    );
    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
    Cache::flush();
}

function lbnEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

/** برگه‌ی فارسی با ترجمه‌ی منتشرشده‌ی انگلیسی. */
function lbnTranslatedPage(): Page
{
    $page = Page::create(['title' => 'درباره ما', 'slug' => 'darbare-ma', 'content' => 'متن', 'status' => 'published']);
    ContentDuplicator::translate($page, 'en')->update(['status' => 'published', 'slug' => 'about-us']);

    return $page;
}

it('پیش‌فرض خاموش است: هیچ اسکریپتی به صفحه اضافه نمی‌شود', function () {
    lbnModuleOn();
    lbnEnglish();
    lbnTranslatedPage();

    expect(LocaleBanner::enabled())->toBeFalse();
    $this->get('/darbare-ma')->assertOk()->assertDontSee('arta-lang-hint', false);
});

it('روشن که باشد، اسکریپت با آدرس و متن زبان دیگر تزریق می‌شود', function () {
    lbnModuleOn();
    lbnEnglish();
    lbnTranslatedPage();
    Setting::set(LocaleBanner::SETTING, '1');

    $html = $this->get('/darbare-ma')->assertOk()->getContent();

    expect($html)->toContain('id="arta-lang-hint"')
        ->and($html)->toContain(url('/en/about-us'))
        ->and($html)->toContain('This page is also available in English')
        ->and($html)->toContain('Not now')
        // قبل از بسته‌شدن body، نه داخل head
        ->and(strpos($html, 'arta-lang-hint'))->toBeGreaterThan(strpos($html, '</head>'));
});

it('بدون ترجمه‌ی منتشرشده هیچ پیشنهادی ساخته نمی‌شود', function () {
    lbnModuleOn();
    lbnEnglish();
    Setting::set(LocaleBanner::SETTING, '1');
    Page::create(['title' => 'تماس', 'slug' => 'tamas', 'content' => 'متن', 'status' => 'published']);

    $this->get('/tamas')->assertOk()->assertDontSee('arta-lang-hint', false);
});

it('سایت تک‌زبانه حتی با تنظیم روشن بنر نمی‌گیرد', function () {
    Setting::set(LocaleBanner::SETTING, '1');
    Page::create(['title' => 'درباره', 'slug' => 'darbare', 'content' => 'متن', 'status' => 'published']);

    $this->get('/darbare')->assertOk()->assertDontSee('arta-lang-hint', false);
});

it('پنل مدیریت هرگز بنر نمی‌گیرد', function () {
    lbnModuleOn();
    lbnEnglish();
    Setting::set(LocaleBanner::SETTING, '1');

    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    $this->actingAs($user)->get('/admin/languages')->assertOk()->assertDontSee('arta-lang-hint', false);
});

it('متن بنر برای هر زبان جدا قابل ترجمه است', function () {
    lbnModuleOn();
    lbnEnglish();
    lbnTranslatedPage();
    Setting::set(LocaleBanner::SETTING, '1');
    Strings::put('en', TranslationString::GROUP_SETTING, LocaleBanner::SETTING_TEXT, 'Read this in :language');
    Strings::put('en', TranslationString::GROUP_SETTING, LocaleBanner::SETTING_DISMISS, 'Dismiss');

    $html = $this->get('/darbare-ma')->assertOk()->getContent();

    expect($html)->toContain('Read this in English')
        ->and($html)->toContain('Dismiss')
        ->and($html)->not->toContain('This page is also available in');
});

it('متن بنر در زبان مقصد خوانده می‌شود، نه زبان صفحه‌ی جاری', function () {
    lbnModuleOn();
    lbnEnglish();
    lbnTranslatedPage();
    Setting::set(LocaleBanner::SETTING, '1');
    // ترجمه‌ی فارسیِ (زبان پیش‌فرض) متن اصلاً نباید روی بنر انگلیسی اثر بگذارد
    Setting::set(LocaleBanner::SETTING_TEXT, 'نسخه‌ی :language هم داریم');
    Strings::put('en', TranslationString::GROUP_SETTING, LocaleBanner::SETTING_TEXT, 'Also in :language');

    $html = $this->get('/darbare-ma')->assertOk()->getContent();

    expect($html)->toContain('Also in English')
        ->and($html)->not->toContain('نسخه‌ی English هم داریم');
});

it('فرم پنل تنظیم را ذخیره می‌کند', function () {
    lbnModuleOn();
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    $this->actingAs($user)->post(route('admin.languages.banner'), ['enabled' => '1'])->assertRedirect();
    expect(LocaleBanner::enabled())->toBeTrue();

    $this->actingAs($user)->post(route('admin.languages.banner'), ['enabled' => '0'])->assertRedirect();
    expect(LocaleBanner::enabled())->toBeFalse();
});
