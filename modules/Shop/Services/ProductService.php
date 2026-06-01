<?php

namespace Modules\Shop\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductTag;
use Modules\Shop\Repositories\Contracts\ProductRepositoryInterface;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepo,
    ) {}

    /**
     * ساخت محصول جدید با تصاویر، دسته‌بندی‌ها، برچسب‌ها و meta
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $data['slug'] = $this->generateSlug($data['title'], $data['slug'] ?? null);

            // آپلود تصاویر جدا می‌شود
            $images     = $data['images'] ?? [];
            $categories = $data['category_ids'] ?? [];
            $tags       = $data['tag_names'] ?? [];
            $meta       = $data['meta'] ?? [];
            $variations = $data['variations'] ?? [];

            unset($data['images'], $data['category_ids'], $data['tag_names'], $data['meta'], $data['variations']);

            $product = $this->productRepo->create($data);

            $this->syncCategories($product, $categories);
            $this->syncTags($product, $tags);
            $this->syncImages($product, $images);
            $this->syncVariations($product, $variations);
            $this->saveMeta($product, $meta);

            return $product->load(['images', 'categories', 'tags', 'meta']);
        });
    }

    /**
     * به‌روزرسانی محصول موجود
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            if (isset($data['slug']) && $data['slug'] !== $product->slug) {
                $data['slug'] = $this->generateSlug($data['title'], $data['slug'], $product->id);
            }

            $images     = $data['images'] ?? null;
            $categories = $data['category_ids'] ?? null;
            $tags       = $data['tag_names'] ?? null;
            $meta       = $data['meta'] ?? null;
            $variations = $data['variations'] ?? null;

            unset($data['images'], $data['category_ids'], $data['tag_names'], $data['meta'], $data['variations']);

            $this->productRepo->update($product, $data);

            if ($categories !== null) {
                $this->syncCategories($product, $categories);
            }
            if ($tags !== null) {
                $this->syncTags($product, $tags);
            }
            if ($images !== null) {
                $this->syncImages($product, $images);
            }
            if ($variations !== null) {
                $this->syncVariations($product, $variations);
            }
            if ($meta !== null) {
                $this->saveMeta($product, $meta);
            }

            return $product->load(['images', 'categories', 'tags', 'meta']);
        });
    }

    /**
     * حذف محصول و پاکسازی تصاویر
     */
    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product) {
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image->image_path);
            }
            $this->productRepo->delete($product);
        });
    }

    /**
     * آپلود و resize تصاویر محصول
     *
     * @param  UploadedFile[]  $files
     */
    public function syncImages(Product $product, array $files): void
    {
        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $this->storeImage($file);

            $product->images()->create([
                'image_path'   => $path,
                'alt'          => $product->title,
                'is_main'      => $index === 0 && $product->images()->count() === 0,
                'order_column' => $product->images()->count(),
            ]);
        }
    }

    /**
     * همگام‌سازی دسته‌بندی‌ها (many-to-many)
     *
     * @param  int[]  $categoryIds
     */
    public function syncCategories(Product $product, array $categoryIds): void
    {
        $product->categories()->sync($categoryIds);
    }

    /**
     * همگام‌سازی برچسب‌ها — ساخت برچسب جدید اگر وجود نداشته باشد
     *
     * @param  string[]  $tagNames
     */
    public function syncTags(Product $product, array $tagNames): void
    {
        $ids = collect($tagNames)
            ->filter()
            ->map(function (string $name) {
                return ProductTag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                )->id;
            })->all();

        $product->tags()->sync($ids);
    }

    /**
     * همگام‌سازی تنوع‌های محصول
     *
     * @param  array<int, array<string, mixed>>  $variations
     */
    public function syncVariations(Product $product, array $variations): void
    {
        if (empty($variations)) {
            return;
        }

        // حذف تنوع‌های موجود و جایگزینی با لیست جدید
        $product->variations()->delete();

        foreach ($variations as $row) {
            $product->variations()->create([
                'sku'           => $row['sku'] ?? null,
                'price'         => $row['price'],
                'compare_price' => $row['compare_price'] ?? null,
                'stock'         => $row['stock'] ?? 0,
                'weight'        => $row['weight'] ?? null,
                'is_default'    => (bool) ($row['is_default'] ?? false),
                'attributes'    => $row['attributes'] ?? [],
                'is_active'     => true,
            ]);
        }
    }

    /**
     * ذخیره یا به‌روزرسانی اطلاعات SEO محصول
     *
     * @param  array<string, mixed>  $meta
     */
    public function saveMeta(Product $product, array $meta): void
    {
        $product->meta()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'meta_title'       => $meta['meta_title'] ?? null,
                'meta_description' => $meta['meta_description'] ?? null,
            ]
        );
    }

    /**
     * ست کردن تصویر اصلی
     */
    public function setMainImage(Product $product, int $imageId): void
    {
        $product->images()->update(['is_main' => false]);
        $product->images()->where('id', $imageId)->update(['is_main' => true]);
    }

    /**
     * حذف یک تصویر از گالری
     */
    public function deleteImage(Product $product, int $imageId): void
    {
        $image = $product->images()->findOrFail($imageId);
        Storage::disk('public')->delete($image->image_path);
        $image->delete();
    }

    /** آپلود و resize تصویر در پوشه products */
    private function storeImage(UploadedFile $file): string
    {
        $filename  = Str::uuid() . '.webp';
        $directory = 'products/' . now()->format('Y/m');
        $fullPath  = "public/{$directory}/{$filename}";

        $image = Image::read($file->getRealPath())
            ->scaleDown(width: 1200, height: 1200)
            ->toWebp(quality: 85);

        Storage::put($fullPath, $image);

        return "{$directory}/{$filename}";
    }

    /** ساخت slug یکتا */
    private function generateSlug(string $title, ?string $slug = null, ?int $ignoreId = null): string
    {
        $base  = $slug ? Str::slug($slug) : Str::slug($title);
        $final = $base;
        $i     = 1;

        while (
            Product::withTrashed()->where('slug', $final)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $final = "{$base}-{$i}";
            $i++;
        }

        return $final;
    }
}
