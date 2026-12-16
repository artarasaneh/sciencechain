<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Modules\ArtMentor\Support\SearchWidget;

/**
 * ویجت «جستجو» آرت‌منتور (search-bar؛ ارتقای «نوار جستجو» به Search المنتور پرو با نتایج زنده) — ۲۰۲۶-۱۲-۰۹ (گام ۶
 * نقشه‌ی راه، ویجت ۵ از ۱۱). برچسب‌ها از سه فیلم پنل فارسی المنتور کاربر. داده‌ی قدیمی نوار جستجو (بدون sv) باید همان
 * ظاهر و مقصد را نگه دارد؛ نتایج زنده فقط تنظیمات امضاشده‌ی خود ویجت را اجرا می‌کنند.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'template_type')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

/**
 * دو نویسنده، دو دسته، شش نوشته‌ی منتشرشده (و یک پیش‌نویس) + برگه‌ها (یکی الگوی آیتم حلقه).
 *
 * @return array<string, mixed>
 */
function swData(): array
{
    $ali = User::factory()->create(['name' => 'علی']);
    $sara = User::factory()->create(['name' => 'سارا']);
    $code = Category::create(['name' => 'کد', 'slug' => 'sw-code', 'is_active' => true]);
    $art = Category::create(['name' => 'هنر', 'slug' => 'sw-art', 'is_active' => true]);
    $mk = fn (string $title, Category $c, User $u, int $days, string $content = '<p>متن</p>') => Post::create([
        'title' => $title, 'slug' => 'sw-' . uniqid(), 'content' => $content, 'status' => 'published',
        'user_id' => $u->id, 'category_id' => $c->id, 'published_at' => now()->subDays($days),
    ]);
    $posts = [
        'p1' => $mk('آموزش لاراول یک', $code, $ali, 1),
        'p2' => $mk('آموزش لاراول دو', $code, $sara, 2),
        'p3' => $mk('آموزش لاراول سه', $art, $ali, 3),
        'p4' => $mk('آموزش لاراول چهار', $art, $sara, 4),
        'p5' => $mk('آموزش لاراول پنج', $code, $ali, 5),
        'p6' => $mk('نوشته‌ی دیگر', $code, $ali, 6, '<p>درباره‌ی لاراول در متن</p>'),
    ];
    Post::create(['title' => 'آموزش لاراول پیش‌نویس', 'slug' => 'sw-draft', 'content' => '', 'status' => 'draft', 'user_id' => $ali->id, 'category_id' => $code->id]);
    Page::create(['title' => 'برگه‌ی لاراول', 'slug' => 'sw-page', 'status' => 'published', 'content' => '']);
    Page::create(['title' => 'لاراول سیستمی', 'slug' => '__sw-system__', 'status' => 'published', 'content' => '']);
    $tpl = new Page(['title' => 'الگوی لاراول', 'slug' => 'sw-tpl-page', 'status' => 'published', 'content' => '', 'config' => ['version' => '1.0', 'containers' => [[
        'id' => 'sw_card', 'type' => 'container', 'layout' => ['direction' => 'column'],
        'children' => [['id' => 'sw_t', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'عنوان', 'tag' => 'h3', 'dynamicSource' => 'title']]],
    ]]]]);
    $tpl->forceFill(['template_type' => 'loop-item', 'loop_source' => 'posts'])->save();

    return compact('ali', 'sara', 'code', 'art', 'posts', 'tpl');
}

/**
 * ویجت جستجو.
 *
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function swWidget(array $content = [], string $id = 'sw_w'): array
{
    return ['id' => $id, 'type' => 'widget', 'widget' => 'search-bar', 'style' => [], 'advanced' => [], 'content' => $content];
}

/**
 * برگه‌ی منتشرشده با یک بخش و این ویجت‌ها.
 *
 * @param  list<array<string, mixed>>  $widgets
 */
function swPage(array $widgets): Page
{
    return Page::create(['title' => 'جستجو', 'slug' => 'sw-demo-' . uniqid(), 'status' => 'published', 'content' => '', 'config' => ['version' => '1.0', 'containers' => [
        ['id' => 'sw_sec', 'type' => 'container', 'layout' => ['direction' => 'column'], 'children' => $widgets],
    ]]]);
}

