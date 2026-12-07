<?php

namespace Modules\Shop\Payments;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Models\Payment;

/**
 * فیش واریزِ پرداخت آفلاین (کارت‌به‌کارت / انتقال بانکی).
 *
 * فیش اطلاعات بانکی مشتری است (نام، شماره‌ی کارت، مبلغ) ⇒ جایش دیسک خصوصی
 * است، نه دیسک `public` که ریشه‌اش مستقیم زیر ریشه‌ی وب است
 * (`real_public_path('storage')`) و وب‌سرور بدون عبور از PHP سرویسش می‌دهد.
 * تنها راه دیدنش مسیر ادمینِ `admin.shop.payments.receipt` است.
 *
 * فیش‌های قدیمی (پیش از این تغییر) `receipt_disk` ندارند و روی `public`
 * مانده‌اند: `locate()` هنوز پیدایشان می‌کند تا دستور
 * `shop:secure-offline-receipts` منتقلشان کند.
 */
final class OfflineReceipts
{
    public const DIRECTORY   = 'payment-receipts';
    public const LEGACY_DISK = 'public';

    /** دیسکی که فیش تازه رویش نوشته می‌شود. */
    public static function disk(): string
    {
        return (string) (config('payment.gateways.offline.receipt_disk') ?? 'local');
    }

    /**
     * ذخیره‌ی فیش تازه روی دیسک خصوصی.
     *
     * @return array{receipt_path: string, receipt_disk: string}
     */
    public static function store(UploadedFile $file): array
    {
        $disk = self::disk();

        return [
            'receipt_path' => (string) $file->store(self::DIRECTORY, $disk),
            'receipt_disk' => $disk,
        ];
    }

    /**
     * دیسک و مسیر فیش این پرداخت — یا null اگر فیشی نیست یا فایلش پیدا نشد.
     *
     * مسیر از gateway_data می‌آید؛ هر چیزی بیرون از پوشه‌ی فیش‌ها (مثلاً
     * `../.env`) رد می‌شود تا این مسیر هرگز به خواندن فایل دلخواه تبدیل نشود.
     *
     * @return array{disk: string, path: string}|null
     */
    public static function locate(Payment $payment): ?array
    {
        $data = $payment->gateway_data ?? [];
        $path = (string) ($data['receipt_path'] ?? '');
        $disk = (string) ($data['receipt_disk'] ?? self::LEGACY_DISK);

        if (! self::isSafePath($path) || ! array_key_exists($disk, (array) config('filesystems.disks'))) {
            return null;
        }

        return Storage::disk($disk)->exists($path) ? ['disk' => $disk, 'path' => $path] : null;
    }

    public static function isSafePath(string $path): bool
    {
        return str_starts_with($path, self::DIRECTORY . '/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && ! str_contains($path, "\0");
    }
}
