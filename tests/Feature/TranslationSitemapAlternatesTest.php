<?php

use App\Http\Controllers\Front\SitemapController;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * `xhtml:link rel="alternate" hreflang` در نقشه‌ی سایت — ۲۰۲۶-۱۱-۲۸.
 *
 * نقشه‌ی هر زبان فقط آدرس‌های همان زبان را داشت و هیچ‌جا نمی‌گفت دو آدرس یک صفحه در دو
 * زبان‌اند.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::flush();
    SitemapController::resolveAlternatesUsing(null);
});

afterEach(function () {
    SitemapController::resolveAlternatesUsing(null);
});

function smaModuleOn(): void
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

function smaEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

function smaPage(string $slug, string $title = 'درباره ما'): Page
{
    return Page::create(['title' => $title, 'slug' => $slug, 'content' => 'متن', 'status' => 'published']);
}

it('سایت تک‌زبانه هیچ xhtml در نقشه نمی‌گیرد (خروجی قبلی دست‌نخورده)', function () {
    smaPage('darbare-ma-' . uniqid());

    $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();

    expect($xml)->not->toContain('xmlns:xhtml')
        ->and($xml)->not->toContain('xhtml:link');
});

it('برگه‌ی ترجمه‌شده هر دو زبان و x-default را در نقشه می‌گیرد', function () {
    smaModuleOn();
    smaEnglish();
    $page = smaPage('darbare-ma');
    $translation = ContentDuplicator::translate($page, 'en');
    $translation->update(['status' => 'published', 'slug' => 'about-us']);
    Cache::flush();

    $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();

    expect($xml)->toContain('xmlns:xhtml="http://www.w3.org/1999/xhtml"')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="fa-IR" href="' . url('/darbare-ma') . '"/>')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="en" href="' . url('/en/about-us') . '"/>')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="x-default" href="' . url('/darbare-ma') . '"/>');
});

it('ترجمه‌ی پیش‌نویس hreflang نمی‌گیرد (hreflang جعلی به صفحه‌ی ۴۰۴ ممنوع)', function () {
    smaModuleOn();
    smaEnglish();
    $page = smaPage('tamas-ba-ma');
    ContentDuplicator::translate($page, 'en'); // پیش‌نویس می‌ماند
    Cache::flush();

    $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();

    // بلوکِ خودِ این برگه باید هیچ xhtml نداشته باشد (صفحه‌ی اصلی/آرشیو جداگانه hreflang دارند)
    $block = \Illuminate\Support\Str::between($xml, '<loc>' . url('/tamas-ba-ma') . '</loc>', '</url>');

    expect($xml)->toContain(url('/tamas-ba-ma'))
        ->and($block)->not->toContain('xhtml:link')
        ->and($xml)->not->toContain(url('/en/tamas-ba-ma'));
});

it('صفحه‌ی اصلی و آرشیو نوشته‌ها در هر زبان hreflang می‌گیرند', function () {
    smaModuleOn();
    smaEnglish();
    Cache::flush();

    $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();

    expect($xml)->toContain('<xhtml:link rel="alternate" hreflang="en" href="' . url('/en') . '"/>')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="fa-IR" href="' . route('home') . '"/>')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="en" href="' . url('/en/blog') . '"/>');
});

it('نقشه‌ی زبان دوم آدرس همان زبان را دارد و هم‌ارزش فارسی است', function () {
    smaModuleOn();
    smaEnglish();
    $page = smaPage('darbare-ma');
    $translation = ContentDuplicator::translate($page, 'en');
    $translation->update(['status' => 'published', 'slug' => 'about-us']);
    Cache::flush();

    $xml = $this->get('/en/sitemap-pages.xml')->assertOk()->getContent();

    expect($xml)->toContain('<loc>' . url('/en/about-us') . '</loc>')
        ->and($xml)->not->toContain('<loc>' . url('/darbare-ma') . '</loc>')
        ->and($xml)->toContain('<xhtml:link rel="alternate" hreflang="fa-IR" href="' . url('/darbare-ma') . '"/>');
});

it('نوشته‌ها هم hreflang می‌گیرند', function () {
    smaModuleOn();
    smaEnglish();
    $author = \App\Models\User::factory()->create();
    $post = Post::create(['title' => 'نوشته', 'slug' => 'neveshte', 'content' => 'متن', 'user_id' => $author->id,
        'status' => 'published', 'published_at' => now()->subDay()]);
    $translation = ContentDuplicator::translate($post, 'en');
    $translation->update(['status' => 'published', 'slug' => 'a-post', 'published_at' => now()->subDay()]);
    Cache::flush();

    $xml = $this->get('/sitemap-posts.xml')->assertOk()->getContent();

    expect($xml)->toContain('<xhtml:link rel="alternate" hreflang="en" href="' . url('/en/a-post') . '"/>');
});

it('تعداد کوئری با زیاد شدن ردیف‌ها ثابت می‌ماند (بدون N+1)', function () {
    smaModuleOn();
    smaEnglish();

    $count = function (int $pages) {
        Page::query()->delete();
        for ($i = 0; $i < $pages; $i++) {
            $page = smaPage('p-' . $i . '-' . uniqid(), 'برگه ' . $i);
            $t = ContentDuplicator::translate($page, 'en');
            $t->update(['status' => 'published']);
        }
        Cache::flush();
        TranslationLinks::flushMemo();
        PageContext::flush();

        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/sitemap-pages.xml')->assertOk();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    };

    $small = $count(2);
    $large = $count(12);

    expect($large - $small)->toBeLessThan(6);
});
