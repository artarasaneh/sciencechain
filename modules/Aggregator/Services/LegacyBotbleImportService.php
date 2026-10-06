<?php

namespace Modules\Aggregator\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Aggregator\Models\AggLegacyImportBatch;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * فاز ۵ — وارد کردن کاتالوگ قدیمی Botble (touchvitrin.com legacy) به
 * primary store ماژول Aggregator. فقط از جداول staging محلی (legacy_ec_products،
 * legacy_slugs، legacy_ec_product_categories، legacy_ec_product_category_product)
 * می‌خواند — همه‌ی نوشتن‌ها از طریق ProductSyncService::apply() انجام می‌شود
 * (بدون مسیر نوشتن موازی سوم، طبق الزام فازهای ۳/۴).
 *
 * Safeguard 3: canonical_product_id همیشه NULL باقی می‌ماند — پایپ‌لاین
 * تطبیق (MatchingService) عمداً اینجا صدا زده نمی‌شود؛ فقط بعد از این‌که
 * SQL خروجی روی production درج شد، دستور جدا aggregator:match-legacy-botble-products
 * باید روی production اجرا شود.
 */
class LegacyBotbleImportService
{
    private const PRODUCT_SLUG_TYPE = 'Botble\\Ecommerce\\Models\\Product';

    public function __construct(private readonly ProductSyncService $productSyncService)
    {
    }

    public function run(AggLegacyImportBatch $batch, bool $verifyImages = true): void
    {
        $site = $batch->site;

        $slugsByProductId       = $this->loadSlugMap();
        $categoriesById         = $this->loadCategories();
        $categoryIdsByProductId = $this->loadCategoryPivot();

        // اسلاگ‌هایی که در سایت‌های دیگر (نه primary store) قبلاً استفاده شده‌اند —
        // برای رد کردن تداخل به‌جای overwrite خاموش (بخش ۰.۴ و بخش ۴ اسپک)
        $legacySlugValues = array_values($slugsByProductId);
        $slugsOwnedByOtherSites = AggRawProduct::withTrashed()
            ->where('agg_site_id', '!=', $site->id)
            ->whereIn('slug', $legacySlugValues)
            ->pluck('slug')
            ->flip()
            ->all();

        // external_product_id هایی که این سایت (primary store) از قبل دارد —
        // برای تشخیص created/updated و اجتناب از N+1 query در حلقه (بخش ۴.F —
        // idempotent باید بماند)
        $existingExternalIds = AggRawProduct::withTrashed()
            ->where('agg_site_id', $site->id)
            ->pluck('external_product_id')
            ->flip()
            ->all();

        $totalProcessed = 0;
        $createdCount   = 0;
        $updatedCount   = 0;
        $skipped        = [];
        /** @var array<int, string> external_product_id => image_url */
        $imagesToVerify = [];

        DB::table('legacy_ec_products')
            ->where('is_variation', 0)
            ->orderBy('id')
            ->chunk(200, function ($rows) use (
                $site,
                $slugsByProductId,
                $slugsOwnedByOtherSites,
                $existingExternalIds,
                $categoriesById,
                $categoryIdsByProductId,
                &$totalProcessed,
                &$createdCount,
                &$updatedCount,
                &$skipped,
                &$imagesToVerify,
            ) {
                foreach ($rows as $row) {
                    $totalProcessed++;

                    $slug = $slugsByProductId[$row->id] ?? null;

                    if ($slug === null) {
                        $skipped[] = ['external_product_id' => $row->id, 'reason' => 'missing_slug'];
                        continue;
                    }

                    $alreadyOwnedByThisSite = isset($existingExternalIds[$row->id]);

                    if (! $alreadyOwnedByThisSite && isset($slugsOwnedByOtherSites[$slug])) {
                        $skipped[] = ['external_product_id' => $row->id, 'reason' => "slug_collision_with_other_site: {$slug}"];
                        continue;
                    }

                    $price = $row->sale_price ?? $row->price;

                    if ($price === null) {
                        $skipped[] = ['external_product_id' => $row->id, 'reason' => 'missing_price'];
                        continue;
                    }

                    $stockStatus = $this->mapStockStatus($row->stock_status);

                    if ($stockStatus === null) {
                        $skipped[] = ['external_product_id' => $row->id, 'reason' => "unmapped_stock_status: {$row->stock_status}"];
                        continue;
                    }

                    $categoryIds = $categoryIdsByProductId[$row->id] ?? [];
                    $categoryRaw = null;
                    $additionalCategories = [];

                    if ($categoryIds !== []) {
                        $primaryCategoryId   = $categoryIds[0];
                        $categoryRaw         = $this->buildBreadcrumb($primaryCategoryId, $categoriesById);
                        $additionalCategories = array_slice($categoryIds, 1);
                    }

                    $imageUrl = $this->buildImageUrl($row->image);
                    $wasNew = ! $alreadyOwnedByThisSite;

                    $product = $this->productSyncService->apply($site, [
                        'action'               => 'upsert',
                        'external_product_id'  => $row->id,
                        'title'                => $row->name,
                        'slug'                 => $slug,
                        'description'          => $row->description !== '' ? $row->description : null,
                        'long_description'     => $row->content !== null && $row->content !== '' ? $row->content : null,
                        'price'                => $price,
                        'stock_quantity'       => $row->quantity,
                        'stock_status'         => $stockStatus,
                        'sku'                  => $row->sku,
                        'image_url'            => $imageUrl,
                        'product_url'          => rtrim(config('aggregator.legacy_import_product_base_url'), '/') . '/' . $slug,
                        'category_raw'         => $categoryRaw,
                        'attributes'           => $additionalCategories !== [] ? ['additional_categories' => $additionalCategories] : null,
                        'is_variation'         => false,
                        'skip_matching'        => true,
                    ]);

                    if ($wasNew) {
                        $createdCount++;
                    } else {
                        $updatedCount++;
                    }

                    if ($imageUrl !== null) {
                        $imagesToVerify[$product->external_product_id] = $imageUrl;
                    }
                }
            });

        [$imagesOk, $imagesBroken] = $verifyImages
            ? $this->verifyImageUrls($imagesToVerify)
            : [0, []];

        $batch->forceFill([
            'status'                 => 'completed',
            'total_processed'        => $totalProcessed,
            'created_count'          => $createdCount,
            'updated_count'          => $updatedCount,
            'skipped_count'          => count($skipped),
            'skipped_json'           => $skipped,
            'images_verified_ok'     => $imagesOk,
            'images_verified_broken' => count($imagesBroken),
            'broken_images_json'     => $imagesBroken,
            'completed_at'           => now(),
        ])->save();
    }

