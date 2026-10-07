<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ «سربرگ چسبان / چسبان هوشمند / چسبان دلخواه» —
 * سربرگ چسبان دلخواهِ جدا (تصمیم کاربر ۲۰۲۶-۱۰-۰۶): با روشن‌بودن «سربرگ چسبان»،
 * محتوای صفحه‌ی «چسبان دلخواه» یک سربرگ ثابت جدا بالای صفحه‌ست که بعد از اسکرول
 * از زیر هدر اصلی ظاهر می‌شه و جای هدر اصلی رو می‌گیره؛ «چسبان هوشمند» = با اسکرول
 * به پائین پنهان، با اسکرول به بالا ظاهر. بدون صفحه‌ی انتخاب‌شده هیچ کاری نمی‌کنه.
 * گزینه‌ی «ساخت سربرگ چسبان دلخواه» صفحه‌ی «سربرگ ‹ سربرگ (چسبان)» (sticky_page_type=custom،
 * تصمیم کاربر ۲۰۲۶-۱۰-۰۷) هم همین موتور رو با همون برگه‌ی انتخاب‌شده روشن می‌کنه؛ «چسبان هوشمند»
 * اون صفحه هم در این حالت اعمال می‌شه (App\Support\HeaderSticky).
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
        return filter_var(Setting::get('bootstrap_theme_header_sticky_enabled', false), FILTER_VALIDATE_BOOLEAN)
            || HeaderSticky::custom();
    }

    /**
     * سوییچ «چسبان هوشمند».
     */
    public static function smart(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_header_sticky_smart', false), FILTER_VALIDATE_BOOLEAN)
            || (HeaderSticky::custom() && HeaderSticky::smart());
    }

    /**
     * سه فیلد خامِ «سربرگ چسبان» خودِ «الگوی دلخواه» (بدون اثر صفحه‌ی «سربرگ (چسبان)») — وضعیت اولیه‌ی
     * پیش‌نمایش زنده (BSC_CS_PATTERN در frontend/partials/_header_custom_sticky_preview.blade.php).
     *
     * @return array{enabled: bool, smart: bool, select: string}
     */
    public static function patternPreviewState(): array
    {
        return [
            'enabled' => filter_var(Setting::get('bootstrap_theme_header_sticky_enabled', false), FILTER_VALIDATE_BOOLEAN),
            'smart' => filter_var(Setting::get('bootstrap_theme_header_sticky_smart', false), FILTER_VALIDATE_BOOLEAN),
            'select' => (string) Setting::get('bootstrap_theme_header_sticky_custom_select', ''),
        ];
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
