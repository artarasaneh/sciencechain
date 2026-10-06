<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Aggregator\Models\AggSite;

/**
 * فاز ۶، بخش ۲.C — پیوند محصولات primary store (که در فاز ۵ وارد شدند) به
 * دسته‌بندی‌های واقعی، با استفاده از pivot دیتای Botble (جدول staging محلی
 * legacy_ec_product_category_product) — تطبیق دقیق بر اساس id، نه fuzzy
 * text matching.
 *
 * scoping بحرانی: product_id در pivot منبع فقط داخل همان سایت Botble معنا
 * دارد؛ چون external_product_id در agg_raw_products فقط PER SITE یکتاست،
 * این پیوند فقط به رکوردهای agg_site_id = فروشگاه اصلی محدود می‌شود.
 *
 * idempotent — کلید primary مرکب (category_id, agg_raw_product_id) در
 * جدول agg_category_product با insertOrIgnore تضمین می‌کند اجرای مجدد
 * ردیف تکراری نسازد.
 */
class BackfillLegacyProductCategoriesCommand extends Command
{
    protected $signature = 'aggregator:backfill-legacy-product-categories';

    protected $description = 'پیوند دادن محصولات وارد‌شده فروشگاه اصلی (فاز ۵) به دسته‌بندی‌های واقعی، از روی pivot دیتای Botble — فقط اجرای محلی، طبق فاز ۶';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('legacy_ec_product_category_product')) {
            $this->error('جدول staging محلی legacy_ec_product_category_product پیدا نشد — اول ec_product_category_product.sql را با phpMyAdmin/mysql وارد دیتابیس محلی کنید.');

            return self::FAILURE;
        }

        $site = AggSite::where('is_primary_store', true)->first();

        if (! $site) {
            $this->error('سایت فروشگاه اصلی پیدا نشد — اول php artisan aggregator:setup-primary-store را اجرا کنید.');

            return self::FAILURE;
        }

        if (! DB::getSchemaBuilder()->hasTable('agg_categories') || DB::table('agg_categories')->count() === 0) {
            $this->error('agg_categories خالی است — اول php artisan aggregator:import-category-tree را اجرا کنید.');

            return self::FAILURE;
        }

        $pivotRows = DB::table('legacy_ec_product_category_product')->get(['category_id', 'product_id']);

        $rawProductIdByExternalId = DB::table('agg_raw_products')
            ->where('agg_site_id', $site->id)
            ->pluck('id', 'external_product_id');

        $insertRows  = [];
        $unmatched   = [];
        $matchedRows = 0;

        foreach ($pivotRows as $pivotRow) {
            $rawProductId = $rawProductIdByExternalId->get($pivotRow->product_id);

            if ($rawProductId === null) {
                $unmatched[] = ['category_id' => $pivotRow->category_id, 'product_id' => $pivotRow->product_id];

                continue;
            }

            $matchedRows++;
            $insertRows[] = [
                'category_id'        => $pivotRow->category_id,
                'agg_raw_product_id' => $rawProductId,
                'created_at'         => now(),
                'updated_at'         => now(),
            ];
        }

        $createdCount = 0;

        foreach (array_chunk($insertRows, 500) as $chunk) {
            $before = DB::table('agg_category_product')->count();
            DB::table('agg_category_product')->insertOrIgnore($chunk);
            $after = DB::table('agg_category_product')->count();
            $createdCount += ($after - $before);
        }

        $this->newLine();
        $this->info('نتیجه backfill:');
        $this->table(['فیلد', 'مقدار'], [
            ['کل ردیف‌های pivot منبع', $pivotRows->count()],
            ['تطبیق‌یافته (matched)', $matchedRows],
            ['واقعاً درج‌شده (ردیف جدید)', $createdCount],
            ['قبلاً موجود بود (idempotent skip)', $matchedRows - $createdCount],
            ['تطبیق‌نیافته (unmatched)', count($unmatched)],
        ]);

        if ($unmatched !== []) {
            $this->newLine();
            $this->comment('ردیف‌های pivot بدون محصول متناظر در agg_raw_products (مثلاً از ۲۱ محصول رد‌شده فاز ۵ یا واریشن‌های حذف‌شده):');

            foreach (array_slice($unmatched, 0, 50) as $u) {
                $this->line("  - category_id={$u['category_id']}, product_id={$u['product_id']}");
            }

            if (count($unmatched) > 50) {
                $this->line('  ... و ' . (count($unmatched) - 50) . ' مورد دیگر');
            }
        }

        return self::SUCCESS;
    }
}