/**
 * نتایج زنده از endpoint عمومی با توکن ویجتی که روی سایت رندر شده.
 *
 * @return array{html: string, total: int, pages: int}
 */
function swLive(\Tests\TestCase $t, string $html, string $q, int $page = 1, string $bp = 'd', int $status = 200): array
{
    preg_match('/data-token="([^"]+)"/', $html, $m);
    expect($m)->not->toBeEmpty();

    return $t->getJson(route('builder.search.results') . '?' . http_build_query(['t' => html_entity_decode($m[1]), 'q' => $q, 'page' => $page, 'bp' => $bp]))
        ->assertStatus($status)->json();
}

/**
 * عنوان‌های ردیف‌های پیش‌فرض نتایج.
 *
 * @return list<string>
 */
function swTitles(string $html): array
{
    preg_match_all('/<span class="pb-sw__title">([^<]*)<\/span>/u', $html, $m);

    return $m[1];
}

test('old «نوار جستجو» data keeps its look and destination (no button, magnifier at the start, same box)', function () {
    $html = $this->get('/' . swPage([swWidget(['placeholder' => 'جستجو...', 'action' => '/search', 'paramName' => 'q', 'bgColor' => '#f1f5f9', 'iconColor' => '#1967d2', 'width' => '180px', 'borderRadius' => 8])])->slug)
        ->assertOk()->getContent();

    expect($html)->toContain('data-trigger="enter"')
        ->and($html)->not->toContain('pb-sw__submit')
        ->and($html)->toContain('<label class="pb-sw__icon" for="pb-sw-sw_w-q"><i class="fa-solid fa-magnifying-glass"')
        ->and($html)->toContain('placeholder="جستجو..."')
        ->and($html)->toContain('action="' . route('search') . '"')
        ->and($html)->toContain('name="q"')
        ->and($html)->not->toContain('data-live');
    foreach (['#pb-sw-sw_w{width:180px}', '#pb-sw-sw_w .pb-sw__field{background-color:#f1f5f9}', 'border-style:solid;border-color:#e2e8f0;border-width:1px 1px 1px 1px',
        '#pb-sw-sw_w .pb-sw__field{border-radius:8px 8px 8px 8px}', '#pb-sw-sw_w .pb-sw__field{padding:8px 12px 8px 12px}', '#pb-sw-sw_w .pb-sw__field .pb-sw__icon{color:#1967d2}',
        'font-size:14px', 'line-height:24px'] as $css) {
        expect($html)->toContain($css);
    }

    // مقصد و نام پارامتر دست‌نوشته‌ی قدیمی حفظ می‌شود؛ javascript: نه
    $custom = $this->get('/' . swPage([swWidget(['action' => '/shop', 'paramName' => 'term'])])->slug)->getContent();
    expect($custom)->toContain('action="/shop"')->and($custom)->toContain('name="term"');
    $evil = $this->get('/' . swPage([swWidget(['action' => 'javascript:alert(1)'])])->slug)->getContent();
    expect($evil)->not->toContain('javascript:');
});

test('new widget: Elementor defaults, submit button, live-results attributes and the dropdown inside the field or under the widget', function () {
    $plain = $this->get('/' . swPage([swWidget(['sv' => 2])])->slug)->getContent();
    expect($plain)->toContain('placeholder="برای جستجو تایپ کنید..."')
        ->and($plain)->toContain('data-trigger="both"')
        ->and($plain)->toContain('<button type="submit" class="pb-sw__submit"><span>جستجو</span></button>')
        ->and($plain)->toContain('autocomplete="off"')
        ->and($plain)->toContain('pb-sw__clear')
        ->and($plain)->not->toContain('data-live');

    $live = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'minChars' => 2, 'trigger' => 'button', 'buttonIcon' => 'fa-solid fa-magnifying-glass', 'buttonText' => '', 'autocomplete' => true])])->slug)->getContent();
    expect($live)->toContain('data-live="1"')->and($live)->toContain('data-min="2"')
        ->and($live)->toContain('aria-controls="pb-sw-sw_w-r"')
        ->and($live)->toContain('autocomplete="on"')
        ->and($live)->toContain('data-url="' . route('builder.search.results') . '"')
        ->and($live)->toContain('aria-label="جستجو"><i class="fa-solid fa-magnifying-glass"');
    // «عرض کشو: فیلد جستجو» ⇒ داخل .pb-sw__wrap (پیش از دکمه)؛ «عرض ویجت» ⇒ بعد از فرم
    expect(strpos($live, 'pb-sw__results'))->toBeLessThan(strpos($live, 'pb-sw__submit'));
    $wide = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'swStyle' => ['dropdownWidth' => 'widget']])])->slug)->getContent();
    expect(strpos($wide, 'id="pb-sw-sw_w-r"'))->toBeGreaterThan(strpos($wide, '</form>'));
    // «کلید Enter» ⇒ بدون دکمه
    expect($this->get('/' . swPage([swWidget(['sv' => 2, 'trigger' => 'enter'])])->slug)->getContent())->not->toContain('pb-sw__submit');
});

