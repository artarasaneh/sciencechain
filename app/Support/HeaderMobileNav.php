<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;

/**
 * «سربرگ ‹ ثابت (ناوبری موبایل)» (بوت‌استرپ کاستومایزر) — مقادیر رندر سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php
 *
 * مصرف‌کننده: بلوک @php بالای frontend/partials/_mobile_nav.blade.php قالب (همون متغیرهای $bsMn* قبلی)؛
 * تأخیر رندرش («سرعت و عملکرد ‹ ناوبری ثابت موبایل») مال App\Support\MobileStickyNav است، نه این کلاس.
 */
class HeaderMobileNav
{
    /** بلندترین ضلع «تصویر» آیتم ذخیره‌شده (px) — روی نوار در ارتفاع 1.4em (~۲۲px) نمایش داده می‌شه. */
    public const IMAGE_MAX_SIDE = 256;

    /**
     * «تصویر» یک آیتم «موارد» — فایل واقعی (App\Support\BrandingImageUpload) به‌جای data-URI داخل JSON لیست
     * با سقف ~۳۰KB (همون تصمیم کاربر برای لوگو/شبکه‌های اجتماعی، ۲۰۲۶-۱۰-۱۶). خروجی: `/uploads/branding/mobile_nav_...`.
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'mobile_nav_', self::IMAGE_MAX_SIDE, 'تصویر');
    }

    /**
     * سوییچ «فعال».
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_nav_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * repeater «موارد» (آرایه‌ی آبجکت‌ها؛ JSON خراب = []).
     */
    public static function items(): array
    {
        $items = json_decode((string) Setting::get('bootstrap_theme_mobile_nav_items', '[]'), true);

        return is_array($items) ? $items : [];
    }

    /**
     * «عنوان موارد» (disabled / ...).
     */
    public static function titleMode(): mixed
    {
        return Setting::get('bootstrap_theme_mobile_nav_items_title_mode', 'disabled');
    }

    /**
     * «شکل فعال».
     */
    public static function activeShape(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_nav_active_style_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * سوییچ «باز شدن» (دکمه‌ی گسترش منوهای داخلی).
     */
    public static function expandEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_mobile_nav_expand_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * آیکون دکمه‌ی گسترش (خالی ⇒ fa-solid fa-bars).
     */
    public static function expandIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_mobile_nav_expand_icon', '')) ?: 'fa-solid fa-bars';
    }

    /**
     * موقعیت دکمه‌ی گسترش (۱-مبنا، حداقل ۱).
     */
    public static function expandPosition(): int
    {
        return max(1, (int) Setting::get('bootstrap_theme_mobile_nav_expand_icon_position', 1));
    }

    /**
     * اندازه‌ی آیکون دکمه‌ی گسترش به px (حداقل ۸).
     */
    public static function expandSize(): int
    {
        return max(8, (int) Setting::get('bootstrap_theme_mobile_nav_expand_icon_size', 28));
    }

    /**
     * repeater «منوهای داخلی» (آرایه‌ی آبجکت‌ها؛ JSON خراب = []).
     */
    public static function innerMenus(): array
    {
        $inner = json_decode((string) Setting::get('bootstrap_theme_mobile_nav_inner_menus', '[]'), true);

        return is_array($inner) ? $inner : [];
    }
}
