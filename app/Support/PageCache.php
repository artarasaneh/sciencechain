<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * کش کامل HTML برای بازدیدکننده‌ی مهمان — بهینه‌سازی TTFB، ۲۰۲۶-۱۱-۱۴.
 *
 * ── مسئله‌ی واقعی اندازه‌گیری‌شده ───────────────────────────────────────────
 * روی artarasaneh.com هدر پاسخ `cache-control: no-cache, private` بود و TTFB
 * روی یک کانکشن گرم ~۶۰۰ms (رندر صفحه‌ی مقاله). PageSpeed بالای ۶۰۰ms را رد
 * می‌کند و TTFB مستقیم به LCP اضافه می‌شود.
 *
 * ── دو تصمیم کلیدی طراحی ──────────────────────────────────────────────────
 *
 * ۱. **داخل گروه `web`، نه قبل از آن.** یک کش که کل فریم‌ورک را دور بزند TTFB
 *    را بیشتر کم می‌کرد، ولی آن‌وقت سشن و توکن CSRF وجود ندارند. این کش فقط از
 *    رندر ویو و کوئری‌های دیتابیس صرفه‌جویی می‌کند؛ بوت فریم‌ورک و سشن سر جایشان
 *    می‌مانند. نتیجه‌ی مورد انتظار: چند ده میلی‌ثانیه به‌جای ~۶۰۰ms، بدون دست‌زدن
 *    به هیچ‌کدام از سازوکارهای امنیتی.
 *
 * ۲. **توکن CSRF هرگز کش نمی‌شود.** مشکل کلاسیک کش کامل صفحه در لاراول همین است:
 *    HTML هم `<meta name="csrf-token">` دارد هم `BSC_CSRF`. اگر توکن یک بازدیدکننده
 *    کش و به بقیه سرو شود، فرم‌ها (نظر، خبرنامه، ورود) با ۴۱۹ می‌شکنند. پس لحظه‌ی
 *    ذخیره، هر رخداد توکن با یک نشانه جایگزین می‌شود و لحظه‌ی سرو، نشانه با توکن
 *    سشن همان بازدیدکننده پر می‌شود.
 *
 * ── باطل‌سازی ──────────────────────────────────────────────────────────────
 * یک شمارنده‌ی نسخه در کش؛ کلید هر صفحه نسخه را در خود دارد، پس `bump()` تمام
 * کش را یک‌جا بی‌اعتبار می‌کند (App\Providers\PageCacheInvalidationProvider آن را
 * به رخداد ذخیره/حذف مدل‌های محتوایی وصل می‌کند). عمداً «بیش از لازم» باطل
 * می‌کند — جهت امنِ خطا، چون سرو‌شدن محتوای قدیمی خیلی بدتر از یک رندر اضافه است.
 */
class PageCache
{
    /** مدت نگهداری هر صفحه (دقیقه) — نسخه‌بندی زودتر از این باطل می‌کند. */
    private const TTL_MINUTES = 360;

    /** نشانه‌ی جای توکن CSRF در HTML ذخیره‌شده. */
    private const CSRF_PLACEHOLDER = '@@ARTA_CSRF@@';

    /** کلید شمارنده‌ی نسخه. */
    private const VERSION_KEY = 'pagecache:version';

    /** پارامترهای کوئری که کش‌شدنشان امن است (بقیه ⇒ بدون کش، تا کش بی‌مرز نشود). */
    private const SAFE_QUERY = ['page'];

    /** مسیرهایی که هیچ‌وقت کش نمی‌شوند. */
    private const NEVER = [
        'admin', 'admin/*', 'login', 'login/*', 'register', 'register/*', 'logout', 'password/*',
        'forgot-password', 'reset-password', 'reset-password/*',   // ۲۰۲۶-۱۲-۰۹: فرم‌های بازیابی رمز
        'cart', 'cart/*', 'checkout', 'checkout/*', 'account', 'account/*',
        'api/*', '_bsc/*', 'search', 'webhooks/*', 'builder/*', 'up',
    ];

    /**
     * کش صفحه روشن است؟ («performance_page_cache» در جدول settings؛ پیش‌فرض روشن)
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('performance_page_cache', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * این درخواست کاندید کش است؟ (مهمان، GET، بدون کوئری ناشناس، مسیر مجاز)
     */
    public static function cacheable(Request $request): bool
    {
        if (! self::enabled() || ! $request->isMethod('GET') || $request->ajax()) {
            return false;
        }
        // APP_DEBUG روشن ⇒ هرگز کش. خروجی debug (نوار دیباگ، لیست کوئری‌ها، مقادیر
        // محیط) مخصوص همان یک درخواست است؛ کش‌شدن و سرو‌شدنش به بقیه‌ی بازدیدکننده‌ها
        // یک افشای اطلاعات واقعی می‌بود اگر کسی APP_DEBUG را روی production جا بگذارد.
        if (config('app.debug')) {
            return false;
        }
        // کاربر وارد‌شده محتوای شخصی می‌بیند (نوار ادمین، نام کاربر، سبد) ⇒ هرگز کش.
        // عمداً از $request->user() (نه auth()->check() سراسری) تا این تصمیم فقط به
        // همین درخواست وابسته باشد و قابل تست مستقیم بماند.
        if ($request->user() !== null) {
            return false;
        }
        if ($request->is(...self::NEVER)) {
            return false;
        }
        // پیش‌نمایش/حالت‌های خاص با کوئری دلخواه کش نمی‌شوند
        foreach (array_keys($request->query()) as $key) {
            if (! in_array($key, self::SAFE_QUERY, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * HTML کش‌شده‌ی این درخواست با توکن CSRF زنده، یا null.
     */
    public static function get(Request $request): ?string
    {
        $html = Cache::get(self::key($request));

        return is_string($html) ? self::withLiveCsrf($html) : null;
    }

    /**
     * ذخیره‌ی HTML این درخواست (با توکن CSRF برداشته‌شده).
     */
    public static function put(Request $request, string $html): void
    {
        Cache::put(self::key($request), self::withoutCsrf($html), now()->addMinutes(self::TTL_MINUTES));
    }

    /**
     * باطل‌سازی کل کش صفحه‌ها (یک افزایش شمارنده‌ی نسخه).
     */
    public static function bump(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    /**
     * کلید کش: نسخه + زبان + آدرس کامل (شامل کوئری مجاز).
     *
     * ⚠️ زبان جزء کلید است: ماژول چندزبانگی مسیر درخواست را بدون پیشوند زبان بازنویسی
     * می‌کند، پس `/en/about` و `/about` آدرس کامل یکسان می‌دهند و بدون این تفکیک، نسخه‌ی
     * انگلیسی به‌جای فارسی (یا برعکس) سرو می‌شد.
     */
    private static function key(Request $request): string
    {
        return 'pagecache:' . self::version() . ':' . app()->getLocale() . ':' . sha1($request->fullUrl());
    }

    /**
     * توکن CSRF ⇒ نشانه (قبل از ذخیره).
     */
    private static function withoutCsrf(string $html): string
    {
        $token = csrf_token();

        return $token === '' ? $html : str_replace($token, self::CSRF_PLACEHOLDER, $html);
    }

    /**
     * نشانه ⇒ توکن CSRF سشن همین بازدیدکننده (قبل از سرو).
     */
    private static function withLiveCsrf(string $html): string
    {
        return str_replace(self::CSRF_PLACEHOLDER, csrf_token(), $html);
    }
}
