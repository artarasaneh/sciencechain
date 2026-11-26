<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationLink;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\TranslationLinks;

/**
 * ماژول چندزبانگی (translation) — ۲۰۲۶-۱۱-۲۶.
 *
 * محورهای تست: آدرس‌دهی (زبان پیش‌فرض بی‌پیشوند، بقیه با پیشوند، ۳۰۱ آدرس تکراری)، تولید
 * آدرس (route/url با پیشوند، asset بدون پیشوند)، scope زبان روی محتوا، سئو (hreflang،
 * x-default، canonical خودارجاع، lang/dir)، ترجمه‌ی محتوا (کپی کامل پیش‌نویس) و
 * ترجمه‌ی مقدار تنظیمات.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

/** ماژول را مثل «نصب + فعال‌سازی» از /admin/modules آماده می‌کند. */
function translationModuleOn(): void
{
    Module::create(['name' => 'چندزبانگی', 'slug' => 'translation', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Translation')]);

    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }

    app()->register(\Modules\Translation\Providers\TranslationServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
}

/** زبان دوم (انگلیسی با پیشوند /en) را اضافه می‌کند. */
function translationAddEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

function translationPage(array $extra = []): Page
{
    return Page::create(array_merge([
        'title' => 'درباره ما', 'slug' => 'darbare-ma', 'content' => '<p>متن فارسی</p>',
        'status' => 'published', 'template' => 'default',
    ], $extra));
}

// ─────────────────────────────────────────────────────────────────────────────
// نصب روی سایت موجود: هیچ آدرسی نباید عوض شود
// ─────────────────────────────────────────────────────────────────────────────

test('installing the module on a one-language site changes no URL and adds no hreflang', function () {
    translationModuleOn();
    $page = translationPage();

    expect(Locales::multilingual())->toBeFalse();
    expect(route('page.show', $page->slug))->toBe(url('/') . '/darbare-ma');

    $response = $this->get('/darbare-ma');
    $response->assertOk();
    expect($response->getContent())->not->toContain('rel="alternate" hreflang=');
});

test('the default language keeps the empty prefix, so existing Persian URLs stay identical', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    expect(Locales::defaultCode())->toBe('fa');
    expect(Locales::default()->url_prefix)->toBe('');
    expect(route('page.show', $page->slug))->toBe(url('/') . '/darbare-ma');

    $this->get('/darbare-ma')->assertOk();
});

// ─────────────────────────────────────────────────────────────────────────────
// آدرس‌دهی زبان دوم
// ─────────────────────────────────────────────────────────────────────────────

test('a translated page is served under its own prefix and slug, and not in the other language space', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    $copy = ContentDuplicator::translate($page, 'en');
    $copy->update(['slug' => 'about-us', 'title' => 'About Us', 'status' => 'published']);

    $this->get('/en/about-us')->assertOk();   // نسخه‌ی انگلیسی زیر پیشوند خودش
    $this->get('/darbare-ma')->assertOk();    // نسخه‌ی فارسی دست‌نخورده
    $this->get('/about-us')->assertNotFound(); // محتوای انگلیسی در فضای فارسی نیست
    $this->get('/en/darbare-ma')->assertNotFound(); // و برعکس
});

test('every route and url helper gets the language prefix inside a localized request, except assets and admin', function () {
    translationModuleOn();
    translationAddEnglish();
    translationPage();

    // یک روت موقت که خروجی تولید آدرس را برمی‌گرداند (داخل همان درخواستِ /en/...)
    \Illuminate\Support\Facades\Route::middleware('web')->get('/translation-url-probe', fn () => response()->json([
        'route'      => route('blog.index'),
        'url'        => url('/contact-us'),
        'asset'      => asset('build/app.js'),
        'admin'      => route('admin.languages.index'),
        'current'    => url()->current(),
    ]));
    app('router')->getRoutes()->refreshNameLookups();

    $root = rtrim(url('/'), '/');
    $data = $this->get('/en/translation-url-probe')->assertOk()->json();

    expect($data['route'])->toBe($root . '/en/blog');
    expect($data['url'])->toBe($root . '/en/contact-us');
    expect($data['current'])->toBe($root . '/en/translation-url-probe');
    expect($data['asset'])->toBe($root . '/build/app.js');       // فایل استاتیک: بدون پیشوند
    expect($data['admin'])->toBe($root . '/admin/languages');     // پنل: بدون پیشوند
});

