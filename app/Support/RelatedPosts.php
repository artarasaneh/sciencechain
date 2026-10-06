<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «بخش پست‌های مرتبط» — بخش «نوشته‌های مرتبط» صفحه‌ی تک‌نوشته (`#bsSgRelated`،
 * کارت‌ها + تصاویر شاخص) — جزء «بخش پست‌های مرتبط» در «سرعت و عملکرد ‹ اجزای
 * تأخیر رندر». فقط نوشته‌های وبلاگ (برچسب گزینه)؛ «پروژه‌های مرتبط» و «محصولات
 * مرتبط» عمداً نه.
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_related_posts_assets.blade.php
 *
 * محتوای دیدنی پایین صفحه ⇒ همون رفتار «ابزارک‌های پاورقی» (تصمیم کاربر،
 * ۲۰۲۶-۱۰-۰۶): وقتی روشنه، عنوان و کارت‌ها داخل <template class="bs-rp-tpl"> (نه
 * DOM زنده، نه دانلود تصاویر) و با نزدیک شدن به دید یا اولین تعامل ساخته
 * می‌شن (bsOnNearViewport) ⇒ بدون CLS. خودِ `#bsSgRelated` زنده می‌مونه
 * (نمایش/پنهان «ستون‌های مرتبط» + مداد ویرایش).
 */
class RelatedPosts
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ بخش پست‌های مرتبط».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_related_posts', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * تگ بازکننده‌ی template دور محتوای بخش (بدون تأخیر ⇒ رشته‌ی خالی).
     */
    public static function open(): string
    {
        return self::delayEnabled() ? '<template class="bs-rp-tpl">' : '';
    }

    /**
     * تگ بستن متناظر open().
     */
    public static function close(): string
    {
        return self::delayEnabled() ? '</template>' : '';
    }
}
