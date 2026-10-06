<?php

namespace Modules\Aggregator\Services;

use Illuminate\Support\Str;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;

/**
 * اعمال upsert/delete محصولات دریافتی از TouchVers روی agg_raw_products.
 * توسط هم incremental sync (push) و هم bulk import job (pull) استفاده می‌شود.
 */
class ProductSyncService
{
    public function __construct(private readonly MatchingService $matchingService)
    {
    }

    /**
     * یک آیتم محصول را طبق فیلد action اعمال می‌کند.
     * برای action=upsert رکورد نهایی را برمی‌گرداند (مثلاً برای گرفتن slug
     * تازه‌تولیدشده توسط فراخوان‌های دیگر مثل CRUD دستی ادمین در فاز ۳) —
     * برای delete همیشه null است. فراخوان‌های قبلی (sync/bulk-import) که
     * void در نظر می‌گرفتند بدون تغییر کار می‌کنند چون مقدار را نادیده می‌گیرند.
     */
    public function apply(AggSite $site, array $product): ?AggRawProduct
    {
        if (($product['action'] ?? 'upsert') === 'delete') {
            $this->delete($site, $product['external_product_id']);

            return null;
        }

        return $this->upsert($site, $product);
    }

    private function upsert(AggSite $site, array $product): AggRawProduct
    {
        // withTrashed چون unique constraint روی (agg_site_id, external_product_id)
        // شامل رکوردهای soft-deleted هم می‌شود؛ در غیر این‌صورت upsert مجدد بعد
        // از یک delete با خطای duplicate key مواجه می‌شود
        $existing = AggRawProduct::withTrashed()
            ->where('agg_site_id', $site->id)
            ->where('external_product_id', $product['external_product_id'])
            ->first();

        $isNew = $existing === null;

        // slug فقط یک‌بار (هنگام ساخت) تولید می‌شود تا URL صفحه‌ی محصول با آپدیت
        // قیمت/موجودی تغییر نکند. اگر payload خودش slug صریح بدهد (مثلاً فاز ۵ —
        // حفظ دقیق اسلاگ Botble قدیمی)، همان استفاده می‌شود؛ در غیر این‌صورت
        // مثل قبل تولید خودکار از عنوان.
        $slug = $existing?->slug ?: ($product['slug'] ?? $this->generateUniqueSlug($product['title']));

        $raw = AggRawProduct::withTrashed()->updateOrCreate(
            [
                'agg_site_id'          => $site->id,
                'external_product_id'  => $product['external_product_id'],
            ],
            [
                'external_parent_id' => $product['external_parent_id'] ?? null,
                'title'              => $product['title'],
                'slug'               => $slug,
                'description'        => $product['description'] ?? null,
                'long_description'   => $product['long_description'] ?? null,
                'price'              => $product['price'],
                'stock_quantity'     => $product['stock_quantity'] ?? null,
                'stock_status'       => $product['stock_status'],
                'sku'                => $product['sku'] ?? null,
                'barcode_gtin'       => $product['barcode_gtin'] ?? null,
                'image_url'          => $product['image_url'] ?? null,
                'product_url'        => $product['product_url'],
                'category_raw'       => $product['category_raw'] ?? null,
                'attributes_json'    => $product['attributes'] ?? null,
                'is_variation'       => $product['is_variation'] ?? false,
                'raw_payload'        => $product,
                'deleted_at'         => null,
            ],
        );

        // تطبیق فقط برای محصولات تازه وارد شده اجرا می‌شود — sync های بعدی
        // (آپدیت قیمت/موجودی) این محصول قبلاً یا لینک شده یا خودش canonical
        // شده و نباید دوباره پردازش شود. skip_matching فقط توسط فاز ۵ (legacy
        // botble import) صریحاً true فرستاده می‌شود — Safeguard 3: تطبیق برای
        // این ردیف‌ها باید بعداً و جدا روی production اجرا شود، چون محیط
        // import محلی دید واقعی به داده‌های سایر فروشندگان ندارد
        if ($isNew && ($product['skip_matching'] ?? false) === false) {
            $this->matchingService->processNewProduct($raw);
        }

        return $raw;
    }

    private function delete(AggSite $site, int|string $externalProductId): void
    {
        AggRawProduct::where('agg_site_id', $site->id)
            ->where('external_product_id', $externalProductId)
            ->delete();
    }

    /** ساخت slug یکتا — با همان الگوی افزایش شماره که در جای دیگری از پروژه هم استفاده شده */
    private function generateUniqueSlug(string $title): string
    {
        $base  = Str::slug($title) ?: 'product';
        $final = $base;
        $i     = 1;

        while (AggRawProduct::withTrashed()->where('slug', $final)->exists()) {
            $final = "{$base}-{$i}";
            $i++;
        }

        return $final;
    }
}
