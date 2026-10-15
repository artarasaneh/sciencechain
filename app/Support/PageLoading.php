<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ بارگذاری صفحه» — پوشش تمام‌صفحه‌ی #bscPageLoading. طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده
 * (markup: frontend/partials/_page_loading.blade.php، CSS: _page_loading_styles، پیش‌نمایش: _page_loading_preview).
 * نوع «کل دلخواه» Honest Gap است (هیچ محتوایی رندر نمی‌شود). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php
 */
class PageLoading
{
    /**
     * سوییچ اصلی.
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_page_loading_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * افکت خروج (کلاس bsc-pl-{effect}).
     */
    public static function effect(): string
    {
        return (string) Setting::get('bootstrap_theme_page_loading_effect', 'fade');
    }

    /**
     * image / percentage / custom.
     */
    public static function type(): string
    {
        return (string) Setting::get('bootstrap_theme_page_loading_type', 'image');
    }

    /**
     * آدرس/دیتا-URI تصویر؛ '' ⇒ اسپینر پیش‌فرض.
     */
    public static function image(): string
    {
        return (string) Setting::get('bootstrap_theme_page_loading_image', '');
    }
}