test('live results: keyword in title or content, published only, minimum characters, no-results message and tag', function () {
    swData();
    $html = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'perPage' => 10, 'noResultsTag' => 'h4', 'noResultsMsg' => 'چیزی نیست'])])->slug)->getContent();

    $r = swLive($this, $html, 'لاراول');
    expect(swTitles($r['html']))->toBe(['آموزش لاراول یک', 'آموزش لاراول دو', 'آموزش لاراول سه', 'آموزش لاراول چهار', 'آموزش لاراول پنج', 'نوشته‌ی دیگر'])
        ->and($r['total'])->toBe(6)
        ->and($r['html'])->toContain('pb-sw__meta')->and($r['html'])->toContain('علی');
    expect(swLive($this, $html, 'لا')['html'])->toBe('');                     // کمتر از ۳ حرف
    expect(swLive($this, $html, 'هیچ‌چیز')['html'])->toBe('<h4 class="pb-sw__empty">چیزی نیست</h4>');
    // % و _ حرفی‌اند (نه «همه چیز»)
    expect(swLive($this, $html, '%%%')['total'])->toBe(0);
    // «پیام نبود نتیجه» خاموش ⇒ هیچ
    $off = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'noResults' => false], 'sw_off')])->slug)->getContent();
    expect(swLive($this, $off, 'هیچ‌چیز')['html'])->toBe('');
});

test('the token is signed: a tampered query is refused, a forged source never runs', function () {
    swData();
    $html = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts'])])->slug)->getContent();
    preg_match('/data-token="([^"]+)"/', $html, $m);
    [$payload, $sig] = explode('.', html_entity_decode($m[1]));
    $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
    $data['source'] = 'all';
    $forged = rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=') . '.' . $sig;

    $this->getJson(route('builder.search.results') . '?' . http_build_query(['t' => $forged, 'q' => 'لاراول']))->assertForbidden();
    $this->getJson(route('builder.search.results') . '?' . http_build_query(['t' => 'x.y', 'q' => 'لاراول']))->assertForbidden();
    expect(SearchWidget::decode(html_entity_decode($m[1]))['source'])->toBe('posts');
});

test('sources: «همه» merges posts and pages by date; pages skip system pages and loop templates', function () {
    swData();
    $all = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'perPage' => 20])])->slug)->getContent();
    $titles = swTitles(swLive($this, $all, 'لاراول')['html']);
    expect($titles)->toContain('برگه‌ی لاراول')->and($titles)->toContain('آموزش لاراول یک')
        ->and($titles)->not->toContain('لاراول سیستمی')->and($titles)->not->toContain('الگوی لاراول')->and($titles)->not->toContain('آموزش لاراول پیش‌نویس')
        ->and($titles[0])->toBe('برگه‌ی لاراول'); // تازه‌ترین (امروز) اول

    $pages = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'pages'], 'sw_pg')])->slug)->getContent();
    expect(swTitles(swLive($this, $pages, 'لاراول')['html']))->toBe(['برگه‌ی لاراول']);
    // «محصولات» به فروشگاه می‌فرستد فقط وقتی ماژول فروشگاه فعال است؛ وگرنه جستجوی سایت
    expect($pages)->toContain('action="' . route('search') . '"');
});

