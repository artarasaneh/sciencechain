<?php

namespace App\Support;

/**
 * بهینه‌سازی تگ‌های <img> **داخل HTML محتوا** — ۲۰۲۶-۱۱-۱۵.
 *
 * ── مسئله‌ی واقعی اندازه‌گیری‌شده ───────────────────────────────────────────
 * بهینه‌سازی تصاویر (۲۰۲۶-۱۱-۱۴) فقط جایی اعمال شد که خودِ قالب یا رندرر
 * آرت‌منتور تگ <img> را می‌سازد (ویجت «تصویر»، کارت‌های حلقه، تصویر شاخص،
 * بایگانی وبلاگ). ولی بخش بزرگی از تصاویر سایت داخل HTML ذخیره‌شده‌ی محتوا
 * هستند — ویجت «متن»/«HTML خام» آرت‌منتور و ستون `content` نوشته/برگه — که
 * هیچ کمک‌کننده‌ای به آن‌ها دست نمی‌زند.
 *
 * اندازه‌گیری روی `/seo-site` سایت زنده: از ۱۴ تصویر صفحه، **۱۳ تا** هیچ
 * `width`/`height` نداشتند و ۱۲ تا هیچ `srcset` — یعنی مرورگر جای تصویر را
 * رزرو نمی‌کرد و نسخه‌ی تمام‌اندازه را روی موبایل هم می‌گرفت.
 *
 * ── طراحی: فقط صفت اضافه کن، ساختار را دست نزن ──────────────────────────────
 * عمداً با regex روی خودِ تگ `<img ...>` کار می‌کند و نه با DOMDocument:
 * محتوای ذخیره‌شده یک قطعه‌ی HTML است نه سند کامل، و DOMDocument سر چنین
 * قطعه‌ای تگ `<html>/<body>` اضافه می‌کند، تگ‌های بازنشده را «اصلاح» می‌کند و
 * موجودیت‌های فارسی را خراب می‌کند. این‌جا هیچ چیزی بازنویسی نمی‌شود؛ فقط به
 * تگ‌هایی که صفت لازم را ندارند صفت اضافه می‌شود.
 *
 * صفتی که از قبل روی تگ هست **هرگز** عوض نمی‌شود (ادمینی که دستی
 * `width` یا `loading` گذاشته، تصمیمش محترم است).
 */
class ContentImages
{
    /** تگ <img> با src (نقل‌قول تک یا دوتایی). */
    private const IMG_TAG = '/<img\b[^>]*>/i';

    /**
     * HTML محتوا با تگ‌های <img> بهینه‌شده.
     *
     * تصویر محلی دیسک public ⇒ width/height واقعی + srcset/WebP + lazy؛
     * تصویر بیرونی/SVG/data-URI ⇒ دست‌نخورده (ابعادش را نمی‌دانیم).
     */
    public static function optimize(?string $html): string
    {
        $html = (string) $html;
        // امبدهای قدیمی آپارات / شورت‌کد [custom-html] منتقل‌شده از Botble ⇒ پخش‌کننده (۲۰۲۶-۱۱-۲۴). این‌جا، چون همه‌ی
        // مسیرهای رندر HTML ذخیره‌شده (نوشته/برگه/ویجت‌های متنی آرت‌منتور) از همین تابع می‌گذرند.
        $html = AparatEmbed::convertLegacy($html);
        // جدول‌های متن ⇒ کلاس `ar-table` (۲۰۲۶-۱۲-۰۱). قبل از return زیر، چون جدول لزوماً تصویر ندارد.
        $html = ContentTables::mark($html);
        if ($html === '' || stripos($html, '<img') === false) {
            return $html;
        }

        return (string) preg_replace_callback(self::IMG_TAG, static function (array $m): string {
            return self::rewriteTag($m[0]);
        }, $html);
    }

    /**
     * یک تگ <img> تنها.
     */
    private static function rewriteTag(string $tag): string
    {
        $src = self::attr($tag, 'src');
        if ($src === null) {
            return $tag;
        }

        // عرض/ارتفاع واقعی فایل — ۰ یعنی فایل محلی قابل‌خواندنی نیست (آدرس بیرونی، SVG، data:)
        $path = self::publicPath($src);
        [$w, $h] = $path === null ? [0, 0] : ImageAttrs::size($path);
        if ($w <= 0 || $h <= 0) {
            return $tag;
        }

        $add = '';
        if (! self::has($tag, 'width') && ! self::has($tag, 'height')) {
            $add .= ' width="' . $w . '" height="' . $h . '"';
        }
        if (! self::has($tag, 'loading')) {
            // تصویر داخل متن محتوا همیشه پائین‌تر از تصویر اصلی صفحه است، پس lazy امن است
            $add .= ' loading="lazy"';
        }
        if (! self::has($tag, 'decoding')) {
            $add .= ' decoding="async"';
        }
        if (! self::has($tag, 'srcset')) {
            $srcset = ResponsiveImage::srcset($path);
            if ($srcset !== '') {
                $add .= ' srcset="' . e($srcset) . '"';
                if (! self::has($tag, 'sizes')) {
                    $add .= ' sizes="' . e(ResponsiveImage::SIZES_CONTENT) . '"';
                }
            }
        }

        if ($add === '') {
            return $tag;
        }

        // صفت‌ها قبل از '>' پایانی تزریق می‌شوند؛ تگ خودبسته (<img ... />) هم حفظ می‌شود
        $close = str_ends_with(rtrim($tag), '/>') ? '/>' : '>';
        $body = rtrim(substr($tag, 0, strrpos($tag, $close)));

        return $body . $add . $close;
    }

    /**
     * مقدار یک صفت، یا null.
     */
    private static function attr(string $tag, string $name): ?string
    {
        if (preg_match('/\b' . $name . '\s*=\s*"([^"]*)"/i', $tag, $m)) {
            return $m[1];
        }
        if (preg_match("/\\b{$name}\\s*=\\s*'([^']*)'/i", $tag, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * صفت روی تگ هست؟ (حتی خالی — یعنی ادمین آگاهانه گذاشته)
     */
    private static function has(string $tag, string $name): bool
    {
        return (bool) preg_match('/\b' . $name . '\s*=/i', $tag);
    }

    /**
     * مسیر نسبی دیسک public از یک src، یا null اگر محلی نیست.
     *
     * 🐛 ۲۰۲۶-۱۱-۱۵ (خزش سوم): این متد نسخه‌ی **سوم** همان منطق عادی‌سازی مسیر بود و مثل
     * دو نسخه‌ی قبلی به طرح (http/https) حساس — پیشوند را با رشته‌ی کامل
     * `asset('storage') . '/'` می‌سنجید. نتیجه: ۲۰۳ تصویر داخل متن محتوا که آدرسشان
     * `https://…/storage/x.jpg` بود همچنان بدون ابعاد می‌ماندند، حتی بعد از رفع دو نسخه‌ی
     * دیگر. حالا به همان منبع واحد `ImageAttrs::relativePath()` تکیه می‌کند.
     *
     * تنها کار اضافه‌ی این‌جا: رمزگشایی موجودیت‌های HTML، چون src داخل محتوای ذخیره‌شده
     * می‌تواند `&amp;` داشته باشد.
     */
    private static function publicPath(string $src): ?string
    {
        return ImageAttrs::relativePath(html_entity_decode($src, ENT_QUOTES));
    }
}

