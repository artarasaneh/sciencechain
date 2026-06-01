<?php

namespace Modules\Shop\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Shop\Models\Product;
use Modules\Shop\Repositories\Contracts\ProductRepositoryInterface;

class EloquentProductRepository implements ProductRepositoryInterface
{
    private const FEATURED_TTL = 3600;

    /**
     * لیست محصولات با فیلتر و صفحه‌بندی
     *
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Product::with(['mainImage', 'categories'])
            ->filter($filters)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findById(int $id): Product
    {
        return Product::with(['images', 'categories', 'tags', 'variations', 'meta'])->findOrFail($id);
    }

    public function findBySlug(string $slug): ?Product
    {
        return Product::with(['images', 'categories', 'tags', 'variations', 'meta'])
            ->published()
            ->where('slug', $slug)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return Product::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        Cache::forget("product_{$product->slug}");

        return $product->fresh();
    }

    public function delete(Product $product): void
    {
        Cache::forget("product_{$product->slug}");
        $product->delete();
    }

    /** @return Collection<int, Product> */
    public function getFeatured(int $limit = 8): Collection
    {
        return Cache::remember("shop_featured_{$limit}", self::FEATURED_TTL, fn () =>
            Product::with('mainImage')->published()->featured()->inStock()->latest()->limit($limit)->get()
        );
    }

    /** @return Collection<int, Product> */
    public function getLatestPublished(int $limit = 12): Collection
    {
        return Product::with('mainImage')->published()->inStock()->latest()->limit($limit)->get();
    }
}
