<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (موبایل)» (بوت‌استرپ کاستومایزر) — منطق رندر سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php
 *
 * برگه‌ی «قبل/بعد از سربرگ» (فقط زیر lg — #bsMobBefore/#bsMobAfter در components/theme/header.blade.php)
 * و ۵ تنظیم منوی کشویی موبایل (#bsMobileMenu — partialهای _header_mobile_offcanvas_above/below).
 * سه ناحیه‌ی «اجزای سربرگ موبایل» با موتور مشترک نوارها رندر می‌شن (bs_render_bar('mobile_header', 'mobilehdr')).
 */
class HeaderMobile
{
    /**
     * محتوای برگه‌ی «قبل از سربرگ» / «بعد از سربرگ» ('before' / 'after')؛ '' وقتی «پیش‌فرض» یا برگه منتشر نشده.
     */
    public static function pageHtml(string $key): string
    {
        $v = (string) Setting::get('bootstrap_theme_mobile_header_' . $key, 'default');
        return str_starts_with($v, 'page:') ? (string) Page::where('id', (int) substr($v, 5))->where('status', 'published')->value('content') : '';
    }

    /**
     * «منوی کشویی Offcanvas بالایی» ‹ «فرم جستجو» (پیش‌فرض فعال).
     */
    public static function searchEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_above_search_form_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «منوی کشویی Offcanvas بالایی» ‹ «حساب کاربری» (پیش‌فرض فعال).
     */
    public static function accountEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_above_account_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «منوی کشویی Offcanvas زیرین» ‹ «شبکه‌های اجتماعی» (پیش‌فرض فعال).
     */
    public static function socialEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_below_social_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «منوی کشویی Offcanvas زیرین» ‹ «حالت رنگ» (خام؛ کلاس نهایی با App\Support\HeaderSocial::mobileModeClass()).
     */
    public static function colorMode(): mixed
    {
        return Setting::get('bootstrap_theme_mobile_below_color_mode', 'default');
    }

    /**
     * «منوی کشویی Offcanvas زیرین» ‹ «متن دلخواه» (پیش‌فرض «© سال»).
     */
    public static function customText(): string
    {
        return (string) Setting::get('bootstrap_theme_mobile_below_custom_text', '© ' . date('Y'));
    }
}
