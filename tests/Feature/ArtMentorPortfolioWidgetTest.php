<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * ویجت «نمونه کار» (portfolio) آرت‌منتور — رفتار ویجت Portfolio المنتور پرو با کد خودمان (۲۰۲۶-۱۲-۰۸).
 * یک ویو (widgets/portfolio.blade.php) هم سایت منتشرشده و هم endpoint پیش‌نمایش کانواس را
 * می‌سازد؛ این تست‌ها markup المنتوری، نوار فیلتر، حالت نسبت/مَیسونری و CSS دستگاه را قفل می‌کنند.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();

    // Permalinks یکتایی نامک را روی جدول products هم چک می‌کند (مثل تست‌های دیگر آرت‌منتور).
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/**
 * کاربر ادمین را لاگین می‌کند (endpointهای /api/builder/* پشت auth ادمین‌اند).
 */
function pfActingAdmin($test): void
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/**
 * یک نوشته‌ی منتشرشده با دسته‌ی اختیاری می‌سازد.
 */
function pfPost(string $title, ?Category $cat = null): Post
{
    $user = User::first() ?? User::factory()->create();

    return Post::create([
        'user_id'      => $user->id,
        'category_id'  => $cat?->id,
        'title'        => $title,
        'slug'         => 'pf-post-' . uniqid(),
        'content'      => '<p>x</p>',
        'status'       => 'published',
        'published_at' => now()->subDay(),
    ]);
}

/**
 * endpoint پیش‌نمایش را صدا می‌زند و HTML را برمی‌گرداند.
 */
function pfPreview($test, array $content, string $device = 'desktop'): string
{
    return (string) $test->postJson('/api/builder/portfolio-preview', [
        'content'  => $content,
        'widgetId' => 'w_pf',
        'device'   => $device,
    ])->assertOk()->json('html');
}

test('preview endpoint requires admin auth', function () {
    $this->postJson('/api/builder/portfolio-preview', ['content' => []])->assertUnauthorized();
});

test('preview renders real posts with our own portfolio markup and the overlay colour', function () {
    pfActingAdmin($this);
    pfPost('نمونه‌کار واقعی یک');

    $html = pfPreview($this, ['source' => 'posts', 'postsPerPage' => 6, 'portfolioStyle' => ['overlayBg' => '#61CE70']]);

    expect($html)
        ->toContain('class="pb-portfolio" id="pb-pf-w_pf"')
        ->toContain('class="pb-portfolio__grid pb-portfolio__grid--ratio"')
        ->toContain('<h3 class="pb-portfolio__title">نمونه‌کار واقعی یک</h3>')
        ->toContain('#pb-pf-w_pf .pb-portfolio__overlay{background-color:#61CE70}')
        ->toContain('#pb-pf-w_pf .pb-portfolio__media{aspect-ratio:1/0.66}')
        ->not->toContain('pb-portfolio__filters"');
});

test('filter bar lists the items\' categories sorted by name and tags each item with its term ids', function () {
    pfActingAdmin($this);
    $b = Category::create(['name' => 'Branding', 'slug' => 'pf-b-' . uniqid()]);
    $a = Category::create(['name' => 'Apps', 'slug' => 'pf-a-' . uniqid()]);
    pfPost('کار برندینگ', $b);
    pfPost('کار اپ', $a);

    $html = pfPreview($this, ['source' => 'posts', 'showFilterBar' => true, 'taxonomy' => 'category']);

    expect($html)->toContain('data-filter="__all" tabindex="0" role="button" aria-pressed="true">همه</li>')
        ->and(strpos($html, '>Apps</li>'))->toBeLessThan(strpos($html, '>Branding</li>'))
        ->and($html)->toContain('class="pb-portfolio__item" data-terms="' . $a->id . '"')
        ->and($html)->toContain('class="pb-portfolio__item" data-terms="' . $b->id . '"')
        // پیش‌فرض‌های استایل «نوار فیلتر» (عکس 08): فاصله‌ی بینابینی ۱۰ بین دکمه‌ها، فاصله ۱۰ زیر نوار
        ->and($html)->toContain('#pb-pf-w_pf .pb-portfolio__filters{column-gap:10px;margin-bottom:10px}');
});

test('inactive category gets no filter button', function () {
    pfActingAdmin($this);
    $off = Category::create(['name' => 'Hidden', 'slug' => 'pf-h-' . uniqid(), 'is_active' => false]);
    $on = Category::create(['name' => 'Shown', 'slug' => 'pf-s-' . uniqid(), 'is_active' => true]);
    pfPost('پنهان', $off);
    pfPost('پیدا', $on);

    $html = pfPreview($this, ['source' => 'posts', 'showFilterBar' => true, 'taxonomy' => 'category']);

    expect($html)->toContain('>Shown</li>')->not->toContain('>Hidden</li>');
});

test('filter bar works with just «نمایش» on: an empty or foreign taxonomy falls back to the type\'s categories', function () {
    pfActingAdmin($this);
    $cat = Category::create(['name' => 'Cat', 'slug' => 'pf-c-' . uniqid()]);
    pfPost('نوشته', $cat);

    // داده‌ی ذخیره‌شده‌ی قدیمی (taxonomy خالی) و طبقه‌بندیِ نوع دیگر هر دو باید نوار بگیرند (گزارش کاربر ۲۰۲۶-۱۲-۰۸).
    foreach (['', 'product_cat'] as $taxonomy) {
        expect(pfPreview($this, ['source' => 'posts', 'showFilterBar' => true, 'taxonomy' => $taxonomy]))
            ->toContain('pb-portfolio__filters"')
            ->toContain('>Cat</li>')
            ->toContain('data-terms="' . $cat->id . '"');
    }
});

