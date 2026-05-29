<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class MediaService
{
    /** حداکثر سایز فایل: ۵ مگابایت */
    private const MAX_SIZE_BYTES = 5 * 1024 * 1024;

    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    private const THUMB_WIDTH  = 300;
    private const THUMB_HEIGHT = 300;
    private const MEDIUM_WIDTH  = 800;
    private const MEDIUM_HEIGHT = 600;

    /**
     * آپلود تصویر با ساخت نسخه thumbnail و medium
     *
     * @return array{
     *     original: string,
     *     thumbnail: string,
     *     medium: string,
     *     url: string,
     *     thumbnail_url: string,
     *     medium_url: string,
     * }
     *
     * @throws \InvalidArgumentException اگر فایل معتبر نباشد
     */
    public function uploadImage(UploadedFile $file, string $folder = 'general'): array
    {
        $this->validate($file);

        $filename  = $this->generateFilename($file);
        $directory = "uploads/{$folder}";

        // ذخیره فایل اصلی
        $originalPath = $file->storeAs($directory, $filename, 'public');

        // ساخت نسخه‌های resize‌شده
        $thumbnailPath = $this->resize($file, $directory, $filename, 'thumb', self::THUMB_WIDTH, self::THUMB_HEIGHT);
        $mediumPath    = $this->resize($file, $directory, $filename, 'medium', self::MEDIUM_WIDTH, self::MEDIUM_HEIGHT);

        return [
            'original'     => $originalPath,
            'thumbnail'    => $thumbnailPath,
            'medium'       => $mediumPath,
            'url'          => Storage::disk('public')->url($originalPath),
            'thumbnail_url' => Storage::disk('public')->url($thumbnailPath),
            'medium_url'   => Storage::disk('public')->url($mediumPath),
        ];
    }

    /**
     * حذف تصویر و تمام نسخه‌های آن (thumbnail، medium)
     */
    public function deleteImage(string $path): bool
    {
        if (! Storage::disk('public')->exists($path)) {
            return false;
        }

        // ساخت path نسخه‌های دیگر بر اساس pattern نام‌گذاری
        $info          = pathinfo($path);
        $thumbnailPath = $info['dirname'] . '/' . $info['filename'] . '_thumb.' . $info['extension'];
        $mediumPath    = $info['dirname'] . '/' . $info['filename'] . '_medium.' . $info['extension'];

        Storage::disk('public')->delete(array_filter([
            $path,
            Storage::disk('public')->exists($thumbnailPath) ? $thumbnailPath : null,
            Storage::disk('public')->exists($mediumPath)    ? $mediumPath    : null,
        ]));

        return true;
    }

    /**
     * اعتبارسنجی فایل آپلودی
     *
     * @throws \InvalidArgumentException
     */
    private function validate(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException('فایل آپلودی معتبر نیست.');
        }

        if ($file->getSize() > self::MAX_SIZE_BYTES) {
            throw new \InvalidArgumentException('حجم تصویر نباید بیشتر از ۵ مگابایت باشد.');
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, strict: true)) {
            throw new \InvalidArgumentException(
                'فرمت تصویر پشتیبانی نمی‌شود. فرمت‌های مجاز: JPG، PNG، GIF، WebP'
            );
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_EXTENSIONS, strict: true)) {
            throw new \InvalidArgumentException(
                'پسوند فایل مجاز نیست. پسوندهای مجاز: jpg، png، gif، webp'
            );
        }
    }

    /**
     * ساخت نام فایل یکتا بر اساس زمان و UUID
     */
    private function generateFilename(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return now()->format('Ymd_His') . '_' . Str::uuid() . '.' . $ext;
    }

    /**
     * تغییر اندازه تصویر و ذخیره با suffix مشخص
     * تصویر را crop می‌کند تا نسبت تصویر حفظ شود
     */
    private function resize(
        UploadedFile $file,
        string $directory,
        string $filename,
        string $suffix,
        int $width,
        int $height
    ): string {
        $info    = pathinfo($filename);
        $newName = $info['filename'] . "_{$suffix}." . $info['extension'];
        $path    = "{$directory}/{$newName}";

        $image = Image::read($file->getRealPath())
                      ->cover($width, $height);

        Storage::disk('public')->put($path, $image->encode());

        return $path;
    }
}
