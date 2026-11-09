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
     * ابعاد طبیعی فایل [عرض، ارتفاع]؛ [0، 0] اگر فایل/تصویر نیست.
     *
     * @param  ?string  $path
     * @return array{0: int, 1: int}
     */
    public static function size(?string $path): array
    {
        $path = ltrim(trim((string) $path), '/');
        if ($path === '' || str_contains($path, '..')) {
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