test('canvas explains an invisible filter bar; the site stays silent', function () {
    pfActingAdmin($this);
    pfPost('بی‌دسته');

    expect(pfPreview($this, ['source' => 'posts', 'showFilterBar' => true, 'taxonomy' => 'category']))
        ->toContain('نوار فیلتر: آیتم‌های نمایش‌داده‌شده هیچ دسته‌ای ندارند')
        ->not->toContain('pb-portfolio__filters"');

    view('artmentor::partials._render_functions')->render();
    expect(pbRenderWidget(['id' => 'w_s', 'widget' => 'portfolio', 'content' => ['source' => 'posts', 'showFilterBar' => true]]))
        ->not->toContain('نوار فیلتر:');
});

test('masonry drops the item ratio; ratio mode keeps it', function () {
    pfActingAdmin($this);
    pfPost('مَیسونری');

    $masonry = pfPreview($this, ['source' => 'posts', 'masonry' => true]);
    expect($masonry)->toContain('data-masonry="1"')
        ->toContain('class="pb-portfolio__grid">')
        ->not->toContain('aspect-ratio:1/');

    $ratio = pfPreview($this, ['source' => 'posts', 'itemRatio' => 1.2]);
    expect($ratio)->toContain('data-masonry="0"')->toContain('pb-portfolio__grid--ratio')
        ->toContain('.pb-portfolio__media{aspect-ratio:1/1.2}');
});

test('device preview emits that device\'s columns without @media; desktop keeps @media', function () {
    pfActingAdmin($this);
    pfPost('دستگاه');
    $content = ['source' => 'posts', 'columns' => 4, 'columns_tablet' => 3, 'columns_mobile' => 2];

    $tablet = pfPreview($this, $content, 'tablet');
    expect($tablet)->toContain('grid-template-columns:repeat(3,minmax(0,1fr))')
        ->not->toContain('repeat(2,minmax(0,1fr))')
        ->not->toContain('@media');

    $mobile = pfPreview($this, $content, 'mobile');
    expect($mobile)->toContain('repeat(2,minmax(0,1fr))')->not->toContain('@media');

    $desktop = pfPreview($this, $content, 'desktop');
    expect($desktop)->toContain('repeat(4,minmax(0,1fr))')->toContain('@media (max-width:');
});

test('published page path renders the same widget through pbRenderWidget', function () {
    pfPost('صفحه‌ی منتشرشده');
    view('artmentor::partials._render_functions')->render();

    $html = pbRenderWidget(['id' => 'w_pub', 'widget' => 'portfolio', 'content' => ['source' => 'posts', 'showTitle' => true, 'titleTag' => 'h4']]);

    expect($html)->toContain('id="pb-pf-w_pub"')
        ->toContain('<h4 class="pb-portfolio__title">صفحه‌ی منتشرشده</h4>')
        ->toContain('data-pb-portfolio');
});

test('empty result renders nothing on the site but a message in the canvas', function () {
    pfActingAdmin($this);
    view('artmentor::partials._render_functions')->render();

    expect(pbRenderWidget(['id' => 'w_empty', 'widget' => 'portfolio', 'content' => ['source' => 'posts']]))
        ->not->toContain('pb-portfolio');
    expect(pfPreview($this, ['source' => 'posts']))->toContain('موردی برای نمایش پیدا نشد');
});

test('canvas preview lets items take :hover (overlay + title) without making the link clickable; the site gets neither rule', function () {
    pfActingAdmin($this);
    pfPost('هاور');

    // .pb-widget-preview در کانواس pointer-events:none دارد ⇒ بدون این دو قاعده «پوشش مورد» هیچ‌وقت ظاهر نمی‌شد.
    expect(pfPreview($this, ['source' => 'posts']))
        ->toContain('#pb-pf-w_pf .pb-portfolio__item{pointer-events:auto}')
        ->toContain('#pb-pf-w_pf .pb-portfolio__link{pointer-events:none}');

    view('artmentor::partials._render_functions')->render();
    expect(pbRenderWidget(['id' => 'w_site', 'widget' => 'portfolio', 'content' => ['source' => 'posts']]))
        ->toContain('pb-portfolio__overlay')
        ->not->toContain('pointer-events:auto');
});

test('markup, CSS and runtime carry no Elementor code (clean-room rewrite, licensing)', function () {
    pfActingAdmin($this);
    pfPost('بدون کد المنتور', Category::create(['name' => 'Clean', 'slug' => 'pf-cl-' . uniqid()]));

    // کد GPL المنتور پرو با فروش محصول با مجوز غیر GPL نمی‌خواند (docs/MARKETPLACE-LICENSING.md).
    foreach ([['source' => 'posts', 'showFilterBar' => true], ['source' => 'posts', 'masonry' => true]] as $content) {
        expect(pfPreview($this, $content))->not->toContain('elementor');
    }
    $runtime = file_get_contents(public_path('js/artmentor/portfolio.js'));
    expect($runtime)->not->toMatch('/elementor[-_a-z]/i')
        ->toContain('window.pbPortfolioInit');
});
