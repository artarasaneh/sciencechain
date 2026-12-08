<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * canonical خودارجاعِ صفحه‌های عمومی — ۲۰۲۶-۱۲-۰۷.
 *
 * چرا: صفحه‌ی محصول (~۴٬۳۶۰ آدرس fa+en)، دسته‌ی محصول، /shop و فروشگاه‌ها هیچ canonical نداشتند، چون
 * ویوهایشان از `frontend.layouts.theme` ارث می‌برند و آن لایوت (برخلاف `frontend.layouts.app`) SEOMeta را چاپ
 * نمی‌کند. سایت زنده‌ی بای‌سل دارد (قاعده‌ی U3 در docs/buysell-migration/03-URL-BEHAVIOR.md).
 *
 * قاعده:
 * - آدرس مطلق، با پیشوند زبان جاری: هر زبان canonical خودش است، هرگز canonical متقابل بین زبان‌ها (U3).
 * - فقط `page` (عدد بزرگ‌تر از ۱) می‌ماند: صفحه‌ی ۲+ به **خودش** اشاره می‌کند نه به صفحه‌ی ۱ (همان قاعده‌ی
 *   App\Support\ArchiveSeo). بقیه‌ی پارامترها (utm_*، sort، per_page، فیلترها، …) حذف می‌شوند.
 * - صفحه‌ای که خودش canonical دارد (SEOMeta، ماژول سئو) یا noindex است دست نمی‌خورد؛ صفحه‌ی جستجو هم noindex
 *   است و canonical ندارد.
 * - صفحه‌ی موجودیت‌دار (محصول، دسته، فروشگاه) آدرس را با set() از **نامک ذخیره‌شده** می‌دهد، نه از آدرس درخواست:
 *   کولیشن MySQL به بزرگی/کوچکی حروف حساس نیست، پس /product/ABC همان محصول را ۲۰۰ می‌دهد و canonical ساخته‌شده از
 *   آدرس درخواست همان نسخه‌ی تکراری را «اصلی» معرفی می‌کرد.
 *
 * تزریق در پاسخ: App\Http\Middleware\InjectCanonicalTag (مستقل از قالب، مثل hreflang ماژول چندزبانگی).
 */
class CanonicalUrl
{
    /** کلید attribute درخواست برای آدرسی که کنترلر/ویو صریحاً داده. */
    private const ATTR = 'seo_canonical_url';

    /**
     * آدرس canonical صریح برای درخواست جاری.
     *
     * @param  string  $url  آدرس مطلق
     * @return void
     */
    public static function set(string $url): void
    {
        request()->attributes->set(self::ATTR, $url);
    }

    /**
     * آدرس پایه + `?page=N` فقط برای صفحه‌ی ۲ به بعد.
     *
     * @param  string  $base
     * @param  int  $page
     * @return string
     */
    public static function paged(string $base, int $page): string
    {
        return $page > 1 ? $base . '?page=' . $page : $base;
    }

    /**
     * canonical درخواست: آدرس صریح (set) یا آدرس جاری بدون کوئری‌استرینگ، به‌جز `page` معتبر بزرگ‌تر از ۱.
     *
     * @param  Request|null  $request
     * @return string
     */
    public static function resolve(?Request $request = null): string
    {
        $request ??= request();
        $explicit = $request->attributes->get(self::ATTR);
        if (is_string($explicit) && $explicit !== '') {
            return $explicit;
        }

        // url()->current() (نه $request->url()): پیشوند زبان را دارد — ماژول چندزبانگی مسیر درخواست را بی‌پیشوند
        // بازنویسی می‌کند (همان نکته‌ی ArchiveSeo)
        return self::paged(url()->current(), self::requestedPage($request));
    }

    /**
     * شماره‌ی صفحه‌ی `?page=` وقتی عدد صحیح مثبت است؛ در غیر این صورت ۱ (آرایه، متن، صفر).
     *
     * @param  Request  $request
     * @return int
     */
    public static function requestedPage(Request $request): int
    {
        $page = $request->query('page');

        return is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;
    }

    /**
     * افزودن `<link rel="canonical">` به `<head>` — فقط وقتی سر صفحه canonical ندارد و noindex هم نیست.
     *
     * @param  string  $html
     * @param  string  $url
     * @return string
     */
    public static function inject(string $html, string $url): string
    {
        $pos = stripos($html, '</head>');
        if ($pos === false) {
            return $html;
        }

        $head = substr($html, 0, $pos);
        if (self::hasCanonical($head) || self::isNoindex($head)) {
            return $html;
        }

        return substr($html, 0, $pos) . '    <link rel="canonical" href="' . e($url) . '">' . "\n" . substr($html, $pos);
    }

    /**
     * @param  string  $head
     * @return bool
     */
    private static function hasCanonical(string $head): bool
    {
        return preg_match('/<link\b[^>]*\brel\s*=\s*["\']?canonical\b/i', $head) === 1;
    }

    /**
     * متای robots/googlebot با noindex (هر ترتیبی از name و content).
     *
     * @param  string  $head
     * @return bool
     */
    private static function isNoindex(string $head): bool
    {
        return preg_match('/<meta\b(?=[^>]*\bname\s*=\s*["\']?(?:robots|googlebot)\b)(?=[^>]*\bcontent\s*=\s*["\'][^"\']*\bnoindex)[^>]*>/i', $head) === 1;
    }
}
