<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Exceptions\DecoderException;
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

    /** حداکثر سایز فایل صوتی: ۲۰ مگابایت (فایل صوتی معمولاً از تصویر بزرگ‌تره) */
    private const MAX_AUDIO_SIZE_BYTES = 20 * 1024 * 1024;

    private const ALLOWED_AUDIO_MIMES = [
        'audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/wave',
        'audio/ogg', 'audio/mp4', 'audio/x-m4a', 'audio/flac', 'audio/aac',
    ];

    private const ALLOWED_AUDIO_EXTENSIONS = ['mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac'];

    /** حداکثر سایز فایل ویدیویی: ۱۰۰ مگابایت (ویدیو معمولاً از صدا هم بزرگ‌تره) */
    private const MAX_VIDEO_SIZE_BYTES = 100 * 1024 * 1024;

    // فقط فرمت‌هایی که واقعاً توی تگ بومی <video controls> روی مرورگرهای
    // اصلی پخش می‌شن (RULES.md ۴.۵ — قبول‌کردن avi/wmv/flv یعنی فایل آپلود
    // می‌شه ولی ویجت برای اکثر بازدیدکننده‌ها پخش نمی‌شه، یک Honest Gap
    // پنهان). تفسیر گزارش‌شده، نه حدس دیزاینی.
    private const ALLOWED_VIDEO_MIMES = [
        'video/mp4', 'video/webm', 'video/ogg',
    ];

    private const ALLOWED_VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'ogv'];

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

        try {
            $image = Image::read($file->getRealPath());
        } catch (DecoderException $exception) {
            throw new \InvalidArgumentException('فایل تصویر خراب است یا قابل خواندن نیست.', 0, $exception);
        }

        $disk = Storage::disk('public');
        $stem = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $originalPath = "$directory/$filename";
        $thumbnailPath = "$directory/{$stem}_thumb.$extension";
        $mediumPath = "$directory/{$stem}_medium.$extension";

        try {
            if ($file->storeAs($directory, $filename, 'public') === false
                || ! $disk->put($thumbnailPath, (clone $image)->cover(self::THUMB_WIDTH, self::THUMB_HEIGHT)->encode())
                || ! $disk->put($mediumPath, $image->cover(self::MEDIUM_WIDTH, self::MEDIUM_HEIGHT)->encode())) {
                throw new \RuntimeException('ذخیرهٔ تصویر انجام نشد.');
            }
        } catch (\Throwable $exception) {
            $disk->delete([$originalPath, $thumbnailPath, $mediumPath]);

            throw $exception;
        }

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
     * آپلود فایل صوتی — بدون thumbnail/medium (مفهومی برای صدا بی‌معنیه)،
     * فقط ذخیره‌ی فایل اصلی. استفاده: ابزارک «صوت» بوت‌استرپ کاستومایزر
     * (پیکر مشترک رسانه با `type: 'audio'`).
     *
     * @return array{original: string, url: string}
     *
     * @throws \InvalidArgumentException اگر فایل معتبر نباشد
     */
    public function uploadAudio(UploadedFile $file, string $folder = 'general'): array
    {
        $this->validateAudio($file);

        $filename  = $this->generateFilename($file);
        $directory = "uploads/{$folder}";

        $originalPath = $file->storeAs($directory, $filename, 'public');

        return [
            'original' => $originalPath,
            'url'      => Storage::disk('public')->url($originalPath),
        ];
    }

    /**
     * آپلود فایل ویدیویی — بدون thumbnail/medium، فقط ذخیره‌ی فایل اصلی.
     * استفاده: ابزارک «فیلم» بوت‌استرپ کاستومایزر (پیکر مشترک رسانه با
     * `type: 'video'`).
     *
     * @return array{original: string, url: string}
     *
     * @throws \InvalidArgumentException اگر فایل معتبر نباشد
     */
    public function uploadVideo(UploadedFile $file, string $folder = 'general'): array
    {
        $this->validateVideo($file);

        $filename  = $this->generateFilename($file);
        $directory = "uploads/{$folder}";

        $originalPath = $file->storeAs($directory, $filename, 'public');

        return [
            'original' => $originalPath,
            'url'      => Storage::disk('public')->url($originalPath),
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
     * اعتبارسنجی فایل صوتی آپلودی
     *
     * @throws \InvalidArgumentException
     */
    private function validateAudio(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException('فایل آپلودی معتبر نیست.');
        }

        if ($file->getSize() > self::MAX_AUDIO_SIZE_BYTES) {
            throw new \InvalidArgumentException('حجم فایل صوتی نباید بیشتر از ۲۰ مگابایت باشد.');
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_AUDIO_MIMES, strict: true)) {
            throw new \InvalidArgumentException(
                'فرمت فایل صوتی پشتیبانی نمی‌شود. فرمت‌های مجاز: MP3، WAV، OGG، M4A، FLAC، AAC'
            );
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_AUDIO_EXTENSIONS, strict: true)) {
            throw new \InvalidArgumentException(
                'پسوند فایل مجاز نیست. پسوندهای مجاز: mp3، wav، ogg، m4a، flac، aac'
            );
        }
    }

    /**
     * اعتبارسنجی فایل ویدیویی آپلودی
     *
     * @throws \InvalidArgumentException
     */
    private function validateVideo(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw new \InvalidArgumentException('فایل آپلودی معتبر نیست.');
        }

        if ($file->getSize() > self::MAX_VIDEO_SIZE_BYTES) {
            throw new \InvalidArgumentException('حجم فایل ویدیویی نباید بیشتر از ۱۰۰ مگابایت باشد.');
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_VIDEO_MIMES, strict: true)) {
            throw new \InvalidArgumentException(
                'فرمت فایل ویدیویی پشتیبانی نمی‌شود. فرمت‌های مجاز: MP4، WebM، OGG'
            );
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::ALLOWED_VIDEO_EXTENSIONS, strict: true)) {
            throw new \InvalidArgumentException(
                'پسوند فایل مجاز نیست. پسوندهای مجاز: mp4، webm، ogg، ogv'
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
}
