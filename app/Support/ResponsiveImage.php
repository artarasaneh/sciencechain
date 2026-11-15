<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

/**
 * تصاویر واکنشگرا (srcset + WebP) برای فایل‌های دیسک public — بهینه‌سازی LCP، ۲۰۲۶-۱۱-۱۴.
 *
 * ── مسئله‌ی واقعی اندازه‌گیری‌شده ───────────────────────────────────────────
 * روی artarasaneh.com، عنصر LCP صفحه‌ی مقاله `/storage/ai-site.jpeg` بود:
 * فایل ۱۲۸۰×۷۲۰ و ۹۵KB، در حالی که روی موبایل ۳۵۲×۱۹۸ نمایش داده می‌شد —
 * یعنی حدود ۱۳ برابر پیکسل لازم. آواتار نویسنده هم ۸۰۰×۸۰۰ و ۵۹KB بود برای
 * نمایش ۸۸px. LCP اندازه‌گیری‌شده ۵۷۱۲ms.
 *
 * ── طراحی: هرگز به فایلی که وجود ندارد ارجاع نده ───────────────────────────
 * ساخت نسخه‌های کوچک با GD هزینه‌ی CPU دارد و اگر وسط رندر یک صفحه‌ی بایگانی
 * با ۱۲ تصویر انجام شود، TTFB را خراب می‌کند. در عین حال اگر srcset به فایلی
 * اشاره کند که هنوز ساخته نشده، مرورگر ۴۰۴ می‌گیرد و تصویر می‌شکند.
 *
 * پس قاعده‌ی این کلاس: **srcset فقط شامل عرض‌هایی است که فایلشان همین حالا
 * روی دیسک هست.** برای عرض‌های نبوده، ساخت با یک «بودجه‌ی زمانی» برای هر
 * درخواست تلاش می‌شود (BUDGET_MS)؛ اگر بودجه تمام شود، بی‌سر‌و‌صدا رد می‌شود و
 * تصویر همان اصل خودش را می‌گیرد — دفعه‌ی بعد که صفحه رندر شود ساخته می‌شود.
 * نتیجه: هیچ تصویر شکسته‌ای، هیچ TTFB بی‌مرز، و بعد از چند بازدید همه‌ی
 * نسخه‌ها آماده‌اند. (با کش کامل صفحه‌ی مهمان، عملاً فقط یک‌بار.)
 *
 * نسخه‌ها در `storage/app/public/rs/{عرض}/{مسیر}.webp` ساخته می‌شوند و کلیدشان
 * شامل زمان تغییر فایل اصلی است، پس جایگزینی تصویر نسخه‌ی تازه می‌سازد.
 * فایل اصلی هرگز دست نمی‌خورد (الزام کاربر: «اطلاعات سایت مشکلی براش پیش نیاد»).
 */
class ResponsiveImage
{
    /** عرض‌های هدف — عمداً کم (۳ تا) تا هزینه‌ی ساخت و تعداد فایل کنترل‌شده بماند. */
    public const WIDTHS = [480, 768, 1200];

    /** کیفیت WebP — ۸۲ نقطه‌ی تعادل حجم/کیفیت برای عکس محتوایی. */
    private const QUALITY = 82;

    /** بودجه‌ی ساخت نسخه در هر درخواست (میلی‌ثانیه). */
    private const BUDGET_MS = 1200;

    /** کلید زمان مصرف‌شده‌ی ساخت در این درخواست (request attributes، نه static). */
    private const SPENT_KEY = 'rs_spent_ms';

    /** `sizes` پیش‌فرض تصویر محتوایی تمام‌عرض ستون اصلی. */
    public const SIZES_CONTENT = '(max-width: 767px) 100vw, (max-width: 1199px) 720px, 1140px';

    /** `sizes` کارت‌های شبکه‌ی بایگانی/مرتبط (۳ ستون دسکتاپ). */
    public const SIZES_CARD = '(max-width: 575px) 100vw, (max-width: 991px) 50vw, 380px';

    /** کلید «اولین تصویر محتوایی این درخواست مصرف شد» در request attributes. */
    private const FIRST_CLAIMED = 'rs_first_image_claimed';

