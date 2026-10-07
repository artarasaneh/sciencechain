<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» (بوت‌استرپ کاستومایزر) — منطق رندر سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php
 *
 * افکت‌های شناور منو = کلاس‌های body (bs-mh-* / bs-md-* / bs-mi-* / bs-mo / bs-mbo — CSS در
 * frontend/partials/_header_extra_styles.blade.php)؛ «بنر سربرگ» = frontend/partials/_header_extra_banner.blade.php.
 */
class HeaderExtra
{
    /**
     * کلاس‌های body افکت‌های منو — همون ترتیب و همون جای قبلی رشته‌ی کلاس <body> لایوت.
     */
    public static function bodyClasses(): string
    {
        $hover = Setting::get('bootstrap_theme_menu_hover_effect', 'default');
        $dropdown = Setting::get('bootstrap_theme_menu_dropdown_effect', 'default');
        $inner = Setting::get('bootstrap_theme_menu_inner_effect', 'default');
        $opacity = filter_var(Setting::get('bootstrap_theme_menu_hover_opacity_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $overlay = filter_var(Setting::get('bootstrap_theme_menu_hover_bg_overlay_enabled', false), FILTER_VALIDATE_BOOLEAN);

        return ($hover !== 'default' ? ' bs-mh-' . $hover : '')
            . ($dropdown !== 'default' ? ' bs-md-' . $dropdown : '')
            . ($inner !== 'default' ? ' bs-mi-' . $inner : '')
            . ($opacity ? ' bs-mo' : '')
            . ($overlay ? ' bs-mbo' : '');
    }

    /**
     * «پیشخوان اضافی سربرگ» (تصمیم کاربر ۲۰۲۶-۱۰-۰۷: پنل کشویی با دکمه): محتوای برگه‌ی انتخابی، یا '' وقتی
     * «پیش‌فرض» / برگه منتشر نشده — frontend/partials/_header_extra_dashboard.blade.php.
     */
    public static function dashboardHtml(): string
    {
        return bs_pattern_html('header_extra_dashboard_select');
    }

    /**
     * «بنر سربرگ»: محتوای برگه‌ی انتخابی (bs_pattern_html) — اولویت با برگه، وگرنه متن ساده.
     */
    public static function bannerPage(): string
    {
        return bs_pattern_html('header_banner_select');
    }

    /**
     * «بنر سربرگ» ‹ «محتوا» (متن ساده، trim شده).
     */
    public static function bannerText(): string
    {
        return trim((string) Setting::get('bootstrap_theme_header_banner_content', ''));
    }

    /**
     * «بنر سربرگ» ‹ «آیکون» (کلاس آیکون، trim شده).
     */
    public static function bannerIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_header_banner_icon', ''));
    }

    /**
     * «بنر سربرگ» ‹ «همیشه نمایش داده شود؟» (بدون دکمه‌ی بستن).
     */
    public static function bannerAlways(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_header_banner_always_show', false), FILTER_VALIDATE_BOOLEAN);
    }
}
