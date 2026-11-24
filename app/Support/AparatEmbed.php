<?php

namespace App\Support;

/**
 * ویدیوی آپارات (۲۰۲۶-۱۱-۲۴) — منبع واحد برای ویجت «ویدیوی آپارات» آرت‌منتور و تبدیل امبدهای قدیمی محتوا.
 *
 * چرا iframe و نه اسکریپت: کد امبد پیش‌فرض آپارات یک <script src="aparat.com/embed/HASH?data[rnddiv]=…"> است که
 * خودش iframe را در یک div می‌سازد. در محتوای منتقل‌شده از Botble این اسکریپت داخل شورت‌کد [custom-html] و
 * **escape‌شده** ذخیره شده بود (&lt;script&gt;) ⇒ روی سایت جدید کد به‌صورت متن دیده می‌شد و ویدیو پخش نمی‌شد.
 * iframe مستقیم آپارات (videohash/{HASH}/vt/frame) همان پخش‌کننده است، بدون اجرای جاوااسکریپت شخص ثالث روی صفحه.
 */
class AparatEmbed
{
    /** شناسه‌ی ویدیو در آدرس‌های آپارات: حروف/عدد (معمولاً ۵ تا ۱۲ نویسه). */
    private const HASH = '[A-Za-z0-9]{3,32}';

    /**
     * شناسه‌ی ویدیو از هر ورودی رایج: آدرس صفحه (/v/HASH)، آدرس امبد (/embed/HASH، videohash/HASH)،
     * کد امبد کامل (اسکریپت یا iframe، خام یا escape‌شده) یا خود شناسه.
     *
     * @param  ?string  $input
     * @return ?string
     */
    public static function hash(?string $input): ?string
    {
        $s = trim(html_entity_decode((string) $input, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($s === '') {
            return null;
        }
        if (preg_match('#aparat\.com/(?:v|embed|video/video/embed/videohash)/(' . self::HASH . ')#i', $s, $m)) {
            return $m[1];
        }
        if (preg_match('#^' . self::HASH . '$#', $s)) {
            return $s;
        }

        return null;
    }

    /**
     * پخش‌کننده‌ی واکنش‌گرای آپارات (نسبت ۱۶:۹ با padding، همان الگوی امبد رسمی آپارات).
     *
     * @param  string  $hash
     * @param  string  $title  عنوان برای دسترس‌پذیری (title آی‌فریم)
     * @param  bool  $showTitle  نمایش عنوان ویدیو روی پخش‌کننده
     * @return string
     */
    public static function iframe(string $hash, string $title = '', bool $showTitle = true): string
    {
        $src = 'https://www.aparat.com/video/video/embed/videohash/' . rawurlencode($hash) . '/vt/frame' . ($showTitle ? '?titleShow=true' : '');
        $t = e($title !== '' ? $title : 'ویدیوی آپارات');

        return '<div class="pb-aparat" style="position:relative;width:100%;padding-top:56.25%;overflow:hidden;border-radius:8px;background:#000">'
            . '<iframe src="' . e($src) . '" title="' . $t . '" loading="lazy" allowfullscreen="true" webkitallowfullscreen="true" mozallowfullscreen="true"'
            . ' allow="autoplay; fullscreen; picture-in-picture" style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe></div>';
    }

    /**
     * امبدهای قدیمی آپارات داخل HTML ذخیره‌شده ⇒ پخش‌کننده‌ی iframe؛ و شورت‌کد Botble [custom-html] حذف می‌شود.
     * - [custom-html]…aparat.com/embed/HASH…[/custom-html] (escape‌شده یا خام) ⇒ iframe
     * - <div id=…><script src="…aparat.com/embed/HASH…"></script></div> خام ⇒ iframe
     * - هر [custom-html]X[/custom-html] دیگر ⇒ X (برچسب شورت‌کد روی سایت متن خام بود)
     *
     * @param  string  $html
     * @return string
     */
    public static function convertLegacy(string $html): string
    {
        if (stripos($html, 'aparat.com/embed') === false && stripos($html, '[custom-html]') === false) {
            return $html;
        }

        // ۱) شورت‌کد Botble — اگر داخلش امبد آپارات است ⇒ پخش‌کننده؛ وگرنه فقط برچسب‌ها برداشته می‌شوند.
        //    <p> دور شورت‌کد هم با آن جایگزین می‌شود تا div پخش‌کننده داخل <p> نیفتد (HTML نامعتبر).
        $html = (string) preg_replace_callback(
            '#(?:<p>\s*)?\[custom-html\](.*?)\[/custom-html\](?:\s*</p>)?#is',
            static function (array $m): string {
                $hash = self::hash($m[1]);
                if ($hash !== null && stripos(html_entity_decode($m[1]), 'aparat.com') !== false) {
                    return self::iframe($hash);
                }
                $inner = $m[1];
                // اگر <p> دورش برداشته شده بود، متن را دوباره در <p> بگذار
                return str_starts_with(ltrim($m[0]), '<p') ? '<p>' . $inner . '</p>' : $inner;
            },
            $html
        );

        // ۲) کد امبد اسکریپتی خام (بدون شورت‌کد)
        $html = (string) preg_replace_callback(
            '#<div[^>]*>\s*<script[^>]*src=["\'][^"\']*aparat\.com/embed/(' . self::HASH . ')[^"\']*["\'][^>]*>\s*</script>\s*</div>#i',
            static fn (array $m): string => self::iframe($m[1]),
            $html
        );

        return $html;
    }
}
