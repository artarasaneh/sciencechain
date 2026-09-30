<?php

namespace App\Repositories\Contracts;

use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PostRepositoryInterface
{
    /**
     * لیست تمام پست‌ها با فیلتر و صفحه‌بندی
     *
     * فیلترهای پشتیبانی‌شده:
     *   status       => string
     *   category_id  => int
     *   user_id      => int
     *   is_featured  => bool
     *   search       => string
     *
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * پست‌های منتشرشده به ترتیب جدیدترین
     */
    public function getPublished(int $perPage = 10): LengthAwarePaginator;

    /**
     * یافتن پست بر اساس ID؛ در صورت نبود null برمی‌گرداند
     */
    public function findById(int $id): ?Post;

    /**
     * یافتن پست بر اساس slug؛ در صورت نبود null برمی‌گرداند
     */
    public function findBySlug(string $slug): ?Post;

    /**
     * ساخت پست جدید
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Post;

    /**
     * به‌روزرسانی پست موجود
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Post;

    /**
     * حذف (soft delete) پست
     */
    public function delete(int $id): bool;

    /**
     * پست‌های یک دسته‌بندی مشخص
     */
    public function getByCategory(int $categoryId, int $perPage = 10): LengthAwarePaginator;

    /**
     * جستجو در عنوان و محتوای پست‌ها
     */
    public function search(string $keyword, int $perPage = 10, string $sortBy = 'default', string $sortOrder = 'default'): LengthAwarePaginator;

    /**
     * پست‌های مرتبط بر اساس دسته‌بندی و تگ‌های مشترک
     *
     * @return Collection<int, Post>
     */
    public function getRelated(Post $post, int $limit = 5): Collection;

    /**
     * افزایش شمارنده بازدید یک پست
     */
    public function incrementViews(int $id): void;

    /**
     * پربازدیدترین پست‌ها
     *
     * @return Collection<int, Post>
     */
    public function getPopular(int $limit = 5): Collection;
}
