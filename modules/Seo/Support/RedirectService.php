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

    /** سقف ردیف‌های «اسکن ربات» داخل همان سقف کل — تا نویز حمله جای ۴۰۴های واقعی را نگیرد. */
    public const PROBE_LIMIT = 300;

    /** پسوندهایی که روی این سایت هیچ‌وقت وجود ندارند ⇒ درخواستشان یعنی اسکن دنبال بک‌دور. */
    private const PROBE_EXT = ['php', 'php5', 'php7', 'phtml', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'sh', 'exe', 'dll', 'bak', 'old', 'sql', 'env', 'ini', 'yml', 'yaml'];

    /**
     * نویسه‌هایی که در نامک واقعی این سایت هرگز نمی‌آیند ولی در کد فراوان‌اند.
     * (روی ۱۰۶۸ نامک واقعی سایت تأیید شد: صفر تضاد.)
     */
    private const CODE_CHARS = ['(', ')', ';', '{', '}', '"', "'", '<', '>', '|', '$', '\\', '^', '`', '=', '[', ']'];

    /** الگوهای مسیرِ شناخته‌شده‌ی اسکن (وردپرس، پنل‌های آماده، فایل‌های پیکربندی). */
    private const PROBE_PATTERNS = [
        '#^/wp-(content|admin|includes|login|json|config)#',
        '#^/(xmlrpc|wlwmanifest)#',
        '#^/\.(env|git|svn|aws|ssh|htaccess|htpasswd|ds_store)#',
        '#^/(phpmyadmin|pma|myadmin|adminer|phpinfo|cpanel|webmail|shell|cmd|backup|dump)#',
        '#^/vendor/(phpunit|composer)#',
        '#^/(autodiscover|owa|ecp|boaform|hudson|jenkins|solr|struts)#',
        '#/(eval-stdin|wp_filemanager|filemanager|alfa|wso|c99|r57|indoxploit)#',
        '#^/(administrator|typo3|bitrix|magento_version|telescope/requests)#',
    ];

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
    public static function match(string $path, ?string $rawPath = null): ?array
    {
        $map = self::map();
        if (isset($map['exact'][$path])) {
            return $map['exact'][$path];
        }
        foreach ($map['prefix'] as $source => $rule) {
            if ($path === $source || str_starts_with($path, rtrim($source, '/') . '/')) {
                $cut  = strlen(rtrim($source, '/'));
                // 🐛 باقی‌ماندهٔ مسیر باید از نسخه‌ی **خام** برداشته شود، نه یکسان‌شده: normalize حروف را
                // کوچک می‌کند و برای فایل‌های با حرف بزرگ (‎/public/word/Sample.docx) مقصدِ ۴۰۴ می‌ساخت.
                $rest = $rawPath !== null && strlen($rawPath) >= $cut ? substr($rawPath, $cut) : substr($path, $cut);
                $rule['target'] = $rule['target'] !== null ? rtrim($rule['target'], '/') . $rest : null;

                return $rule;
            }
        }

        return null;
    }

    /**
     * مسیر خام (decode‌شده، بدون دامنه/کوئری) — مثل normalize ولی **بدون** کوچک‌کردن حروف.
     *
     * @param  string  $urlOrPath
     * @return string
     */
    public static function rawPath(string $urlOrPath): string
    {
        $path = preg_replace('#^[a-z][a-z0-9+.-]*://[^/?\#]*#i', '', trim($urlOrPath)) ?? '';
        $path = preg_replace('#[?\#].*$#s', '', $path) ?? '';
        $path = rawurldecode($path);

        return '/' . trim(preg_replace('#/+#', '/', $path) ?? $path, '/');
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
     * آیا این ۴۰۴ یک «اسکن خودکار» است، نه لینک شکسته‌ی واقعی؟
     *
     * ربات‌ها دنبال فایل‌های بک‌دور/پنل‌های آماده روی هر سایتی می‌گردند؛ این آدرس‌ها هیچ‌وقت روی این CMS
     * وجود نداشته‌اند، پس نه ارزش ریدایرکت دارند نه باید جای ۴۰۴های واقعی را در لاگ بگیرند.
     *
     * @param  string  $path  مسیر یکسان‌شده (خروجی normalize)
     * @return bool
     */
    public static function isProbe(string $path): bool
    {
        if (self::looksLikeCode($path)) {
            return true;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext !== '' && in_array($ext, self::PROBE_EXT, true)) {
            return true;
        }
        foreach (self::PROBE_PATTERNS as $pattern) {
            if (preg_match($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * آیا این مسیر در واقع یک تکه **کد** است، نه آدرس؟
     *
     * دو منبع واقعی روی artarasaneh.com:
     * ۱) خزنده‌ای که محتوای `<script>` را رد نمی‌کند و گیومه‌ها را یکی جابه‌جا جفت می‌گیرد، پس متنِ
     *    *بین* دو رشته‌ی جاوااسکریپت را آدرس نسبی می‌پندارد — مثل `/projects/);});}}root.queryselectorall(`
     *    که دقیقاً فاصله‌ی بین "data-icon-open" و "[data-nm-toggle]" در ویجت «منوی ناوبری» است.
     * ۲) تلاش تزریق فرمان — مثل `/x$(echo${ifs}...`.
     *
     * هیچ‌کدام آدرس واقعی نیستند و نباید در فهرست «لینک شکسته‌ی واقعی» بنشینند.
     *
     * @param  string  $path
     * @return bool
     */
    public static function looksLikeCode(string $path): bool
    {
        foreach (self::CODE_CHARS as $char) {
            if (str_contains($path, $char)) {
                return true;
            }
        }

        // فراخوانی متد جاوااسکریپت بدون پرانتز هم (اگر خزنده پرانتز را بریده باشد) آدرس نیست
        return (bool) preg_match('#\.(get|set|remove|query|add|create|append)[a-z]*$#i', $path);
    }

    /**
     * ثبت/افزایش یک ۴۰۴ (حداکثر LOG_LIMIT ردیف؛ اول «اسکن ربات»های اضافی حذف می‌شوند، بعد قدیمی‌ترین واقعی‌ها).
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

        $hasFlag = Schema::hasColumn('seo_404_logs', 'is_probe'); // ممکن است هنوز migrate نشده باشد
        $isProbe = self::isProbe($path);
        Seo404Log::insertOrIgnore(['path' => $path, 'path_hash' => sha1($path), 'hits' => 1, 'first_seen_at' => $now,
            'last_seen_at' => $now, 'last_referrer' => $ref] + ($hasFlag ? ['is_probe' => $isProbe] : []));

        self::trimLog($hasFlag);
    }

    /**
     * نگه‌داشتن جدول زیر سقف: اول اسکن‌های ربات بیش از PROBE_LIMIT (قدیمی‌ترین اول)، بعد اگر هنوز لازم بود
     * قدیمی‌ترین ردیف‌ها. بدون ستون is_probe، همان رفتار قبلی.
     *
     * @param  bool  $hasFlag
     * @return void
     */
    private static function trimLog(bool $hasFlag): void
    {
        // ⚠️ «DELETE … ORDER BY … LIMIT» روی sqlite پشتیبانی نمی‌شود ⇒ اول idها انتخاب، بعد حذف با whereIn
        $deleteOldest = function ($query, int $count) {
            $ids = $query->limit($count)->pluck('id')->all();
            if ($ids !== []) {
                Seo404Log::whereIn('id', $ids)->delete();
            }
        };

        if ($hasFlag) {
            $probeOver = Seo404Log::where('is_probe', true)->count() - self::PROBE_LIMIT;
            if ($probeOver > 0) {
                $deleteOldest(Seo404Log::where('is_probe', true)->orderBy('last_seen_at')->orderBy('id')->select('id'), $probeOver);
            }
        }

        $over = Seo404Log::count() - self::LOG_LIMIT;
        if ($over > 0) {
            // حتی زیر فشار، اول اسکن‌های ربات قربانی می‌شوند نه لینک واقعی
            $query = Seo404Log::query()->select('id');
            if ($hasFlag) {
                $query->orderByDesc('is_probe');
            }
            $deleteOldest($query->orderBy('last_seen_at')->orderBy('id'), $over);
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
