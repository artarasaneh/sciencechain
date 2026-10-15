<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ رنگ‌ها و طرح‌ها» — رنگ پایه/دوم (متغیرهای --bs-primary/--bs-secondary) و حالت تیره (data-bs-theme).
 * طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (همون عبارت‌ها). کاشی‌های GSE این صفحه از موتور مشترک
 * $bsGseSelectors/bs_global_style_css() می‌آیند (مشترک چندبخشی — این‌جا نه). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-colors.blade.php
 */
class GeneralColors
{
    /**
     * رنگ پایه (hex).
     */
    public static function primary(): string
    {
        return (string) Setting::get('bootstrap_theme_primary_color', '#0d6efd');
    }

    /**
     * رنگ دوم (hex).
     */
    public static function secondary(): string
    {
        return (string) Setting::get('bootstrap_theme_secondary_color', '#6c757d');
    }

    /**
     * حالت تیره‌ی سراسری.
     */
    public static function darkMode(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_dark_mode', false), FILTER_VALIDATE_BOOLEAN);
    }
}
