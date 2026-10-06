<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Aggregator\Models\AggCategory;

/**
 * فاز ۶، بخش ۲.B — وارد کردن درخت ۱۴۳ دسته‌بندی واقعی Botble از جدول staging
 * محلی legacy_ec_product_categories (همان جدول phpMyAdmin-into-local-dev
 * فاز ۵) به agg_categories، با حفظ عین همان id های منبع (بدون تولید مجدد) —
 * تا pivot دیتای فاز ۵ (ec_product_category_product) بدون جدول ترجمه در
 * فاز بعد (backfill-legacy-product-categories) قابل استفاده مستقیم بماند.
 *
 * idempotent — با updateOrCreate روی id، اجرای مجدد رکورد تکراری نمی‌سازد.
 * دو پاس: پاس اول همه ردیف‌ها را با parent_id=null درج/به‌روزرسانی می‌کند
 * (تا FK self-reference هرگز به یک id هنوز-درج-نشده اشاره نکند)، پاس دوم
 * parent_id واقعی را ست می‌کند.
 */
class ImportCategoryTreeCommand extends Command
{
    protected $signature = 'aggregator:import-category-tree';

    protected $description = 'وارد کردن درخت ۱۴۳ دسته‌بندی واقعی Botble (از جدول staging محلی legacy_ec_product_categories) به agg_categories — فقط اجرای محلی، طبق فاز ۶';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('legacy_ec_product_categories')) {
            $this->error('جدول staging محلی legacy_ec_product_categories پیدا نشد — اول ec_product_categories.sql را با phpMyAdmin/mysql وارد دیتابیس محلی کنید.');

            return self::FAILURE;
        }

        // فاز ۰۷ (پیگیری) — slug واقعی Botble از جدول polymorphic اسلاگ خودش
        // می‌آید (legacy_slugs، reference_type=ProductCategory)، نه از
        // Str::slug($name) — چون آدرس واقعی سایت قدیمی (مثلاً
        // touchvitrin.com/product-categories/cosmetics) هیچ ربطی به نام
        // فارسی دسته ندارد؛ استفاده از Str::slug باعث می‌شد ۱۴۲ از ۱۴۳ آدرس
        // ایندکس‌شده‌ی قدیمی گوگل بعد از این فاز بشکنند
        if (! DB::getSchemaBuilder()->hasTable('legacy_slugs')) {
            $this->error('جدول staging محلی legacy_slugs پیدا نشد — بدون آن slug واقعی دسته‌بندی‌ها قابل بازیابی نیست (Str::slug($name) آدرس قدیمی سایت را حفظ نمی‌کند). اول جدول slugs از دیتابیس Botble قدیمی export و به legacy_slugs وارد کنید.');

            return self::FAILURE;
        }

        $rows = DB::table('legacy_ec_product_categories')->orderBy('id')->get();

        if ($rows->isEmpty()) {
            $this->warn('جدول staging خالی است — چیزی وارد نشد.');

            return self::SUCCESS;
        }

        $legacySlugs = DB::table('legacy_slugs')
            ->where('reference_type', 'Botble\\Ecommerce\\Models\\ProductCategory')
            ->pluck('key', 'reference_id');

        $imageBaseUrl = rtrim(config('aggregator.legacy_import_image_base_url'), '/') . '/';

        $created = 0;
        $updated = 0;
        $fallbackSlugIds = [];

        DB::transaction(function () use ($rows, $legacySlugs, $imageBaseUrl, &$created, &$updated, &$fallbackSlugIds) {
            // پاس اول — بدون parent_id (self-FK)
            foreach ($rows as $row) {
                $existed = AggCategory::whereKey($row->id)->exists();

                $realSlug = $legacySlugs[$row->id] ?? null;
                if ($realSlug === null) {
                    $fallbackSlugIds[] = $row->id;
                }

                AggCategory::updateOrCreate(
                    ['id' => $row->id],
                    [
                        'parent_id'   => null,
                        'name'        => $row->name,
                        'slug'        => $realSlug ?? (Str::slug($row->name) ?: ('category-' . $row->id)),
                        'image'       => blank($row->image) ? null : $imageBaseUrl . $row->image,
                        'order'       => (int) $row->order,
                        'is_featured' => (bool) $row->is_featured,
                        'created_at'  => $row->created_at,
                        'updated_at'  => $row->updated_at,
                    ],
                );

                $existed ? $updated++ : $created++;
            }

            // پاس دوم — parent_id واقعی (0 در منبع یعنی ریشه = NULL)
            foreach ($rows as $row) {
                $parentId = ((int) $row->parent_id) === 0 ? null : (int) $row->parent_id;

                AggCategory::whereKey($row->id)->update(['parent_id' => $parentId]);
            }
        });

        $this->info("درخت دسته‌بندی وارد شد: {$rows->count()} ردیف (ایجاد: {$created}، به‌روزرسانی: {$updated}).");

        if ($fallbackSlugIds !== []) {
            $this->warn(
                count($fallbackSlugIds) . ' دسته‌بندی slug واقعی در legacy_slugs نداشتند و با Str::slug($name) '
                . 'جایگزین شدند (آدرس قدیمی این‌ها حفظ نمی‌شود): id ' . implode(', ', $fallbackSlugIds)
            );
        }

        return self::SUCCESS;
    }
}
