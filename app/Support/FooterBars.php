<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «نوارهای بالا و پایین پاورقی» — نوارهای المان «پاورقی ‹ نوار بالا/پایین»
 * (سربرگ‌ساز، zonePrefix `foottop`/`footbtm`) — جزء «نوارهای بالا و پایین
 * پاورقی» در «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_footer.blade.php
 * فرانت: resources/themes/bootstrap-classic/views/frontend/partials/_footer_bars_assets.blade.php
 *
 * محتوای دیدنی پایین صفحه‌ست ⇒ همون رفتار «ابزارک‌های پاورقی» (تصمیم کاربر،
 * ۲۰۲۶-۱۰-۰۶): وقتی روشنه، محتوای هر ناحیه داخل <template class="bs-fb-tpl">
 * می‌مونه و با نزدیک شدن نوار به دید یا اولین تعامل ساخته می‌شه
 * (bsOnNearViewport هسته‌ی مشترک) ⇒ بدون CLS. خودِ نوار و ناحیه‌ها زنده می‌مونن
 * (کلاس‌ها/سلکتورهای GSE و پیش‌نمایش زنده‌ی bscEnsureBarZone دست‌نخورده).
 * المان‌های داخل نوار که خودشون جزء تأخیری دارن (مگامنو، شعار لوگو، ...) بعد
 * از ساخت با bsDelayRefresh() دوباره پردازش می‌شن.
 */
class FooterBars
{
    /** partial ساخت (فقط در مسیر ویوهای تم bootstrap-classic) */
    private const ASSETS = 'frontend.partials._footer_bars_assets';

    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ نوارهای بالا و پایین پاورقی».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_footer_bars', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * حالت رنگی Bootstrap نوارهای بالا و پائین پاورقی: 'light' روی پس‌زمینه‌ی روشن پاورقی، وگرنه 'dark'.
     */
    public static function theme(): string
    {
        return bs_is_light_color((string) Setting::get('bootstrap_theme_footer_bg_color', '#212529')) ? 'light' : 'dark';
    }

    /**
     * نوار (یا رشته‌ی خالی) + در حالت تأخیر، اسکریپت ساختش درست بعد از خودِ نوار.
     *
     * @param  string  $settingBase  footer_top / footer_bottom
     * @param  string  $zonePrefix  foottop / footbtm
     */
    public static function render(string $settingBase, string $zonePrefix): string
    {
        // بدون partial ساخت (مثلاً تم دیگه‌ای فعاله) template هرگز باز نمی‌شد ⇒ بدون تأخیر
        $delay = self::delayEnabled() && view()->exists(self::ASSETS);
        $bar = bs_render_bar($settingBase, $zonePrefix, $delay);
        if ($bar !== '' && in_array($zonePrefix, ['foottop', 'footbtm'], true)) {
            // (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) نوارهای بالا و پائین پاورقی همرنگ پاورقی: پس‌زمینه با CSS `:where(.bsc-bar-foottop)` لایوت،
            // رنگ متن/لینک/منوی کشویی با حالت رنگی خودِ Bootstrap بر اساس روشنایی پس‌زمینه‌ی پاورقی (همون معیار
            // .bs-footer-light). آینه‌ی JS: bscEnsureBarZone (BSC_FOOTER_THEME) در layouts/app.blade.php.
            $bar = preg_replace('/data-bsc-bar="' . $zonePrefix . '"/', 'data-bsc-bar="' . $zonePrefix . '" data-bs-theme="' . self::theme() . '"', $bar, 1);
        }
        if ($bar === '' || ! $delay || ! str_contains($bar, 'bs-fb-tpl')) {
            return $bar;
        }

        return $bar . view(self::ASSETS, ['bsFbPrefix' => $zonePrefix])->render();
    }
}
