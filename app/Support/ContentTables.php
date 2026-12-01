<?php

namespace App\Support;

/**
 * جدول‌های داخل متن نوشته/برگه ⇒ کلاس `ar-table` تا استایل خوانا بگیرند — ۲۰۲۶-۱۲-۰۱.
 *
 * چرا: ویرایشگر (Jodit/TinyMCE) یک `<table>` بدون کلاس می‌گذارد و بوت‌استرپ ۵ تا کلاس `.table` نبیند
 * هیچ کادری نمی‌دهد ⇒ جدول روی سایت کاملاً بی‌خط و ناخوانا دیده می‌شد. به‌جای قاعده‌ی سراسری روی
 * `table` (که جدول‌های خودِ قالب/ویجت‌ها را هم می‌گرفت) فقط جدول‌های متن علامت می‌خورند.
 *
 * دو استثنا (تصمیم کاربر ۲۰۲۶-۱۲-۰۱، روی داده‌ی واقعی artarasaneh.com شمرده شد):
 * - جدولی که از قبل `class` دارد (۲۷ مورد؛ مثل `pricing-table` که استایل اختصاصی خودش را دارد).
 * - جدول «چیدمانی»: بدون `<th>`، دارای `<img>` و بدون هیچ متنی (۶ مورد؛ شبکه‌ی لوگو در «تعرفه تدریس»).
 *
 * داده دست نمی‌خورد: این تبدیل در لحظه‌ی رندر اتفاق می‌افتد (`ContentImages::optimize()`)، نه در ذخیره.
 */
class ContentTables
{
    /** جدول و بدنه‌اش؛ تو در تو نداریم (روی ۲۳۶ جدول واقعی: صفر مورد) */
    private const TABLE_TAG = '/<table\b([^>]*)>(.*?)<\/table>/is';

    /**
     * کلاس `ar-table` را به جدول‌های متنِ محتوا اضافه می‌کند.
     *
     * @param  string  $html
     * @return string
     */
    public static function mark(string $html): string
    {
        if ($html === '' || stripos($html, '<table') === false) {
            return $html;
        }

        return (string) preg_replace_callback(self::TABLE_TAG, static function (array $m): string {
            [$all, $attrs, $body] = $m;

            if (preg_match('/\sclass\s*=/i', $attrs) || self::isLayoutTable($body)) {
                return $all;
            }

            return '<table class="ar-table"' . $attrs . '>' . $body . '</table>';
        }, $html);
    }

    /**
     * جدولی که فقط برای چیدمان تصویر استفاده شده: بدون سرستون، دارای تصویر و بدون متن.
     *
     * @param  string  $body
     * @return bool
     */
    private static function isLayoutTable(string $body): bool
    {
        if (stripos($body, '<th') !== false || stripos($body, '<img') === false) {
            return false;
        }

        $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // `\x{00A0}` چون سلول‌های خالی ویرایشگر `&nbsp;` دارند
        return preg_replace('/[\s\x{00A0}]+/u', '', $text) === '';
    }
}
