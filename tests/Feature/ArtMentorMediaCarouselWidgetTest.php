<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\ArtMentor\Support\MediaCarousel;

/**
 * ویجت «کاروسل رسانه» (Media Carousel) آرت‌منتور — ۲۰۲۶-۱۲-۰۹ (گام ۶ نقشه‌ی راه، ویجت ۲ از ۱۱).
 *
 * تصمیم کاربر: ویجت جدا مثل المنتور؛ «کاروسل تصویر» دست‌نخورده می‌ماند. سه پوسته (چرخشی/اسلایدشو/کاور جریان)،
 * اسلاید تصویر یا ویدیو، لایت‌باکس تصویر+ویدیو، پوشش، و تب استایل «اسلایدها/ناوبری/لایت باکس» از عکس‌های پنل
 * المنتور فارسی کاربر. موتور اسلایدر و لایت‌باکس از صفر نوشته شده‌اند (public/js/artmentor/media-carousel.js،
 * lightbox.js)، نه کپی Swiper/المنتور.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    view('artmentor::partials._render_functions')->render();
});

/**
 * یک ویجت کاروسل رسانه.
 *
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function mcWidget(array $content = [], string $id = 'mc1'): array
{
    return ['id' => $id, 'type' => 'widget', 'widget' => 'media-carousel', 'content' => $content, 'style' => [], 'advanced' => []];
}

/** n اسلاید تصویری ساده. */
function mcSlides(int $n = 3): array
{
    return array_map(fn ($i) => ['type' => 'image', 'src' => '/img/' . $i . '.jpg', 'alt' => 'تصویر ' . $i, 'caption' => ''], range(1, $n));
}

test('default markup: a labelled RTL-ready region, one slide per item with empty placeholders, arrows and bullets', function () {
    $html = pbRenderWidget(mcWidget(['slides' => [['type' => 'image', 'src' => ''], ['type' => 'image', 'src' => '']]]));

    expect($html)->toMatch('/<div class="pb-mcar pb-mcar--carousel pb-mcar--fx-slide" id="pb-mcar-mc1" data-pb-mcar data-wid="mc1"/')
        ->and($html)->toContain('data-speed="500" data-loop="1"')->toContain('data-autoplay="1" data-delay="5000"')
        ->and($html)->toContain('data-pause-hover="1" data-pause-interaction="1"')
        ->and($html)->toContain('role="region" aria-roledescription="carousel" aria-label="کاروسل رسانه"')
        ->and(substr_count($html, 'class="pb-mcar__slide" role="group" aria-roledescription="slide"'))->toBe(2)
        ->and($html)->toContain('aria-label="۱ از ۲"')->toContain('aria-label="۲ از ۲"')
        ->and(substr_count($html, '<span class="pb-mcar__ph" aria-hidden="true"></span>'))->toBe(2)
        ->and($html)->toContain('aria-label="اسلاید قبلی"')->toContain('aria-label="اسلاید بعدی"')
        ->and($html)->toContain('<div class="pb-mcar__pagination pb-mcar__pagination--bullets" data-type="bullets"></div>')
        // Elementor: ۳/۲/۱ اسلاید در هر مشاهده، ارتفاع ۲۳۰px، فاصله ۱۰px
        ->and($html)->toContain('#pb-mcar-mc1{--mc-spv:3;--mc-scroll:1')
        ->and($html)->toContain('--mc-h:230px')->toContain('--mc-gap:10px')
        ->and($html)->toMatch('/@media \(max-width:\s*1024px\)\{#pb-mcar-mc1\{--mc-spv:2/')
        ->and($html)->toMatch('/@media \(max-width:\s*767px\)\{#pb-mcar-mc1\{--mc-spv:1/');
});

test('slideshow has thumbnails, no pagination and 450px; coverflow forces its own effect; fade and cube show one slide', function () {
    $show = pbRenderWidget(mcWidget(['skin' => 'slideshow', 'slides' => mcSlides(3), 'pagination' => 'bullets', 'thumbsRatio' => '43', 'thumbsCentered' => true]));
    expect($show)->toContain('pb-mcar--slideshow')->toContain('<div class="pb-mcar__thumbs">')
        ->and(substr_count($show, 'class="pb-mcar__media pb-mcar__thumb'))->toBe(3)
        ->and($show)->toContain('aria-label="نمایش اسلاید ۳"')
        ->and($show)->not->toContain('pb-mcar__pagination')
        ->and($show)->toContain('--mc-h:450px')->toContain('--mc-tspv:5')->toContain('--mc-tratio:1.3333')
        ->and($show)->toContain('data-thumbs-centered="1"');

    $cover = pbRenderWidget(mcWidget(['skin' => 'coverflow', 'effect' => 'fade', 'slides' => mcSlides(4)]));
    expect($cover)->toContain('pb-mcar--coverflow pb-mcar--fx-coverflow')->toContain('data-effect="coverflow"')->toContain('--mc-spv:3');

    foreach (['fade', 'cube'] as $fx) {
        $h = pbRenderWidget(mcWidget(['effect' => $fx, 'slidesPerView' => '4', 'slides' => mcSlides(3)]));
        expect($h)->toContain('pb-mcar--fx-' . $fx)->toContain('--mc-spv:1;--mc-scroll:1')->not->toContain('--mc-spv:4');
    }
});

