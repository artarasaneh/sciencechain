<?php

namespace App\Support;

/**
 * «تایپوگرافی» — سلکتورهای واقعی کاشی‌های «عنوان‌ها» و H1..H6 (چاپ CSS سایت در layouts/app.blade.php و آینه‌ی
 * پیش‌نمایش زنده‌ی BSC_GSE_SELECTORS). نقشه‌ی کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/typography.blade.php
 *
 * 🐛 ۲۰۲۶-۱۰-۱۶: سلکتور ساده‌ی `h1` (ویژگی 0,0,1) به کلاس‌های کمکی بوت‌استرپ می‌باخت — قالب عنوان‌ها را با
 * `<h1 class="h3">` (عنوان برگه/نوشته/دسته) و `<h1 class="display-5">` (خانه) می‌نویسد و `.h3` (0,1,0) برنده بود ⇒
 * کاشی H1 روی عنوان اصلی صفحه‌ها هیچ اثری نداشت. `:is(hN, .hN:not(h1…h6))` ویژگی 0,1,1 دارد: هر تگ واقعی hN
 * همیشه تنظیم H-N را می‌گیرد و هر المان غیرعنوانیِ «شبیه hN» (مثل عنوان ابزارک با تگ p/div و کلاس .h5) هم.
 * استایل‌های اختصاصی‌تر (مثلاً `.site-footer .pbc-widget-title`، 0,2,0) همچنان غالب‌اند.
 */
class Typography
{
    private const HEADINGS = 'h1, h2, h3, h4, h5, h6';

    /**
     * سلکتور یک سطح عنوان (۱..۶).
     */
    public static function headingSelector(int $level): string
    {
        return ':is(h' . $level . ', .h' . $level . ':not(' . self::HEADINGS . '))';
    }

    /**
     * سلکتور «عنوان‌ها» (همه‌ی سطوح).
     */
    public static function headingsSelector(): string
    {
        return ':is(' . self::HEADINGS . ', :is(.h1, .h2, .h3, .h4, .h5, .h6):not(' . self::HEADINGS . '))';
    }

    /**
     * کلیدهای GSE «عنوان‌ها» و H1..H6 ⇒ سلکتور (همان ترتیب: عمومی قبل از اختصاصی، تا H-N بر «عنوان‌ها» غالب شود).
     *
     * @return array<string, string>
     */
    public static function gseSelectors(): array
    {
        $map = ['headings_style' => self::headingsSelector()];
        for ($i = 1; $i <= 6; $i++) {
            $map['h' . $i . '_style'] = self::headingSelector($i);
        }

        return $map;
    }
}
