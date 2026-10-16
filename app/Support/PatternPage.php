<?php

namespace App\Support;

use App\Models\Page;

/**
 * «محتوای یک برگه به‌عنوان الگو» — موتور مشترک همه‌ی دراپ‌داون‌های «الگوی دلخواه»/«برگه‌ی دلخواه» قالب
 * bootstrap-classic (سربرگ/پاورقی/موبایل/چسبان/بنر/پیشخوان/تماس سریع، المان «الگوی دلخواه» نوار بالا،
 * محتوای سفارشی آرشیو وبلاگ/فروشگاه) و endpoint پیش‌نمایش زنده‌ی /_bsc/page/{id}.
 *
 * 🐛 قبلاً همه‌جا فقط ستون `content` خونده می‌شد؛ ولی برگه‌های گروه «کتابخانه المنتور» (ساخته‌شده با آرت‌منتور)
 * محتوای واقعی‌شون رو در `config` دارن و آرت‌منتور هرگز `content` رو پر نمی‌کنه ⇒ انتخابشون هیچی نشون نمی‌داد.
 * حالا برگه‌ی آرت‌منتوری دقیقاً مثل پاورقی آرت‌منتوری (`__footer__` در frontend/partials/_footer.blade.php)
 * رندر می‌شه: CSS واکنشگرا/دلخواه + کانتینرها + runtime تعاملی (BuilderRuntime). برگه‌ی ساده (بدون config) همون
 * `content` قبلی، بایت‌به‌بایت.
 */
class PatternPage
{
    /**
     * HTML برگه‌ی منتشرشده با این شناسه؛ '' وقتی وجود نداره یا منتشر نشده.
     * `$publishedOnly = false` فقط برای «برگه‌ی ۴۰۴» (App\Support\Page404) که پیش‌نویس هم قبول است.
     */
    public static function html(int $id, bool $publishedOnly = true): string
    {
        // ستون `config` رو migration خودِ ماژول آرت‌منتور می‌سازه — بدون ماژول فعال، اصلاً سراغش نرو
        // (همون کوئری قبلیِ فقط-content)، وگرنه روی MySQL بدون این ستون خطا می‌ده.
        $builder = module_active('art-mentor');
        $page = Page::where('id', $id)->when($publishedOnly, fn ($q) => $q->where('status', 'published'))->first($builder ? ['id', 'content', 'config'] : ['id', 'content']);
        if (! $page) {
            return '';
        }
        $containers = $builder && is_array($page->config) ? ($page->config['containers'] ?? []) : [];
        if (! empty($containers)) {
            return self::builderHtml($page->id, $containers);
        }

        return (string) $page->content;
    }

    /**
     * مقدار ذخیره‌شده‌ی یک دراپ‌داون ('default' یا 'page:{id}') ⇒ HTML برگه؛ '' برای «پیش‌فرض».
     */
    public static function fromValue(string $value): string
    {
        return str_starts_with($value, 'page:') ? self::html((int) substr($value, 5)) : '';
    }

    /**
     * دراپ‌داون‌هایی که برگه‌ی انتخابی‌شون جایگزین **کل سربرگ/پاورقی سایت** می‌شه (یک «قطعه‌ی قالب»، نه یک برگه‌ی
     * محتوایی). بقیه‌ی دراپ‌داون‌های همین قرارداد ('page:{id}') عمداً این‌جا نیستن: بنر/پیشخوان/تماس سریع/عنوان صفحه
     * می‌تونن یک برگه‌ی محتوایی واقعی (مثلاً «تماس با ما») باشن و نباید از نتایج جستجو بیرون برن؛ حریم خصوصی/شرایط
     * تسویه حساب هم فقط لینک‌ان.
     */
    private const SITE_PART_KEYS = [
        'header_pattern_select', 'header_pattern_tablet_mobile',
        'footer_pattern_select', 'footer_pattern_tablet_mobile',
    ];

    /**
     * شناسه‌ی برگه‌هایی که الان به‌عنوان سربرگ/پاورقی کل سایت نمایش داده می‌شن (فقط وقتی قالب bootstrap-classic
     * فعاله، چون فقط همین قالب این تنظیمات رو رندر می‌کنه).
     * 🐛 محتوای تکراری: آدرس مستقیم خودِ این برگه‌ها (/{slug}) یک صفحه‌ی جدای قابل‌ایندکس بود با همون محتوایی که
     * پائین/بالای همه‌ی صفحات تکرار می‌شه ⇒ مصرف‌کننده‌ها: X-Robots-Tag «noindex, follow» در
     * Front\PermalinkController و حذف از sitemap.xml (Front\SitemapController) — همون رفتاری که افزونه‌های سئو با
     * قالب‌های theme builder (Elementor/Yoast) دارن.
     *
     * @return int[]
     */
    public static function sitePartIds(): array
    {
        if (app(\App\Services\ThemeService::class)->active()?->slug !== 'bootstrap-classic') {
            return [];
        }
        $ids = [];
        foreach (self::SITE_PART_KEYS as $key) {
            $v = (string) \App\Models\Setting::get('bootstrap_theme_' . $key, 'default');
            if (preg_match('/^page:(\d+)$/', $v, $m)) {
                $ids[] = (int) $m[1];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * رندر کانتینرهای آرت‌منتور — همون روش پاورقی آرت‌منتوری (توابع رندر با function_exists محافظت شدن،
     * پس لود دوباره‌شون بی‌خطره) + runtime تعاملی ویجت‌ها (App\Support\BuilderRuntime).
     */
    private static function builderHtml(int $pageId, array $containers): string
    {
        view('artmentor::partials._render_functions')->render();
        $css = pbBuildResponsiveCss($containers) . pbBuildCustomCss($containers);
        $html = '';
        foreach ($containers as $container) {
            $html .= renderContainer($container);
        }

        return BuilderRuntime::block($pageId, ($css !== '' ? '<style>' . $css . '</style>' : '') . $html);
    }
}
