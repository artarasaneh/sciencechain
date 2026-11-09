<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;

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
 * «لوگوی جایگزین» تصویر المان «لوگوی جایگزین»ی نوارهاست؛ خالی ⇒ null ⇒
 * المانش هیچی رندر نمی‌کنه (نه نام سایت — تصمیم صریح کاربر ۲۰۲۶-۱۰-۱۶).
 *
 * مصرف‌کننده‌ها: components/theme/header.blade.php قالب (navbar-brand +
 * المان‌های نوار بالا)، bs_render_bar() در app/helpers.php (المان‌های لوگوی
 * نوارهای اصلی/پائین/موبایل/پاورقی) و frontend/partials/_header_logo_preview.blade.php
 * (مقادیر اولیه‌ی پیش‌نمایش زنده). هر خطا ⇒ null (همون try/catch قبلی).
 */
class HeaderLogo
{
    /** پوشه‌ی لوگوهای آپلودی — App\Support\BrandingImageUpload (همون پوشه‌ی لوگوی سراسری). */
    public const UPLOAD_DIR = BrandingImageUpload::UPLOAD_DIR;

    /** فرمت‌های مجاز آپلود لوگو. */
    public const EXTENSIONS = BrandingImageUpload::EXTENSIONS;

    /** سقف حجم فایل ورودی (KB) — فایل بزرگ رد نمی‌شه، کوچک می‌شه؛ این فقط سقف ایمنی سروره. */
    public const MAX_UPLOAD_KB = BrandingImageUpload::MAX_UPLOAD_KB;

    /** بلندترین ضلع لوگوی ذخیره‌شده (px) — لوگو روی سایت حداکثر چند صد پیکسل نمایش داده می‌شه (با رتینا). */
    public const MAX_SIDE = 800;

    /**
     * ذخیره‌ی لوگوی آپلودی و برگردوندن آدرس ریشه‌ای آن (`/uploads/branding/header_logo_...`) —
     * منطق کوچک‌سازی/اعتبارسنجی مشترک در App\Support\BrandingImageUpload.
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeUpload(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'header_logo_', self::MAX_SIDE, 'لوگو');
    }

    /** متن راهنمای جای المان «لوگوی جایگزین» بی‌تصویر (فقط مدیر سایت می‌بیند). */
    public const ALT_HINT = 'لوگوی جایگزین را درج کنید';

    /**
     * راهنمای «لوگوی جایگزین» دیده بشه؟ فقط مدیر واردشده (همون شرط نوار ادمین سراسری —
     * InjectAdminToolbar) که پیش‌نمایش کاستومایزر رو هم شامل می‌شه؛ بازدیدکننده جای المان رو خالی
     * می‌بینه (تصمیم صریح کاربر، ۲۰۲۶-۱۰-۱۶). نوارها کش نمی‌شن ⇒ راهنما به بازدیدکننده نشت نمی‌کنه.
     */
    public static function showAltHint(): bool
    {
        try {
            return auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']);
        } catch (\Throwable $e) {
            return false;
        }
    }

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
            $override = (string) Setting::get('bootstrap_theme_header_logo_override', '');
            // data-URI قدیمی ⇒ فایل واقعی (یک‌بار، بدون تغییر DB) — BrandingImageUpload::fromDataUri
            if (str_starts_with($override, 'data:')) {
                $override = BrandingImageUpload::fromDataUri($override) ?? $override;
            }
            return $override !== '' ? $override : self::fallbackUrl();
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
            $alt = (string) Setting::get('bootstrap_theme_header_logo_alt_image', '');
            if (str_starts_with($alt, 'data:')) {
                $alt = BrandingImageUpload::fromDataUri($alt) ?? $alt; // همان تبدیل url()
            }
            return $alt !== '' ? $alt : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