    /**
     * true فقط برای اولین فراخوان در هر درخواست — «این تصویر، نامزد LCP است».
     *
     * در request()->attributes نگه داشته می‌شود نه یک static، تا بین درخواست‌ها
     * (تست‌ها، Octane/پردازه‌ی ماندگار) نشت نکند — همان الگوی App\Support\BuilderRuntime.
     */
    public static function claimFirst(): bool
    {
        $attrs = request()->attributes;
        if ($attrs->get(self::FIRST_CLAIMED)) {
            return false;
        }
        $attrs->set(self::FIRST_CLAIMED, true);

        return true;
    }

    /**
     * رشته‌ی ویژگی‌های آماده‌ی تگ <img> (با فاصله‌ی ابتدایی): width/height +
     * loading یا fetchpriority + decoding + (اگر نسخه‌ای آماده باشد) srcset و sizes.
     *
     * @param  ?string  $path      مسیر نسبی دیسک public (مثل `ai-site.jpeg` یا `posts/x.jpg`)
     * @param  bool     $priority  تصویر اصلی بالای صفحه (LCP) ⇒ fetchpriority=high و بدون lazy
     * @param  string   $sizes     مقدار `sizes` مناسب جای نمایش
     */
    public static function attrs(?string $path, bool $priority = false, string $sizes = self::SIZES_CONTENT): string
    {
        // 🐛🔴 باگ واقعی (پیدا‌شده ۲۰۲۶-۱۱-۱۵ با بررسی هر ۱۰۰۶ آدرس سایت زنده):
        // ImageAttrs::size() فقط `/` ابتدایی را می‌گیرد، ولی self::normalize() پیشوند
        // `storage/` و آدرس کامل همین سایت را هم می‌فهمد. پس هر فراخوانی که مسیر را با
        // پیشوند `/storage/...` یا به‌صورت URL کامل می‌داد (ویجت «تصویر» آرت‌منتور با
        // منبع پویا، و بخش بزرگی از محتوا)، **srcset می‌گرفت ولی width/height نه** —
        // چون ImageAttrs دنبال `storage/app/public/storage/...` می‌گشت و پیدا نمی‌کرد و
        // بی‌صدا [0,0] برمی‌گرداند.
        // اثر واقعی: ۵٬۶۲۳ از ۱۹٬۶۳۲ تصویر سایت (۲۹٪) بدون ابعاد بودند — یعنی همان
        // علت ریشه‌ای CLS که قرار بود رفع شده باشد، روی بخش بزرگی از صفحه‌ها رفع نشده بود.
        // رفع: مسیر یک‌بار این‌جا عادی می‌شود و همان شکل عادی‌شده به هر دو داده می‌شود.
        $rel = self::normalize($path) ?? $path;

        $attrs = ImageAttrs::for($rel, $priority);
        $srcset = self::srcset($rel);
        if ($srcset !== '') {
            $attrs .= ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"';
        }

        return $attrs;
    }

    /**
     * تگ <link rel="preload"> تصویر نامزد LCP ('' وقتی تصویر محلی نیست).
     *
     * چرا لازم است: تصویر شاخص از عمق DOM (داخل ویجت آرت‌منتور یا بدنه‌ی نوشته)
     * می‌آید، پس مرورگر تا پارس شدن آن بخش کشفش نمی‌کند — روی artarasaneh.com
     * این یعنی LCP در ۵۷۱۲ms. preload در <head> دانلود را هم‌زمان با CSS شروع
     * می‌کند. `imagesrcset`/`imagesizes` باید **عیناً** با srcset/sizes خودِ تگ
     * <img> یکی باشند، وگرنه مرورگر دو فایل متفاوت دانلود می‌کند (هزینه‌ی خالص).
     *
     * @param  string  $url    آدرس کامل یا مسیر نسبی تصویر (og:image صفحه)
     * @param  string  $sizes  همان `sizes` تگ <img>
     */
    public static function preloadTag(string $url, string $sizes = self::SIZES_CONTENT): string
    {
        $rel = self::normalize($url);
        if ($rel === null) {
            return '';
        }

        $srcset = self::srcset($rel);
        $tag = '<link rel="preload" as="image" fetchpriority="high" href="' . e(asset('storage/' . $rel)) . '"';
        if ($srcset !== '') {
            $tag .= ' imagesrcset="' . e($srcset) . '" imagesizes="' . e($sizes) . '"';
        }

        return $tag . '>';
    }

