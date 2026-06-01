<?php

namespace Modules\Shop\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Shop\Models\Product;

interface ProductRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findById(int $id): Product;

    public function findBySlug(string $slug): ?Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product;

    public function delete(Product $product): void;

    /** @return Collection<int, Product> */
    public function getFeatured(int $limit = 8): Collection;

    /** @return Collection<int, Product> */
    public function getLatestPublished(int $limit = 12): Collection;
}
