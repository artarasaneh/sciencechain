<?php

use App\Models\Category;
use App\Models\Menu;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Modules\Seo\Support\LlmsTxt;

/**
 * ماژول سئو ‹ `/llms.txt` (۲۰۲۶-۱۱-۱۵): معرفی پویای سایت به موتورهای هوش مصنوعی، قالب llmstxt.org.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.4.0', 'status' => 'active', 'path' => 'modules/Seo']);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
    LlmsTxt::flushCache();
});

test('the route serves plain text in the llmstxt.org shape', function () {
    Setting::set('site_name', 'آرتا رسانه');
    Setting::set('site_description', 'آژانس دیجیتال تهران');
    LlmsTxt::flushCache();

    $res = $this->get('/llms.txt')->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/plain')
        ->and($res->headers->get('X-Robots-Tag'))->toBe('noindex');

    $body = $res->getContent();
    expect($body)->toStartWith('# آرتا رسانه')
        ->toContain("\n> آژانس دیجیتال تهران")   // خلاصه به‌صورت بلوک نقل‌قول
        ->toContain('## Optional')
        ->toContain(route('sitemap'));
});

test('the admin intro text overrides the site description', function () {
    Setting::set('site_description', 'شعار پیش‌فرض');
    Setting::set(LlmsTxt::KEY_INTRO, "خط اول معرفی\nخط دوم معرفی");
    LlmsTxt::flushCache();

    $body = $this->get('/llms.txt')->assertOk()->getContent();
    expect($body)->toContain("> خط اول معرفی\n> خط دوم معرفی")  // هر خط «>» می‌گیرد
        ->not->toContain('شعار پیش‌فرض');
});

test('sections come from the main menu, keeping the admin grouping', function () {
    Page::create(['title' => 'طراحی سایت', 'slug' => 'web-design', 'content' => 'x', 'status' => 'published']);
    Menu::create(['name' => 'منوی اصلی', 'location' => 'main_menu', 'items' => [
        ['label' => 'خدمات', 'url' => '#', 'is_active' => true, 'children' => [
            ['label' => 'طراحی سایت', 'url' => '/web-design', 'is_active' => true, 'children' => []],
            ['label' => 'غیرفعال', 'url' => '/hidden', 'is_active' => false, 'children' => []],
        ]],
        ['label' => 'تماس با ما', 'url' => '/contact', 'is_active' => true, 'children' => []],
    ]]);
    LlmsTxt::flushCache();

    $body = $this->get('/llms.txt')->assertOk()->getContent();
    expect($body)->toContain('## خدمات')
        ->toContain('- [طراحی سایت](' . url('/web-design') . ')')   // آدرس نسبی منو مطلق می‌شود
        ->toContain('## صفحات اصلی')                                 // آیتم بدون فرزند
        ->toContain('- [تماس با ما](' . url('/contact') . ')')
        ->not->toContain('غیرفعال');                                 // آیتم غیرفعال نمی‌آید
});

test('without a menu it falls back to published pages and skips builder-internal ones', function () {
    Page::create(['title' => 'درباره ما', 'slug' => 'about', 'content' => 'x', 'status' => 'published']);
    Page::create(['title' => 'پیش‌نویس', 'slug' => 'draft-page', 'content' => 'x', 'status' => 'draft']);
    Page::create(['title' => 'هدر', 'slug' => '__header__', 'content' => 'x', 'status' => 'published']);
    LlmsTxt::flushCache();

    $body = $this->get('/llms.txt')->assertOk()->getContent();
    expect($body)->toContain('## صفحات')
        ->toContain('درباره ما')
        ->not->toContain('draft-page')
        ->not->toContain('__header__');
});

test('article categories are listed with their published post counts, biggest first', function () {
    $author = User::factory()->create();
    $big   = Category::create(['name' => 'سئو', 'slug' => 'seo-cat']);
    $small = Category::create(['name' => 'بلاکچین', 'slug' => 'blockchain-cat']);
    Category::create(['name' => 'خالی', 'slug' => 'empty-cat']);

    foreach ([[$big, 3], [$small, 1]] as [$cat, $n]) {
        for ($i = 0; $i < $n; $i++) {
            Post::create(['user_id' => $author->id, 'title' => 'ت' . $i, 'slug' => $cat->slug . '-p' . $i, 'content' => 'x',
                'status' => 'published', 'published_at' => now()->subDay(), 'category_id' => $cat->id]);
        }
    }
    LlmsTxt::flushCache();

    $body = $this->get('/llms.txt')->assertOk()->getContent();
    expect($body)->toContain('## مقالات آموزشی')
        ->toContain('- [سئو](' . route('category.show', 'seo-cat') . '): ۳ مقاله')
        ->toContain('۱ مقاله')
        ->not->toContain('خالی')                                   // دسته‌ی بدون نوشته نمی‌آید
        ->and(strpos($body, 'seo-cat'))->toBeLessThan(strpos($body, 'blockchain-cat')); // پرمحتواتر اول
});

test('the cache is rebuilt when a page, category, menu or setting changes', function () {
    Page::create(['title' => 'اول', 'slug' => 'first-page', 'content' => 'x', 'status' => 'published']);
    expect($this->get('/llms.txt')->getContent())->toContain('اول');

    Page::create(['title' => 'دوم', 'slug' => 'second-page', 'content' => 'x', 'status' => 'published']);
    expect($this->get('/llms.txt')->getContent())->toContain('دوم'); // بدون flush دستی

    Setting::set(LlmsTxt::KEY_INTRO, 'معرفی تازه');
    expect($this->get('/llms.txt')->getContent())->toContain('معرفی تازه');
});

test('the URL shape line tells models how to build links', function () {
    LlmsTxt::flushCache();
    $body = $this->get('/llms.txt')->assertOk()->getContent();

    expect($body)->toContain('راهنمای ساختار آدرس‌ها:')
        ->toContain('/tag/{نامک}')       // الگو از خودِ route گرفته می‌شود، نه حدس
        ->toContain('/teams/{نامک}');
});

test('every link appears exactly once, even when the menu repeats a page or a category', function () {
    $author = User::factory()->create();
    $cat = Category::create(['name' => 'سئو', 'slug' => 'seo-cat']);
    Post::create(['user_id' => $author->id, 'title' => 'ت', 'slug' => 'p1', 'content' => 'x',
        'status' => 'published', 'published_at' => now()->subDay(), 'category_id' => $cat->id]);
    Page::create(['title' => 'خدمات سئو', 'slug' => 'seo-service', 'content' => 'x', 'status' => 'published']);

    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => [
        // سرگروه بدون آدرس (url = #) — فقط سرتیتر است و نباید بخش را حذف کند
        ['label' => 'خدمات', 'url' => '#', 'is_active' => true, 'children' => [
            ['label' => 'خدمات سئو', 'url' => '/seo-service', 'is_active' => true, 'children' => []],
            ['label' => 'همان صفحه با نام دیگر', 'url' => '/seo-service', 'is_active' => true, 'children' => []],
        ]],
        // دسته‌ی مقاله در منو — باید فقط در بخش «مقالات آموزشی» (با تعداد) بیاید
        ['label' => 'مقالات', 'url' => '#', 'is_active' => true, 'children' => [
            ['label' => 'سئو', 'url' => '/seo-cat', 'is_active' => true, 'children' => []],
        ]],
    ]]);
    LlmsTxt::flushCache();

    $body = $this->get('/llms.txt')->assertOk()->getContent();
    preg_match_all('#\]\((http[^)]+)\)#', $body, $m);

    expect($m[1])->toHaveCount(count(array_unique($m[1])))      // هیچ آدرسی دوبار نیست
        ->and($body)->toContain('## خدمات')                     // سرگروه بدون آدرس، بخش ساخت
        ->and(substr_count($body, url('/seo-service')))->toBe(1)
        ->and($body)->toContain('- [سئو](' . route('category.show', 'seo-cat') . '): ۱ مقاله');
});

test('a long multi-paragraph intro is saved whole and rendered as a quote block', function () {
    // 🐛 گزارش کاربر: maxlength=1500 موقع پیست، متن بلند را بی‌صدا می‌بُرید
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $long = implode("\n\n", array_map(fn ($i) => 'بند شماره ' . $i . ' ' . str_repeat('متن معرفی سایت. ', 40), range(1, 4)));
    expect(mb_strlen($long))->toBeGreaterThan(1500);

    \Modules\Seo\Support\SeoSettings::save(['llms_intro' => $long]);

    // trim فاصله‌ی انتهایی را برمی‌دارد؛ مهم این است که هیچ بُرشی در میانه رخ ندهد
    expect(mb_strlen((string) Setting::get(LlmsTxt::KEY_INTRO)))->toBe(mb_strlen(trim($long)));

    $body = $this->actingAs($admin)->get('/llms.txt')->assertOk()->getContent();
    expect($body)->toContain('> بند شماره 1')
        ->toContain('> بند شماره 4')      // هر بند جداگانه «>» می‌گیرد
        ->not->toContain("\n\n> بند شماره 2"); // بدون خط خالی وسط بلوک نقل‌قول
});

test('the intro textarea carries no maxlength at all, so a paste is never truncated', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $html = $this->actingAs($admin)->get(route('admin.seo.settings', ['tab' => 'webmaster']))->assertOk()->getContent();

    // فقط تگ خودِ این فیلد را جدا کن — robots.txt هم textarea دارد
    preg_match('/<textarea[^>]*id="llms_intro"[^>]*>/', $html, $m);
    expect($m)->not->toBeEmpty()
        ->and($m[0])->not->toContain('maxlength')
        ->and($m[0])->toContain('rows="12"');
});

test('an intro far beyond the old caps is stored byte-for-byte', function () {
    // درخواست صریح کاربر: بدون سقف. ۵۰٬۰۰۰ نویسه = بیش از سقف ۶۵KB نوع TEXT برای فارسی
    $huge = str_repeat('آرتا رسانه خدمات بلاکچین و طراحی سایت ارائه می‌دهد. ', 1000);
    expect(mb_strlen($huge))->toBeGreaterThan(21845); // سقف فارسیِ نوع TEXT

    \Modules\Seo\Support\SeoSettings::save(['llms_intro' => $huge]);

    expect(mb_strlen((string) Setting::get(LlmsTxt::KEY_INTRO)))->toBe(mb_strlen(trim($huge)));
    expect($this->get('/llms.txt')->assertOk()->getContent())->toContain('آرتا رسانه خدمات بلاکچین');
});

test('saving settings without the separator key does not blow up', function () {
    // 🐛 شرط `?? '|'` بود ولی شاخه‌ی درست کلید را مستقیم می‌خواند ⇒ Undefined array key
    \Modules\Seo\Support\SeoSettings::save(['llms_intro' => 'تست']);

    expect((string) Setting::get('seo_separator'))->toBe('|');
});

test('posting the settings form actually persists the intro', function () {
    // 🐛 باگ واقعی: فیلد در ویو و در SeoSettings::save() بود ولی در قانون‌های validate() کنترلر نبود،
    // پس validate() کلید را دور می‌ریخت و هیچ‌وقت ذخیره نمی‌شد. تست قبلی save() را مستقیم صدا می‌زد
    // و همین را نمی‌دید — این تست عمداً از راه HTTP می‌رود.
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $intro = "آرتا رسانه، آژانس دیجیتال تهران.\n\nخدمات بلاکچین، طراحی سایت و سئو.";

    $this->actingAs($admin)->post(route('admin.seo.settings.update'), [
        'separator'  => '|',
        'tab'        => 'webmaster',
        'llms_intro' => $intro,
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect((string) Setting::get(LlmsTxt::KEY_INTRO))->toBe($intro);

    // و در صفحه دوباره دیده می‌شود (نه کادر خالی)
    $html = $this->get(route('admin.seo.settings', ['tab' => 'webmaster']))->assertOk()->getContent();
    expect($html)->toContain('آرتا رسانه، آژانس دیجیتال تهران')
        ->and($this->get('/llms.txt')->getContent())->toContain('> آرتا رسانه، آژانس دیجیتال تهران');
});

test('a field left out of the form keeps its stored value instead of being wiped', function () {
    Setting::set(LlmsTxt::KEY_INTRO, 'معرفی قبلی');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    // ذخیره از تبی که این فیلد را ندارد ⇒ نباید پاک شود
    $this->actingAs($admin)->post(route('admin.seo.settings.update'), ['separator' => '|', 'tab' => 'titles'])
        ->assertSessionHasNoErrors();

    expect((string) Setting::get(LlmsTxt::KEY_INTRO))->toBe('معرفی قبلی');
});
