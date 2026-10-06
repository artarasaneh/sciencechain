<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ «سربرگ چسبان / چسبان هوشمند / چسبان دلخواه» —
 * سربرگ چسبان دلخواهِ جدا (تصمیم کاربر ۲۰۲۶-۱۰-۰۶): با روشن‌بودن «سربرگ چسبان»،
 * محتوای صفحه‌ی «چسبان دلخواه» یک سربرگ ثابت جدا بالای صفحه‌ست که بعد از اسکرول
 * از زیر هدر اصلی ظاهر می‌شه و جای هدر اصلی رو می‌گیره؛ «چسبان هوشمند» = با اسکرول
 * به پائین پنهان، با اسکرول به بالا ظاهر. بدون صفحه‌ی انتخاب‌شده هیچ کاری نمی‌کنه.
 * مستقل از صفحه‌ی «سربرگ ‹ سربرگ (چسبان)» (sticky_page_*) که دست‌نخورده‌ست.
 *
 * فهرست همه‌ی فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-pattern.blade.php
 * رندر/رفتار سایت: frontend/partials/_header_custom_sticky.blade.php قالب.
 */
class HeaderCustomSticky
{
    /**
     * سوییچ «سربرگ چسبان».
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_header_sticky_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * سوییچ «چسبان هوشمند».
     */
    public static function smart(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_header_sticky_smart', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * محتوای صفحه‌ی «چسبان دلخواه» (منتشرشده)، یا '' وقتی سوییچ خاموشه یا صفحه‌ای
     * انتخاب نشده — همون bs_pattern_html() الگوهای سربرگ/پاورقی.
     */
    public static function html(): string
    {
        return self::enabled() ? bs_pattern_html('header_sticky_custom_select') : '';
    }
}
