<?php

namespace App\Repositories;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    private const TTL = 3600; // ۱ ساعت برای همه متدها

    private const KEY_ALL        = 'categories.all';
    private const KEY_ACTIVE     = 'categories.active';
    private const KEY_TREE       = 'categories.tree';
    private const KEY_POST_COUNT = 'categories.with_post_count';

    /**
     * تمام دسته‌بندی‌ها به ترتیب order_column؛ cache می‌شود
     *
     * @return Collection<int, Category>
     */
    public function getAll(): Collection
    {
        return Cache::remember(self::KEY_ALL, self::TTL, function () {
            return Category::orderBy('order_column')->get();
        });
    }

    /**
     * فقط دسته‌بندی‌های فعال به ترتیب order_column؛ cache می‌شود
     *
     * @return Collection<int, Category>
     */
    public function getActive(): Collection
    {
        return Cache::remember(self::KEY_ACTIVE, self::TTL, function () {
            return Category::active()->orderBy('order_column')->get();
        });
    }

    /**
     * یافتن دسته‌بندی بر اساس ID؛ cache می‌شود
     */
    public function findById(int $id): ?Category
    {
        return Cache::remember("categories.id.{$id}", self::TTL, function () use ($id) {
            return Category::find($id);
        });
    }

    /**
     * یافتن دسته‌بندی بر اساس slug؛ cache می‌شود
     */
    public function findBySlug(string $slug): ?Category
    {
        return Cache::remember("categories.slug.{$slug}", self::TTL, function () use ($slug) {
            return Category::where('slug', $slug)->first();
        });
    }

    /**
     * ساخت دسته‌بندی جدید و پاک‌سازی cache
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category
    {
        $category = Category::create($data);

        $this->clearCache();

        return $category;
    }

    /**
     * به‌روزرسانی دسته‌بندی موجود و پاک‌سازی cache
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Category
    {
        $category = Category::findOrFail($id);
        $oldSlug  = $category->slug;

        $category->update($data);

        $this->clearCache($id, $oldSlug);

        // اگر slug تغییر کرده باشد، cache slug جدید را هم پاک کن
        if ($category->slug !== $oldSlug) {
            Cache::forget("categories.slug.{$category->slug}");
        }

        return $category->fresh();
    }

    /**
     * حذف (soft delete) دسته‌بندی و پاک‌سازی cache
     */
    public function delete(int $id): bool
    {
        $category = Category::findOrFail($id);
        $slug     = $category->slug;

        $result = (bool) $category->delete();

        $this->clearCache($id, $slug);

        return $result;
    }

    /**
     * دسته‌بندی‌ها به صورت درخت: ریشه‌ها با تمام زیرمجموعه‌های nested
     * از allChildren relation که eager-load بازگشتی دارد استفاده می‌کند
     * نتیجه cache می‌شود
     *
     * @return Collection<int, Category>
     */
    public function getTree(): Collection
    {
        return Cache::remember(self::KEY_TREE, self::TTL, function () {
            return Category::roots()->with('allChildren')->get();
        });
    }

    /**
     * دسته‌بندی‌های فعال با تعداد پست‌های منتشرشده هر کدام
     * نتیجه cache می‌شود
     *
     * @return Collection<int, Category>
     */
    public function getWithPostCount(): Collection
    {
        return Cache::remember(self::KEY_POST_COUNT, self::TTL, function () {
            return Category::active()
                           ->withCount([
                               'posts' => fn ($q) => $q->where('status', 'published')
                                                        ->where('published_at', '<=', now()),
                           ])
                           ->orderBy('order_column')
                           ->get();
        });
    }

    /**
     * پاک‌سازی تمام cache های دسته‌بندی‌ها
     */
    private function clearCache(?int $id = null, ?string $slug = null): void
    {
        Cache::forget(self::KEY_ALL);
        Cache::forget(self::KEY_ACTIVE);
        Cache::forget(self::KEY_TREE);
        Cache::forget(self::KEY_POST_COUNT);

        if ($id !== null) {
            Cache::forget("categories.id.{$id}");
        }

        if ($slug !== null) {
            Cache::forget("categories.slug.{$slug}");
        }
    }
}
