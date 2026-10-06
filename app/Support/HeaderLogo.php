<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ لوگو» (بوت‌استرپ کاستومایزر) — منبع واحد آدرس لوگوها روی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php
 *
 * «لوگو» یک override واقعیه (تصمیم صریح کاربر، ۲۰۲۶-۰۹-۱۳): اگه
 * `bootstrap_theme_header_logo_override` ست شده باشه همون اولویت داره؛
 * وگرنه به لوگوی سراسری سایت (`header_logo`، در public/uploads/branding/ —
 * نه storage، چون هاست اشتراکی SSH نداره و symlink ممکنه از کار بیفته)
 * fallback می‌شه؛ اگه اون هم نباشه null ⇒ نام سایت (متن).
 * «لوگوی جایگزین» تصویر المان «لوگوی جایگزین»ی نوار بالاست (نه یک آپلود
 * مستقل)؛ خالی ⇒ null ⇒ نام سایت.
 *
 * مصرف‌کننده‌ها: components/theme/header.blade.php قالب (navbar-brand +
 * المان‌های نوار بالا) و frontend/partials/_header_logo_preview.blade.php
 * (مقادیر اولیه‌ی پیش‌نمایش زنده). هر خطا ⇒ null (همون try/catch قبلی).
 */
class HeaderLogo
{
    /**
     * آدرس لوگوی سراسری سایت (بدون override) — fallback وقتی override خالیه.
     */
    public static function fallbackUrl(): ?string
    {
        try {
            $file = Setting::get('header_logo');
            return $file ? asset('uploads/branding/' . $file) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * آدرس لوگوی واقعی هدر: override قالب، وگرنه fallback سراسری.
     */
    public static function url(): ?string
    {
        try {
            $override = Setting::get('bootstrap_theme_header_logo_override', '');
            if ($override !== '') {
                return $override;
            }
            $file = Setting::get('header_logo');
            return $file ? asset('uploads/branding/' . $file) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * آدرس «لوگوی جایگزین» (المان «لوگوی جایگزین»ی نوار بالا).
     */
    public static function altUrl(): ?string
    {
        try {
            return Setting::get('bootstrap_theme_header_logo_alt_image', '') ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
