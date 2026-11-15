<?php

namespace App\Support;

/**
 * نام فارسی شبکه‌های اجتماعی برای `aria-label` پیوندهای آیکونی — ۲۰۲۶-۱۱-۱۵.
 *
 * ── مسئله‌ی واقعی اندازه‌گیری‌شده ───────────────────────────────────────────
 * اسکن دسترس‌پذیری روی ۵ صفحه‌ی سایت زنده (خانه، /seo-site، یک نوشته، /blog،
 * /contact-us) روی هر پنج صفحه همان ۷ پیوند را «بدون نام قابل‌تشخیص» گزارش کرد:
 * آیکون‌های شبکه‌های اجتماعی پاورقی. مارک‌آپشان فقط یک <i> آیکون بود، بدون متن و
 * بدون aria-label ⇒ صفحه‌خوان فقط «پیوند» می‌گفت و کاربر نابینا نمی‌فهمید کجا
 * می‌رود. axe این قاعده (link-name) را «serious» می‌داند و امتیاز Accessibility
 * سایت ۸۸ بود.
 *
 * ── چرا یک منبع واحد ───────────────────────────────────────────────────────
 * این نام‌ها در سه جای جدا لازم‌اند: ویجت «آیکون‌های اجتماعی» آرت‌منتور
 * (_render_functions)، المان «شبکه‌های اجتماعی» نوارهای سربرگ/پاورقی
 * (app/helpers.php) و آیکون‌های اشتراک‌گذاری نوشته (_share_icons.blade.php).
 * نگه‌داشتن سه نسخه‌ی جدا دقیقاً همان دسته‌باگی است که CLAUDE.md هشدارش را
 * می‌دهد («رندر PHP و JS جدا پیاده‌سازی شده‌اند…»)، پس یک منبع واحد.
 *
 * نام‌ها فارسی‌اند و عیناً از قرارداد موجود `App\Support\ShareIcons` گرفته شده‌اند
 * (فیسبوک، واتساپ، تلگرام، توییتر، لینکدین) تا سایت دو لحن نداشته باشد.
 */
class SocialLabels
{
    /** کلید پلتفرم ⇒ نام فارسی. */
    public const LABELS = [
        'instagram' => 'اینستاگرام',
        'telegram' => 'تلگرام',
        'whatsapp' => 'واتساپ',
        'twitter' => 'توییتر',
        'x' => 'توییتر',
        'facebook' => 'فیسبوک',
        'linkedin' => 'لینکدین',
        'youtube' => 'یوتیوب',
        'github' => 'گیت‌هاب',
        'pinterest' => 'پینترست',
        'reddit' => 'ردیت',
        'aparat' => 'آپارات',
        'soundcloud' => 'ساندکلاد',
        'spotify' => 'اسپاتیفای',
        'tiktok' => 'تیک‌تاک',
        'threads' => 'تردز',
        'discord' => 'دیسکورد',
        'rubika' => 'روبیکا',
        'eitaa' => 'ایتا',
        'bale' => 'بله',
    ];

    /** نامی که وقتی پلتفرم ناشناس است هم چیزی برای گفتن باشد. */
    public const FALLBACK = 'شبکه اجتماعی';

    /**
     * نام فارسی یک کلید پلتفرم ('instagram' ⇒ 'اینستاگرام').
     */
    public static function for(?string $platform): string
    {
        $key = strtolower(trim((string) $platform));

        return self::LABELS[$key] ?? self::FALLBACK;
    }

    /**
     * نام فارسی از روی کلاس آیکون Font Awesome.
     *
     * المان «شبکه‌های اجتماعی» نوارها کلید پلتفرم را ذخیره نمی‌کند، فقط کلاس آیکون
     * را (مثل `fa-brands fa-facebook-f`) — پس نام از همان بیرون کشیده می‌شود.
     * پسوندهای شکلی FA (`-f`، `-in`، `-p`، `-alien`، `x-twitter`) هم پوشش داده شده‌اند.
     */
    public static function forIcon(?string $iconClass): string
    {
        $cls = strtolower((string) $iconClass);
        foreach (self::LABELS as $key => $label) {
            // `fa-x-twitter` نباید با کلید 'x' روی هر کلاسی که حرف x دارد جفت شود
            if (preg_match('/\bfa-' . preg_quote($key, '/') . '(?:-[a-z]+)?\b/', $cls)) {
                return $label;
            }
        }

        return self::FALLBACK;
    }
}
