<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * آپلود واقعی تصاویر کوچکِ قالب (لوگوی سربرگ، تصویر شبکه‌های اجتماعی) — به‌جای data-URI داخل DB
 * که در HTML هر صفحه چاپ می‌شد و سقف ~۳۰KB داشت. مشترک بین:
 * App\Support\HeaderLogo::storeUpload() و App\Support\HeaderSocial::storeImage().
 *
 * فایل در public/uploads/branding (همون پوشه‌ی لوگوی سراسری؛ public نه storage — هاست اشتراکی
 * بدون symlink). بیت‌مپ بزرگ‌تر از $maxSide با حفظ نسبت/شفافیت کوچک و دوباره فشرده می‌شه؛ اگه
 * کوچک‌سازی لازم نبود و فایل اصلی کم‌حجم‌تر بود، همون اصلی. SVG بدون تغییر ولی فقط بدون
 * اسکریپت/رویداد (فایل SVG مستقیم باز بشه اجرا می‌شه).
 */
class BrandingImageUpload
{
    /** پوشه‌ی مقصد (نسبت به public). */
    public const UPLOAD_DIR = 'uploads/branding';

    /** فرمت‌های مجاز. */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];

    /** سقف حجم فایل ورودی (KB) — فایل بزرگ رد نمی‌شه، کوچک می‌شه؛ این فقط سقف ایمنی سروره. */
    public const MAX_UPLOAD_KB = 20480;

    /**
     * ذخیره و برگردوندن آدرس ریشه‌ای (`/uploads/branding/{prefix}{uuid}.{ext}`).
     *
     * @param  string  $label  نام فارسی برای پیام خطا (مثلاً «لوگو»)
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function store(UploadedFile $file, string $prefix, int $maxSide, string $label = 'تصویر'): string
    {
        $ext = strtolower((string) $file->extension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        if (! in_array($ext, self::EXTENSIONS, true)) {
            throw new \InvalidArgumentException('فرمت ' . $label . ' باید png، jpg، webp، gif یا svg باشد.');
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
            $needsResize = $image->width() > $maxSide || $image->height() > $maxSide;
            if ($needsResize) {
                $image->scaleDown($maxSide, $maxSide);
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
        $name = $prefix . Str::uuid()->toString() . '.' . $ext;
        file_put_contents($dest . '/' . $name, $bytes);

        return '/' . self::UPLOAD_DIR . '/' . $name;
    }

    /**
     * ۲۰۲۶-۱۱-۰۹ (سئو فاز ۳ / PageSpeed): مقدار قدیمیِ data-URI (لوگوهای ذخیره‌شده قبل از آپلود واقعی) ⇒ یک فایل واقعی
     * در همین پوشه و آدرسش؛ قبلاً همان data-URI (ده‌ها KB) در HTML هر صفحه — و برای لوگو تا ۳ بار — چاپ می‌شد و قابل
     * کش مرورگر نبود. بدون نوشتن در DB (RULES.md ۱.۳): نام فایل = هش محتوا، پس تکراری ساخته نمی‌شود و مقدار ذخیره‌شده دست
     * نمی‌خورد. فقط بیت‌مپ (png/jpeg/gif/webp) با محتوای تصویر معتبر؛ SVG و هر چیز دیگر ⇒ null (همان رفتار قبلی).
     *
     * @param  string  $value
     * @return ?string  آدرس ریشه‌ای فایل، یا null اگر data-URI بیت‌مپ معتبر نیست/ذخیره نشد
     */
    public static function fromDataUri(string $value): ?string
    {
        if (! preg_match('#^data:image/(png|jpe?g|gif|webp);base64,([A-Za-z0-9+/=\s]+)$#', $value, $m)) {
            return null;
        }
        $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        $name = 'legacy_' . md5($value) . '.' . $ext;
        $dest = real_public_path(self::UPLOAD_DIR);
        if (! is_file($dest . '/' . $name)) {
            $bytes = base64_decode($m[2], true);
            if ($bytes === false || @getimagesizefromstring($bytes) === false) {
                return null;
            }
            if ((! is_dir($dest) && ! @mkdir($dest, 0755, true)) || @file_put_contents($dest . '/' . $name, $bytes) === false) {
                return null;
            }
        }

        return '/' . self::UPLOAD_DIR . '/' . $name;
    }
}