test('the default language code as a prefix redirects 301 to the canonical URL without it', function () {
    translationModuleOn();
    translationAddEnglish();
    translationPage();

    $this->get('/fa/darbare-ma')->assertRedirect(url('/') . '/darbare-ma')->assertStatus(301);
});

test('admin and api paths are never localized', function () {
    translationModuleOn();
    translationAddEnglish();

    $this->get('/en/admin')->assertNotFound();
});

// ─────────────────────────────────────────────────────────────────────────────
// سئو
// ─────────────────────────────────────────────────────────────────────────────

test('both language versions carry self-referencing hreflang, x-default and their own canonical', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    $copy = ContentDuplicator::translate($page, 'en');
    $copy->update(['slug' => 'about-us', 'status' => 'published']);

    $root = rtrim(url('/'), '/');

    $fa = $this->get('/darbare-ma')->assertOk()->getContent();
    expect($fa)->toContain('<link rel="alternate" hreflang="fa-IR" href="' . $root . '/darbare-ma">');
    expect($fa)->toContain('<link rel="alternate" hreflang="en" href="' . $root . '/en/about-us">');
    expect($fa)->toContain('<link rel="alternate" hreflang="x-default" href="' . $root . '/darbare-ma">');
    expect($fa)->toContain('<link rel="canonical" href="' . $root . '/darbare-ma">');

    $en = $this->get('/en/about-us')->assertOk()->getContent();
    expect($en)->toContain('<link rel="alternate" hreflang="en" href="' . $root . '/en/about-us">');
    expect($en)->toContain('<link rel="canonical" href="' . $root . '/en/about-us">');
});

test('html lang and dir follow the current language, and og:locale too', function () {
    translationModuleOn();
    translationAddEnglish();
    translationPage();

    $fa = $this->get('/darbare-ma')->assertOk()->getContent();
    expect($fa)->toContain('lang="fa"')->toContain('dir="rtl"');
    expect($fa)->toContain('<meta property="og:locale" content="fa_IR">');

    $copy = ContentDuplicator::translate(Page::where('slug', 'darbare-ma')->withoutGlobalScopes()->first(), 'en');
    $copy->update(['slug' => 'about-us', 'status' => 'published']);

    $en = $this->get('/en/about-us')->assertOk()->getContent();
    expect($en)->toContain('lang="en"')->toContain('dir="ltr"');
    expect($en)->toContain('<meta property="og:locale" content="en_US">');
});

test('each language has its own sitemap and never lists the other language content', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    $copy = ContentDuplicator::translate($page, 'en');
    $copy->update(['slug' => 'about-us', 'status' => 'published']);

    \App\Http\Controllers\Front\SitemapController::flushCache();

    $fa = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
    expect($fa)->toContain('/darbare-ma')->not->toContain('/en/about-us');

    $en = $this->get('/en/sitemap-pages.xml')->assertOk()->getContent();
    expect($en)->toContain('/en/about-us')->not->toContain('<loc>' . rtrim(url('/'), '/') . '/darbare-ma</loc>');
});

// ─────────────────────────────────────────────────────────────────────────────
// ترجمه‌ی محتوا
// ─────────────────────────────────────────────────────────────────────────────

test('creating a translation copies every column of the record (so Arta Builder layout and module fields survive) as a draft', function () {
    translationModuleOn();
    translationAddEnglish();

    $user = User::factory()->create();
    $post = Post::create(['user_id' => $user->id, 'title' => 'درباره ما', 'slug' => 'darbare-ma',
        'content' => '<p>متن فارسی</p>', 'status' => 'published', 'published_at' => now()->subDay(),
        'featured_image' => 'posts/x.jpg', 'excerpt' => 'چکیده', 'meta_title' => 'عنوان سئو',
        'is_featured' => true]);

    $copy = ContentDuplicator::translate($post, 'en');

    expect($copy->getKey())->not->toBe($post->getKey());
    expect($copy->status)->toBe('draft');                 // منتشر نمی‌شود تا ترجمه شود
    expect($copy->slug)->toBe('darbare-ma-en');           // نامک مستقل، قابل ویرایش

    // هر ستون دیگری (شامل ستون‌هایی که ماژول‌ها اضافه می‌کنند — مثل `builder_data` آرت‌منتور)
    // باید عیناً کپی شده باشد؛ این تضمینِ «چیدمان آرت‌منتور حفظ می‌شود» است.
    $ignored = ['id', 'slug', 'status', 'created_at', 'updated_at', 'view_count', 'views_count', 'published_at', 'scheduled_at'];
    $source = collect($post->fresh()->getAttributes())->except($ignored);
    $target = collect($copy->fresh()->getAttributes())->except($ignored);

    expect($target->all())->toBe($source->all());
    expect($source->keys())->toContain('content', 'featured_image', 'excerpt', 'meta_title', 'is_featured');

    expect(TranslationLinks::localeOf($copy))->toBe('en');
    expect(TranslationLinks::localeOf($post))->toBe('fa');
    expect(TranslationLinks::groupOf($copy))->toBe(TranslationLinks::groupOf($post));
});

