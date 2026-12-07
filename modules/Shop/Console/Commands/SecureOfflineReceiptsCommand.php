<?php

namespace Modules\Shop\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\OfflineReceipts;

/**
 * انتقال فیش‌های واریزِ قدیمی از دیسک `public` (زیر ریشه‌ی وب) به دیسک خصوصی.
 *
 * php artisan shop:secure-offline-receipts [--dry-run]
 *
 * دو گام، هر دو تکرارپذیر:
 *  ۱. هر فایلِ پوشه‌ی فیش‌ها روی `public` کپی، با اندازه تأیید، و بعد از
 *     `public` پاک می‌شود — حتی فایلی که هیچ پرداختی به آن اشاره نمی‌کند،
 *     چون هدف این است که آن پوشه روی وب خالی شود.
 *  ۲. پرداخت‌هایی که هنوز به `public` اشاره می‌کنند و فایلشان حالا روی دیسک
 *     خصوصی است، `receipt_disk` تازه می‌گیرند.
 */
class SecureOfflineReceiptsCommand extends Command
{
    protected $signature   = 'shop:secure-offline-receipts {--dry-run : فقط گزارش، بدون جابه‌جایی}';
    protected $description = 'انتقال فیش‌های واریز پرداخت آفلاین از دیسک public به دیسک خصوصی';

    public function handle(): int
    {
        $dry    = (bool) $this->option('dry-run');
        $target = OfflineReceipts::disk();

        if ($target === OfflineReceipts::LEGACY_DISK) {
            $this->error('دیسک فیش‌ها (payment.gateways.offline.receipt_disk) خودش public است؛ انتقالی انجام نشد.');
            return self::FAILURE;
        }

        $from = Storage::disk(OfflineReceipts::LEGACY_DISK);
        $to   = Storage::disk($target);

        $moved = 0;
        $failed = 0;

        foreach ($from->allFiles(OfflineReceipts::DIRECTORY) as $path) {
            if ($dry) {
                $this->line("انتقال: {$path}");
                $moved++;
                continue;
            }

            if (! $to->exists($path)) {
                $to->writeStream($path, $from->readStream($path));
            }

            // فقط وقتی کپی کامل است اصل پاک می‌شود
            if ($to->exists($path) && $to->size($path) === $from->size($path)) {
                $from->delete($path);
                $moved++;
            } else {
                $this->warn("کپی ناقص، اصل دست‌نخورده ماند: {$path}");
                $failed++;
            }
        }

        $relinked = 0;
        $missing  = 0;

        Payment::where('gateway', 'offline')->chunkById(200, function ($payments) use ($dry, $to, $target, &$relinked, &$missing) {
            foreach ($payments as $payment) {
                $data = $payment->gateway_data ?? [];
                $path = (string) ($data['receipt_path'] ?? '');

                if ($path === '' || ($data['receipt_disk'] ?? OfflineReceipts::LEGACY_DISK) === $target) {
                    continue;
                }

                if (! $dry && ! $to->exists($path)) {
                    $this->warn("فایل فیش پرداخت {$payment->payment_ref} پیدا نشد: {$path}");
                    $missing++;
                    continue;
                }

                if (! $dry) {
                    $payment->update(['gateway_data' => array_merge($data, ['receipt_disk' => $target])]);
                }
                $relinked++;
            }
        });

        $prefix = $dry ? '[آزمایشی] ' : '';
        $this->info("{$prefix}فایل منتقل‌شده: {$moved} · پرداخت به‌روزشده: {$relinked} · فایل گم‌شده: {$missing} · کپی ناموفق: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
