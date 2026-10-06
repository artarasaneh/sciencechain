<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * فاز ۶ — ساخت SQL برای پیوند agg_category_product روی production.
 *
 * چالش: agg_raw_product_id یک id محلی auto-increment است که با id همان
 * ردیف روی production یکی نیست (دقیقاً همان مشکلی که فاز ۵ با یک subquery
 * روی agg_site_id حل کرد). راه‌حل اینجا مشابه است: به‌جای نوشتن id محلی،
 * برای هر (category_id, external_product_id) یک INSERT...SELECT با JOIN
 * روی agg_raw_products.external_product_id (محدود به همان agg_site_id
 * فروشگاه اصلی، از طریق subquery اسکالر) ساخته می‌شود — تا id واقعی
 * production در لحظه import محاسبه شود، نه این‌که از محیط محلی کپی شود.
 *
 * منبع دیتا مستقیماً همان جدول staging محلی legacy_ec_product_category_product
 * است (نه agg_category_product محلی) — چون این جدول staging دقیقاً همان
 * pivot خام Botble است که باید روی production هم (با external_product_id
 * که آنجا هم صادق است) resolve شود؛ اگر یک product_id روی production
 * راوپروداکت متناظر نداشته باشد (مثلاً یکی از ۲۱ محصول رد‌شده فاز ۵)، JOIN
 * به‌سادگی صفر ردیف برایش تولید می‌کند — بدون نیاز به فیلتر جداگانه.
 */
class ExportLegacyCategoryBackfillSqlCommand extends Command
{
    protected $signature = 'aggregator:export-legacy-category-backfill-sql';

    protected $description = 'ساخت فایل SQL برای پیوند دسته‌بندی محصولات فروشگاه اصلی روی production، از روی pivot دیتای Botble';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('legacy_ec_product_category_product')) {
            $this->error('جدول staging محلی legacy_ec_product_category_product پیدا نشد.');

            return self::FAILURE;
        }

        $pivotRows = DB::table('legacy_ec_product_category_product')
            ->orderBy('category_id')
            ->get(['category_id', 'product_id']);

        if ($pivotRows->isEmpty()) {
            $this->warn('جدول staging خالی است — چیزی export نشد.');

            return self::SUCCESS;
        }

        $pdo = DB::connection()->getPdo();
        $siteIdExpr = '(SELECT id FROM agg_sites WHERE is_primary_store = 1 LIMIT 1)';

        $lines   = [];
        $lines[] = '-- Aggregator legacy category backfill (agg_category_product)';
        $lines[] = '-- تولید شده: ' . now()->toDateTimeString() . ' — ' . $pivotRows->count() . ' ردیف pivot منبع';
        $lines[] = '-- هر ردیف از طریق external_product_id + agg_site_id فروشگاه اصلی resolve می‌شود (نه id محلی)';
        $lines[] = '-- ردیف‌هایی که هیچ agg_raw_products متناظری پیدا نکنند (مثلاً محصولات رد‌شده فاز ۵)، JOIN صفر ردیف تولید می‌کند — بدون خطا';
        $lines[] = '-- اجرا فقط بعد از aggregator-category-tree.sql';
        $lines[] = '';
        $lines[] = 'START TRANSACTION;';
        $lines[] = '';

        foreach ($pivotRows->chunk(500) as $chunk) {
            $valueRows = [];

            foreach ($chunk as $row) {
                $valueRows[] = 'SELECT ' . (int) $row->category_id . ' AS category_id, '
                    . $pdo->quote((string) $row->product_id) . ' AS external_product_id';
            }

            $lines[] = 'INSERT INTO `agg_category_product` (`category_id`, `agg_raw_product_id`, `created_at`, `updated_at`)';
            $lines[] = 'SELECT v.category_id, arp.id, NOW(), NOW()';
            $lines[] = 'FROM (';
            $lines[] = implode("\nUNION ALL\n", $valueRows);
            $lines[] = ') v';
            $lines[] = 'INNER JOIN `agg_raw_products` arp';
            $lines[] = '  ON arp.external_product_id = v.external_product_id';
            $lines[] = "  AND arp.agg_site_id = {$siteIdExpr}";
            $lines[] = 'ON DUPLICATE KEY UPDATE `updated_at` = VALUES(`updated_at`);';
            $lines[] = '';
        }

        $lines[] = 'COMMIT;';

        $filename = 'aggregator-legacy-category-backfill.sql';
        Storage::disk('local')->put($filename, implode("\n", $lines));
        $fullPath = Storage::disk('local')->path($filename);

        $this->info("فایل SQL ساخته شد ({$pivotRows->count()} ردیف منبع): {$fullPath}");
        $this->comment('این فایل را از طریق phpMyAdmin روی دیتابیس production وارد کنید — بعد از aggregator-category-tree.sql.');

        return self::SUCCESS;
    }
}
