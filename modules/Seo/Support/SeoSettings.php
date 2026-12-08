<?php

namespace Modules\Seo\Support;

use App\Models\Setting;

/**
 * تنظیمات سراسری ماژول سئو (فاز ۴b، ۲۰۲۶-۱۱-۰۹) — در جدول settings (RULES.md ۴.۱۱ ۳)، کلیدهای seo_*.
 *
 * قالب عنوان/توضیحات هر نوع صفحه با متغیر. تصمیم کاربر: پیش‌فرض‌ها دقیقاً عنوان‌های فعلی‌اند و تا وقتی کاربر قالبی را
 * عوض نکرده یا جداکننده را تغییر نداده، هیچ عنوانی عوض نمی‌شود (title() ⇒ null ⇒ همان عنوان هسته).
 */
class SeoSettings
{
    /** جداکننده‌های قابل انتخاب (اولی = پیش‌فرض فعلی سایت). */
    public const SEPARATORS = ['|', '-', '–', '—', '·', '»'];

    /**
     * انواع صفحه: [برچسب فارسی، قالب عنوان پیش‌فرض]. پیش‌فرض‌ها = عنوان فعلی هسته با جداکننده‌ی «|».
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const TYPES = [
        'home'             => ['صفحه اصلی', '%sitename% %sep% %tagline%'],
        'post'             => ['نوشته‌ها', '%title% %sep% %sitename%'],
        'page'             => ['برگه‌ها', '%title% %sep% %sitename%'],
        'blog'             => ['بایگانی وبلاگ', 'وبلاگ %sep% %sitename%'],
        'category'         => ['دسته‌های نوشته', '%term% %sep% %sitename%'],
        'tag'              => ['برچسب‌های نوشته', 'برچسب: %term% %sep% %sitename%'],
        'project'          => ['پروژه‌ها', '%title% %sep% %sitename%'],
        'project_category' => ['دسته‌های پروژه', '%term% %sep% %sitename%'],
        'project_tag'      => ['برچسب‌های پروژه', 'برچسب: %term% %sep% %sitename%'],
        'product'          => ['محصولات', '%title% %sep% %sitename%'],
        'shop'             => ['فروشگاه و دسته‌های محصول', '%term% %sep% %sitename%'],
        'search'           => ['نتایج جستجو', '%query% %sep% %sitename%'],
        'notfound'         => ['صفحه‌ی ۴۰۴', 'صفحه پیدا نشد %sep% %sitename%'],
    ];

    /** متغیرهای مجاز (برای راهنمای صفحه‌ی تنظیمات). */
    public const VARIABLES = [
        '%title%'    => 'عنوان (عنوان سئو اگر وارد شده)',
        '%term%'     => 'نام دسته/برچسب',
        '%sitename%' => 'نام سایت',
        '%tagline%'  => 'معرفی کوتاه سایت',
        '%sep%'      => 'جداکننده',
        '%excerpt%'  => 'خلاصه‌ی محتوا',
        '%category%' => 'دسته‌ی نوشته',
        '%query%'    => 'عبارت جستجو',
        '%page%'     => 'شماره‌ی صفحه (صفحه‌ی ۲ به بعد)',
    ];

    /** نوع‌های نقشه‌ی سایتِ هسته (کلیدهای Front\SitemapController::TYPES)؛ نوع‌های ماژول‌ها: `sitemapTypeLabels()`. */
    public const SITEMAP_TYPES = [
        'pages'              => 'برگه‌ها',
        'posts'              => 'نوشته‌ها',
        'categories'         => 'دسته‌های نوشته',
        'tags'               => 'برچسب‌های نوشته',
        'projects'           => 'پروژه‌ها',
        'project-categories' => 'دسته‌های پروژه',
        'project-tags'       => 'برچسب‌های پروژه',
        'teams'              => 'اعضای تیم',
        'products'           => 'محصولات',
        'product-categories' => 'دسته‌های محصول',
    ];

    /**
     * جداکننده‌ی ذخیره‌شده.
     */
    public static function separator(): string
    {
        $s = (string) Setting::get('seo_separator', '|');

        return in_array($s, self::SEPARATORS, true) ? $s : '|';
    }

