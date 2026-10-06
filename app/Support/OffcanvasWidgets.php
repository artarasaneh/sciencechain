<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\WidgetManager;

/**
 * «ابزارک‌های بوم خاموش» — ابزارک‌های ناحیه‌ی `offcanvas` (پنل «ابزارک‌ها»ی
 * کاستومایزر) داخل پنل المان «نوار کناری بوم خاموش» (سربرگ‌ساز)، زیر منو.
 * منبع واحد رندر PHP، به‌علاوه‌ی جزء «ابزارک‌های بوم خاموش» در «سرعت و
 * عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: bs_render_topbar_element() (نوع offcanvas-sidebar) در app/helpers.php.
 * آینه‌ی JS (پیش‌نمایش زنده‌ی المان): bsOffcanvasWidgetsHtml() در
 * resources/themes/bootstrap-classic/views/frontend/partials/_offcanvas_widgets_assets.blade.php
 * — چون ابزارک‌ها فقط سمت سرور رندر می‌شن، آینه همون innerHtml() رو از
 * BSC_OC_WIDGETS_HTML برمی‌داره (خروجی هر دو یکسان).
 *
 * تأخیر رندر: پنل بوم خاموش تا کلیک کاربر مخفیه (مثل مگامنو، بدون CLS) ⇒
 * وقتی روشنه، ابزارک‌ها داخل <template class="bs-oc-tpl"> می‌مونن و با اولین
 * تعامل (هسته‌ی مشترک) یا قبل از باز شدن پنل (show.bs.offcanvas) ساخته می‌شن.
 */
class OffcanvasWidgets
{
    public const ZONE = 'offcanvas';

    /** رندر یک‌باره در هر درخواست (المان‌های متعدد + متغیر آینه‌ی JS) */
    private static ?string $innerCache = null;

    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ ابزارک‌های بوم خاموش».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_offcanvas_widgets', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * HTML خام ابزارک‌های فعال ناحیه (رشته‌ی خالی وقتی ابزارکی نیست).
     */
    public static function innerHtml(): string
    {
        return self::$innerCache ??= app(WidgetManager::class)->render(self::ZONE);
    }

    /**
     * بلوک ابزارک‌ها برای داخل `offcanvas-body` (یا رشته‌ی خالی).
     */
    public static function render(): string
    {
        $inner = self::innerHtml();
        if ($inner === '') {
            return '';
        }
        $body = self::delayEnabled() ? '<template class="bs-oc-tpl">' . $inner . '</template>' : $inner;

        return '<div class="bsc-oc-widgets">' . $body . '</div>';
    }

    /**
     * فقط برای تست‌ها: پاک کردن کش درون‌درخواستی.
     */
    public static function flush(): void
    {
        self::$innerCache = null;
    }
}
