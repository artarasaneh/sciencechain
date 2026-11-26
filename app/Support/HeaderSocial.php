<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;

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
 * پایین منوی موبایل (داده در components/theme/header.blade.php، markup در
 * frontend/partials/_header_mobile_offcanvas_below.blade.php قالب).
 */
class HeaderSocial
{
    /** بلندترین ضلع «تصویر» آیتم ذخیره‌شده (px) — روی سایت در ارتفاع 1.2em (~۲۰px) نمایش داده می‌شه. */
    public const IMAGE_MAX_SIDE = 256;

    /**
     * «تصویر» یک آیتم شبکه‌ی اجتماعی — فایل واقعی (App\Support\BrandingImageUpload) به‌جای data-URI
     * داخل JSON لیست با سقف ~۳۰KB. خروجی: `/uploads/branding/header_social_...`.
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'header_social_', self::IMAGE_MAX_SIDE, 'تصویر');
    }

    /**
     * نگاشت کلید تنظیمات «تنظیمات ‹ شبکه‌های اجتماعی» به آیکون Font Awesome 6 Free (brands).
     *
     * @var array<string, string>
     */
    public const SETTING_ICONS = [
        'social_instagram' => 'fa-brands fa-instagram',
        'social_telegram'  => 'fa-brands fa-telegram',
        'social_twitter'   => 'fa-brands fa-x-twitter',
        'social_linkedin'  => 'fa-brands fa-linkedin-in',
        'social_youtube'   => 'fa-brands fa-youtube',
        'social_github'    => 'fa-brands fa-github',
    ];

    /**
     * خروجی خام json_decode لیست شبکه‌ها (آرایه، یا null اگه JSON نامعتبر باشه)
     * — دقیقاً همون عبارت قبلیِ هر سه مصرف‌کننده.
     *
     * اگر لیست کاستومایزر خالی باشد، آدرس‌های «تنظیمات ‹ شبکه‌های اجتماعی» جای آن می‌نشینند
     * (۲۰۲۶-۱۱-۲۶، تصمیم کاربر): آن فرم از قبل وجود داشت و مقدار هم در آن ذخیره شده بود، ولی
     * هیچ‌جای سایت خوانده نمی‌شد — یعنی مدیر آدرس وارد می‌کرد و هیچ اتفاقی نمی‌افتاد. حالا
     * همان آدرس‌ها، وقتی فهرست دقیق‌ترِ کاستومایزر خالی است، در نوارهای سربرگ/پاورقی و
     * `sameAs` داده‌ی ساختاریافته دیده می‌شوند. به‌محض ساختن حتی یک ردیف در کاستومایزر،
     * همان فهرست (که ترتیب/آیکون/تصویر/تولتیپ دلخواه دارد) اولویت می‌گیرد.
     *
     * @param  bool  $withFallback  false ⇒ فقط فهرست خودِ کاستومایزر (برای ویرایشگر/تست)
     */
    public static function networks(bool $withFallback = true): mixed
    {
        $raw = json_decode((string) Setting::get('bootstrap_theme_header_social_networks', '[]'), true);

        if (! $withFallback || (is_array($raw) && $raw !== [])) {
            return $raw;
        }

        return self::fromSiteSettings() ?: $raw;
    }

    /**
     * ساخت فهرست شبکه‌ها از آدرس‌های «تنظیمات ‹ شبکه‌های اجتماعی» (کلیدهای `social_*`).
     *
     * خروجی دقیقاً همان قالبی است که المان نوارها انتظار دارد (`app/helpers.php`):
     * type/icon/link/title — با نام فارسی از `App\Support\SocialLabels` تا تولتیپ و
     * `aria-label` هم‌لحن بقیه‌ی سایت بماند.
     *
     * @return array<int, array<string, string>>
     */
    public static function fromSiteSettings(): array
    {
        $out = [];

        foreach (self::SETTING_ICONS as $key => $icon) {
            $link = trim((string) Setting::get($key, ''));
            if ($link === '') {
                continue;
            }

            $platform = str_replace('social_', '', $key);

            $out[] = [
                'type'  => 'icon',
                'icon'  => $icon,
                'link'  => $link,
                'title' => SocialLabels::for($platform),
            ];
        }

        return $out;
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