    /**
     * قالب عنوان ذخیره‌شده‌ی یک نوع (یا پیش‌فرض).
     */
    public static function titleTemplate(string $type): string
    {
        $v = trim((string) Setting::get('seo_tpl_' . $type . '_title', ''));

        return $v !== '' ? $v : (self::TYPES[$type][1] ?? '');
    }

    /**
     * قالب توضیحات ذخیره‌شده (پیش‌فرض خالی = توضیحات هسته).
     */
    public static function descTemplate(string $type): string
    {
        return trim((string) Setting::get('seo_tpl_' . $type . '_desc', ''));
    }

    /**
     * آیا عنوان این نوع باید از قالب ماژول بیاید؟ (قالب یا جداکننده عوض شده)
     */
    public static function titleCustomized(string $type): bool
    {
        return isset(self::TYPES[$type])
            && (self::separator() !== '|' || self::titleTemplate($type) !== self::TYPES[$type][1]);
    }

    /**
     * همه‌ی نوع‌های نقشه‌ی سایت با برچسب: نوع‌های هسته و بعد نوع‌هایی که ماژول‌های فعال ثبت کرده‌اند
     * (`App\Support\SitemapTypes`، مثل دوره‌های ماژول آموزش).
     *
     * @return array<string, string>
     */
    public static function sitemapTypeLabels(): array
    {
        return self::SITEMAP_TYPES + \App\Support\SitemapTypes::labels();
    }

    /**
     * نوع‌های فعال نقشه‌ی سایت (ذخیره‌نشده ⇒ همه).
     *
     * نوعی که هنوز در فرم این صفحه نبوده (ماژولش بعد از آخرین ذخیره فعال شده) هم روشن است، همان قاعده‌ی
     * «ذخیره‌نشده ⇒ همه»؛ وگرنه یک‌بار ذخیره‌ی این صفحه پیش از فعال‌کردن ماژول، نوعش را بی‌صدا از نقشه
     * بیرون می‌گذاشت. فرم‌هایی که پیش از ثبت «نوع‌های دیده‌شده» ذخیره شده‌اند فقط نوع‌های هسته را دیده بودند.
     *
     * @return array<int, string>
     */
    public static function sitemapTypes(): array
    {
        $all = array_keys(self::sitemapTypeLabels());
        $raw = Setting::get('seo_sitemap_types');
        if ($raw === null || $raw === '') {
            return $all;
        }
        $offered = Setting::get('seo_sitemap_types_offered');
        $offered = $offered === null || $offered === '' ? array_keys(self::SITEMAP_TYPES) : self::listSetting($offered);

        return array_values(array_intersect($all, array_merge(self::listSetting($raw), array_diff($all, $offered))));
    }

    /**
     * فهرست ذخیره‌شده در یک تنظیم (آرایه یا JSON).
     *
     * @param  mixed  $raw
     * @return array<int, string>
     */
    private static function listSetting(mixed $raw): array
    {
        $list = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return array_values(array_filter((array) $list, 'is_string'));
    }

    /**
     * جایگذاری متغیرها + تمیزکاری: جداکننده‌ی سرگردان (متغیر خالی) و فاصله‌های تکراری حذف می‌شود.
     *
     * @param  string  $template
     * @param  array<string, mixed>  $ctx
     * @return string
     */
    public static function render(string $template, array $ctx): string
    {
        $sep = self::separator();
        $page = (int) ($ctx['page'] ?? 0);
        $vars = [
            '%title%'    => (string) ($ctx['title'] ?? ''),
            '%term%'     => (string) ($ctx['term'] ?? ''),
            '%sitename%' => bs_site_title(),
            '%tagline%'  => bs_site_tagline(),
            '%excerpt%'  => (string) ($ctx['excerpt'] ?? ''),
            '%category%' => (string) ($ctx['category'] ?? ''),
            '%query%'    => (string) ($ctx['query'] ?? ''),
            '%page%'     => $page > 1 ? 'صفحه ' . SeoAnalyzer::fa($page) : '',
            '%sep%'      => "\x1F", // نشانگر موقت تا جداکننده‌های سرگردان تشخیص داده شوند
        ];
        $out = strtr($template, $vars);
        $out = preg_replace('/\s+/u', ' ', $out) ?? $out;
        // «A ␟ ␟ B» ⇒ «A ␟ B»؛ جداکننده‌ی اول/آخر حذف
        $out = preg_replace('/\x1F(\s*\x1F)+/u', "\x1F", $out) ?? $out;
        $out = trim(trim($out), "\x1F \t");

        return trim(str_replace("\x1F", $sep, $out));
    }

