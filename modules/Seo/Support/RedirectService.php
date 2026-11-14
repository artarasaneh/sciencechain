<?php

namespace Modules\Seo\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Models\SeoRedirect;

/**
 * ریدایرکت‌ها و مانیتور ۴۰۴ (ماژول سئو فاز ۴c — ۲۰۲۶-۱۱-۰۹).
 *
 * تصمیم‌های کاربر: تطبیق «دقیقاً» و «شروع با» (بدون regex)؛ لاگ ۴۰۴ فقط مسیر/تعداد/تاریخ/ارجاع‌دهنده (بدون IP و مرورگر)،
 * حداکثر ۲٬۰۰۰ ردیف؛ ریدایرکت خودکار 301 با تغییر نامک محتوای منتشرشده (نوشته، برگه، پروژه، محصول).
 */
class RedirectService
{
    private const CACHE_KEY = 'seo_redirects_map';

    /** سقف ردیف‌های لاگ ۴۰۴. */
    public const LOG_LIMIT = 2000;

    /** پسوندهای فایل ثابت که ۴۰۴شان لاگ نمی‌شود. */
    private const STATIC_EXT = ['css', 'js', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'mp4', 'webm', 'mp3', 'pdf', 'zip', 'txt', 'xml', 'json'];

    /**
     * مسیر یکسان‌شده: فقط path (بدون دامنه/کوئری/fragment)، decode، با «/» ابتدا، بدون «/» انتها، حروف کوچک لاتین.
     *
     * @param  string  $urlOrPath
     * @return string
     */
    public static function normalize(string $urlOrPath): string
    {
        // بدون parse_url: آن نویسه‌های غیر ASCII خام (مثل «/مقالات» تایپ‌شده در فرم) را خراب می‌کند (به «_» تبدیل)
        $path = preg_replace('#^[a-z][a-z0-9+.-]*://[^/?\#]*#i', '', trim($urlOrPath)) ?? '';
        $path = preg_replace('#[?\#].*$#s', '', $path) ?? '';
        $path = rawurldecode($path);
        $path = '/' . trim(preg_replace('#/+#', '/', $path) ?? $path, '/');

        return mb_strtolower($path);
    }

    /**
     * ریدایرکت مطابق یک مسیر یکسان‌شده: «دقیقاً» اول، بعد طولانی‌ترین «شروع با».
     *
     * @param  string  $path
     * @return array{id: int, target: ?string, code: int}|null
     */
    public static function match(string $path): ?array
    {
        $map = self::map();
        if (isset($map['exact'][$path])) {
            return $map['exact'][$path];
        }
        foreach ($map['prefix'] as $source => $rule) {
            if ($path === $source || str_starts_with($path, rtrim($source, '/') . '/')) {
                $rest = substr($path, strlen(rtrim($source, '/')));
                $rule['target'] = $rule['target'] !== null ? rtrim($rule['target'], '/') . $rest : null;

                return $rule;
            }
        }

        return null;
    }

    /**
     * نقشه‌ی کش‌شده‌ی همه‌ی ریدایرکت‌ها (prefixها از بلند به کوتاه).
     *
     * @return array{exact: array<string, array>, prefix: array<string, array>}
     */
    private static function map(): array
    {
        try {
            return self::buildMap();
        } catch (\Illuminate\Database\QueryException) {
            // جدول هنوز migrate نشده (فاصله‌ی جایگذاری فایل‌ها تا migrate در آپدیت) ⇒ بدون ریدایرکت، نه ۵۰۰ کل سایت؛ کش نمی‌شود
            return ['exact' => [], 'prefix' => []];
        }
    }

    /**
     * ساخت/خواندن نقشه از کش (یک خواندن کش در هر درخواست).
     *
     * @return array{exact: array<string, array>, prefix: array<string, array>}
     */
    private static function buildMap(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $map = ['exact' => [], 'prefix' => []];
            // ستون is_active در آپدیت ممکن است هنوز migrate نشده باشد ⇒ در آن حالت همه‌ی ردیف‌ها فعال حساب می‌شوند
            $rows = SeoRedirect::query()
                ->when(Schema::hasColumn('seo_redirects', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->get(['id', 'source', 'match_type', 'target', 'status_code']);
            foreach ($rows as $r) {
                $map[$r->match_type === 'prefix' ? 'prefix' : 'exact'][$r->source] = ['id' => $r->id, 'target' => $r->target, 'code' => $r->status_code];
            }
            uksort($map['prefix'], fn ($a, $b) => strlen($b) <=> strlen($a));

            return $map;
        });
    }