test('query: include by category or author, exclude manually picked items, order by title', function () {
    $d = swData();
    $page = fn (array $c, string $id) => $this->get('/' . swPage([swWidget(array_merge(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'perPage' => 20], $c), $id)])->slug)->getContent();

    $byCat = $page(['includeBy' => [['type' => 'term', 'items' => [['id' => $d['art']->id, 'label' => 'هنر']]]]], 'sw_a');
    expect(swTitles(swLive($this, $byCat, 'لاراول')['html']))->toBe(['آموزش لاراول سه', 'آموزش لاراول چهار']);

    $notSara = $page(['includeExclude' => 'exclude', 'includeBy' => [['type' => 'author', 'items' => [['id' => $d['sara']->id, 'label' => 'سارا']]]],
        'excludeItems' => [['id' => $d['posts']['p1']->id, 'label' => 'x']], 'orderBy' => 'title', 'order' => 'asc'], 'sw_b');
    // ترتیب حروف به collation پایگاه داده بستگی دارد (SQLite کدپوینت، MySQL فارسی) ⇒ فقط مجموعه + «نوشته‌ی دیگر» (ن) آخر
    $t = swTitles(swLive($this, $notSara, 'لاراول')['html']);
    expect($t)->toEqualCanonicalizing(['آموزش لاراول پنج', 'آموزش لاراول سه', 'نوشته‌ی دیگر'])->and($t[2])->toBe('نوشته‌ی دیگر');

    // «انتخاب دستی» فقط زیر «محروم کردن»
    $inc = $page(['excludeItems' => [['id' => $d['posts']['p1']->id, 'label' => 'x']]], 'sw_c');
    expect(swLive($this, $inc, 'لاراول')['total'])->toBe(6);
});

test('pagination inside the dropdown: items per screen size, numbers + prev/next, page limit', function () {
    swData();
    $html = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'perPage' => 2, 'perPage_mobile' => 3,
        'paginationType' => 'numbers_prev_next', 'pageLimit' => 2, 'prevLabel' => 'پیشین', 'nextLabel' => 'پسین'])])->slug)->getContent();

    $p1 = swLive($this, $html, 'لاراول');
    expect(swTitles($p1['html']))->toBe(['آموزش لاراول یک', 'آموزش لاراول دو'])
        ->and($p1['pages'])->toBe(2) // ۶ نتیجه ⇒ ۳ صفحه، «محدودیت صفحه» ۲
        ->and($p1['html'])->toContain('data-page="1" aria-current="page" disabled>۱</button>')
        ->and($p1['html'])->toContain('pb-sw__page--next" data-page="2">پسین</button>')
        ->and($p1['html'])->not->toContain('پیشین');
    $p2 = swLive($this, $html, 'لاراول', 2);
    expect(swTitles($p2['html']))->toBe(['آموزش لاراول سه', 'آموزش لاراول چهار'])->and($p2['html'])->toContain('پیشین')->and($p2['html'])->not->toContain('پسین');
    expect(swLive($this, $html, 'لاراول', 9)['html'])->toContain('aria-current="page" disabled>۲</button>'); // فراتر از محدودیت ⇒ آخرین صفحه
    expect(swTitles(swLive($this, $html, 'لاراول', 1, 'm')['html']))->toHaveCount(3); // «آیتم‌ها»ی موبایل

    $none = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'perPage' => 2], 'sw_n')])->slug)->getContent();
    expect(swLive($this, $none, 'لاراول')['html'])->not->toContain('pb-sw__pages');
});

test('a loop item template renders each result with its own record and the template CSS', function () {
    $d = swData();
    $html = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'perPage' => 2, 'templatePageId' => $d['tpl']->id, 'columns' => 2, 'columns_mobile' => 1])])->slug)->getContent();
    $r = swLive($this, $html, 'لاراول');
    preg_match_all('/<h3[^>]*>([^<]*)<\/h3>/u', $r['html'], $m);
    expect($m[1])->toBe(['آموزش لاراول یک', 'آموزش لاراول دو'])
        ->and($r['html'])->toContain('pb-sw__grid pb-sw__grid--tpl')
        ->and($html)->toContain('#pb-sw-sw_w .pb-sw__grid{grid-template-columns:repeat(2,minmax(0,1fr))}')
        ->and($html)->toContain('@media (max-width:767px){#pb-sw-sw_w .pb-sw__grid{grid-template-columns:repeat(1,minmax(0,1fr))}');
});

