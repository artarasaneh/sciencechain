<?php

namespace Modules\Aggregator\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Aggregator\Models\AggCsvImportBatch;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\CsvImportService;

/**
 * فاز ۴، بخش ۲.C — commit فایل‌های CSV بزرگ‌تر از آستانه (پیش‌فرض ۵۰۰ ردیف)
 * روی صف اجرا می‌شود تا درخواست HTTP ادمین را مسدود نکند — همان الگوی
 * BulkImportProductsJob (فاز ۱).
 */
class CsvBulkImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public function __construct(public readonly int $batchId)
    {
        $this->tries = (int) config('aggregator.csv_import_max_tries', 3);
    }

    public function handle(CsvImportService $csvImportService): void
    {
        $batch = AggCsvImportBatch::find($this->batchId);

        if (! $batch) {
            return;
        }

        try {
            $csvImportService->commit($batch);
        } catch (\Throwable $e) {
            $batch->forceFill([
                'status'          => 'failed',
                'failure_message' => $e->getMessage(),
            ])->save();

            AggSyncLog::record(
                siteId: $batch->agg_site_id,
                eventType: 'csv_bulk_import',
                status: 'failed',
                errorMessage: $e->getMessage(),
            );

            throw $e;
        }
    }
}
