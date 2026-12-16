<?php

namespace Modules\ArtMentor\Support;

use App\Support\AparatEmbed;
use App\Support\BuilderRuntime;

/**
 * ویجت «کاروسل رسانه» (media-carousel) — هم‌ارز رفتار Media Carousel المنتور پرو، با کد خودمان
 * (هیچ کد/CSS المنتور یا Swiper؛ ۲۰۲۶-۱۲-۰۹، گام ۶ نقشه‌ی راه، ویجت ۲ از ۱۱). به تصمیم کاربر ویجتی جدا از
 * «کاروسل تصویر» است (مثل خودِ المنتور)؛ برچسب‌ها از پنل فارسی المنتور کاربر (Capture29…35).
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت + کانواس نسخه‌ی ۲: views/widgets/media-carousel.blade.php
 *  - runtime: public/js/artmentor/media-carousel.js (+ لایت‌باکس public/js/artmentor/lightbox.js)
 *  - CSS: public/css/artmentor/media-carousel.css و lightbox.css — assets()
 *  - پیش‌فرض‌ها در ویرایشگر: Resources/js/widgets/media-carousel.js — پنل: partials/widget-settings/media-carousel.blade.php
 *
 * «پیوند ویدیو»: یوتیوب، ویمیو (مثل المنتور) و آپارات / فایل ویدیو (برای سایت‌های ایرانی). ویدیو همیشه در لایت‌باکس
 * پخش می‌شود (مثل المنتور) و تا کلیک هیچ درخواستی به سرویس ویدیو نمی‌رود.
 */
final class MediaCarousel
{
    /** «پوسته»: چرخشی / نمایش اسلاید / کاور جریان */
    public const SKINS = ['carousel', 'slideshow', 'coverflow'];

    /** «جلوه» (در کاور جریان نیست) */
    public const EFFECTS = ['slide', 'fade', 'cube'];

    /** «صفحه‌گذاری» — '' = هیچ‌کدام */
    public const PAGINATIONS = ['', 'bullets', 'fraction', 'progressbar'];

    /** «پوشش» — '' = هیچ‌کدام */
    public const OVERLAYS = ['', 'text', 'icon'];

    public const OVERLAY_ICONS = ['search-plus', 'plus-circle', 'eye', 'link'];

    public const OVERLAY_ANIMATIONS = ['fade', 'slide-up', 'slide-down', 'slide-right', 'slide-left', 'zoom-in'];

    /** «تناسب تصویر» ⇒ object-fit */
    public const FITS = ['cover' => 'cover', 'contain' => 'contain', 'auto' => 'none'];

    /** «پیوند» اسلاید تصویری: '' = هیچ‌کدام، file = فایل رسانه (لایت‌باکس)، custom = آدرس دلخواه */
    public const LINK_TYPES = ['', 'file', 'custom'];

    /** «رزولوشن تصویر» ⇒ عرض هدف (همان نسخه‌های WebP که ResponsiveImage می‌سازد)؛ full = اصلی + srcset، custom = عرض دلخواه */
    public const IMAGE_SIZES = ['small' => 480, 'medium' => 768, 'large' => 1200, 'full' => 0, 'custom' => 0];

    /** «نسبت» بندانگشتی‌ها ⇒ عرض/ارتفاع */
    public const RATIOS = ['169' => 16 / 9, '219' => 21 / 9, '43' => 4 / 3, '32' => 3 / 2, '11' => 1.0, '916' => 9 / 16];

    /** «پیشفرض» اسلایدها در هر مشاهده [دسکتاپ، تبلت، موبایل] */
    public const DEFAULT_SPV = [
        'carousel'  => [3, 2, 1],
        'coverflow' => [3, 2, 1],
        'thumbs'    => [5, 4, 3],
    ];

    /** ارتفاع پیش‌فرض اسلایدر وقتی «ارتفاع» خالی است */
    public const DEFAULT_HEIGHT = ['carousel' => '230px', 'coverflow' => '230px', 'slideshow' => '450px'];