    /** @return array<int, string> product_id => slug */
    private function loadSlugMap(): array
    {
        return DB::table('legacy_slugs')
            ->where('reference_type', self::PRODUCT_SLUG_TYPE)
            ->pluck('key', 'reference_id')
            ->all();
    }

    /** @return array<int, array{name: string, parent_id: int}> */
    private function loadCategories(): array
    {
        return DB::table('legacy_ec_product_categories')
            ->get(['id', 'name', 'parent_id'])
            ->keyBy('id')
            ->map(fn ($c) => ['name' => $c->name, 'parent_id' => (int) $c->parent_id])
            ->all();
    }

    /** @return array<int, list<int>> product_id => [category_id, ...] در ترتیب اولین‌بار دیده‌شدن */
    private function loadCategoryPivot(): array
    {
        $map = [];

        foreach (DB::table('legacy_ec_product_category_product')->get(['product_id', 'category_id']) as $row) {
            $map[$row->product_id][] = (int) $row->category_id;
        }

        return $map;
    }

    /** @param array<int, array{name: string, parent_id: int}> $categoriesById */
    private function buildBreadcrumb(int $categoryId, array $categoriesById): ?string
    {
        $chain   = [];
        $current = $categoryId;
        $guard   = 0;

        while ($current !== 0 && isset($categoriesById[$current]) && $guard < 20) {
            $chain[] = $categoriesById[$current]['name'];
            $current = $categoriesById[$current]['parent_id'];
            $guard++;
        }

        if ($chain === []) {
            return null;
        }

        return implode(' > ', array_reverse($chain));
    }

    private function buildImageUrl(?string $image): ?string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return null;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        return rtrim(config('aggregator.legacy_import_image_base_url'), '/') . '/' . $image;
    }

    private function mapStockStatus(string $raw): ?string
    {
        return match ($raw) {
            'in_stock'  => 'instock',
            'out_of_stock' => 'outofstock',
            default => null,
        };
    }

    /**
     * @param array<int, string> $imagesByProductId
     * @return array{0: int, 1: list<array{external_product_id: int, image_url: string}>}
     */
    private function verifyImageUrls(array $imagesByProductId): array
    {
        if ($imagesByProductId === []) {
            return [0, []];
        }

        $timeout     = (int) config('aggregator.legacy_import_http_timeout', 8);
        $concurrency = (int) config('aggregator.legacy_import_http_concurrency', 20);

        $ok     = 0;
        $broken = [];

        foreach (array_chunk($imagesByProductId, $concurrency, true) as $chunk) {
            // redirect را دنبال نکن: سرور production برای فایل‌های ناموجود به‌جای
            // ۴۰۴ واقعی، ۳۰۲ به صفحه اصلی می‌دهد — دنبال کردن خودکار redirect
            // (رفتار پیش‌فرض Guzzle) باعث می‌شد هر لینک شکسته هم «موفق» (۲۰۰
            // صفحه اصلی) گزارش شود
            $responses = Http::pool(fn ($pool) => array_map(
                fn ($url) => $pool->timeout($timeout)->withOptions(['allow_redirects' => false])->head($url),
                array_values($chunk),
            ));

            $productIds = array_keys($chunk);

            foreach ($responses as $index => $response) {
                $productId = $productIds[$index];
                $url       = $chunk[$productId];

                if ($response instanceof \Throwable || ! $response->successful()) {
                    $broken[] = ['external_product_id' => $productId, 'image_url' => $url];
                } else {
                    $ok++;
                }
            }
        }

        return [$ok, $broken];
    }
}
