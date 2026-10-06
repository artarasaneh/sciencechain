<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «ابزارک‌های پاورقی» — جزء «ابزارک های پاورقی» در «سرعت و عملکرد ‹ اجزای
 * تأخیر رندر» (فوتر پیش‌فرض قالب bootstrap-classic، ستون‌های footer-col-*).
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_footer.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_footer_widgets_assets.blade.php
 *
 * برخلاف بقیه‌ی اجزا این محتوا مخفی نیست (تصمیم کاربر، ۲۰۲۶-۱۰-۰۶): وقتی
 * روشنه، ابزارک‌های هر ستون داخل <template class="bs-fw-tpl"> می‌مونن (نه DOM
 * زنده، نه دانلود تصاویر) و وقتی پاورقی به ۴۰۰px مونده به دید برسه یا با اولین
 * تعامل (هرکدوم زودتر) ساخته می‌شن. اگه پاورقی همون موقع لود در این محدوده
 * باشه، فوراً (پیش از نمایش) ساخته می‌شه ⇒ ساخت همیشه بیرون از دید ⇒ بدون CLS.
 * خودِ ستون‌ها (data-fw-col) بیرون template می‌مونن تا CSS عرض ستون‌ها و
 * پیش‌نمایش زنده‌ش دست‌نخورده بمونه.
 */
class FooterWidgets
{
    /** فاصله‌ی پیش از رسیدن به دید که ابزارک‌ها ساخته می‌شن (px) */
    public const MARGIN = 400;

    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ ابزارک های پاورقی».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_footer_widgets', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * تگ بازکننده‌ی template دور محتوای یک ستون (بدون تأخیر ⇒ رشته‌ی خالی).
     */
    public static function open(): string
    {
        return self::delayEnabled() ? '<template class="bs-fw-tpl">' : '';
    }

    /**
     * تگ بستن متناظر open().
     */
    public static function close(): string
    {
        return self::delayEnabled() ? '</template>' : '';
    }
}
