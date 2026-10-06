<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «پنل مخفی سربرگ» — پنل کشویی المان «محتوای کشویی» سربرگ‌ساز (محتوای کامل یک
 * برگه‌ی منتشرشده، مخفی تا کلیک) — جزء «پنل مخفی سربرگ» در «سرعت و عملکرد ‹
 * اجزای تأخیر رندر» (انتخاب کاربر، ۲۰۲۶-۱۰-۰۶).
 *
 * مصرف‌کننده: bs_render_topbar_element() (نوع dropdown-content) در app/helpers.php.
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_header_hidden_panel_assets.blade.php
 *
 * وقتی روشنه، محتوای برگه داخل <template class="bs-hp-tpl"> می‌مونه (inert:
 * نه DOM زنده، نه بارگذاری تصاویرش) و با اولین تعامل (هسته‌ی مشترک) یا قبل از
 * باز شدن همون کشویی (show.bs.dropdown) ساخته می‌شه. پنل تا کلیک مخفیه ⇒ بدون CLS.
 *
 * آینه‌ی JS (bscRenderTopbarElement) عمداً تأخیر نمی‌گیره: محتوای برگه رو
 * async با fetch در یک slot با `data-bsc-page` پر می‌کنه که داخل template پیدا
 * نمی‌شد؛ و آینه فقط در آیفریم پیش‌نمایش کاستومایزر اجرا می‌شه که هسته‌ی
 * مشترک اونجا از اول «تعامل‌شده» حسابش می‌کنه ⇒ نتیجه‌ی عملی یکسان.
 */
class HeaderHiddenPanel
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ پنل مخفی سربرگ».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_header_hidden_panel', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * محتوای داخل `dropdown-menu` پنل (با تأخیر ⇒ داخل template).
     *
     * @param  string  $content  HTML محتوای برگه‌ی انتخاب‌شده
     */
    public static function content(string $content): string
    {
        return self::delayEnabled() ? '<template class="bs-hp-tpl">' . $content . '</template>' : $content;
    }
}
