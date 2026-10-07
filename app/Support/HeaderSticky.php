<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (چسبان)» (بوت‌استرپ کاستومایزر) — کلاس‌های <body> سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php
 *
 * «نوع» تنظیم‌نشده (null) = «سربرگ اصلی چسبان» (main-sticky) — پیش‌فرض پنل هم همینه. سه کلاس در سه جای جدای
 * رشته‌ی کلاس <body> لایوت چاپ می‌شن (bsc-st-bot کنار bsc-st-top) (همون جاهای قبلی، تا HTML بایت‌به‌بایت یکسان بمونه).
 * آینه‌ی JS همین منطق: frontend/partials/_header_sticky_preview.blade.php.
 */
class HeaderSticky
{
    /**
     * مقدار «نوع» (bootstrap_theme_sticky_page_type)؛ null یعنی هرگز ذخیره نشده.
     */
    public static function type(): ?string
    {
        return Setting::get('bootstrap_theme_sticky_page_type', null);
    }

    /**
     * سربرگ اصلی چسبانه؟
     */
    public static function main(): bool
    {
        $type = self::type();
        return $type === null || in_array($type, ['main-sticky', 'all-headers', 'topbar-plus-main', 'bottombar-plus-main', 'custom'], true);
    }

    /**
     * نوار بالا چسبانه؟
     */
    public static function top(): bool
    {
        return in_array(self::type(), ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'], true);
    }

    /**
     * نوار پائین سربرگ (نوار 'bottombar' موتور مشترک) چسبانه؟
     */
    public static function bot(): bool
    {
        return in_array(self::type(), ['bottombar-sticky', 'all-headers', 'bottombar-plus-main', 'topbar-plus-bottombar'], true);
    }

    /**
     * «چسبان هوشمند» روشنه؟ (فقط وقتی چیزی چسبان باشه اثر داره — smartClass()).
     */
    public static function smart(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_sticky_page_smart_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * ' bsc-st-main' یا ''.
     */
    public static function mainClass(): string
    {
        return self::main() ? ' bsc-st-main' : '';
    }

    /**
     * ' bsc-st-top' یا ''.
     */
    public static function topClass(): string
    {
        return self::top() ? ' bsc-st-top' : '';
    }

    /**
     * ' bsc-st-bot' یا ''.
     */
    public static function botClass(): string
    {
        return self::bot() ? ' bsc-st-bot' : '';
    }

    /**
     * ' bsc-st-smart' یا ''.
     */
    public static function smartClass(): string
    {
        return (self::smart() && (self::main() || self::top() || self::bot())) ? ' bsc-st-smart' : '';
    }
}
