<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «بخش نظرات پست‌ها» — بخش «دیدگاه‌ها»ی صفحه‌ی تک‌نوشته (`.bs-bsg-comments`،
 * فهرست دیدگاه‌ها + آواتارها + فرم) — جزء «بخش نظرات پست‌ها» در «سرعت و
 * عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_post_comments_assets.blade.php
 *
 * محتوای دیدنی پایین صفحه ⇒ همون رفتار «ابزارک‌های پاورقی» (تصمیم کاربر،
 * ۲۰۲۶-۱۰-۰۶): وقتی روشنه، محتوای بخش داخل <template class="bs-cm-tpl"> (نه DOM
 * زنده، نه دانلود آواتارها) و با نزدیک شدن به دید یا اولین تعامل ساخته می‌شه
 * (bsOnNearViewport) ⇒ بدون CLS. خودِ `.bs-bsg-comments` زنده می‌مونه (کاشی
 * GSE + مداد ویرایش). استثنا: وقتی فرم دیدگاه همین الان با خطای اعتبارسنجی
 * برگشته، بدون تأخیر — پیام خطا باید فوراً دیده بشه.
 */
class PostComments
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ بخش نظرات پست‌ها».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_post_comments', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * تأخیر برای همین درخواست؟ (روشن و بدون خطای اعتبارسنجی برگشتی)
     */
    public static function deferred(): bool
    {
        return self::delayEnabled() && ! session()->has('errors');
    }

    /**
     * تگ بازکننده‌ی template دور محتوای بخش (بدون تأخیر ⇒ رشته‌ی خالی).
     */
    public static function open(): string
    {
        return self::deferred() ? '<template class="bs-cm-tpl">' : '';
    }

    /**
     * تگ بستن متناظر open().
     */
    public static function close(): string
    {
        return self::deferred() ? '</template>' : '';
    }
}