test('content with no translation link belongs to the default language', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    expect(TranslationLink::count())->toBe(0);
    expect(TranslationLinks::localeOf($page))->toBe('fa');

    $this->get('/darbare-ma')->assertOk();
});

test('a second translation in the same language is refused', function () {
    translationModuleOn();
    translationAddEnglish();
    $page = translationPage();

    ContentDuplicator::translate($page, 'en');

    expect(fn () => ContentDuplicator::translate($page, 'en'))
        ->toThrow(RuntimeException::class);
});

test('posts are scoped per language on the blog archive', function () {
    translationModuleOn();
    translationAddEnglish();

    $user = User::factory()->create();
    $fa = Post::create(['user_id' => $user->id, 'title' => 'نوشته فارسی', 'slug' => 'post-fa',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

    $en = ContentDuplicator::translate($fa, 'en');
    $en->update(['title' => 'English post', 'slug' => 'post-en', 'status' => 'published', 'published_at' => now()->subDay()]);

    $faList = $this->get('/blog')->assertOk()->getContent();
    expect($faList)->toContain('نوشته فارسی')->not->toContain('English post');

    $enList = $this->get('/en/blog')->assertOk()->getContent();
    expect($enList)->toContain('English post')->not->toContain('نوشته فارسی');
});

// ─────────────────────────────────────────────────────────────────────────────
// منو و ابزارک (زبان، نه ترجمه)
// ─────────────────────────────────────────────────────────────────────────────

test('a menu with no language stays visible in every language, so adding a second language removes nothing', function () {
    translationModuleOn();
    translationAddEnglish();

    $menu = \App\Models\Menu::create(['name' => 'منوی اصلی', 'location' => 'main_menu', 'items' => [
        ['label' => 'خانه', 'url' => '/', 'type' => 'custom'],
    ]]);

    // بدون پیوند زبان ⇒ در هر دو زبان همان منو برمی‌گردد (برخلاف محتوا که سخت‌گیر است)
    Locales::setCurrent(Locales::byCode('fa'));
    expect(\App\Models\Menu::where('location', 'main_menu')->first()?->getKey())->toBe($menu->getKey());

    Locales::setCurrent(Locales::byCode('en'));
    expect(\App\Models\Menu::where('location', 'main_menu')->first()?->getKey())->toBe($menu->getKey());
});

test('a menu marked for one language is hidden from the other, and the per-language menu wins', function () {
    translationModuleOn();
    translationAddEnglish();

    $fa = \App\Models\Menu::create(['name' => 'منوی فارسی', 'location' => 'main_menu', 'items' => []]);
    $en = \App\Models\Menu::create(['name' => 'English menu', 'location' => 'main_menu', 'items' => []]);

    TranslationLinks::attach($fa, 'fa');
    TranslationLinks::attach($en, 'en');

    Locales::setCurrent(Locales::byCode('fa'));
    expect(\App\Models\Menu::where('location', 'main_menu')->pluck('id')->all())->toBe([$fa->getKey()]);

    Locales::setCurrent(Locales::byCode('en'));
    expect(\App\Models\Menu::where('location', 'main_menu')->pluck('id')->all())->toBe([$en->getKey()]);
});

test('widgets follow the same rule: no language means every language', function () {
    translationModuleOn();
    translationAddEnglish();

    $shared = \App\Models\Widget::create(['title' => 'ابزارک مشترک', 'type' => 'html', 'content' => 'x', 'is_active' => true]);
    $onlyEn = \App\Models\Widget::create(['title' => 'English only', 'type' => 'html', 'content' => 'y', 'is_active' => true]);
    TranslationLinks::attach($onlyEn, 'en');

    Locales::setCurrent(Locales::byCode('fa'));
    expect(\App\Models\Widget::pluck('id')->all())->toBe([$shared->getKey()]);

    Locales::setCurrent(Locales::byCode('en'));
    expect(\App\Models\Widget::pluck('id')->sort()->values()->all())->toBe([$shared->getKey(), $onlyEn->getKey()]);
});

test('the admin can set and clear a menu language from its form', function () {
    translationModuleOn();
    translationAddEnglish();

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $menu = \App\Models\Menu::create(['name' => 'منو', 'location' => 'main_menu', 'items' => []]);

    $html = $this->actingAs($admin)->get(route('admin.menus.edit', $menu))->assertOk()->getContent();
    expect($html)->toContain('زبان این منو')->toContain('همه‌ی زبان‌ها');

    $this->actingAs($admin)
        ->post(route('admin.translations.language', ['menu', $menu->getKey()]), ['locale' => 'en'])
        ->assertRedirect();
    expect(TranslationLinks::localeOf($menu->fresh()))->toBe('en');

    // مقدار خالی = «همه‌ی زبان‌ها» ⇒ پیوند برداشته می‌شود
    $this->actingAs($admin)
        ->post(route('admin.translations.language', ['menu', $menu->getKey()]), ['locale' => ''])
        ->assertRedirect();
    expect(TranslationLink::where('translatable_id', $menu->getKey())->where('translatable_type', $menu->getMorphClass())->count())->toBe(0);
});

// ─────────────────────────────────────────────────────────────────────────────
// ترجمه‌ی رشته‌ها و حذف زبان
// ─────────────────────────────────────────────────────────────────────────────

test('a translated setting value is returned in the other language and the original in the default one', function () {
    translationModuleOn();
    translationAddEnglish();
    Setting::set('site_name', 'آرتا رسانه');
    Strings::put('en', \Modules\Translation\Models\TranslationString::GROUP_SETTING, 'site_name', 'Arta Rasaneh');

    Locales::setCurrent(Locales::byCode('fa'));
    app(\App\Support\SettingsMemo::class)->flush();
    Strings::flush();
    expect(Setting::get('site_name'))->toBe('آرتا رسانه');

    Locales::setCurrent(Locales::byCode('en'));
    app(\App\Support\SettingsMemo::class)->flush();
    Strings::flush();
    expect(Setting::get('site_name'))->toBe('Arta Rasaneh');
});

test('deleting a language removes its links but never its content', function () {
    translationModuleOn();
    $en = translationAddEnglish();
    $page = translationPage();
    $copy = ContentDuplicator::translate($page, 'en');

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $this->actingAs($admin)->delete(route('admin.languages.destroy', $en))->assertRedirect();

    expect(Language::find($en->getKey()))->toBeNull();
    expect(TranslationLink::where('locale', 'en')->count())->toBe(0);
    expect(Page::withoutGlobalScopes()->find($copy->getKey()))->not->toBeNull(); // محتوا پاک نشده
});

test('the default language can be neither deleted nor deactivated', function () {
    translationModuleOn();
    translationAddEnglish();
    $fa = Locales::default();

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $this->actingAs($admin)->delete(route('admin.languages.destroy', $fa))->assertSessionHasErrors('language');
    expect(Language::find($fa->getKey()))->not->toBeNull();

    $this->actingAs($admin)->post(route('admin.languages.toggle', $fa))->assertSessionHasErrors('language');
    expect(Language::find($fa->getKey())->is_active)->toBeTrue();
});

test('the translations box appears in the post form and lists every language', function () {
    translationModuleOn();
    translationAddEnglish();

    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $post = Post::create(['user_id' => $admin->id, 'title' => 'نوشته', 'slug' => 'post-box',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()]);

    $html = $this->actingAs($admin)->get(route('admin.posts.edit', $post))->assertOk()->getContent();

    expect($html)->toContain('زبان‌ها و ترجمه‌ها')
        ->toContain('افزودن ترجمه')
        ->toContain('زبان همین محتوا');
});
