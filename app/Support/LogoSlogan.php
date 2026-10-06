<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «شعار لوگو» (فیلد «شعار لوگو» در المان‌های «لوگو» و «لوگوی جایگزین» هر ۶
 * نوار سربرگ/پاورقی) — منبع واحد رندر PHP، به‌علاوه‌ی جزء «متن راهنمای لوگو»
 * در «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده: bs_render_topbar_element() در app/helpers.php.
 * آینه‌ی JS (پیش‌نمایش زنده): bsLogoSloganHtml() در
 * resources/themes/bootstrap-classic/views/frontend/partials/_logo_slogan_assets.blade.php
 * — خروجی این دو باید همیشه یکسان بمونه.
 *
 * تأخیر رندر «بدون جابه‌جایی صفحه» (تصمیم کاربر، ۲۰۲۶-۱۰-۰۶): برخلاف مگامنو
 * (پنلی که تا کلیک مخفیه)، شعار همیشه بالای صفحه دیده می‌شه؛ حذف کاملش تا
 * تعامل باعث پرش هدر (CLS) می‌شد. پس span خالی (بدون text node) رندر می‌شه و
 * متن فقط در `data-bs-defer-text` می‌مونه؛ CSS با
 * `::before { content: attr(...); visibility: hidden }` همون متن رو نامرئی
 * چیدمان می‌کنه ⇒ جعبه از اول دقیقاً اندازه‌ی نهایی رو داره. با اولین تعامل،
 * text node واقعی ساخته و placeholder حذف می‌شه — بدون هیچ تغییر اندازه.
 */
class LogoSlogan
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ متن راهنمای لوگو».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_logo_guide_text', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * span شعار (یا رشته‌ی خالی وقتی شعاری وارد نشده).
     *
     * @param  string  $slogan  متن خام فیلد «شعار لوگو» (trim می‌شه)
     * @param  string  $class   کلاس CSS (لوگو / لوگوی جایگزین — هدف GSE «طرح شعار»)
     */
    public static function render(string $slogan, string $class): string
    {
        $slogan = trim($slogan);
        if ($slogan === '') {
            return '';
        }

        return self::delayEnabled()
            ? '<span class="' . e($class) . '" data-bs-defer-text="' . e($slogan) . '"></span>'
            : '<span class="' . e($class) . '">' . e($slogan) . '</span>';
    }
}
