<?php

namespace App\Support;

use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * سئوی صفحات بایگانی صفحه‌بندی‌شده (وبلاگ، دسته، برچسب، پروژه‌ها) — سئو فاز ۲، ۲۰۲۶-۱۱-۰۹.
 *
 * قبلاً این صفحات هیچ canonical نداشتند و صفحه‌ی ۲، ۳، ... عنوانی دقیقاً برابر صفحه‌ی ۱ داشتند (محتوای تکراری از نگاه
 * گوگل). حالا: canonical هر صفحه = خودش (صفحه‌ی ۱ بدون ?page)، rel=prev/next، و پسوند «صفحه N» در <title>.
 */
class ArchiveSeo
{
    private const PAGE_ATTR = 'seo_archive_page';

    /**
     * ثبت canonical/prev/next/CollectionPage برای یک بایگانی.
     *
     * @param  LengthAwarePaginator  $paginator
     * @param  string  $name  نام بایگانی (برای CollectionPage)
     * @param  list<string>  $keepQuery  پارامترهای پرس‌وجویی که مجموعه‌ی نتیجه را عوض می‌کنند و در canonical/prev/next
     *                                   می‌مانند (مثل `free=on` فهرست دوره‌ها، ۲۰۲۶-۱۲-۰۷)؛ بقیه (ترتیب و …) حذف می‌شوند
     * @return void
     */
    public static function apply(LengthAwarePaginator $paginator, string $name, array $keepQuery = []): void
    {
        // url()->current() (نه request()->url()): پیشوند زبان جاری را هم دارد — ماژول چندزبانگی
        // مسیر درخواست را بدون پیشوند بازنویسی می‌کند، پس آدرس خام درخواست برای canonical غلط بود
        $base = url()->current();
        $page = max(1, $paginator->currentPage());
        $kept = [];
        foreach ($keepQuery as $key) {
            $value = request()->query($key);
            if (is_string($value) && $value !== '') {
                $kept[$key] = $value;
            }
        }
        $pageUrl = function (int $n) use ($base, $kept): string {
            $query = $kept + ($n > 1 ? ['page' => $n] : []);

            return $query === [] ? $base : $base . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        };
        $canonical = $pageUrl($page);

        SEOMeta::setCanonical($canonical);
        OpenGraph::setUrl($canonical);
        // هر دو همیشه صریح ست می‌شوند (null = بدون لینک): SEOMeta singleton است و در یک پردازه‌ی ماندگار (تست/worker)
        // مقدار درخواست قبلی را نگه می‌دارد
        SEOMeta::setPrev($page > 1 ? $pageUrl($page - 1) : null);
        SEOMeta::setNext($page < $paginator->lastPage() ? $pageUrl($page + 1) : null);
        if ($page > 1) {
            request()->attributes->set(self::PAGE_ATTR, $page);
        }
        // بایگانی روزانه/ماهانه‌ی ابزارک‌ها (?month= / ?day=) فهرستی تکراری از نوشته‌هاست ⇒ ایندکس نشود (مثل پیش‌فرض Rank Math)
        if (request()->filled('month') || request()->filled('day')) {
            SEOMeta::setRobots('noindex, follow');
        }

        SeoSchema::add(['@type' => 'CollectionPage', '@id' => $canonical . '#webpage', 'url' => $canonical,
            'name' => $name, 'inLanguage' => SeoSchema::language(), 'isPartOf' => ['@id' => SeoSchema::id('website')]]);
    }

    /**
     * شماره‌ی صفحه‌ی بایگانی جاری (۰ وقتی صفحه‌ی ۱ یا بایگانی نیست) — برای %page% قالب‌های ماژول سئو.
     *
     * @return int
     */
    public static function currentPage(): int
    {
        return (int) request()->attributes->get(self::PAGE_ATTR, 0);
    }

    /**
     * پسوند « - صفحه N» (ارقام فارسی) برای صفحه‌ی ۲ به بعدِ بایگانی؛ '' در غیر این صورت.
     *
     * @return string
     */
    public static function pageSuffix(): string
    {
        $page = (int) request()->attributes->get(self::PAGE_ATTR, 0);

        return $page < 2 ? '' : ' - صفحه ' . strtr((string) $page, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): meta description صفحه‌ی ۲+ بایگانی قبلاً دقیقاً برابر صفحه‌ی ۱ بود (۱۸ گروه تکراری در
     * artarasaneh) ⇒ همان پسوند «صفحه N» عنوان، انتهای توضیح. ورودی/خروجی HTML-escaped (محتوای attribute).
     *
     * @param  string  $description
     * @return string
     */
    public static function description(string $description): string
    {
        $suffix = self::pageSuffix();

        return ($suffix === '' || $description === '') ? $description : rtrim($description) . $suffix;
    }

    /**
     * عنوان <title> با پسوند «صفحه N» (فقط صفحه‌ی ۲ به بعدِ بایگانی‌ای که apply() شده): قبل از آخرین « | نام سایت».
     * ورودی/خروجی HTML-escaped است (همان محتوای @section('title')).
     *
     * @param  string  $title
     * @return string
     */
    public static function title(string $title): string
    {
        $suffix = self::pageSuffix();
        if ($suffix === '') {
            return $title;
        }
        $pos = mb_strrpos($title, ' | ');

        return $pos === false ? $title . $suffix : mb_substr($title, 0, $pos) . $suffix . mb_substr($title, $pos);
    }
}