test('slides per view / to scroll are responsive and inherit from the larger device; height and width too', function () {
    $html = pbRenderWidget(mcWidget([
        'slides' => mcSlides(6), 'slidesPerView' => '4', 'slidesPerView_mobile' => '2', 'slidesToScroll' => '2',
        'height' => ['value' => 300, 'unit' => 'px'], 'height_mobile' => ['value' => 40, 'unit' => 'vh'], 'width' => ['value' => 80, 'unit' => '%'],
    ]));

    expect($html)->toContain('#pb-mcar-mc1{--mc-spv:4;--mc-scroll:2')
        ->and($html)->toMatch('/@media \(max-width:\s*1024px\)\{#pb-mcar-mc1\{--mc-spv:4;--mc-scroll:2/')
        ->and($html)->toMatch('/@media \(max-width:\s*767px\)\{#pb-mcar-mc1\{--mc-spv:2;--mc-scroll:2\}#pb-mcar-mc1\{--mc-h:40vh\}/')
        ->and($html)->toContain('--mc-h:300px')
        ->and($html)->toContain('#pb-mcar-mc1 > .pb-mcar__main{width:80%}');

    expect(MediaCarousel::count(['k' => '', 'k_tablet' => '3', 'k_mobile' => ''], 'k', [5, 4, 2]))->toBe([5.0, 3.0, 3.0])
        ->and(MediaCarousel::count(['k' => '99'], 'k', [1, 1, 1], 1, 10))->toBe([10.0, 10.0, 10.0]);
});

test('video links: YouTube (watch, youtu.be, shorts, start time), Vimeo, Aparat and files; anything else is rejected', function () {
    $yt = MediaCarousel::video('https://www.youtube.com/watch?v=aqz-KE-bpKQ&t=30');
    expect($yt['kind'])->toBe('youtube')
        ->and($yt['embed'])->toBe('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1&rel=0&playsinline=1&start=30')
        ->and($yt['thumb'])->toBe('https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg')
        ->and(MediaCarousel::video('https://youtu.be/aqz-KE-bpKQ')['kind'])->toBe('youtube')
        ->and(MediaCarousel::video('https://youtube.com/shorts/aqz-KE-bpKQ')['kind'])->toBe('youtube')
        ->and(MediaCarousel::video('https://vimeo.com/235215203')['embed'])->toBe('https://player.vimeo.com/video/235215203?autoplay=1')
        ->and(MediaCarousel::video('https://www.aparat.com/v/abc12')['kind'])->toBe('aparat')
        ->and(MediaCarousel::video('/storage/clip.mp4'))->toBe(['kind' => 'file', 'embed' => '', 'file' => '/storage/clip.mp4', 'thumb' => ''])
        ->and(MediaCarousel::video('https://example.com/page'))->toBeNull()
        ->and(MediaCarousel::video(''))->toBeNull();
});

test('a video slide opens in the lightbox with a play icon; without an image it uses the YouTube thumbnail', function () {
    $html = pbRenderWidget(mcWidget(['slides' => [
        ['type' => 'video', 'src' => '', 'video' => 'https://youtu.be/aqz-KE-bpKQ', 'caption' => 'معرفی'],
        ['type' => 'video', 'src' => '/img/poster.jpg', 'video' => '/storage/clip.webm'],
    ]]));

    expect($html)->toContain('class="pb-mcar__media pb-mcar__media--video" href="https://youtu.be/aqz-KE-bpKQ" target="_blank" rel="noopener"')
        ->and($html)->toContain('data-pb-mlb data-lb-type="video" data-lb-embed="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1&amp;rel=0&amp;playsinline=1"')
        ->and($html)->toContain('aria-label="پخش ویدیو: معرفی"')
        ->and($html)->toContain('src="https://i.ytimg.com/vi/aqz-KE-bpKQ/hqdefault.jpg"')
        ->and($html)->toContain('data-lb-embed="" data-lb-file="/storage/clip.webm"')
        ->and(substr_count($html, '<span class="pb-mcar__play" aria-hidden="true">'))->toBe(2);
});

