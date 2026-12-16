<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\PageCache;
use App\Support\ResponsiveImage;
use Illuminate\Support\Facades\Storage;

/**
 * بهینه‌سازی PageSpeed (۲۰۲۶-۱۱-۱۴) — سه کار جدا که روی سایت زنده artarasaneh.com
 * با اندازه‌گیری واقعی Chrome پیدا شدند:
 *
 *   ۱. CSS مسدودکننده‌ی رندر: Tabler Icons (۲۵۸KB، ۰٪ استفاده در فرانت) از باندل
 *      frontend حذف شد و ۷ فونت گوگل به یک استایل‌شیت غیرمسدودکننده رفتند.
 *   ۲. تصاویر: srcset + WebP + width/height + preload تصویر LCP (ResponsiveImage).
 *   ۳. TTFB: کش کامل HTML برای بازدیدکننده‌ی مهمان، با توکن CSRF همیشه زنده (PageCache).
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    // کش صفحه با APP_DEBUG روشن عمداً خاموش است (افشای خروجی debug) و phpunit.xml
    // آن را روشن می‌گذارد ⇒ برای تست‌های همین فایل خاموشش می‌کنیم.
    config(['app.debug' => false]);
    PageCache::bump(); // هر تست با کش خالی شروع شود
});

/** یک نوشته‌ی منتشرشده با تصویر شاخص اختیاری. */
function psPost(?string $image = null): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'سرعت سایت', 'slug' => 'site-speed', 'content' => '<p>متن آزمایشی</p>',
        'status' => 'published', 'published_at' => now()->subDay(), 'featured_image' => $image,
    ]);
}

/** یک JPEG واقعی روی دیسک public با ابعاد دلخواه. */
function psImage(string $rel, int $w, int $h): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 10, 100, 200));
    $tmp = tempnam(sys_get_temp_dir(), 'ps') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

// ─────────────────────────── ۱. CSS مسدودکننده‌ی رندر ───────────────────────────

test('Tabler Icons is gone from the frontend bundle and the optional fonts load non-blocking', function () {
    // منبع واقعی: باندل فرانت‌اند دیگر Tabler را import نمی‌کند (ادمین همچنان دارد)
    expect(file_get_contents(resource_path('js/frontend.js')))
        ->not->toContain("import '@tabler/icons-webfont")
        ->not->toContain("@fontsource/poppins");
    expect(file_get_contents(resource_path('js/app.js')))->toContain('@tabler/icons-webfont');
    expect(file_get_contents(resource_path('css/frontend-fonts.css')))->toContain('@fontsource/poppins/400.css');

    $html = $this->get('/')->assertOk()->getContent();
    // فونت پیش‌فرض سایت preload می‌شود، و استایل‌شیت فونت‌های اختیاری با media=print
    expect($html)
        ->toContain('rel="preload" as="font" type="font/woff2"')
        ->toContain('vazirmatn-arabic-400-normal')
        ->toMatch('/frontend-fonts-[^"]+\.css" media="print"/');
});

test('the Bootstrap JS bundle is deferred and its only real consumer waits for DOMContentLoaded', function () {
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<script defer src=')
        ->toMatch('/<script defer src="[^"]*bootstrap\.bundle\.min\.js/');
    expect(file_get_contents(resource_path('themes/bootstrap-classic/views/frontend/partials/_header_social_preview.blade.php')))
        ->toContain('bscInitSocialTooltips')
        ->toContain("addEventListener('DOMContentLoaded', bscInitSocialTooltips)");
});

// ──────────────────────────── ۲. تصاویر واکنشگرا ────────────────────────────

test('a large image gets WebP srcset plus real width/height, and the LCP one gets fetchpriority', function () {
    $rel = psImage('ps/large.jpg', 1280, 720);

    $attrs = ResponsiveImage::attrs($rel, true);
    expect($attrs)
        ->toContain('width="1280"')->toContain('height="720"')
        ->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->toContain('sizes=')
        ->toContain('480w')->toContain('768w')
        ->not->toContain('1280w'); // عرضی بزرگ‌تر/مساوی خودِ فایل بی‌معنی است

    // همان نسخه‌هایی را که برای این تصویر سرو می‌شوند بررسی کن.
    $disk = Storage::disk('public');
    foreach (explode(', ', ResponsiveImage::srcset($rel)) as $candidate) {
        [$url] = explode(' ', $candidate, 2);
        $file = substr((string) parse_url($url, PHP_URL_PATH), strlen('/storage/'));
        expect($disk->exists($file))->toBeTrue();
        expect($disk->size($file))->toBeLessThan($disk->size($rel));
    }

    // تصویر غیر‌اولویت‌دار lazy می‌شود
    expect(ResponsiveImage::attrs($rel, false))->toContain('loading="lazy"')->not->toContain('fetchpriority');
});

test('srcset is skipped for images smaller than the smallest width, SVG, and external URLs', function () {
    expect(ResponsiveImage::srcset(psImage('ps/tiny.jpg', 300, 200)))->toBe('');
    expect(ResponsiveImage::srcset('ps/nope.svg'))->toBe('');
    expect(ResponsiveImage::srcset('https://example.com/a.jpg'))->toBe('');
    expect(ResponsiveImage::srcset(null))->toBe('');
    expect(ResponsiveImage::srcset('../../etc/passwd'))->toBe('');
});

