<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «ناوبری ثابت موبایل» — نوار ثابت پایین صفحه‌ی موبایل («سربرگ ‹ ثابت (ناوبری
 * موبایل)»، `#bsMobNav`، فقط زیر lg) — جزء «ناوبری ثابت موبایل» در «سرعت و
 * عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_mobile_nav.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_mobile_nav_assets.blade.php
 *
 * نوار روی موبایل همیشه-دیده‌شده و ضروریه، روی دسکتاپ با CSS مخفی (d-lg-none)
 * ⇒ وقتی روشنه (تصمیم ۲۰۲۶-۱۰-۰۶): محتوای نوار داخل <template class="bs-mn-tpl">؛
 * روی صفحه‌ی موبایل (<992px) فوراً پیش از نمایش ساخته می‌شه (کاربر موبایل هیچ
 * فرقی نمی‌بینه، بدون CLS)، روی دسکتاپ هرگز (نه DOM، نه تصاویر آیکون‌ها) مگه
 * پنجره به عرض موبایل کوچیک بشه. منوی داخلی «گسترش» (مخفی تا کلیک) جدا داخل
 * <template class="bs-mn-inner-tpl"> تا اولین تعامل.
 * خودِ <nav> زنده می‌مونه (hidden/کلاس‌ها و آینه‌ی پیش‌نمایش mobile_nav دست‌نخورده).
 */
class MobileStickyNav
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ ناوبری ثابت موبایل».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_mobile_sticky_nav', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * تگ بازکننده‌ی template دور محتوای نوار (بدون تأخیر ⇒ رشته‌ی خالی).
     */
    public static function open(): string
    {
        return self::delayEnabled() ? '<template class="bs-mn-tpl">' : '';
    }

    /**
     * تگ بازکننده‌ی template دور لینک‌های منوی داخلی «گسترش».
     */
    public static function innerOpen(): string
    {
        return self::delayEnabled() ? '<template class="bs-mn-inner-tpl">' : '';
    }

    /**
     * تگ بستن متناظر open()/innerOpen().
     */
    public static function close(): string
    {
        return self::delayEnabled() ? '</template>' : '';
    }
}
