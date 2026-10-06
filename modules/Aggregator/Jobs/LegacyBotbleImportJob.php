<?php

namespace Modules\Aggregator\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Modules\Aggregator\Models\AggLegacyImportBatch;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\LegacyBotbleImportService;

/**
 * فاز ۵ — همان الگوی BulkImportProductsJob (فاز ۱) / CsvBulkImportJob (فاز ۴):
 * کلاس queueable که کل کار واقعی را به یک Service واگذار می‌کند و فقط
 * وضعیت batch + لاگ agg_sync_logs را مدیریت می‌کند. با توجه به حجم
 * (~۲۱۰۰ محصول + verify کردن image_url) به‌صورت پیش‌فرض از طریق
 * dispatchSync صدا زده می‌شود (بدون نیاز به queue worker برای اجرای محلی
 * یک‌باره)، ولی چون ShouldQueue را پیاده می‌کند، دستور import می‌تواند با
 * --queue آن را واقعاً روی صف (Redis) هم اجرا کند.
 */
class LegacyBotbleImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public function __construct(
        public readonly int $batchId,
        public readonly bool $verifyImages = true,
    ) {
        $this->tries = (int) config('aggregator.legacy_import_max_tries', 3);
    }

    public function handle(LegacyBotbleImportService $service): void
    {
        // با حجم ~۲۱۰۰ محصول، جمع‌آوری query log توسط ابزارهایی مثل Laravel
        // Debugbar (فعال در محیط local با APP_DEBUG=true) در پایان اجرا
        // memory_limit پیش‌فرض ۱۲۸M را رد می‌کند — داده قبلاً درست ذخیره شده،
        // این کرش فقط در مرحله‌ی گزارش‌گیری بعد از کار واقعی رخ می‌دهد.
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }

        DB::connection()->disableQueryLog();

        $batch = AggLegacyImportBatch::find($this->batchId);

        if (! $batch) {
            return;
        }

        try {
            $service->run($batch, $this->verifyImages);

            AggSyncLog::record(
                siteId: $batch->agg_site_id,
                eventType: 'legacy_botble_import',
                status: 'success',
                payloadSizeBytes: $batch->total_processed,
            );
        } catch (\Throwable $e) {
            $batch->forceFill([
                'status'          => 'failed',
                'failure_message' => $e->getMessage(),
                'completed_at'    => now(),
            ])->save();

            AggSyncLog::record(
                siteId: $batch->agg_site_id,
                eventType: 'legacy_botble_import',
                status: 'failed',
                errorMessage: $e->getMessage(),
            );

            throw $e;
        }
    }
}
