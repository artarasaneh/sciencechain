<?php

namespace Modules\Seo\Support;

use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\TeamMember;
use Illuminate\Support\Facades\Route;
use Modules\Seo\Models\SeoIndexStatus;

/**
 * «وضعیت ایندکس» — جمع‌آوری آدرس‌های قابل ایندکس سایت و به‌روزرسانی تدریجی وضعیتشان از سرچ کنسول
 * (ماژول سئو، ۲۰۲۶-۱۱-۱۵).
 *
 * اسکن عمداً تدریجی است (دسته‌های کوچک از خود صفحه‌ی ادمین یا با دستور artisan در cron)، نه یک job سنگین:
 * روی هاست اشتراکی معمولاً worker صف فعال نیست و هر درخواست سقف زمان دارد.
 */
class IndexStatusService
{
    /** تعداد آدرس در هر دسته‌ی اسکن. */
    public const BATCH = 10;

    /**
     * همه‌ی آدرس‌های محتوای منتشرشده‌ی سایت: url ⇒ [کلاس مدل، شناسه].
     *
     * نوایندکس‌های ماژول سئو کنار گذاشته می‌شوند (عمداً از گوگل بیرون‌اند، پس بررسی‌شان مصرف بی‌هوده‌ی سهمیه است).
     *
     * @return array<string, array{0: string, 1: int}>
     */
    public static function collectUrls(): array
    {
        $urls = [];
        foreach (self::sources() as $class => $route) {
            if (! class_exists($class) || ! Route::has($route)) {
                continue;
            }
            $table = (new $class)->getTable();
            // جدول ممکن است روی این نصب وجود نداشته باشد (مثلاً migration «تیم» هنوز اجرا نشده) ⇒ رد شود، نه ۵۰۰
            if (! \Illuminate\Support\Facades\Schema::hasTable($table) || ! \Illuminate\Support\Facades\Schema::hasColumn($table, 'status')) {
                continue;
            }
            $morph   = (new $class)->getMorphClass();
            $noindex = SeoMetaService::noindexIds($morph);
            // ستون noindex اختصاصی «تیم» هم رعایت شود (جدا از جدول seo_meta)
            $columns = \Illuminate\Support\Facades\Schema::hasColumn($table, 'noindex') ? ['id', 'slug', 'noindex'] : ['id', 'slug'];
            $class::query()->where('status', 'published')->select($columns)->chunk(200, function ($rows) use (&$urls, $class, $route, $noindex) {
                foreach ($rows as $row) {
                    if ((string) $row->slug === '' || in_array((int) $row->id, $noindex, true) || ! empty($row->noindex) || self::isInternalSlug((string) $row->slug)) {
                        continue;
                    }
                    $urls[route($route, $row->slug)] = [$class, (int) $row->id];
                }
            });
        }

        return $urls;
    }

    /**
     * نامک‌های داخلیِ آرت‌منتور (Header/Footer Builder و قالب آیتم حلقه) با «__» شروع و تمام می‌شوند.
     * این‌ها برگه‌ی واقعی سایت نیستند و نباید در گزارش ایندکس بیایند.
     *
     * @param  string  $slug
     * @return bool
     */
    public static function isInternalSlug(string $slug): bool
    {
        return str_starts_with($slug, '__') && str_ends_with($slug, '__');
    }

    /**
     * مدل‌هایی که آدرس عمومی دارند ⇒ نام route.
     *
     * @return array<class-string, string>
     */
    public static function sources(): array
    {
        $map = [Post::class => 'blog.show', Page::class => 'page.show', Project::class => 'projects.show', TeamMember::class => 'teams.show'];
        if (class_exists(\Modules\Shop\Models\Product::class) && module_active('shop')) {
            $map[\Modules\Shop\Models\Product::class] = 'shop.show';
        }

        return $map;
    }

    /**
     * هم‌گام‌سازی جدول با آدرس‌های فعلی سایت: ردیف تازه برای آدرس جدید، حذف ردیف آدرس‌هایی که دیگر وجود ندارند.
     *
     * @return array{added: int, removed: int, total: int}
     */
    public static function sync(): array
    {
        $urls    = self::collectUrls();
        $hashes  = [];
        $added   = 0;
        foreach ($urls as $url => [$class, $id]) {
            $hash     = sha1($url);
            $hashes[] = $hash;
            $row = SeoIndexStatus::firstOrNew(['url_hash' => $hash]);
            $isNew = ! $row->exists;
            $row->fill(['url' => $url, 'subject_type' => (new $class)->getMorphClass(), 'subject_id' => $id]);
            $row->save();
            $added += $isNew ? 1 : 0;
        }
        $removed = $hashes === []
            ? SeoIndexStatus::query()->delete()
            : SeoIndexStatus::whereNotIn('url_hash', $hashes)->delete();

        return ['added' => $added, 'removed' => $removed, 'total' => count($urls)];
    }

    /**
     * بررسی یک دسته از آدرس‌هایی که هنوز بررسی نشده‌اند یا قدیمی‌ترند (قدیمی‌ترین اول).
     *
     * @param  int  $limit
     * @return array{checked: int, remaining: int, errors: int}
     */
    public static function scanBatch(int $limit = self::BATCH): array
    {
        $limit = max(1, min($limit, 50));
        $rows  = SeoIndexStatus::query()->orderByRaw('checked_at IS NULL DESC')->orderBy('checked_at')->limit($limit)->get();

        $errors = 0;
        foreach ($rows as $row) {
            $result = GscClient::inspect($row->url);
            if (isset($result['error'])) {
                $errors++;
                $row->update(['bucket' => 'error', 'error' => $result['error'], 'checked_at' => now()]);

                continue;
            }
            $row->update($result + ['checked_at' => now()]);
        }

        return ['checked' => $rows->count(), 'remaining' => self::remaining(), 'errors' => $errors];
    }

    /**
     * تعداد آدرس‌هایی که هنوز در این دور بررسی نشده‌اند (بررسی‌نشده یا قدیمی‌تر از ۲۴ ساعت).
     */
    public static function remaining(): int
    {
        return SeoIndexStatus::query()->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subDay()))->count();
    }

    /**
     * شمارش هر دسته (برای کارت‌های بالای صفحه).
     *
     * @return array<string, int>
     */
    public static function counts(): array
    {
        $counts = SeoIndexStatus::query()->selectRaw('bucket, COUNT(*) as c')->groupBy('bucket')->pluck('c', 'bucket')->all();

        return array_map(fn ($k) => (int) ($counts[$k] ?? 0), array_combine(array_keys(SeoIndexStatus::BUCKETS), array_keys(SeoIndexStatus::BUCKETS)));
    }
}