test('image links: media file opens the lightbox, a custom address gets target/rel, javascript: is dropped', function () {
    $html = pbRenderWidget(mcWidget(['slides' => [
        ['type' => 'image', 'src' => '/img/a.jpg', 'linkType' => 'file', 'caption' => 'زیرنویس'],
        ['type' => 'image', 'src' => '/img/b.jpg', 'linkType' => 'custom', 'link' => 'https://example.com', 'newTab' => true, 'nofollow' => true],
        ['type' => 'image', 'src' => '/img/c.jpg', 'linkType' => 'custom', 'link' => 'javascript:alert(1)'],
    ]]));

    expect($html)->toContain('<a class="pb-mcar__media" href="/img/a.jpg" data-pb-mlb data-lb-type="image" data-lb-caption="زیرنویس">')
        ->and($html)->toContain('<a class="pb-mcar__media" href="https://example.com" target="_blank" rel="noopener nofollow">')
        ->and($html)->not->toContain('javascript:')
        ->and(substr_count($html, '<a class="pb-mcar__media"'))->toBe(2);
});

test('overlay: text uses the caption, icon is an inline SVG, both with the chosen animation', function () {
    $text = pbRenderWidget(mcWidget(['overlay' => 'text', 'overlayAnimation' => 'slide-up', 'slides' => [['type' => 'image', 'src' => '/img/a.jpg', 'caption' => 'شب کویر']]]));
    expect($text)->toContain('<span class="pb-mcar__overlay pb-mcar__overlay--slide-up" aria-hidden="true"><span class="pb-mcar__overlay-text">شب کویر</span></span>');

    $icon = pbRenderWidget(mcWidget(['overlay' => 'icon', 'overlayIcon' => 'eye', 'slides' => mcSlides(1)]));
    expect($icon)->toContain('<span class="pb-mcar__overlay pb-mcar__overlay--fade" aria-hidden="true"><span class="pb-mcar__overlay-icon"><svg');
});

test('style tab: slides, navigation, play icon shadow and lightbox reach the widget', function () {
    $html = pbRenderWidget(mcWidget(['slides' => mcSlides(3), 'mcStyle' => [
        'spaceBetween' => ['value' => 24, 'unit' => 'px'], 'slideBg' => '#f5f5f5', 'slideBorderColor' => '#ff0000',
        'slideBorderWidth' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'unit' => 'px'],
        'slideRadius' => ['value' => 12, 'unit' => 'px'], 'slidePadding' => ['top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px'],
        'arrowsSize' => ['value' => 32, 'unit' => 'px'], 'arrowsColor' => '#111111',
        'dotsSize' => ['value' => 12, 'unit' => 'px'], 'dotsColor' => '#cccccc', 'dotsActive' => '#1967d2', 'paginationPosition' => 'inside',
        'playColor' => '#ffffff', 'playSize' => ['value' => 70, 'unit' => 'px'],
        'playShadow' => ['enabled' => true, 'color' => 'rgba(0,0,0,0.5)', 'x' => 1, 'y' => 2, 'blur' => 6],
        'lbColor' => '#000000', 'lbUi' => '#eeeeee', 'lbUiHover' => '#ffffff', 'lbVideoWidth' => ['value' => 80, 'unit' => '%'],
    ]]));

    $slide = '#pb-mcar-mc1 > .pb-mcar__main .pb-mcar__slide';
    expect($html)->toContain('--mc-gap:24px')
        ->and($html)->toContain($slide . '{background-color:#f5f5f5;border-color:#ff0000}' . $slide . '{border-style:solid;border-width:0}'
            . $slide . '{border-width:2px 2px 2px 2px}' . $slide . '{border-radius:12px}' . $slide . '{padding:8px 8px 8px 8px}')
        ->and($html)->toContain('--mc-arrow-s:32px')->toContain('--mc-arrow-c:#111111')
        ->and($html)->toContain('--mc-dot-s:12px')->toContain('--mc-dot-c:#cccccc')->toContain('--mc-dot-ac:#1967d2')
        ->and($html)->toContain('pb-mcar__pagination--bullets pb-mcar__pagination--inside')
        ->and($html)->toContain('--mc-play-c:#ffffff')->toContain('--mc-play-s:70px')
        ->and($html)->toContain('#pb-mcar-mc1 .pb-mcar__play{filter:drop-shadow(1px 2px 6px rgba(0,0,0,0.5))}')
        ->and($html)->toContain('--mc-lb-bg:#000000')->toContain('--mc-lb-ui:#eeeeee')->toContain('--mc-lb-ui-hover:#ffffff')->toContain('--mc-lb-vw:80%');
});

