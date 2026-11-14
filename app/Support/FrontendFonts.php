<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;

/**
 * فونت‌های فرانت‌اند — بهینه‌سازی مسیر بحرانی رندر (۲۰۲۶-۱۱-۱۴).
 *
 * دو کار جدا:
 *
 * ۱. preload فونت پیش‌فرض سایت (Vazirmatn، زیرمجموعه‌ی arabic، وزن ۴۰۰ و ۷۰۰).
 *    اندازه‌گیری واقعی روی artarasaneh.com نشان داد این دو فایل تا بعد از
 *    دانلود و پارس شدن CSS باندل frontend کشف نمی‌شدند، یعنی یک رفت‌وبرگشت
 *    کامل شبکه بعد از استایل‌شیت — که مستقیم روی FCP و LCP متن می‌نشیند.
 *    preload آن‌ها را هم‌زمان با خودِ CSS شروع می‌کند.
 *    عمداً فقط زیرمجموعه‌ی arabic (نه latin) و فقط ۴۰۰/۷۰۰: سایت فارسی است و
 *    unicode-range خودش بقیه را وقت نیاز می‌آورد؛ preload چیزی که لازم نشود
 *    هزینه‌ی خالص است و مرورگر هم در کنسول هشدار می‌دهد.
 *
 * ۲. آدرس استایل‌شیت فونت‌های اختیاری ویجت‌ها (resources/css/frontend-fonts.css)
 *    برای لود غیرمسدودکننده در قالب.
 *
 * هر دو متد با manifest نساخته/ناقص '' برمی‌گردانند (نه استثنا) — تا یک
 * محیط بدون `npm run build` صفحه‌ی سفید ندهد.
 */
class FrontendFonts
{
    /** زیرمجموعه/وزن‌هایی که واقعاً روی متن سایت می‌نشینند. */
    private const PRELOAD = [
        'node_modules/@fontsource/vazirmatn/files/vazirmatn-arabic-400-normal.woff2',
        'node_modules/@fontsource/vazirmatn/files/vazirmatn-arabic-700-normal.woff2',
    ];

    /** ورودی Vite فونت‌های اختیاری «انتخاب فونت» ویجت‌ها. */
    private const OPTIONAL_ENTRY = 'resources/css/frontend-fonts.css';

    /**
     * تگ‌های <link rel="preload"> فونت پیش‌فرض سایت ('' وقتی manifest نیست).
     */
    public static function preloadTags(): string
    {
        $out = '';
        foreach (self::PRELOAD as $file) {
            $url = self::url($file);
            if ($url !== '') {
                $out .= '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . e($url) . '">';
            }
        }

        return $out;
    }

    /**
     * آدرس استایل‌شیت فونت‌های اختیاری ویجت‌ها ('' وقتی manifest نیست).
     */
    public static function optionalCssUrl(): string
    {
        return self::url(self::OPTIONAL_ENTRY);
    }

    /**
     * آدرس یک ورودی/فایل manifest، یا '' اگر build نشده باشد.
     */
    private static function url(string $path): string
    {
        try {
            return (string) Vite::asset($path);
        } catch (\Throwable) {
            return '';
        }
    }
}
