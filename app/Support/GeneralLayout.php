<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ طرح‌بندی» — مقادیر رندر سایت (کلاس‌های body، متغیر --bsc-site-width، viewport). طبق قانون ۴.۱۰ RULES.md
 * از layouts/app.blade.php جدا شده (همون عبارت‌های قبلی، بدون تغییر رفتار). «نوار کناری»/«عرض موبایل»/«عرض تبلت»
 * Honest Gap‌اند (رندر ندارند). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php
 */
class GeneralLayout
{
    /**
     * یکی از grid / full-width / boxed / boxed-bordered (کلاس body: layout-{mode}).
     */
    public static function mode(): string
    {
        return (string) Setting::get('bootstrap_theme_layout_mode', 'full-width');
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