    /**
     * ذخیره‌ی همه‌ی تنظیمات (از فرم صفحه‌ی تنظیمات ماژول).
     *
     * @param  array<string, mixed>  $in
     * @return void
     */
    public static function save(array $in): void
    {
        // 🐛 قبلاً شرط روی `$in['separator'] ?? '|'` بود ولی شاخه‌ی درست `$in['separator']` را مستقیم می‌خواند؛
        // چون '|' خودش عضو SEPARATORS است، نبودِ کلید به همان شاخه می‌رفت و خطای «Undefined array key» می‌داد.
        $separator = (string) ($in['separator'] ?? '|');
        Setting::set('seo_separator', in_array($separator, self::SEPARATORS, true) ? $separator : '|');
        foreach (array_keys(self::TYPES) as $type) {
            if (! array_key_exists($type, (array) ($in['tpl'] ?? []))) {
                continue; // نوعِ نمایش‌داده‌نشده (مثلاً فروشگاه غیرفعال) ⇒ مقدار قبلی دست نخورد
            }
            $title = trim(strip_tags((string) ($in['tpl'][$type]['title'] ?? '')));
            // برابر پیش‌فرض ⇒ خالی ذخیره (یعنی «پیش‌فرض»؛ اگر پیش‌فرض بعداً عوض شود، دنبالش می‌کند)
            Setting::set('seo_tpl_' . $type . '_title', $title === self::TYPES[$type][1] ? '' : mb_substr($title, 0, 255));
            Setting::set('seo_tpl_' . $type . '_desc', mb_substr(trim(strip_tags((string) ($in['tpl'][$type]['desc'] ?? ''))), 0, 500));
        }
        $known = array_keys(self::sitemapTypeLabels());
        $types = array_values(array_intersect($known, (array) ($in['sitemap'] ?? [])));
        // نوعِ ماژولِ غیرفعال در فرم نبود (ناشناخته است) ⇒ تیک قبلی‌اش دست نخورد
        $previous = Setting::get('seo_sitemap_types');
        $types = array_values(array_unique(array_merge($types, array_diff($previous === null || $previous === '' ? [] : self::listSetting($previous), $known))));
        Setting::set('seo_sitemap_types', $types);
        // نوع‌هایی که این فرم تا حالا دیده است (sitemapTypes())
        $offered = Setting::get('seo_sitemap_types_offered');
        Setting::set('seo_sitemap_types_offered', array_values(array_unique(array_merge(
            $offered === null || $offered === '' ? array_keys(self::SITEMAP_TYPES) : self::listSetting($offered),
            $known
        ))));
        // این دو کلید مال /admin/settings (گروه seo) هم هستند ⇒ با group ذخیره تا با خاموش‌شدن ماژول همان‌جا دیده شوند
        foreach (['robots_txt' => mb_substr(str_replace("\r\n", "\n", (string) ($in['robots_txt'] ?? '')), 0, 5000),
            'google_search_console' => mb_substr(trim((string) ($in['google_verification'] ?? '')), 0, 300)] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'seo']);
        }
        \Illuminate\Support\Facades\Cache::forget('settings.group.seo');
        \Illuminate\Support\Facades\Cache::forget('settings.key.robots_txt');
        \Illuminate\Support\Facades\Cache::forget('settings.key.google_search_console');
        // معرفی سایت برای /llms.txt (فقط وقتی فیلدش در فرم بوده — یعنی ماژول روت llms را دارد)
        if (array_key_exists('llms_intro', $in)) {
            // بدون mb_substr: متن معرفی سقف ندارد (ستون LONGTEXT است)
            Setting::set(\Modules\Seo\Support\LlmsTxt::KEY_INTRO, trim(strip_tags((string) $in['llms_intro'])));
            \Modules\Seo\Support\LlmsTxt::flushCache();
        }
        Setting::set('seo_bing_verification', mb_substr(trim((string) ($in['bing_verification'] ?? '')), 0, 300));
        Setting::set('seo_yandex_verification', mb_substr(trim((string) ($in['yandex_verification'] ?? '')), 0, 300));
    }
}