    /**
     * پاک‌کردن کش نقشه.
     */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * شمارش استفاده از یک ریدایرکت (کوئری مستقیم، بدون رویداد مدل ⇒ کش نقشه پاک نمی‌شود).
     */
    public static function recordHit(int $id): void
    {
        DB::table('seo_redirects')->where('id', $id)->update(['hits' => DB::raw('hits + 1'), 'last_hit_at' => now()]);
    }

    /**
     * آیا ۴۰۴ این مسیر باید لاگ شود؟ (نه ادمین/API/مسیرهای داخلی/فایل ثابت)
     */
    public static function shouldLog(string $path): bool
    {
        if (preg_match('#^/(admin|api|_bsc|build|storage|livewire|_debugbar|telescope)(/|$)#', $path)) {
            return false;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $ext === '' || ! in_array($ext, self::STATIC_EXT, true);
    }

    /**
     * ثبت/افزایش یک ۴۰۴ (حداکثر LOG_LIMIT ردیف — قدیمی‌ترین «آخرین بازدید» حذف می‌شود).
     *
     * @param  string  $path
     * @param  ?string  $referrer
     * @return void
     */
    public static function log404(string $path, ?string $referrer): void
    {
        $path = mb_substr($path, 0, 500);
        $ref = $referrer ? mb_substr($referrer, 0, 500) : null;
        $now = now();
        $updated = DB::table('seo_404_logs')->where('path_hash', sha1($path))
            ->update(['hits' => DB::raw('hits + 1'), 'last_seen_at' => $now] + ($ref ? ['last_referrer' => $ref] : []));
        if ($updated > 0) {
            return;
        }
        Seo404Log::insertOrIgnore(['path' => $path, 'path_hash' => sha1($path), 'hits' => 1, 'first_seen_at' => $now, 'last_seen_at' => $now, 'last_referrer' => $ref]);
        $over = Seo404Log::count() - self::LOG_LIMIT;
        if ($over > 0) {
            Seo404Log::orderBy('last_seen_at')->orderBy('id')->limit($over)->delete();
        }
    }

    /**
     * ریدایرکت 301 خودکار وقتی نامک محتوای منتشرشده عوض می‌شود. زنجیره صاف می‌شود (ریدایرکت‌هایی که به آدرس قدیمی
     * می‌رفتند حالا مستقیم به آدرس جدید می‌روند) و ریدایرکتی که از آدرس جدید می‌آمد (برگشت به نامک قبلی) حذف می‌شود
     * تا حلقه ساخته نشود.
     *
     * @param  string  $oldUrl
     * @param  string  $newUrl
     * @return void
     */
    public static function slugChanged(string $oldUrl, string $newUrl): void
    {
        $old = self::normalize($oldUrl);
        $new = self::normalize($newUrl);
        if ($old === $new || $old === '/') {
            return;
        }
        SeoRedirect::where('source_hash', sha1($new))->delete();
        SeoRedirect::whereNotNull('target')->get()->each(function (SeoRedirect $r) use ($old, $new) {
            if (self::isInternal((string) $r->target) && self::normalize((string) $r->target) === $old) {
                $r->target = $new;
                $r->save();
            }
        });
        SeoRedirect::updateOrCreate(['source_hash' => sha1($old)],
            ['source' => $old, 'match_type' => 'exact', 'target' => $new, 'status_code' => 301, 'is_auto' => true]);
        Seo404Log::where('path_hash', sha1($old))->delete();
    }

    /**
     * آیا مقصد داخل همین سایت است؟ (مسیر «/...» یا آدرس کامل با همین دامنه)
     */
    public static function isInternal(string $target): bool
    {
        $host = preg_match('#^https?://([^/?\#:]+)#i', $target, $m) ? $m[1] : null;

        return (str_starts_with($target, '/') && ! str_starts_with($target, '//')) || ($host !== null && strtolower($host) === strtolower((string) parse_url(url('/'), PHP_URL_HOST)));
    }

    /**
     * آدرس عمومی یک مدل با نامک داده‌شده (برای ریدایرکت خودکار)، یا null.
     *
     * @param  Model  $model
     * @param  string  $slug
     * @return ?string
     */
    public static function modelUrl(Model $model, string $slug): ?string
    {
        $route = match (true) {
            $model instanceof \App\Models\Post => 'blog.show',
            $model instanceof \App\Models\Page => 'page.show',
            $model instanceof \App\Models\Project => 'projects.show',
            $model instanceof \App\Models\TeamMember => 'teams.show',
            class_exists(\Modules\Shop\Models\Product::class) && $model instanceof \Modules\Shop\Models\Product => 'shop.show',
            default => null,
        };

        return $route && \Illuminate\Support\Facades\Route::has($route) && $slug !== '' ? route($route, $slug) : null;
    }
}
