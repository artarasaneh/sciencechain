<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * ویژگی‌های PageSpeed تگ <img> تصاویر دیسک public (تصویر شاخص نوشته/برگه) — سئو فاز ۳، ۲۰۲۶-۱۱-۰۹.
 *
 * - width/height واقعی فایل ⇒ مرورگر قبل از دانلود جای تصویر را رزرو می‌کند (بدون پرش صفحه / CLS). ابعاد طبیعی فایل‌اند،
 *   پس روی ظاهر اثری ندارند (CSS قالب — img-fluid/w-100/aspect-ratio — همچنان اندازه‌ی نمایش را تعیین می‌کند).
 * - تصویر اصلی بالای صفحه (LCP) ⇒ fetchpriority="high"؛ بقیه ⇒ loading="lazy". همه decoding="async".
 *
 * ابعاد با getimagesize خوانده و بر اساس مسیر + زمان تغییر فایل کش می‌شوند (فایل عوض شود ⇒ کلید تازه).
 */
class ImageAttrs
{
    /**
     * رشته‌ی ویژگی‌ها (با فاصله‌ی ابتدایی) برای یک مسیر نسبی دیسک public.
     *
     * @param  ?string  $path  مثل posts/x.jpg یا uploads/posts/x.jpg
     * @param  bool  $priority  تصویر اصلی بالای صفحه (LCP)
     * @return string
     */
    public static function for(?string $path, bool $priority = false): string
    {
        $attrs = $priority ? ' fetchpriority="high" decoding="async"' : ' loading="lazy" decoding="async"';
        [$w, $h] = self::size($path);

        return $attrs . ($w > 0 && $h > 0 ? ' width="' . $w . '" height="' . $h . '"' : '');
    }

    /**
     * فقط ` width="..." height="..."` ('' اگر ابعاد خوانده نشد).
     *
     * برای جاهایی که `loading`/`fetchpriority` را **نمی‌خواهیم** — مشخصاً لوگوی
     * سربرگ که بالای صفحه است و `lazy` کردنش به LCP ضربه می‌زند.
     */
    public static function dimensions(?string $path): string
    {
        [$w, $h] = self::size($path);

        return $w > 0 && $h > 0 ? ' width="' . $w . '" height="' . $h . '"' : '';
    }

    /**
     * مسیر نسبی دیسک public از هر شکلی که فراخوان‌ها می‌دهند، یا null.
     *
     * 🐛 ۲۰۲۶-۱۱-۱۵ — چرا این‌جاست: قبلاً size() فقط `/` ابتدایی را می‌گرفت، در حالی که
     * App\Support\ResponsiveImage نسخه‌ی کامل‌تری از همین منطق را جدا داشت (پیشوند
     * `storage/` و آدرس کامل همین سایت). دو پیاده‌سازی واگرا شدند و نتیجه‌اش این شد که
     * هر فراخوانی با `/storage/...` یا URL کامل، srcset می‌گرفت ولی width/height نه —
     * ۵٬۶۲۳ از ۱۹٬۶۳۲ تصویر سایت زنده (۲۹٪). حالا یک منبع واحد، تا دوباره واگرا نشوند.
     */
    public static function relativePath(?string $path): ?string
    {
        $rel = trim((string) $path);
        if ($rel === '' || str_starts_with($rel, 'data:')) {
            return null;
        }

        // آدرس کامل همین سایت ⇒ مسیر نسبی؛ دامنه‌ی دیگر ⇒ قابل‌استفاده نیست.
        //
        // 🐛 ۲۰۲۶-۱۱-۱۵ (خزش دوم): مقایسه قبلاً روی رشته‌ی کامل `asset('storage').'/'` بود و
        // به **طرح** حساس: محتوای ذخیره‌شده `https://…/storage/x.jpg` دارد ولی asset() روی
        // میزبانی که APP_URL آن http است `http://…` می‌دهد ⇒ پیشوند جور نمی‌شد و تصویر
        // بی‌صدا بدون ابعاد می‌ماند. ۱۱۸ تصویر سایت زنده دقیقاً از همین راه رد می‌شدند.
        // حالا فقط **میزبان** مقایسه می‌شود، نه طرح و نه پورت.
        if (preg_match('#^https?://#i', $rel)) {
            $host = parse_url($rel, PHP_URL_HOST);
            if ($host === null || strcasecmp((string) $host, (string) parse_url(asset('/'), PHP_URL_HOST)) !== 0) {
                return null;
            }
            $rel = (string) parse_url($rel, PHP_URL_PATH);
        }

        $rel = ltrim((string) preg_replace('#^/?storage/#', '', $rel), '/');

        return $rel === '' || str_contains($rel, '..') ? null : $rel;
    }

    /**
     * ابعاد طبیعی فایل [عرض، ارتفاع]؛ [0، 0] اگر فایل/تصویر نیست.
     *
     * @param  ?string  $path
     * @return array{0: int, 1: int}
     */
    public static function size(?string $path): array
    {
        $path = self::relativePath($path);
        if ($path === null) {
            return [0, 0];
        }
        $file = storage_path('app/public/' . $path);
        $mtime = @filemtime($file);
        if ($mtime === false) {
            return [0, 0];
        }

        return Cache::rememberForever('img_size_' . md5($path . '|' . $mtime), function () use ($file) {
            $info = @getimagesize($file);

            return $info ? [(int) $info[0], (int) $info[1]] : [0, 0];
        });
    }
}
