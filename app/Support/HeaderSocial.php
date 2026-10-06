<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ شبکه‌های اجتماعی» (بوت‌استرپ کاستومایزر) — منبع واحد داده‌ی لیست
 * شبکه‌ها روی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
 *
 * مصرف‌کننده‌ها (هرکدوم پس‌پردازش خودش رو نگه داشته — is_array / ?: []):
 * bs_render_topbar_element() (app/helpers.php، المان «شبکه‌های اجتماعی» نوار بالا)،
 * var BSC_SOCIALS (frontend/partials/_header_social_preview.blade.php قالب، آینه‌ی JS همون المان + پیش‌نمایش زنده) و آیکون‌های
 * پایین منوی موبایل (components/theme/header.blade.php قالب).
 */
class HeaderSocial
{
    /**
     * خروجی خام json_decode لیست شبکه‌ها (آرایه، یا null اگه JSON نامعتبر باشه)
     * — دقیقاً همون عبارت قبلیِ هر سه مصرف‌کننده.
     */
    public static function networks(): mixed
    {
        return json_decode((string) Setting::get('bootstrap_theme_header_social_networks', '[]'), true);
    }

    /**
     * «آیکون‌ها در هاور» — 'disabled' یا یکی از ۱۳ افکت (HEADER_SOCIAL_HOVER_EFFECTS کنترلر).
     */
    public static function hoverEffect(): string
    {
        return (string) Setting::get('bootstrap_theme_header_social_hover_effect', 'disabled');
    }

    /**
     * «حالت رنگ» — 'default' یا یکی از حالت‌های سیستم bs-share-mode-* (آیکون‌های اشتراک‌گذاری).
     */
    public static function colorMode(): string
    {
        return (string) Setting::get('bootstrap_theme_header_social_color_mode', 'default');
    }

    /**
     * «متن راهنما» — موقعیت تولتیپ نام شبکه: 'default' (= پائین) / top / bottom / right / left.
     */
    public static function hintPosition(): string
    {
        return (string) Setting::get('bootstrap_theme_header_social_hint_position', 'default');
    }

    /**
     * کلاس‌های <body> (با فاصله‌ی اول، یا رشته‌ی خالی): bs-sh-{افکت هاور} و
     * bs-sc-{حالت رنگ}؛ CSS در frontend/partials/_header_social_styles.blade.php.
     */
    public static function bodyClasses(): string
    {
        $hover = self::hoverEffect();
        $mode = self::colorMode();
        return ($hover !== 'disabled' && $hover !== '' ? ' bs-sh-' . $hover : '')
            . ($mode !== 'default' && $mode !== '' ? ' bs-sc-' . $mode : '');
    }

    /**
     * کلاس حالت رنگ آیکون‌های منوی موبایل (bs-share-mode-{این}). تصمیم کاربر
     * (۲۰۲۶-۱۰-۰۶): تنظیم خودِ موبایل اولویت داره؛ فقط وقتی موبایل روی «پیش‌فرض»
     * باشه، «حالت رنگ» شبکه‌های اجتماعی (اگه پیش‌فرض نباشه) اعمال می‌شه؛ وگرنه
     * همون fallback قبلی primary-bg. آینه‌ی JS: bscSocialMobileMode().
     */
    public static function mobileModeClass(string $mobileMode): string
    {
        if ($mobileMode !== 'default' && $mobileMode !== 'disabled') {
            return $mobileMode;
        }
        $mode = self::colorMode();
        return $mobileMode === 'default' && $mode !== 'default' && $mode !== '' ? $mode : 'primary-bg';
    }
}
