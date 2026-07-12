<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Aggregator\Models\AggCategory;

/**
 * فاز ۶ — ساخت SQL فقط-INSERT (با id های حفظ‌شده ۱ تا ۱۴۳ منبع Botble) از
 * agg_categories محلی، برای وارد کردن دستی روی production از طریق phpMyAdmin.
 *
 * برخلاف export محصولات فاز ۵ (که id تولید می‌شد و export باید بدون ستون id
 * انجام می‌شد)، اینجا id عمداً همان id منبع است — پس export همیشه شامل ستون
 * id است و با ON DUPLICATE KEY UPDATE ایمن و idempotent روی production
 * قابل اجرای مجدد است.
 */
class ExportCategoryTreeSqlCommand extends Command
{
    protected $signature = 'aggregator:export-category-tree-sql';

    protected $description = 'ساخت فایل SQL از agg_categories محلی (با id های حفظ‌شده)، برای وارد کردن دستی روی production';

    public function handle(): int
    {
        $rows = AggCategory::orderBy('id')->get();

        if ($rows->isEmpty()) {
            $this->warn('agg_categories خالی است — اول php artisan aggregator:import-category-tree را اجرا کنید.');

            return self::SUCCESS;
        }

        $pdo = DB::connection()->getPdo();

        $columns = ['id', 'parent_id', 'name', 'slug', 'image', 'order', 'is_featured', 'created_at', 'updated_at'];

        $lines   = [];
        $lines[] = '-- Aggregator category tree (agg_categories) — id های حفظ‌شده منبع Botble (۱ تا ۱۴۳)';
        $lines[] = '-- تولید شده: ' . now()->toDateTimeString() . ' — ' . $rows->count() . ' ردیف';
        $lines[] = '-- idempotent: ON DUPLICATE KEY UPDATE — اجرای مجدد امن است';
        $lines[] = '';
        $lines[] = 'START TRANSACTION;';
        $lines[] = '';

        foreach ($rows->chunk(200) as $chunk) {
            $valueRows = [];

            foreach ($chunk as $row) {
                $values = [
                    (string) $row->id,
                    $row->parent_id === null ? 'NULL' : (string) $row->parent_id,
                    $pdo->quote($row->name),
                    $pdo->quote($row->slug),
                    $row->image === null ? 'NULL' : $pdo->quote($row->image),
                    (string) $row->order,
                    $row->is_featured ? '1' : '0',
                    $pdo->quote($row->created_at->toDateTimeString()),
                    $pdo->quote($row->updated_at->toDateTimeString()),
                ];

                $valueRows[] = '(' . implode(', ', $values) . ')';
            }

            $lines[] = 'INSERT INTO `agg_categories` (`' . implode('`, `', $columns) . '`) VALUES';
            $lines[] = implode(",\n", $valueRows);
            $lines[] = 'ON DUPLICATE KEY UPDATE `parent_id` = VALUES(`parent_id`), `name` = VALUES(`name`),'
                . ' `slug` = VALUES(`slug`), `image` = VALUES(`image`), `order` = VALUES(`order`),'
                . ' `is_featured` = VALUES(`is_featured`), `updated_at` = VALUES(`updated_at`);';
            $lines[] = '';
        }

        $lines[] = 'COMMIT;';

        $filename = 'aggregator-category-tree.sql';
        Storage::disk('local')->put($filename, implode("\n", $lines));
        $fullPath = Storage::disk('local')->path($filename);

        $this->info("فایل SQL ساخته شد ({$rows->count()} ردیف): {$fullPath}");
        $this->comment('این فایل را از طریق phpMyAdmin روی دیتابیس production وارد کنید — قبل از export-legacy-category-backfill-sql.');

        return self::SUCCESS;
    }
}