    /**
     * برچسب‌های فارسی دراپ‌داون‌های پنل (partials/widget-settings/media-carousel) — یک منبع برای پنل و تست‌ها.
     * از عکس‌ها و پیام کاربر (۲۰۲۶-۱۲-۰۹): پوسته «چرخشی»/«کاور جریان» (پوسته‌ی دوم را کاربر «اسلایدشو» می‌نامد)، جلوه
     * «اسلاید/محو/مکعب»، صفحه‌گذاری «هیچکدام/نقطه/کسری/پیشرفت»، پوشش «هیچکدام/متن/آیکون»، تناسب «کاور/حاوی/خودکار»،
     * نسبت‌ها و «کامل»/«سفارشی» رزولوشن. اندازه‌های رزولوشن، اندازه‌های واقعی همین CMS‌اند (نه فهرست وردپرس/افزونه‌ها)
     * و گزینه‌های «پیوند» اسلاید و پوشش متن/آیکون همان المنتورند (کاربر دراپ‌داونش را پیدا نکرد).
     *
     * @return array<string, array<string, string>>
     */
    public static function labels(): array
    {
        return [
            'skin'       => ['carousel' => 'چرخشی', 'slideshow' => 'اسلایدشو', 'coverflow' => 'کاور جریان'],
            'effect'     => ['slide' => 'اسلاید', 'fade' => 'محو', 'cube' => 'مکعب'],
            'pagination' => ['' => 'هیچکدام', 'bullets' => 'نقطه', 'fraction' => 'کسری', 'progressbar' => 'پیشرفت'],
            'overlay'    => ['' => 'هیچکدام', 'text' => 'متن', 'icon' => 'آیکون'],
            'overlayIcon' => ['search-plus' => 'ذره‌بین', 'plus-circle' => 'به علاوه', 'eye' => 'چشم', 'link' => 'پیوند'],
            'overlayAnimation' => ['fade' => 'محو شدن', 'slide-up' => 'لغزش به بالا', 'slide-down' => 'لغزش به پایین', 'slide-right' => 'لغزش به راست', 'slide-left' => 'لغزش به چپ', 'zoom-in' => 'بزرگ‌نمایی'],
            'fit'        => ['cover' => 'کاور', 'contain' => 'حاوی', 'auto' => 'خودکار'],
            'imageSize'  => ['small' => 'کوچک - ۴۸۰', 'medium' => 'متوسط - ۷۶۸', 'large' => 'بزرگ - ۱۲۰۰', 'full' => 'کامل', 'custom' => 'سفارشی'],
            'link'       => ['' => 'هیچکدام', 'file' => 'فایل رسانه', 'custom' => 'آدرس دلخواه'],
            'ratio'      => ['169' => '16:9', '219' => '21:9', '43' => '4:3', '32' => '3:2', '11' => '1:1', '916' => '9:16'],
            'count'      => ['' => 'پیشفرض', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10'],
            'position'   => ['outside' => 'برون', 'inside' => 'درون'],
        ];
    }

    /**
     * مقدار مجاز یا پیش‌فرض.
     *
     * @param  mixed  $v
     * @param  array<int|string, mixed>  $allowed  فهرست یا نقشه (کلیدها)
     */
    public static function pick($v, array $allowed, string $default): string
    {
        $v = (string) ($v ?? '');
        $keys = array_is_list($allowed) ? $allowed : array_keys($allowed);

        return in_array($v, array_map('strval', $keys), true) ? $v : $default;
    }

    /**
     * مقدار ریسپانسیو با ارث از نقطه‌ی بزرگ‌تر (قرارداد getResponsiveField ویرایشگر) ⇒ [دسکتاپ، تبلت، موبایل].
     * خالی در هر نقطه ⇒ مقدار $defaults همان نقطه (اگر نقطه‌ی بزرگ‌تر هم «پیشفرض» باشد).
     *
     * @param  array<string, mixed>  $c
     * @param  array{0: float|int, 1: float|int, 2: float|int}  $defaults
     * @return array{0: float, 1: float, 2: float}
     */
    public static function count(array $c, string $key, array $defaults, float $min = 1, float $max = 12): array
    {
        $out = [];
        $prev = null;
        foreach (['', '_tablet', '_mobile'] as $i => $sfx) {
            $v = $c[$key . $sfx] ?? '';
            if (is_numeric($v) && (float) $v > 0) {
                $prev = max($min, min($max, (float) $v));
            }
            $out[$i] = $prev ?? (float) $defaults[$i];
        }

        return $out;
    }

    /**
     * «پیوند ویدیو» ⇒ پخش‌کننده‌ی لایت‌باکس. null = لینک ناشناخته/خالی.
     *
     * @return ?array{kind: string, embed: string, file: string, thumb: string}
     */
    public static function video(?string $url): ?array
    {
        $u = trim((string) $url);
        if ($u === '') {
            return null;
        }
        if (preg_match('#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})#', $u, $m)) {
            $start = preg_match('#[?&](?:t|start)=(\d+)#', $u, $t) ? '&start=' . (int) $t[1] : '';

            return [
                'kind'  => 'youtube',
                'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&playsinline=1' . $start,
                'file'  => '',
                'thumb' => 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg',
            ];
        }
        if (preg_match('#vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d{6,})#', $u, $m)) {
            return ['kind' => 'vimeo', 'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1', 'file' => '', 'thumb' => ''];
        }
        if (($hash = AparatEmbed::hash($u)) !== null && stripos($u, 'aparat') !== false) {
            return [
                'kind'  => 'aparat',
                'embed' => 'https://www.aparat.com/video/video/embed/videohash/' . rawurlencode($hash) . '/vt/frame?autoplay=true',
                'file'  => '',
                'thumb' => '',
            ];
        }
        if (preg_match('#^(https?://|/)[^\s"\'<>]+\.(mp4|webm|ogv|ogg|mov|m4v)(\?[^\s"\'<>]*)?$#i', $u)) {
            return ['kind' => 'file', 'embed' => '', 'file' => $u, 'thumb' => ''];
        }

        return null;
    }

    /**
     * آدرس امن برای href/src (http(s)، مسیر نسبی یا #؛ نه javascript:/data:).
     */
    public static function url(?string $u): string
    {
        $u = trim((string) $u);
        if ($u === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $u)) {
            return '';
        }

        return $u;
    }