    /**
     * آدرس نسخه‌ی WebP **هم‌اندازه‌ی** اصل ('' وقتی آماده/به‌صرفه نیست).
     *
     * برای جاهایی که `srcset` وجود ندارد و باید یک آدرس تنها داد — مشخصاً صفت
     * `poster` تگ <video>. اندازه‌گیری روی `/seo-site`: ۵ پوستر، همه ۶۰۰×۴۰۰،
     * مجموعاً ۱۹۱٬۶۸۰ بایت JPEG؛ بعد از `preload="none"` بزرگ‌ترین هزینه‌ی
     * باقی‌مانده‌ی ویدیوها بودند.
     *
     * عمداً **بدون** تغییر ابعاد: این پوسترها از اندازه‌ی نمایششان کوچک‌ترند
     * (۶۰۰px برای کادری که روی دسکتاپ تا ۱۱۴۰px می‌رسد)، پس هر downscale
     * تصویر را از امروز بی‌کیفیت‌تر می‌کرد. فقط کدگذاری عوض می‌شود، نه پیکسل‌ها.
     *
     * ⚠️ WebP همیشه از JPEG کوچک‌تر نیست (روی تصاویر کم‌جزئیات یا JPEGی که از
     * قبل خوب فشرده شده، می‌تواند بزرگ‌تر شود). پس نسخه‌ی ساخته‌شده فقط وقتی
     * نگه داشته و برگردانده می‌شود که واقعاً کوچک‌تر باشد؛ وگرنه پاک می‌شود و
     * '' برمی‌گردد تا فراخوان همان اصل را سرو کند. این تصمیم کش می‌شود تا هر
     * رندر دوباره CPU نسوزاند.
     */
    public static function webpUrl(?string $path): string
    {
        $rel = self::normalize($path);
        if ($rel === null || ! self::webpSupported()) {
            return '';
        }
        [$natW] = ImageAttrs::size($rel);
        if ($natW <= 0) {
            return '';
        }

        $target = self::variantPath($rel, 'same');
        $disk = Storage::disk('public');

        if ($disk->exists($target)) {
            return asset('storage/' . $target);
        }
        // «WebP به‌صرفه نبود» از تلاش ناموفق جداست: این یکی دائمی‌تر است
        if (Cache::get('rs_nogain_' . md5($target))) {
            return '';
        }
        if (! self::generate($rel, $natW, $target)) {
            return '';
        }

        if ($disk->size($target) >= (int) @filesize(storage_path('app/public/' . $rel))) {
            $disk->delete($target);
            Cache::put('rs_nogain_' . md5($target), 1, now()->addDays(30));

            return '';
        }

        return asset('storage/' . $target);
    }

    /**
     * مقدار srcset ('' وقتی تصویر کوچک است، WebP پشتیبانی نمی‌شود، یا هنوز
     * هیچ نسخه‌ای آماده نیست).
     */
    public static function srcset(?string $path): string
    {
        $rel = self::normalize($path);
        if ($rel === null || ! self::webpSupported()) {
            return '';
        }

        [$natW] = ImageAttrs::size($rel);
        if ($natW <= 0) {
            return '';
        }

        $parts = [];
        foreach (self::WIDTHS as $w) {
            // عرضی بزرگ‌تر از خودِ فایل بی‌معنی است (بزرگ‌نمایی = حجم بیشتر، کیفیت کمتر)
            if ($w >= $natW) {
                continue;
            }
            $url = self::variantUrl($rel, $w);
            if ($url !== '') {
                $parts[] = $url . ' ' . $w . 'w';
            }
        }

        return $parts ? implode(', ', $parts) : '';
    }

    /**
     * آدرس عمومی نسخه‌ی یک عرض — می‌سازدش اگر نبود و بودجه اجازه داد؛ '' اگر آماده نشد.
     */
    private static function variantUrl(string $rel, int $width): string
    {
        $target = self::variantPath($rel, $width);
        $disk = Storage::disk('public');

        if ($disk->exists($target)) {
            return asset('storage/' . $target);
        }
        if (! self::generate($rel, $width, $target)) {
            return '';
        }

        return asset('storage/' . $target);
    }

