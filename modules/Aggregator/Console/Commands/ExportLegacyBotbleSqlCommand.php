<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Aggregator\Models\AggLegacyImportBatch;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * فاز ۵، بخش ۲.F — Safeguard 1 و 2:
 *   - ستون id اصلاً export نمی‌شود؛ production خودش auto_increment می‌دهد.
 *   - فقط ردیف‌های همین batch (agg_site_id + پنجره‌ی started_at..completed_at)
 *     export می‌شوند — نه یک dump کامل جدول.
 * علاوه بر این، چون agg_site_id عددی این محیط LOCAL تضمینی برابر
 * agg_site_id فروشگاه اصلی روی production نیست، به‌جای عدد ثابت از یک
 * subquery اسکالر (SELECT id FROM agg_sites WHERE is_primary_store=1 LIMIT 1)
 * استفاده می‌شود تا SQL روی هر production ای درست اجرا شود.
 */
class ExportLegacyBotbleSqlCommand extends Command
{
    protected $signature = 'aggregator:export-legacy-botble-sql
                            {--batch= : شناسه (id) batch از agg_legacy_import_batches (پیش‌فرض: آخرین batch با status=completed)}';

    protected $description = 'ساخت فایل SQL فقط-INSERT (بدون id) از نتیجه‌ی یک batch import کاتالوگ قدیمی، برای وارد کردن دستی روی production';

    public function handle(): int
    {
        $batch = $this->option('batch')
            ? AggLegacyImportBatch::find($this->option('batch'))
            : AggLegacyImportBatch::where('status', 'completed')->latest('id')->first();

        if (! $batch) {
            $this->error('batch ای پیدا نشد — اول php artisan aggregator:import-legacy-botble-catalog را اجرا کنید.');

            return self::FAILURE;
        }

        if ($batch->status !== 'completed') {
            $this->error("batch #{$batch->id} هنوز status={$batch->status} است — فقط batch های completed قابل export هستند.");

            return self::FAILURE;
        }

        $rows = AggRawProduct::withTrashed()
            ->where('agg_site_id', $batch->agg_site_id)
            ->whereBetween('created_at', [$batch->started_at, $batch->completed_at])
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            $this->warn("هیچ ردیف جدیدی در پنجره‌ی زمانی batch #{$batch->id} پیدا نشد — فایلی ساخته نشد.");

            return self::SUCCESS;
        }

        $pdo = DB::connection()->getPdo();
        $siteIdExpr = '(SELECT id FROM agg_sites WHERE is_primary_store = 1 LIMIT 1)';

        $columns = [
            'agg_site_id', 'external_product_id', 'external_parent_id', 'title', 'slug',
            'description', 'long_description', 'price', 'stock_quantity', 'stock_status',
            'sku', 'barcode_gtin', 'image_url', 'product_url', 'category_raw',
            'attributes_json', 'is_variation', 'is_visible', 'raw_payload',
            'created_at', 'updated_at',
        ];

        $lines   = [];
        $lines[] = '-- Legacy Botble catalog import — batch #' . $batch->id;
        $lines[] = '-- تولید شده: ' . now()->toDateTimeString() . ' — ' . $rows->count() . ' ردیف';
        $lines[] = '-- بدون ستون id (production خودش AUTO_INCREMENT می‌دهد) — Safeguard 1';
        $lines[] = '-- فقط ردیف‌های این batch — Safeguard 2';
        $lines[] = '-- canonical_product_id عمداً درج نمی‌شود (NULL می‌ماند) — Safeguard 3،';
        $lines[] = '--   تطبیق را با aggregator:match-legacy-botble-products روی production اجرا کنید.';
        $lines[] = '';
        $lines[] = 'START TRANSACTION;';
        $lines[] = '';

        foreach ($rows->chunk(200) as $chunk) {
            $valueRows = [];

            foreach ($chunk as $row) {
                $values = [
                    $siteIdExpr,
                    $pdo->quote((string) $row->external_product_id),
                    $row->external_parent_id === null ? 'NULL' : $pdo->quote((string) $row->external_parent_id),
                    $pdo->quote($row->title),
                    $pdo->quote($row->slug),
                    $row->description === null ? 'NULL' : $pdo->quote($row->description),
                    $row->long_description === null ? 'NULL' : $pdo->quote($row->long_description),
                    $pdo->quote((string) $row->price),
                    $row->stock_quantity === null ? 'NULL' : $pdo->quote((string) $row->stock_quantity),
                    $pdo->quote($row->stock_status),
                    $row->sku === null ? 'NULL' : $pdo->quote($row->sku),
                    $row->barcode_gtin === null ? 'NULL' : $pdo->quote($row->barcode_gtin),
                    $row->image_url === null ? 'NULL' : $pdo->quote($row->image_url),
                    $pdo->quote($row->product_url),
                    $row->category_raw === null ? 'NULL' : $pdo->quote($row->category_raw),
                    $row->attributes_json === null ? 'NULL' : $pdo->quote(json_encode($row->attributes_json, JSON_UNESCAPED_UNICODE)),
                    $row->is_variation ? '1' : '0',
                    $row->is_visible ? '1' : '0',
                    $pdo->quote(json_encode($row->raw_payload, JSON_UNESCAPED_UNICODE)),
                    $pdo->quote($row->created_at->toDateTimeString()),
                    $pdo->quote($row->updated_at->toDateTimeString()),
                ];

                $valueRows[] = '(' . implode(', ', $values) . ')';
            }

            $lines[] = 'INSERT INTO `agg_raw_products` (`' . implode('`, `', $columns) . '`) VALUES';
            $lines[] = implode(",\n", $valueRows) . ';';
            $lines[] = '';
        }

        $lines[] = 'COMMIT;';

        $filename = "aggregator-legacy-import-batch-{$batch->id}.sql";
        Storage::disk('local')->put($filename, implode("\n", $lines));
        $fullPath = Storage::disk('local')->path($filename);

        $this->info("فایل SQL ساخته شد ({$rows->count()} ردیف): {$fullPath}");
        $this->comment('این فایل را از طریق phpMyAdmin روی دیتابیس production وارد کنید.');

        return self::SUCCESS;
    }
}
