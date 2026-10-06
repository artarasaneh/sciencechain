<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «تب‌های مخفی محصولات» — زبانه‌های غیرفعال صفحه‌ی محصول (`#bsTabsWrap`:
 * ارسال و بازگشت، راهنمای اندازه، برند، سوالات، و توضیحات وقتی اول نیست) — جزء
 * «تب های مخفی محصولات» در «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/vendor/shop/front/shop/show.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_product_tabs_assets.blade.php
 *
 * فقط زبانه‌هایی که تا کلیک مخفی‌ان (بدون CLS): وقتی روشنه، محتوای هر pane
 * غیرفعال داخل <template class="bs-pt-tpl"> (نه DOM زنده، نه تصاویر لوگوی برند و
 * ...) تا اولین تعامل یا قبل از نمایش همون زبانه (show.bs.tab — مثلاً باز شدن
 * خودکار «سوالات» با #bsTabFaq بعد از ثبت پرسش). زبانه‌ی فعال اول همیشه زنده.
 * خودِ div هر pane زنده می‌مونه (آینه‌ی پیش‌نمایش shop_single روی data-*های pane).
 * ⚠️ مثل مگامنو: محتوای زبانه‌های مخفی تا تعامل در HTML زنده نیست (پیش‌فرض خاموش).
 */
class ProductTabs
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ تب های مخفی محصولات».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_hidden_product_tabs', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * تگ بازکننده‌ی template برای محتوای یک pane (فعال یا بدون تأخیر ⇒ رشته‌ی خالی).
     *
     * @param  bool  $active  همون زبانه‌ای که موقع لود نمایش داده می‌شه
     */
    public static function open(bool $active): string
    {
        return ! $active && self::delayEnabled() ? '<template class="bs-pt-tpl">' : '';
    }

    /**
     * تگ بستن متناظر open().
     */
    public static function close(bool $active): string
    {
        return ! $active && self::delayEnabled() ? '</template>' : '';
    }
}