    /**
     * مسیر نسخه روی دیسک public — زمان تغییر فایل اصلی در نام پوشه است تا
     * جایگزینی تصویر، نسخه‌ی کهنه را سرو نکند.
     */
    private static function variantPath(string $rel, int|string $width): string
    {
        $mtime = @filemtime(storage_path('app/public/' . $rel)) ?: 0;
        $name = preg_replace('/\.[A-Za-z0-9]+$/', '', basename($rel));

        return 'rs/' . $width . '/' . substr(md5($rel . '|' . $mtime), 0, 16) . '-' . $name . '.webp';
    }

    /**
     * ساخت یک نسخه. true فقط وقتی فایل واقعاً روی دیسک نوشته شد.
     *
     * شکست (فرمت نامعتبر، کمبود حافظه‌ی GD، دیسک پرُ) هیچ‌وقت صفحه را نمی‌شکند:
     * false برمی‌گردد و فراخوان از srcset حذفش می‌کند.
     */
    private static function generate(string $rel, int $width, string $target): bool
    {
        if (self::spentMs() >= self::BUDGET_MS) {
            return false;
        }
        // تلاش ناموفق را برای ۶ ساعت به خاطر بسپار تا هر رندر دوباره CPU نسوزاند
        $failKey = 'rs_fail_' . md5($target);
        if (Cache::get($failKey)) {
            return false;
        }

        $started = microtime(true);
        try {
            $source = storage_path('app/public/' . $rel);
            $image = Image::read($source)->scaleDown(width: $width);
            Storage::disk('public')->put($target, (string) $image->toWebp(self::QUALITY));
            $ok = Storage::disk('public')->exists($target);
        } catch (\Throwable) {
            $ok = false;
        }
        request()->attributes->set(self::SPENT_KEY, self::spentMs() + (microtime(true) - $started) * 1000);

        if (! $ok) {
            Cache::put($failKey, 1, now()->addHours(6));
        }

        return $ok;
    }

    /**
     * زمان مصرف‌شده‌ی ساخت نسخه در همین درخواست (میلی‌ثانیه).
     *
     * 🐛 ۲۰۲۶-۱۱-۱۵: قبلاً یک `static float` بود. در PHP-FPM که هر درخواست یک پردازه‌ی
     * تازه است مشکلی نداشت، ولی در هر پردازه‌ی ماندگار (Octane، worker صف که ویو رندر
     * می‌کند، و خودِ اجرای تست) بین درخواست‌ها نشت می‌کرد: بعد از ~۱٫۲ ثانیه ساخت
     * تجمعی، بودجه تا آخر عمر پردازه تمام‌شده می‌ماند و هیچ نسخه‌ی تازه‌ای ساخته
     * نمی‌شد. با تست واقعی دیده شد (تست preload تصویر LCP بعد از اضافه‌شدن تست‌های
     * تصویرِ محتوا شکست). همان الگوی claimFirst()/BuilderRuntime: وضعیت در
     * request()->attributes، نه static.
     */
    private static function spentMs(): float
    {
        return (float) request()->attributes->get(self::SPENT_KEY, 0);
    }

    /**
     * مسیر نسبی امن دیسک public، یا null اگر فایل تصویر قابل‌استفاده‌ای نیست.
     */
    private static function normalize(?string $path): ?string
    {
        // منبع واحد عادی‌سازی مسیر (ImageAttrs) — قبلاً این منطق این‌جا تکرار شده بود و
        // با نسخه‌ی ImageAttrs واگرا شد؛ باگ ۲۰۲۶-۱۱-۱۵ از همان‌جا آمد.
        $rel = ImageAttrs::relativePath($path);
        if ($rel === null || str_starts_with($rel, 'rs/')) {
            return null;
        }
        // GIF متحرک با resize انیمیشنش را از دست می‌دهد ⇒ دست نمی‌زنیم. SVG برداری است.
        if (! preg_match('/\.(jpe?g|png|webp)$/i', $rel)) {
            return null;
        }

        return is_file(storage_path('app/public/' . $rel)) ? $rel : null;
    }

    /**
     * GD این نصب PHP می‌تواند WebP بنویسد؟ (ea-php83 میزبان: بله — ولی فرض نمی‌کنیم.)
     */
    private static function webpSupported(): bool
    {
        return Cache::remember('rs_webp_support', now()->addDay(), function () {
            return function_exists('imagewebp') || class_exists(\Imagick::class);
        });
    }
}