test('«رزولوشن تصویر»: full keeps the original with srcset, a size picks the smallest WebP variant that is wide enough', function () {
    $gd = imagecreatetruecolor(1600, 900);
    $tmp = tempnam(sys_get_temp_dir(), 'mc') . '.jpg';
    imagejpeg($gd, $tmp, 80);
    imagedestroy($gd);
    Storage::disk('public')->put('mcar-test/wide.jpg', (string) file_get_contents($tmp));
    @unlink($tmp);
    $src = '/storage/mcar-test/wide.jpg';

    // ResponsiveImage در هر درخواست فقط ۱۲۰۰ms برای ساخت نسخه‌ها وقت دارد (BUDGET_MS)؛ روی دستگاه کند (ویندوز)
    // بار اول هر سه نسخه ساخته نمی‌شوند ⇒ بودجه را صفر و دوباره صدا بزن تا هر سه روی دیسک باشند (تست شکننده نماند).
    $set = '';
    for ($try = 0; $try < 5 && substr_count($set, '.webp') < count(\App\Support\ResponsiveImage::WIDTHS); $try++) {
        request()->attributes->set('rs_spent_ms', 0);
        $set = \App\Support\ResponsiveImage::srcset($src);
    }

    try {
        if (substr_count($set, '.webp') < count(\App\Support\ResponsiveImage::WIDTHS)) {
            $this->markTestSkipped('WebP variants are not available in this environment.');
        }

        expect(MediaCarousel::sizedSrc($src, 'full'))->toBeNull()
            ->and(MediaCarousel::sizedSrc($src, 'small'))->toMatch('#/rs/480/.+\.webp#')
            ->and(MediaCarousel::sizedSrc($src, 'medium'))->toMatch('#/rs/768/.+\.webp#')
            ->and(MediaCarousel::sizedSrc($src, 'custom', 600))->toMatch('#/rs/768/.+\.webp#')
            // پهن‌تر از همه‌ی نسخه‌ها ⇒ فایل اصلی
            ->and(MediaCarousel::sizedSrc($src, 'custom', 1400))->toBe($src)
            ->and(MediaCarousel::sizedSrc($src, 'custom', ''))->toBeNull()
            ->and(MediaCarousel::sizedSrc('https://cdn.example.com/x.jpg', 'small'))->toBe('https://cdn.example.com/x.jpg');

        $full = pbRenderWidget(mcWidget(['slides' => [['type' => 'image', 'src' => $src]]]));
        $small = pbRenderWidget(mcWidget(['imageSize' => 'small', 'slides' => [['type' => 'image', 'src' => $src]]]));
        expect($full)->toContain('src="' . $src . '"')->toContain('srcset=')
            ->and($small)->toMatch('#src="[^"]*/rs/480/[^"]+\.webp"#')->not->toContain('srcset=');
    } finally {
        // فایل آزمایشی و نسخه‌های WebP ساخته‌شده‌اش (rs/{عرض}/{هش}-wide.webp) حتی با شکست تست روی دیسک واقعی نمانند
        // نام نسخه = rs/{عرض}/{۱۶ حرف md5(مسیر|زمان تغییر)}-wide.webp (ResponsiveImage::variantPath)
        $disk = Storage::disk('public');
        $hash = substr(md5('mcar-test/wide.jpg|' . (@filemtime(storage_path('app/public/mcar-test/wide.jpg')) ?: 0)), 0, 16);
        foreach (\App\Support\ResponsiveImage::WIDTHS as $rw) {
            $disk->delete('rs/' . $rw . '/' . $hash . '-wide.webp');
        }
        $disk->deleteDirectory('mcar-test');
    }
});

test('lazy load skips the first visible slides; thumbnails are always lazy', function () {
    $html = pbRenderWidget(mcWidget(['lazyLoad' => true, 'slides' => mcSlides(5)]));
    expect(substr_count($html, 'loading="lazy"'))->toBe(2);

    $off = pbRenderWidget(mcWidget(['slides' => mcSlides(5)]));
    expect($off)->not->toContain('loading="lazy"');
});

