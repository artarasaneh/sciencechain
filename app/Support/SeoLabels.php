<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ برچسب‌های سئو و عنوان» — توضیحات/کلیدواژه‌ی پیش‌فرض سراسری (<meta> در <head>، فقط اگر صفحه خودش تگ نداده
 * باشد — markup همان چند خط در layouts/app.blade.php، چون PhpEngine خروجی هر partial را ltrim می‌کند و فاصله‌ی HTML
 * عوض می‌شد؛ RULES.md ۴.۱۰ ۷). سه دراپ‌داون تگ عنوان Honest Gap‌اند. طبق قانون ۴.۱۰
 * RULES.md از layouts/app.blade.php جدا شده (همون عبارت‌ها). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/seo-labels.blade.php
 */
class SeoLabels
{
    /**
     * سوییچ «متا تگ‌های سئو» (پیش‌فرض روشن).
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_seo_meta_tags_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * توضیحات کوتاه سراسری؛ '' وقتی خاموش یا خالی.
     */
    public static function description(): string
    {
        return self::enabled() ? trim((string) Setting::get('bootstrap_theme_seo_short_description', '')) : '';
    }

    /**
     * کلیدواژه‌ها با جداکننده‌ی کاما/کامای فارسی/خط‌جدید ⇒ «a, b, c»؛ '' وقتی خاموش یا خالی.
     */
    public static function keywords(): string
    {
        return self::enabled() ? implode(', ', array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) Setting::get('bootstrap_theme_seo_keywords', ''))))) : '';
    }
}
