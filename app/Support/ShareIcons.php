<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ آیکون‌های اشتراک‌گذاری» — نوار اشتراک‌گذاری نوشته/محصول/برگه/پروژه (markup: frontend/partials/_share_icons.blade.php،
 * CSS: _share_icons_styles، پیش‌نمایش: _share_icons_preview). طبق قانون ۴.۱۰ RULES.md منطق از partial به این کلاس آمد
 * (همون عبارت‌ها). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/share-icons.blade.php
 */
class ShareIcons
{
    /**
     * انواع پستی که نوار را نشان می‌دهند.
     *
     * @return array<int, string>
     */
    public static function types(): array
    {
        $types = json_decode((string) Setting::get('bootstrap_theme_share_post_types', ''), true);

        return is_array($types) ? $types : ['post', 'product', 'portfolio'];
    }

    /**
     * آیکون‌های فعال به ترتیب.
     *
     * @return array<int, string>
     */
    public static function icons(): array
    {
        $icons = json_decode((string) Setting::get('bootstrap_theme_share_icons_enabled', ''), true);

        return is_array($icons) ? $icons : ['facebook', 'pinterest', 'whatsapp', 'email'];
    }

    /**
     * حالت رنگ (کلاس bs-share-mode-{mode}).
     */
    public static function colorMode(): string
    {
        return (string) Setting::get('bootstrap_theme_share_color_mode', 'primary-bg');
    }

    /**
     * عنوان بالای آیکون‌ها؛ '' ⇒ بدون عنوان.
     */
    public static function title(): string
    {
        return trim((string) Setting::get('bootstrap_theme_share_title', ''));
    }

    /**
     * «عنوان درون خطی».
     */
    public static function inlineTitle(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_share_inline_title_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * کلید ⇒ [کلاس آیکون، آدرس اشتراک، رنگ برند، عنوان].
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function map(string $pageUrl, string $pageTitle): array
    {
        $bsShUrl = urlencode($pageUrl);
        $bsShTt = urlencode($pageTitle);

        return [
            'facebook' => ['fa-brands fa-facebook-f', 'https://www.facebook.com/sharer/sharer.php?u=' . $bsShUrl, '#1877f2', 'فیسبوک'],
            'pinterest' => ['fa-brands fa-pinterest-p', 'https://pinterest.com/pin/create/button/?url=' . $bsShUrl . '&description=' . $bsShTt, '#e60023', 'پینترست'],
            'whatsapp' => ['fa-brands fa-whatsapp', 'https://wa.me/?text=' . $bsShTt . '%20' . $bsShUrl, '#25d366', 'واتساپ'],
            'telegram' => ['fa-brands fa-telegram', 'https://t.me/share/url?url=' . $bsShUrl . '&text=' . $bsShTt, '#26a5e4', 'تلگرام'],
            'twitter' => ['fa-brands fa-x-twitter', 'https://twitter.com/intent/tweet?url=' . $bsShUrl . '&text=' . $bsShTt, '#000000', 'توییتر'],
            'reddit' => ['fa-brands fa-reddit-alien', 'https://www.reddit.com/submit?url=' . $bsShUrl . '&title=' . $bsShTt, '#ff4500', 'ردیت'],
            'linkedin' => ['fa-brands fa-linkedin-in', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $bsShUrl, '#0a66c2', 'لینکدین'],
            'email' => ['fa-regular fa-envelope', 'mailto:?subject=' . $bsShTt . '&body=' . $bsShUrl, '#6c757d', 'ایمیل'],
            // «چاپ»/«کپی لینک» با اسکریپت partial (نه لینک): قبلاً `javascript:window.print()` و `#`
            // با target=_blank بودند ⇒ به‌جای چاپ/کپی یک زبانه‌ی تازه باز می‌شد (🐛 audit «عمومی» ۲۰۲۶-۱۰-۱۵)
            'print' => ['fa-solid fa-print', '#', '#6c757d', 'چاپ'],
            'shortlink' => ['fa-solid fa-link', '#', '#6c757d', 'کپی لینک'],
            // پنجره‌ی اشتراک خودِ گوشی (اینستاگرام/تیک‌تاک/واتساپ/ایتا… داخلش) — فقط جایی که navigator.share هست نمایش داده می‌شود
            'device' => ['fa-solid fa-share-nodes', '#', '#6c757d', 'اشتراک‌گذاری'],
        ];
    }
}