    /**
     * اسلایدهای تمیز (ترتیب پنل). اسلاید ویدیوی بی‌لینک معتبر و اسلاید تصویری بی‌تصویر هم می‌ماند (جای خالی
     * خاکستری مثل المنتور) تا تعداد اسلایدها با پنل یکی باشد.
     *
     * @param  array<string, mixed>  $c
     * @return list<array{type: string, src: string, alt: string, caption: string, linkType: string, link: string,
     *                    newTab: bool, nofollow: bool, video: ?array, href: string}>
     */
    public static function slides(array $c): array
    {
        $out = [];
        foreach (($c['slides'] ?? []) as $s) {
            if (! is_array($s)) {
                continue;
            }
            $type = ($s['type'] ?? 'image') === 'video' ? 'video' : 'image';
            $src = self::url($s['src'] ?? '');
            $video = $type === 'video' ? self::video($s['video'] ?? '') : null;
            if ($type === 'video' && $src === '' && $video) {
                $src = $video['thumb'];
            }
            $linkType = $type === 'image' ? self::pick($s['linkType'] ?? '', self::LINK_TYPES, '') : '';
            $link = $linkType === 'custom' ? self::url($s['link'] ?? '') : '';
            $out[] = [
                'type'     => $type,
                'src'      => $src,
                'alt'      => trim((string) ($s['alt'] ?? '')),
                'caption'  => trim((string) ($s['caption'] ?? '')),
                'linkType' => $linkType === 'custom' && $link === '' ? '' : $linkType,
                'link'     => $link,
                'newTab'   => ! empty($s['newTab']),
                'nofollow' => ! empty($s['nofollow']),
                'video'    => $video,
                'href'     => $type === 'video' ? self::url($s['video'] ?? '') : '',
            ];
        }

        return $out;
    }

    /**
     * «رزولوشن تصویر» غیر از «کامل»: کوچک‌ترین نسخه‌ی WebP که از عرض هدف کم‌تر نیست (همان نسخه‌های srcset سایت)؛
     * نبودِ نسخه (تصویر کوچک‌تر/بیرونی/بی‌WebP) ⇒ همان فایل اصلی. null = «کامل» (src اصلی + srcset).
     */
    public static function sizedSrc(string $src, string $size, $customWidth = null): ?string
    {
        if (! isset(self::IMAGE_SIZES[$size]) || $size === 'full') {
            return null;
        }
        $target = $size === 'custom' ? (int) $customWidth : self::IMAGE_SIZES[$size];
        if ($target <= 0) {
            return null;
        }
        $best = null;
        $bestW = PHP_INT_MAX;
        foreach (array_filter(array_map('trim', explode(',', \App\Support\ResponsiveImage::srcset($src)))) as $cand) {
            if (preg_match('/^(\S+)\s+(\d+)w$/', $cand, $m) && (int) $m[2] >= $target && (int) $m[2] < $bestW) {
                $best = $m[1];
                $bestW = (int) $m[2];
            }
        }

        return $best ?? $src;
    }

    /** پیکان‌ها، آیکون پخش و آیکون‌های پوشش — SVG درون‌خطی (بی‌وابستگی به فونت آیکون در فرانت‌اند). */
    public static function svg(string $name): string
    {
        $paths = [
            'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
            'chevron-left'  => '<path d="m15 6-6 6 6 6"/>',
            'play'          => '<circle cx="12" cy="12" r="10"/><path d="M10 8.6v6.8l5.6-3.4z" fill="currentColor"/>',
            'search-plus'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/>',
            'plus-circle'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
            'eye'           => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'link'          => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
        ];
        $d = $paths[$name] ?? '';

        return '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.75"'
            . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
    }

    /**
     * CSS/JS ویجت — یک‌بار در هر صفحه.
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_mcar_assets')) {
            return '';
        }
        $attrs->set('pb_mcar_assets', true);

        $a = fn (string $p) => e(BuilderRuntime::asset($p));

        return '<link rel="stylesheet" href="' . $a('css/artmentor/media-carousel.css') . '">'
             . '<link rel="stylesheet" href="' . $a('css/artmentor/lightbox.css') . '">'
             . '<script src="' . $a('js/artmentor/lightbox.js') . '" defer></script>'
             . '<script src="' . $a('js/artmentor/media-carousel.js') . '" defer></script>';
    }
}
