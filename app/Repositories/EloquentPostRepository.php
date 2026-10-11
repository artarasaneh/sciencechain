<?php

namespace App\Repositories;

use App\Models\Post;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EloquentPostRepository implements PostRepositoryInterface
{
    /** مدت نگهداری cache برای پست‌های منتشرشده (۳۰ دقیقه) */
    private const PUBLISHED_TTL = 1800;

    /** مدت نگهداری cache برای پست‌های پربازدید (۱ ساعت) */
    private const POPULAR_TTL = 3600;

    /** مدت نگهداری cache برای findBySlug (۱ ساعت) */
    private const SLUG_TTL = 3600;

    /**
     * لیست تمام پست‌ها با فیلترهای اختیاری و صفحه‌بندی
     *
     * فیلترهای پشتیبانی‌شده:
     *   status      => string
     *   category_id => int
     *   author_id   => int
     *   search      => string
     *   date_from   => string (Y-m-d)
     *   date_to     => string (Y-m-d)
     *
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Post::with(['user', 'category', 'tags'])->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['author_id'])) {
            $query->where('user_id', (int) $filters['author_id']);
        }

        if (isset($filters['is_featured'])) {
            $query->where('is_featured', (bool) $filters['is_featured']);
        }

        if (! empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // فیلتر بازه تاریخ بر اساس created_at
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // ابزارک «بایگانی‌ها» ‹ یک ماه خاص (مثلاً 'published_month' => '2026-10')
        // — بر اساس published_at (نه created_at؛ آن دوتای بالا برای جستجوی
        // ادمینه)، چون این فیلتر همون چیزیه که لینک‌های ماه نشون می‌دن.
        if (! empty($filters['published_month'])) {
            $month = \Illuminate\Support\Carbon::createFromFormat('Y-m', $filters['published_month'])->startOfMonth();
            $query->whereBetween('published_at', [$month, $month->copy()->endOfMonth()]);
        }

        // ابزارک «تقویم» ‹ یک روز خاص (مثلاً 'published_day' => '2026-10-15')
        // — همون منطق published_month بالا، بر اساس published_at.
        if (! empty($filters['published_day'])) {
            $day = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $filters['published_day'])->startOfDay();
            $query->whereBetween('published_at', [$day, $day->copy()->endOfDay()]);
        }

        return $query->paginate($perPage);
    }

    /**
     * پست‌های منتشرشده‌ای که published_at آن‌ها گذشته به ترتیب جدیدترین
     * نتیجه cache می‌شود
     */
    public function getPublished(int $perPage = 10): LengthAwarePaginator
    {
        $page = request()->get('page', 1);
        $key  = "posts.published.page_{$page}.per_{$perPage}";

        return Cache::remember($key, self::PUBLISHED_TTL, function () use ($perPage) {
            return Post::with(['user', 'category', 'tags'])
                       ->published()
                       ->latest('published_at')
                       ->paginate($perPage);
        });
    }

    /**
     * یافتن پست بر اساس ID به همراه روابط؛ در صورت نبود null برمی‌گرداند
     */
    public function findById(int $id): ?Post
    {
        return Post::with(['user', 'category', 'tags', 'comments'])->find($id);
    }

    /**
     * یافتن پست بر اساس slug؛ نتیجه cache می‌شود
     */
    public function findBySlug(string $slug): ?Post
    {
        $key = "posts.slug.{$slug}";

        return Cache::remember($key, self::SLUG_TTL, function () use ($slug) {
            return Post::with(['user', 'category', 'tags', 'comments'])
                       ->where('slug', $slug)
                       ->first();
        });
    }

    /**
     * ساخت پست جدید و پاک‌سازی cache مرتبط
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Post
    {
        $post = Post::create($data);

        if (! empty($data['tags'])) {
            $post->tags()->sync($data['tags']);
        }

        $this->clearCache();

        return $post->load(['user', 'category', 'tags']);
    }

    /**
     * به‌روزرسانی پست موجود و پاک‌سازی cache مرتبط
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Post
    {
        $post = Post::findOrFail($id);
        $oldSlug = $post->slug;

        $post->update($data);

        // اگر تگ‌ها داده شده باشند، sync می‌کند؛ آرایه خالی همه را جدا می‌کند
        if (array_key_exists('tags', $data)) {
            $post->tags()->sync($data['tags'] ?? []);
        }

        $this->clearCache($oldSlug);

        // اگر slug تغییر کرده باشد، cache slug جدید را هم پاک کن
        if ($post->slug !== $oldSlug) {
            Cache::forget("posts.slug.{$post->slug}");
        }

        return $post->load(['user', 'category', 'tags']);
    }

    /**
     * حذف (soft delete) پست و پاک‌سازی cache
     */
    public function delete(int $id): bool
    {
        $post = Post::findOrFail($id);
        $slug = $post->slug;

        $result = (bool) $post->delete();

        $this->clearCache($slug);

        return $result;
    }

    /**
     * پست‌های منتشرشده یک دسته‌بندی مشخص
     */
    public function getByCategory(int $categoryId, int $perPage = 10): LengthAwarePaginator
    {
        return Post::with(['user', 'category', 'tags'])
                   ->published()
                   ->byCategory($categoryId)
                   ->latest('published_at')
                   ->paginate($perPage);
    }

    /**
     * جستجو در عنوان و محتوای پست‌های منتشرشده
     */
    public function search(string $keyword, int $perPage = 10, string $sortBy = 'default', string $sortOrder = 'default'): LengthAwarePaginator
    {
        $query = Post::with(['user', 'category', 'tags'])
                     ->published()
                     ->search($keyword);

        // مرتب‌سازی از تنظیمات «وبلاگ ‹ صفحه جستجو»؛ پیش‌فرض: جدیدترین انتشار
        $dir = $sortOrder === 'asc' ? 'asc' : 'desc';
        match ($sortBy) {
            'date'     => $query->orderBy('published_at', $sortOrder === 'default' ? 'desc' : $dir),
            'id'       => $query->orderBy('id', $sortOrder === 'default' ? 'desc' : $dir),
            'title'    => $query->orderBy('title', $sortOrder === 'default' ? 'asc' : $dir),
            'comments' => $query->withCount('comments')->orderBy('comments_count', $dir)->orderByDesc('published_at'),
            'random'   => $query->inRandomOrder(),
            default    => $query->orderBy('published_at', $sortOrder === 'asc' ? 'asc' : 'desc'),
        };

        return $query->paginate($perPage);
    }

    /**
     * پست‌های مرتبط: اول تگ مشترک، بعد دسته‌بندی مشترک، بدون خود پست
     *
     * @return Collection<int, Post>
     */
    public function getRelated(Post $post, int $limit = 5): Collection
    {
        $tagIds = $post->tags->pluck('id');

        return Post::with(['user', 'category', 'tags'])
                   ->published()
                   ->where('id', '!=', $post->id)
                   ->where(function ($query) use ($post, $tagIds) {
                       if ($tagIds->isNotEmpty()) {
                           $query->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tagIds));
                       }
                       $query->orWhere('category_id', $post->category_id);
                   })
                   ->latest('published_at')
                   ->limit($limit)
                   ->get();
    }

    /**
     * افزایش شمارنده بازدید با raw query برای جلوگیری از race condition
     */
    public function incrementViews(int $id): void
    {
        DB::table('posts')->where('id', $id)->increment('view_count');
    }

    /**
     * پربازدیدترین پست‌های منتشرشده؛ نتیجه cache می‌شود
     *
     * @return Collection<int, Post>
     */
    public function getPopular(int $limit = 5): Collection
    {
        $key = "posts.popular.limit_{$limit}";

        return Cache::remember($key, self::POPULAR_TTL, function () use ($limit) {
            return Post::with(['user', 'category', 'tags'])
                       ->published()
                       ->orderByDesc('view_count')
                       ->limit($limit)
                       ->get();
        });
    }

    /**
     * پاک‌سازی تمام cache های مرتبط با پست‌ها
     * slug اختیاری است — در صورت وجود cache آن slug هم پاک می‌شود
     */
    private function clearCache(?string $slug = null): void
    {
        // cache های صفحه‌بندی‌شده published را با pattern پاک می‌کنیم
        // چون key ها dynamic هستند، tag-based cache ایده‌آل است
        // اما با CACHE_STORE=file از flush tag استفاده نمی‌کنیم
        Cache::flush();

        if ($slug !== null) {
            Cache::forget("posts.slug.{$slug}");
        }
    }
}
