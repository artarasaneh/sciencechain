<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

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
    /** پوشه‌ی لوگوهای آپلودی (همون پوشه‌ی لوگوی سراسری؛ public نه storage — هاست اشتراکی بدون symlink). */
    public const UPLOAD_DIR = 'uploads/branding';

    /** فرمت‌های مجاز آپلود لوگو. */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];

    /** سقف حجم فایل ورودی (KB) — فایل بزرگ رد نمی‌شه، کوچک می‌شه؛ این فقط سقف ایمنی سروره. */
    public const MAX_UPLOAD_KB = 20480;

    /** بلندترین ضلع لوگوی ذخیره‌شده (px) — لوگو روی سایت حداکثر چند صد پیکسل نمایش داده می‌شه (با رتینا). */
    public const MAX_SIDE = 800;

    /**
     * ذخیره‌ی لوگوی آپلودی و برگردوندن آدرس ریشه‌ای آن (`/uploads/branding/...`).
     *
     * تصویر بیت‌مپی بزرگ‌تر از MAX_SIDE با حفظ نسبت (و شفافیت PNG/WebP/GIF) کوچک و دوباره
     * فشرده می‌شه؛ اگه نیازی به کوچک‌سازی نبود و فایل اصلی کم‌حجم‌تر بود، همون اصلی ذخیره می‌شه.
     * SVG بدون تغییر ذخیره می‌شه ولی فقط بدون اسکریپت/رویداد (فایل SVG مستقیم باز بشه اجرا می‌شه).
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeUpload(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->extension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        if (! in_array($ext, self::EXTENSIONS, true)) {
            throw new \InvalidArgumentException('فرمت لوگو باید png، jpg، webp، gif یا svg باشد.');
        }

        $original = (string) file_get_contents($file->getRealPath());
        if ($ext === 'svg') {
            if (preg_match('/<script|<foreignObject|<iframe|<embed|<object|\son[a-z]+\s*=|javascript:/i', $original)) {
                throw new \InvalidArgumentException('این فایل SVG شامل اسکریپت است و به‌دلایل امنیتی پذیرفته نمی‌شود.');
            }
            $bytes = $original;
        } else {
            try {
                $image = Image::read($file->getRealPath());
            } catch (\Throwable $e) {
                throw new \InvalidArgumentException('این فایل یک تصویر معتبر نیست.');
            }
            $needsResize = $image->width() > self::MAX_SIDE || $image->height() > self::MAX_SIDE;
            if ($needsResize) {
                $image->scaleDown(self::MAX_SIDE, self::MAX_SIDE);
            }
            $bytes = (string) (in_array($ext, ['jpg', 'webp'], true)
                ? $image->encodeByExtension($ext, quality: 85)
                : $image->encodeByExtension($ext));
            if (! $needsResize && strlen($original) <= strlen($bytes)) {
                $bytes = $original;
            }
        }

        $dest = real_public_path(self::UPLOAD_DIR);
        if (! is_dir($dest)) {
            mkdir($dest, 0775, true);
        }
        $name = 'header_logo_' . Str::uuid()->toString() . '.' . $ext;
        file_put_contents($dest . '/' . $name, $bytes);

        return '/' . self::UPLOAD_DIR . '/' . $name;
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
            $override = Setting::get('bootstrap_theme_header_logo_override', '');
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
            return Setting::get('bootstrap_theme_header_logo_alt_image', '') ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