test('canvas v2 renders the same widget HTML as the published page (draft settings, same token)', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);
    $w = swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'posts', 'swStyle' => ['btnBg' => ['type' => 'classic', 'color' => '#ff0000'], 'btnHoverAnim' => 'grow']]);
    $page = swPage([$w]);
    $res = $this->postJson(route('builder.canvas-render', $page), ['containers' => $page->config['containers']])->assertOk()->json();
    $site = $this->get('/' . $page->slug)->getContent();
    $section = preg_replace('/<link[^>]+>|<script[^>]*><\/script>/', '', $res['sections']['sw_sec']);
    preg_match('/<div class="pb-sw[^"]*" id="pb-sw-sw_w".*?<\/form>/s', $section, $canvasWidget);
    expect($canvasWidget)->not->toBeEmpty()->and($site)->toContain($canvasWidget[0])
        ->and($section)->toContain('#pb-sw-sw_w .pb-sw__submit{background-color:#ff0000}')
        ->and($section)->toContain('pb-sw__submit pb-hover-anim-grow');
});

test('editor: tile keywords, panel labels from the user videos, every registration point, and the same legacy mapping in JS', function () {
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/search-bar.blade.php'));
    foreach (['فیلد جستجو', 'ورودی', 'نگهدارنده', 'تکمیل خودکار', 'پاک کردن', 'ثبت', 'ارسال با', 'نتایج زنده', 'یک الگو را انتخاب کنید', 'ایجاد الگو', 'ویرایش الگو',
        'حداقل حروف جستجو', 'ستون‌ها', 'آیتم‌ها', 'ارتفاع مساوی', 'نشانگر بارگذاری', 'پیام نبود نتیجه', 'تگ HTML', 'کوئری', 'منبع', 'محروم کردن', 'مشمول', 'انتخاب دستی',
        'مرتب سازی بر اساس', 'شناسه کوئری', 'تنظیمات اضافی', 'صفحه‌گذاری', 'محدودیت صفحه', 'کوتاه شدن', 'برچسب قبلی', 'برچسب بعدی', 'رنگ نگهدارنده', 'کانون',
        'مدت انتقال', 'فاصله ورودی و دکمه', 'اندازه آیکون', 'دکمه ثبت', 'انیمیشن هاور', 'فاصله از فیلد جستجو', 'عرض کشو', 'عرض سفارشی', 'حداکثر ارتفاع',
        'فاصله بین ستون‌ها', 'فاصله بین ردیف‌ها'] as $label) {
        expect($panel)->toContain($label);
    }
    expect(SearchWidget::labels()['trigger'])->toBe(['button' => 'دکمه ثبت', 'enter' => 'کلید Enter', 'both' => 'هر دو'])
        ->and(SearchWidget::labels()['source'])->toBe(['all' => 'همه', 'products' => 'محصولات', 'posts' => 'نوشته‌ها', 'pages' => 'برگه‌ها', 'projects' => 'پروژه‌ها']);

    $index = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    expect($index)->toContain('data-widget-type="search-bar" data-keywords="نوار جستجو search')
        ->and($index)->toContain("@include('artmentor::partials.widget-settings.search-bar', ['tab' => 'content'])")
        ->and($index)->toContain("@include('artmentor::partials.widget-settings.search-bar', ['tab' => 'style'])")
        ->and($index)->not->toContain('x-model="selected.content.paramName"');
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    expect($js)->toContain("'search-bar': SearchBarWidget }")->and($js)->toContain("'search-bar':   SearchBarWidget.defaultContent()")
        ->and($js)->toContain("['swField', 'swResults', 'swQuery', 'swExtra']")->and($js)->toContain("if (loopGrid.source === 'all') return 'posts';");
    expect(file_get_contents(base_path('modules/ArtMentor/Resources/js/canvas-frame.js')))->toContain('.pb-sw__results:not([hidden])');

    // نگاشت داده‌ی قدیمی در ویرایشگر (js/widgets/search-bar.js) = همان PHP
    $legacy = ['placeholder' => 'جستجو...', 'bgColor' => '#ffeeee', 'iconColor' => '#123456', 'width' => '50%', 'borderRadius' => 4];
    $mod = 'file://' . base_path('modules/ArtMentor/Resources/js/widgets/search-bar.js');
    $res = Process::run(['node', '--input-type=module', '-e', 'const m = await import(' . json_encode($mod) . '); const c = ' . json_encode($legacy) . '; m.backfillContent(c); console.log(JSON.stringify(c));']);
    expect($res->successful())->toBeTrue();
    $js = json_decode($res->output(), true);
    $php = SearchWidget::normalize($legacy);
    foreach (['placeholder', 'inputIcon', 'trigger', 'source', 'sv'] as $k) {
        expect($js[$k])->toBe($php[$k]);
    }
    expect($js['swStyle']['fieldBg']['color'])->toBe($php['swStyle']['fieldBg']['color'])
        ->and($js['swStyle']['fieldIconColor'])->toBe('#123456')->and($php['swStyle']['fieldIconColor'])->toBe('#123456')
        ->and($js['swStyle']['widgetWidth'])->toBe($php['swStyle']['widgetWidth'])
        ->and($js['swStyle']['fieldRadius']['top'])->toBe($php['swStyle']['fieldRadius']['top'])
        ->and($js['swStyle']['fieldPadding'])->toMatchArray($php['swStyle']['fieldPadding'])
        ->and($js['swStyle']['fieldTypo']['fontSize'])->toBe($php['swStyle']['fieldTypo']['fontSize'])
        ->and($js['swStyle']['placeholderColor'])->toBe($php['swStyle']['placeholderColor']);
});