test('a post with a featured image preloads it, and a page without one preloads nothing', function () {
    psPost(psImage('ps/hero.jpg', 1280, 720));

    $html = $this->get('/site-speed')->assertOk()->getContent();
    expect($html)
        ->toContain('rel="preload" as="image" fetchpriority="high"')
        ->toContain('imagesrcset=')
        // imagesrcset باید عیناً همان srcset تگ <img> باشد وگرنه مرورگر دو فایل می‌گیرد
        ->toContain('imagesizes="' . e(ResponsiveImage::SIZES_CONTENT) . '"');

    expect($this->get('/')->assertOk()->getContent())->not->toContain('rel="preload" as="image"');
});

// ───────────────────────── ۳. کش صفحه‌ی مهمان (TTFB) ─────────────────────────

test('a guest page is served from cache on the second request', function () {
    psPost();

    $this->get('/site-speed')->assertOk()->assertHeader('X-Arta-Page-Cache', 'miss');
    $this->get('/site-speed')->assertOk()->assertHeader('X-Arta-Page-Cache', 'hit');
});

test('the cached HTML never carries another visitor CSRF token', function () {
    psPost();

    $first = $this->get('/site-speed')->assertOk()->getContent();
    preg_match('/<meta name="csrf-token" content="([^"]+)"/', $first, $m);
    $firstToken = $m[1] ?? '';
    expect($firstToken)->not->toBe('');

    // سشن تازه ⇒ توکن تازه، در حالی که پاسخ از کش می‌آید
    $this->flushSession();
    $second = $this->get('/site-speed')->assertOk()->assertHeader('X-Arta-Page-Cache', 'hit')->getContent();
    preg_match('/<meta name="csrf-token" content="([^"]+)"/', $second, $m2);

    expect($m2[1] ?? '')->not->toBe('')->not->toBe($firstToken);
    // نشانه‌ی جایگزین هرگز نباید به بازدیدکننده برسد
    expect($second)->not->toContain('@@ARTA_CSRF@@');
});

test('admin paths, POST and unknown query strings are never cached', function () {
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/admin/posts')))->toBeFalse();
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/cart')))->toBeFalse();
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/site-speed?preview=1')))->toBeFalse();
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/site-speed?page=2')))->toBeTrue();
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/site-speed', 'POST')))->toBeFalse();
});

test('password reset pages are never cached', function () {
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/forgot-password')))->toBeFalse()
        ->and(PageCache::cacheable(\Illuminate\Http\Request::create('/reset-password/abc')))->toBeFalse();
});

test('a visitor coming back from a form sees its flash message, not the cached page', function () {
    psPost();

    $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'miss');
    $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'hit');

    // همان چیزی که back()->with('status', …) در درخواست قبلی گذاشته است
    $this->withSession(['status' => 'لینک ارسال شد', '_flash' => ['old' => ['status'], 'new' => []]])
        ->get('/site-speed')->assertOk()->assertHeaderMissing('X-Arta-Page-Cache');

    // و پاسخ آن درخواست هم در کش ننشسته: بازدیدکننده‌ی بعدی همان نسخه‌ی تمیز را می‌گیرد
    $this->flushSession();
    $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'hit');
});

test('a logged-in visitor never gets a cached page', function () {
    psPost();
    $this->get('/site-speed'); // گرم‌کردن کش به‌عنوان مهمان

    $this->actingAs(User::factory()->create());
    $this->get('/site-speed')->assertOk()->assertHeaderMissing('X-Arta-Page-Cache');
});

test('saving content invalidates the cache automatically', function () {
    $post = psPost();
    $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'miss');
    $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'hit');

    $before = PageCache::version();
    $post->update(['title' => 'سرعت سایت — ویرایش‌شده']);
    expect(PageCache::version())->toBeGreaterThan($before);

    $html = $this->get('/site-speed')->assertHeader('X-Arta-Page-Cache', 'miss')->getContent();
    expect($html)->toContain('سرعت سایت — ویرایش‌شده');
});

test('the page cache can be switched off from settings', function () {
    psPost();
    Setting::set('performance_page_cache', '0');

    $this->get('/site-speed')->assertOk()->assertHeaderMissing('X-Arta-Page-Cache');
});

test('the page cache stays off while APP_DEBUG is on, so debug output never reaches other visitors', function () {
    psPost();
    config(['app.debug' => true]);

    $this->get('/site-speed')->assertOk()->assertHeaderMissing('X-Arta-Page-Cache');
    expect(PageCache::cacheable(\Illuminate\Http\Request::create('/site-speed')))->toBeFalse();
});

test('width/height survive every path form the renderers actually pass', function () {
    // 🐛 باگ واقعی ۲۰۲۶-۱۱-۱۵: ImageAttrs::size() فقط `/` ابتدایی را می‌گرفت، ولی
    // ResponsiveImage::normalize() پیشوند `storage/` و URL کامل را هم می‌فهمید. پس هر
    // فراخوانی با `/storage/...` یا URL کامل، srcset می‌گرفت ولی width/height **نه**.
    // بررسی هر ۱۰۰۶ آدرس سایت زنده: ۵٬۶۲۳ از ۱۹٬۶۳۲ تصویر (۲۹٪) بدون ابعاد بودند.
    $rel = psImage('nf/shape.jpg', 1280, 720);

    foreach ([$rel, '/storage/' . $rel, 'storage/' . $rel, asset('storage/' . $rel)] as $form) {
        expect(ResponsiveImage::attrs($form, true))
            ->toContain('width="1280"')
            ->toContain('height="720"')
            ->toContain('.webp');
    }
});

test('a path that is not a usable local image gets neither dimensions nor srcset', function () {
    foreach (['https://example.com/a.jpg', 'nf/missing.jpg', '', null, '../../etc/passwd'] as $form) {
        $a = ResponsiveImage::attrs($form, false);
        expect($a)->not->toContain('width=')->not->toContain('srcset=');
    }
});
