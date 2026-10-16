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
}
