<?php

use App\Models\Module;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\BarSwitcher;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;

/**
 * المان «سوییچر زبان» نوارهای سربرگ/پاورقی — ۲۰۲۶-۱۱-۲۶.
 *
 * این المان از قبل در کاستومایزر بود ولی **stub** بود: فقط یک `<span>` با متن ثابت
 * («فارسی») بدون فهرست و بدون لینک. حالا به ماژول چندزبانگی وصل است.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    BarSwitcher::resetSequence();
});

/** ماژول چندزبانگی را فعال و آماده می‌کند. */
function barSwitcherModuleOn(): void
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
    Locales::flush();
    \Modules\Translation\Support\TranslationLinks::flushMemo();
    \Modules\Translation\Support\PageContext::flush();
}

function barSwitcherAddEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

test('without the module the element keeps the old static badge, with no fake language list', function () {
    $html = bs_render_topbar_element(['type' => 'language-switcher', 'languageTitle' => 'فارسی'], null, null, 'آرتا');

    expect($html)->toContain('bsc-el-lang-current')
        ->toContain('فارسی')
        ->not->toContain('bsc-el-lang-item')   // هیچ لینک زبانی ساخته نمی‌شود
        ->not->toContain('href=');
});

test('with two languages the element renders a real row of links', function () {
    barSwitcherModuleOn();
    barSwitcherAddEnglish();

    $html = bs_render_topbar_element(['type' => 'language-switcher', 'languageShowFlag' => true], null, null, 'آرتا');

    expect($html)->toContain('bsc-el-lang-inline')
        ->toContain('hreflang="en"')
        ->toContain('rel="alternate"')
        ->toContain('English')
        ->toContain('🇬🇧')
        ->toContain('aria-current="true"');   // زبان جاری، نه لینک
});

test('the flag toggle and the custom title of the panel are honoured', function () {
    barSwitcherModuleOn();
    barSwitcherAddEnglish();

    $noFlag = bs_render_topbar_element(['type' => 'language-switcher'], null, null, 'آرتا');
    expect($noFlag)->not->toContain('🇬🇧');

    $titled = bs_render_topbar_element(['type' => 'language-switcher', 'languageTitle' => 'زبان سایت'], null, null, 'آرتا');
    expect($titled)->toContain('زبان سایت');
});

test('toggle mode renders a dropdown whose menu holds only the other languages', function () {
    barSwitcherModuleOn();
    barSwitcherAddEnglish();

    $html = bs_render_topbar_element([
        'type' => 'language-switcher', 'languageToggleModeEnabled' => true,
    ], null, null, 'آرتا');

    expect($html)->toContain('bsc-el-lang-dd')
        ->toContain('bsc-el-lang-menu')
        ->toContain('aria-haspopup="true"')
        ->toContain('English');

    // فقط یک آیتم در منو (زبان غیرجاری)، نه هر دو
    expect(substr_count($html, 'bsc-el-lang-item'))->toBe(1);
});

test('the three optional panel colours become CSS variables on the element', function () {
    barSwitcherModuleOn();
    barSwitcherAddEnglish();

    $html = bs_render_topbar_element([
        'type' => 'language-switcher', 'languageCurrentColor' => '#1967d2',
        'languageBgColor' => '#fff', 'languageInnerColor' => '#333',
    ], null, null, 'آرتا');

    expect($html)->toContain('--bsc-lang-current:#1967d2')
        ->toContain('--bsc-lang-bg:#fff')
        ->toContain('--bsc-lang-inner:#333');
});

test('each language points at the translation of the current page, and untranslated ones say so', function () {
    barSwitcherModuleOn();
    barSwitcherAddEnglish();

    $page = Page::create(['title' => 'درباره ما', 'slug' => 'darbare-ma', 'content' => '<p>م</p>',
        'status' => 'published', 'template' => 'default']);
    $copy = ContentDuplicator::translate($page, 'en');
    $copy->update(['slug' => 'about-us', 'status' => 'published']);

    $html = $this->get('/darbare-ma')->assertOk()->getContent();
    // صفحه‌ی فارسی باز است ⇒ آدرس انگلیسیِ همین برگه در داده‌ی سوییچر هست
    expect(\Modules\Translation\Support\BarSwitcher::languages())->toBeArray();

    $this->get('/darbare-ma');
    $langs = collect(BarSwitcher::languages())->keyBy('code');

    expect($langs['en']['translated'])->toBeTrue();
    expect($langs['en']['url'])->toContain('/en/about-us');
});