/**
 * توکن دامنه‌ی صفحه‌ی نتایج (فیلد پنهان pbs) در HTML ویجت.
 */
function swScope(string $html): ?string
{
    return preg_match('/name="pbs" value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1]) : null;
}

/**
 * عنوان‌های فهرست صفحه‌ی نتایج سایت (/search)، بدون برجسته‌سازی.
 *
 * @return list<string>
 */
function swPageTitles(string $html): array
{
    preg_match_all('/<h2 class="h6 mb-[01]">(.*?)<\/h2>/su', $html, $m);

    return array_map(fn ($t) => trim(html_entity_decode(strip_tags($t))), $m[1]);
}

test('Enter: the site results page lists the same records as the live results («همه» ⇒ posts and pages, not posts only)', function () {
    swData();
    $html = $this->get('/' . swPage([swWidget(['sv' => 2, 'liveResults' => true, 'source' => 'all', 'minChars' => 2])])->slug)->getContent();
    $token = swScope($html);
    expect($token)->not->toBeNull()
        ->and(SearchWidget::decode($token))->toBe(['source' => 'all'])
        // بعد از فیلد ⇒ آدرس ?q=…&pbs=…
        ->and($html)->toMatch('/name="q".*name="pbs"/su');

    $url = fn (array $q) => route('search') . '?' . http_build_query($q);
    $p1 = $this->get($url(['q' => 'لاراول', 'pbs' => $token]))->assertOk()->getContent();
    $p2 = $this->get($url(['q' => 'لاراول', 'pbs' => $token, 'page' => 2]))->assertOk()->getContent();
    $all = array_merge(swPageTitles($p1), swPageTitles($p2));
    $live = swLive($this, $html, 'لاراول');
    expect($p1)->toContain('7 نتیجه یافت شد')->and($live['total'])->toBe(7)
        ->and($all)->toHaveCount(7)->and($all)->toContain('برگه‌ی لاراول')->and($all)->toContain('نوشته‌ی دیگر')
        ->and($all)->not->toContain('لاراول سیستمی')->and($all)->not->toContain('الگوی لاراول')->and($all)->not->toContain('آموزش لاراول پیش‌نویس')
        ->and($p1)->toContain('>برگه</span>')->and($p1)->toContain('>نوشته</span>')
        // جستجوی دوباره از همین صفحه و پیوند صفحه‌ی بعد دامنه را نگه می‌دارند
        ->and($p1)->toContain('<input type="hidden" name="pbs" value="' . $token . '">')
        ->and($p1)->toContain('pbs=' . $token . '&amp;page=2');

    // بدون دامنه یا با دامنه‌ی دست‌کاری‌شده ⇒ همان جستجوی معمول نوشته‌ها
    foreach ([['q' => 'لاراول'], ['q' => 'لاراول', 'pbs' => $token . 'x']] as $q) {
        $plain = $this->get($url($q))->assertOk()->getContent();
        expect($plain)->not->toContain('>برگه</span>')->and($plain)->not->toContain('name="pbs"')
            ->and(swPageTitles($plain))->not->toContain('برگه‌ی لاراول');
    }
});

test('Enter keeps the widget query filters; plain posts need no scope; shop/custom targets carry none', function () {
    $d = swData();
    $page = fn (array $c, string $id) => $this->get('/' . swPage([swWidget(array_merge(['sv' => 2, 'source' => 'posts'], $c), $id)])->slug)->getContent();

    $byCat = $page(['includeBy' => [['type' => 'term', 'items' => [['id' => $d['art']->id, 'label' => 'هنر']]]]], 'sw_a');
    $token = swScope($byCat);
    expect(SearchWidget::decode($token))->toBe(['source' => 'posts', 'by' => [['type' => 'term', 'items' => [['id' => $d['art']->id]]]]]);
    $res = $this->get(route('search') . '?' . http_build_query(['q' => 'لاراول', 'pbs' => $token]))->getContent();
    expect(swPageTitles($res))->toEqualCanonicalizing(['آموزش لاراول سه', 'آموزش لاراول چهار']);

    $notSara = $page(['includeExclude' => 'exclude', 'includeBy' => [['type' => 'author', 'items' => [['id' => $d['sara']->id, 'label' => 'سارا']]]],
        'excludeItems' => [['id' => $d['posts']['p1']->id, 'label' => 'x']]], 'sw_b');
    $res = $this->get(route('search') . '?' . http_build_query(['q' => 'لاراول', 'pbs' => swScope($notSara)]))->getContent();
    $res2 = $this->get(route('search') . '?' . http_build_query(['q' => 'لاراول', 'pbs' => swScope($notSara), 'page' => 2]))->getContent();
    expect(array_merge(swPageTitles($res), swPageTitles($res2)))->toEqualCanonicalizing(['آموزش لاراول پنج', 'آموزش لاراول سه', 'نوشته‌ی دیگر']);

    $old = $page(['dateFilter' => 'last-day'], 'sw_c');
    expect(SearchWidget::decode(swScope($old)))->toBe(['source' => 'posts', 'df' => 'last-day']);

    // نوشته‌های بی‌فیلتر (و نوار قدیمی) ⇒ آدرس تمیز، صفحه‌ی جستجوی معمول
    expect(swScope($page([], 'sw_d')))->toBeNull()
        ->and(swScope($this->get('/' . swPage([swWidget(['placeholder' => 'جستجو...', 'action' => '/search'], 'sw_e')])->slug)->getContent()))->toBeNull()
        // مقصد دست‌نوشته یا پارامتر غیر از q ⇒ صفحه‌ی جستجوی سایت آن را نمی‌خواند
        ->and(swScope($page(['source' => 'all', 'action' => '/shop'], 'sw_f')))->toBeNull()
        ->and(swScope($page(['source' => 'all', 'paramName' => 'term'], 'sw_g')))->toBeNull()
        // فروشگاه غیرفعال ⇒ «محصولات» هم به صفحه‌ی جستجو با دامنه (فهرست خالی، نه نوشته‌ها)
        ->and(SearchWidget::decode((string) swScope($pr = $page(['source' => 'products'], 'sw_h'))))->toBe(['source' => 'products'])
        ->and($pr)->toContain('action="' . route('search') . '"');
    $none = $this->get(route('search') . '?' . http_build_query(['q' => 'لاراول', 'pbs' => swScope($pr)]))->getContent();
    expect($none)->toContain('نتیجه‌ای برای «لاراول» یافت نشد');
});