test('assets are emitted once per page', function () {
    $page = Page::create(['title' => 'کاروسل رسانه', 'slug' => 'mc-' . uniqid(), 'content' => '', 'status' => 'published',
        'config' => ['containers' => [['id' => 'c_mc', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'children' => [mcWidget(['slides' => mcSlides(2)]), mcWidget(['slides' => mcSlides(2)], 'mc2')]]]]]);
    $html = $this->get('/' . $page->slug)->assertOk()->getContent();

    expect(substr_count($html, 'css/artmentor/media-carousel.css'))->toBe(1)
        ->and(substr_count($html, 'css/artmentor/lightbox.css'))->toBe(1)
        ->and(substr_count($html, 'js/artmentor/lightbox.js'))->toBe(1)
        ->and(substr_count($html, 'js/artmentor/media-carousel.js'))->toBe(1)
        ->and(substr_count($html, 'data-pb-mcar '))->toBe(2);
});

test('runtime: own engine on the canvas scope hooks, RTL keys, no storage; lightbox does not collide with the gallery one', function () {
    $js = file_get_contents(public_path('js/artmentor/media-carousel.js'));
    $lb = file_get_contents(public_path('js/artmentor/lightbox.js'));
    $lbCss = file_get_contents(public_path('css/artmentor/lightbox.css'));

    expect($js)->toContain('window.pbMediaCarousel')->toContain('pbOnScope')->toContain('window.pbCanvasAgent')
        ->and($js)->not->toContain('localStorage')->not->toContain('sessionStorage')->not->toContain('swiper')
        ->and($lb)->toContain('window.pbLightbox')->not->toContain('localStorage')
        // کلاس «pb-lb» مال لایت‌باکس گالری سه‌بعدی است (effects.css) ⇒ این‌جا pb-mlb
        ->and($lbCss)->toContain('.pb-mlb')->not->toMatch('/\.pb-lb[\s{_]/')
        ->and($lb)->not->toMatch("/['\"]pb-lb[\s_'\"]/");
});

test('the editor registers the widget: elements panel, both settings tabs, accordions and the user\'s labels', function () {
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/media-carousel.blade.php'));
    $l = MediaCarousel::labels();

    expect($view)->toContain('data-widget-type="media-carousel"')->toContain('ti ti-photo-video')
        ->and($view)->toContain("widget-settings.media-carousel', ['tab' => 'content'])")
        ->and($view)->toContain("widget-settings.media-carousel', ['tab' => 'style'])")
        // «کاروسل تصویر» دست‌نخورده می‌ماند (تصمیم کاربر)
        ->and($view)->toContain('data-widget-type="image-carousel"')
        ->and($js)->toContain("'mcStyleSlides', 'mcStyleNav', 'mcStyleLightbox'")
        ->and($js)->toContain("['mcSlides', 'mcOptions']")
        ->and($js)->not->toMatch("/STYLE_LINK_WIDGETS = \\[[^\\]]*'media-carousel'/")
        // تب محتوا: اسلایدها، گزینه‌های اضافی؛ تب استایل: اسلایدها، ناوبری، لایت باکس (عکس‌های المنتور کاربر)
        ->and(strpos($panel, "'mcSlides'"))->toBeLessThan(strpos($panel, "'mcOptions'"))
        ->and(strpos($panel, "'mcStyleSlides'"))->toBeLessThan(strpos($panel, "'mcStyleNav'"))
        ->and(strpos($panel, "'mcStyleNav'"))->toBeLessThan(strpos($panel, "'mcStyleLightbox'"))
        ->and($panel)->toContain("'label' => 'رزولوشن تصویر'")->toContain("'label' => 'تناسب تصویر'")
        // برچسب‌های دراپ‌داون از پیام کاربر
        ->and($l['skin'])->toBe(['carousel' => 'چرخشی', 'slideshow' => 'اسلایدشو', 'coverflow' => 'کاور جریان'])
        ->and($l['effect'])->toBe(['slide' => 'اسلاید', 'fade' => 'محو', 'cube' => 'مکعب'])
        ->and($l['pagination'])->toBe(['' => 'هیچکدام', 'bullets' => 'نقطه', 'fraction' => 'کسری', 'progressbar' => 'پیشرفت'])
        ->and($l['overlay'])->toBe(['' => 'هیچکدام', 'text' => 'متن', 'icon' => 'آیکون'])
        ->and($l['fit'])->toBe(['cover' => 'کاور', 'contain' => 'حاوی', 'auto' => 'خودکار'])
        ->and($l['imageSize'])->toHaveKeys(['small', 'medium', 'large', 'full', 'custom'])
        ->and($l['imageSize']['full'])->toBe('کامل')->and($l['imageSize']['custom'])->toBe('سفارشی');
});
