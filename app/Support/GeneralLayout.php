<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ طرح‌بندی» — مقادیر رندر سایت (کلاس‌های body، متغیر --bsc-site-width، viewport). طبق قانون ۴.۱۰ RULES.md
 * از layouts/app.blade.php جدا شده (همون عبارت‌های قبلی، بدون تغییر رفتار). «نوار کناری» (۲۰۲۶-۱۰-۱۵) = مقدار
 * گزینه‌ی «~ پیش‌فرض ~» نوار کناری وبلاگ/نوشته/جستجو/پروژه‌ها (resolveSidebar). «عرض موبایل/تبلت» حذف شدند
 * (breakpointهای بوت‌استرپ کامپایل‌شده‌اند؛ media query متغیر CSS نمی‌پذیرد)؛ «جعبه‌ای با حاشیه» = «جعبه‌ای».
 * نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php
 */
class GeneralLayout
{
    /** گزینه‌های «نوار کناری» عمومی (همان کلیدهای نوار کناری بخش‌ها). */
    public const SIDEBARS = ['none', 'full-width', 'centered', 'right', 'left', 'both'];

    /**
     * یکی از grid / full-width / boxed (کلاس body: layout-{mode}). «جعبه‌ای با حاشیه»ی قدیمی (همیشه عیناً
     * «جعبه‌ای» بود، ۲۰۲۶-۱۰-۱۵ حذف شد) ⇒ boxed.
     */
    public static function mode(): string
    {
        $mode = (string) Setting::get('bootstrap_theme_layout_mode', 'full-width');

        return $mode === 'boxed-bordered' ? 'boxed' : $mode;
    }

    /**
     * «نوار کناری» عمومی؛ نامعتبر/ذخیره‌نشده ⇒ none (همان رفتار قبلی «~ پیش‌فرض ~» بخش‌ها).
     */
    public static function sidebar(): string
    {
        $sb = (string) Setting::get('bootstrap_theme_sidebar_layout', 'none');

        return in_array($sb, self::SIDEBARS, true) ? $sb : 'none';
    }

    /**
     * «~ پیش‌فرض ~» نوار کناری یک بخش ⇒ نوار کناری عمومی؛ بقیه بدون تغییر.
     */
    public static function resolveSidebar(string $opt): string
    {
        return $opt === 'default' ? self::sidebar() : $opt;
    }

    /**
     * عرض سایت (px)، محدود به ۳۲۰..۳۰۰۰؛ پیش‌فرض ۱۱۴۰.
     */
    public static function siteWidth(): int
    {
        $raw = Setting::get('bootstrap_theme_site_width', null);

        return is_numeric($raw) ? max(320, min(3000, (int) $raw)) : 1140;
    }

    /**
     * عرض فقط وقتی ذخیره شده باشد اعمال می‌شود (کلاس bsc-site-width).
     */
    public static function siteWidthOn(): bool
    {
        return is_numeric(Setting::get('bootstrap_theme_site_width', null));
    }

    /**
     * «نوار کناری چسبان» (کلاس bsc-sticky-sidebar).
     */
    public static function stickySidebar(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_sticky_sidebar', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «غیرفعال‌سازی واکنشگرا» (کلاس bsc-no-responsive + viewport با عرض ثابت).
     */
    public static function noResponsive(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_disable_responsive', false), FILTER_VALIDATE_BOOLEAN);
    }
}
