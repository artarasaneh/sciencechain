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
    /** یک آیتم محصول را طبق فیلد action اعمال می‌کند */
    public function apply(AggSite $site, array $product): void
    {
        if (($product['action'] ?? 'upsert') === 'delete') {
            $this->delete($site, $product['external_product_id']);

            return;
        }

        $this->upsert($site, $product);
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

        // slug فقط یک‌بار (هنگام ساخت) تولید می‌شود تا URL صفحه‌ی محصول با آپدیت
        // قیمت/موجودی تغییر نکند
        $slug = $existing?->slug ?: $this->generateUniqueSlug($product['title']);

        return AggRawProduct::withTrashed()->updateOrCreate(
            [
                'agg_site_id'          => $site->id,
                'external_product_id'  => $product['external_product_id'],
            ],
            [
                'external_parent_id' => $product['external_parent_id'] ?? null,
                'title'              => $product['title'],
                'slug'               => $slug,
                'description'        => $product['description'] ?? null,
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
    }

    private function delete(AggSite $site, int|string $externalProductId): void
    {
        AggRawProduct::where('agg_site_id', $site->id)
            ->where('external_product_id', $externalProductId)
            ->delete();
    }

    /** ساخت slug یکتا — هم‌الگو با Modules\Shop\Services\ProductService::generateSlug */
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
