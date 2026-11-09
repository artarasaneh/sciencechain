<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ برچسب‌های سئو و عنوان» — توضیحات/کلیدواژه‌ی پیش‌فرض سراسری (<meta> در <head>، فقط اگر صفحه خودش تگ نداده
 * باشد — markup همان چند خط در layouts/app.blade.php، چون PhpEngine خروجی هر partial را ltrim می‌کند و فاصله‌ی HTML
 * عوض می‌شد؛ RULES.md ۴.۱۰ ۷) + تگ HTML عنوان ابزارک‌ها (widgetTitleTag، ۲۰۲۶-۱۰-۱۵). طبق قانون ۴.۱۰
 * RULES.md از layouts/app.blade.php جدا شده (همون عبارت‌ها). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/seo-labels.blade.php
 */
class SeoLabels
{
    /**
     * سوییچ «متا تگ‌های سئو» (پیش‌فرض روشن).
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_seo_meta_tags_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * توضیحات کوتاه سراسری؛ '' وقتی خاموش یا خالی.
     */
    public static function description(): string
    {
        return self::enabled() ? trim((string) Setting::get('bootstrap_theme_seo_short_description', '')) : '';
    }

    /**
     * کلیدواژه‌ها با جداکننده‌ی کاما/کامای فارسی/خط‌جدید ⇒ «a, b, c»؛ '' وقتی خاموش یا خالی.
     */
    public static function keywords(): string
    {
        return self::enabled() ? implode(', ', array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) Setting::get('bootstrap_theme_seo_keywords', ''))))) : '';
    }

    /** تگ‌های مجاز عنوان ابزارک (همان SEO_TAG_OPTIONS کنترلر). */
    public const TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'];

    /**
     * تگ HTML عنوان ابزارک‌ها: 'footer' = ستون‌های پاورقی، 'sidebar' = بقیه (نوار کناری و هر ناحیه‌ی دیگر).
     * پیش‌فرض h5 = همان تگ ثابت قبلی (بدون تغییر برای سایتی که ذخیره نکرده). ظاهر با کلاس `.h5` ثابت می‌ماند —
     * تگ فقط معنای سئو را عوض می‌کند، نه اندازه/وزن را.
     */
    public static function widgetTitleTag(string $area): string
    {
        $key = $area === 'footer' ? 'seo_footer_widgets_title_tag' : 'seo_widgets_title_tag';
        $tag = (string) Setting::get('bootstrap_theme_' . $key, 'h5');

        return in_array($tag, self::TAGS, true) ? $tag : 'h5';
    }

    /**
     * محتوای /robots.txt (۲۰۲۶-۱۱-۰۹): فیلد «تنظیمات ‹ سئو ‹ محتوای robots.txt» (Setting robots_txt — قبلاً ذخیره
     * می‌شد ولی هیچ‌جا خوانده نمی‌شد)؛ خالی ⇒ پیش‌فرض (پنل ادمین بسته). اگر خط Sitemap ندارد، آدرس نقشه‌ی سایت
     * با دامنه‌ی واقعی اضافه می‌شود.
     *
     * @return string
     */
    public static function robotsTxt(): string
    {
        $body = trim(str_replace("\r\n", "\n", (string) Setting::get('robots_txt', '')));
        if ($body === '') {
            $body = "User-agent: *\nDisallow: /admin/";
        }
        if (! preg_match('/^\s*sitemap\s*:/im', $body)) {
            $body .= "\n\nSitemap: " . route('sitemap');
        }

        return $body . "\n";
    }

    /**
     * کد تأیید Google Search Console (Setting google_search_console — قبلاً بی‌اثر). هم خودِ کد را می‌پذیرد هم کل
     * تگ <meta name="google-site-verification" content="..."> کپی‌شده را؛ '' وقتی خالی.
     *
     * @return string
     */
    public static function googleVerification(): string
    {
        return self::verificationCode('google_search_console');
    }

    /**
     * کدهای تأیید موتورهای جستجو: [name متا => کد] برای Google، Bing (msvalidate.01) و Yandex — دو مورد آخر از صفحه‌ی
     * «سئو ‹ ابزار وبمستر» ماژول سئو (فاز ۴b) ذخیره می‌شوند؛ خالی‌ها حذف.
     *
     * @return array<string, string>
     */
    public static function verificationTags(): array
    {
        return array_filter([
            'google-site-verification' => self::verificationCode('google_search_console'),
            'msvalidate.01'            => self::verificationCode('seo_bing_verification'),
            'yandex-verification'      => self::verificationCode('seo_yandex_verification'),
        ], fn ($v) => $v !== '');
    }

    /**
     * کد تأیید یک کلید Setting: خودِ کد یا کل تگ <meta ... content="..."> کپی‌شده؛ '' وقتی خالی/نامعتبر.
     *
     * @param  string  $key
     * @return string
     */
    private static function verificationCode(string $key): string
    {
        $raw = trim((string) Setting::get($key, ''));
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $raw, $m)) {
            $raw = $m[1];
        }

        return preg_match('/^[A-Za-z0-9_\-]+$/', $raw) ? $raw : '';
    }
}
