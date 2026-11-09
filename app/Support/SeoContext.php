<?php

namespace App\Support;

/**
 * «این صفحه چیست» برای قالب‌های عنوان/توضیحات ماژول سئو (فاز ۴b، ۲۰۲۶-۱۱-۰۹).
 *
 * کنترلر/view هر نوع صفحه یک‌بار set() می‌کند: نوع (post، page، home، blog، category، tag، search، notfound، project،
 * project_category، project_tag، product، shop) + متغیرها (title، term، excerpt، category، query، has_desc). لایوت تم آن را
 * به App\Contracts\SeoOverrides می‌دهد؛ بدون ماژول هیچ اثری ندارد. در request attributes (نه static) تا بین درخواست‌ها نشت نکند.
 */
class SeoContext
{
    private const KEY = 'seo_context';

    /**
     * ثبت نوع و متغیرهای صفحه‌ی جاری (فراخوانی بعدی جای قبلی را می‌گیرد).
     *
     * @param  string  $type
     * @param  array<string, mixed>  $vars
     * @return void
     */
    public static function set(string $type, array $vars = []): void
    {
        request()->attributes->set(self::KEY, ['type' => $type] + $vars);
    }

    /**
     * زمینه‌ی جاری، یا null اگر صفحه ثبت نکرده.
     *
     * @return array<string, mixed>|null
     */
    public static function get(): ?array
    {
        return request()->attributes->get(self::KEY);
    }

    /**
     * خلاصه‌ی متنی تمیز (برای %excerpt%).
     *
     * @param  ?string  $html
     * @param  int  $len
     * @return string
     */
    public static function excerpt(?string $html, int $len = 160): string
    {
        return trim(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $html)) ?? ''), 0, $len));
    }
}
