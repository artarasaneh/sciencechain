<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta;

/**
 * متای سئوی «برگه»ها — منبع واحد برای هر سه مسیر رندر برگه (برگه‌ی ساده، برگه‌ی آرت‌منتوری
 * و برگه‌ای که صفحه‌ی اصلی شده). قبلاً برگه‌ی آرت‌منتوری هیچ description/canonical/OG نداشت
 * و برگه‌ی صفحه‌ی اصلی دو آدرس ایندکس‌شدنی (/ و /{slug}) داشت — ۲۰۲۶-۱۱-۰۹.
 */
class PageSeo
{
    /**
     * آیا این برگه همان «صفحه نخست» انتخاب‌شده در «تنظیمات صفحه خانه» است؟
     *
     * @param  Page  $page
     * @return bool
     */
    public static function isFrontPage(Page $page): bool
    {
        return Setting::get('bootstrap_theme_home_display', 'static-page') === 'static-page'
            && (string) Setting::get('bootstrap_theme_home_front_page', '') === 'page:' . $page->id;
    }

    /**
     * idهای برگه‌هایی که نباید در نقشه‌ی سایت بیایند: صفحه‌ی نخست (نسخه‌ی اصلی‌اش «/» است)
     * و «قالب تک‌نوشته»/«قالب تک‌محصول» (فقط قالب‌اند، محتوای مستقل ندارند).
     *
     * @return int[]
     */
    public static function nonIndexableIds(): array
    {
        $ids = [];
        if (preg_match('/^page:(\d+)$/', (string) Setting::get('bootstrap_theme_home_front_page', ''), $m)
            && Setting::get('bootstrap_theme_home_display', 'static-page') === 'static-page') {
            $ids[] = (int) $m[1];
        }
        if (($tpl = BlogSingleSettings::templatePageId()) !== null) {
            $ids[] = $tpl;
        }
        // «قالب تک‌محصول» (۲۰۲۶-۱۲-۰۸) هم فقط قالب است
        if (($tpl = ShopTemplateSettings::singleTemplatePageId(false)) !== null) {
            $ids[] = $tpl;
        }

        return array_values(array_unique($ids));
    }

    /**
     * عنوان کامل تگ <title> برگه: «عنوان سئو یا عنوان | نام سایت»؛ صفحه‌ی نخست بدون عنوان سئو
     * همان الگوی صفحه‌ی اصلی قالب (نام سایت | شعار) را می‌گیرد.
     *
     * @param  Page  $page
     * @return string
     */
    public static function title(Page $page): string
    {
        $meta = trim((string) $page->meta_title);
        if (self::isFrontPage($page)) {
            return $meta !== '' ? $meta : bs_site_title() . (bs_site_tagline() !== '' ? ' | ' . bs_site_tagline() : '');
        }

        return ($meta !== '' ? $meta : $page->title) . ' | ' . bs_site_title();
    }

    /**
     * ثبت description/canonical/robots/Open Graph برگه در SEOTools (خروجی در لایوت frontend.layouts.app).
     * description خالی ⇒ چیزی ثبت نمی‌شود تا لایوت توضیح سراسری «برچسب‌های سئو» را بگذارد.
     *
     * @param  Page  $page
     * @return void
     */
    public static function apply(Page $page): void
    {
        $title = trim((string) $page->meta_title) !== '' ? (string) $page->meta_title : (string) $page->title;
        $desc = trim((string) $page->meta_description);
        if ($desc === '' && trim(strip_tags((string) $page->content)) !== '') {
            // 🐛 ۲۰۲۶-۱۱-۱۰: strip_tags بدون فاصله بین بلوک‌ها کلمه‌ها را به هم می‌چسباند («…در ایرانبرنامه نویسی…»)
            $desc = trim(mb_substr(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#</?(?:p|div|h[1-6]|li|ul|ol|br|tr|td|th|section|article|header|footer|blockquote|figure|figcaption|nav)\b[^>]*>#i', '$0 ', (string) $page->content)), ENT_QUOTES | ENT_HTML5)), 0, 160));
        }
        $url = self::isFrontPage($page) ? url('/') : route('page.show', $page->slug);

        SEOMeta::setTitle($title);
        if ($desc !== '') {
            SEOMeta::setDescription($desc);
            OpenGraph::setDescription($desc);
        }
        SEOMeta::setCanonical($url);
        // پیش‌نویس آرت‌منتوری برای پیش‌نمایش قابل باز شدن است، ولی نباید ایندکس شود؛ قالب تک‌نوشته و تک‌محصول هم
        if ($page->status !== 'published' || $page->id === BlogSingleSettings::templatePageId()
            || $page->id === ShopTemplateSettings::singleTemplatePageId(false)) {
            SEOMeta::setRobots('noindex, follow');
        }

        // صفحه‌ی نخست بدون عنوان سئو ⇒ همان «نام سایت | شعار» تگ title (نه نام داخلی برگه مثل «صفحه اصلی»)
        OpenGraph::setTitle(self::isFrontPage($page) ? self::title($page) : $title);
        OpenGraph::setUrl($url);
        OpenGraph::setType('website');

        // سئو فاز ۲ (۲۰۲۶-۱۱-۰۹): «تصویر شاخص» برگه (ستون جدید pages.featured_image) ⇒ og:image + JSON-LD؛
        // بدون تصویر، لایوت لوگوی سایت را برای og:image می‌گذارد
        $image = self::imageUrl($page);
        $ogImage = SeoExtension::get()?->ogImage($page); // ماژول سئو: تصویر اختصاصی شبکه‌های اجتماعی
        if ($ogImage || $image !== '') {
            OpenGraph::addImage($ogImage ?: $image);
        }
        $node = ['@type' => SeoExtension::get()?->schemaType($page) ?? 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => self::isFrontPage($page) && trim((string) $page->meta_title) === '' ? bs_site_title() : $title, 'inLanguage' => SeoSchema::language(),
            'isPartOf' => ['@id' => SeoSchema::id('website')], 'datePublished' => $page->created_at?->toIso8601String(),
            'dateModified' => $page->updated_at?->toIso8601String()];
        if ($desc !== '') {
            $node['description'] = $desc;
        }
        if ($image !== '') {
            $node['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $image];
        }
        SeoSchema::add(array_filter($node, fn ($v) => $v !== null));
        // برگه‌ی آرت‌منتوری نوار عنوان ندارد ⇒ راهنمای مسیر پیش‌فرض «خانه › برگه» (برگه‌ی ساده: _title_bar همین را می‌نویسد)
        if (! self::isFrontPage($page)) {
            SeoSchema::breadcrumb([['خانه', url('/')], [(string) $page->title, null]]);
        }
        SeoContext::set(self::isFrontPage($page) ? 'home' : 'page', ['title' => $title, 'excerpt' => SeoContext::excerpt($page->content),
            'has_desc' => trim((string) $page->meta_description) !== '']); // قالب عنوان/توضیحات ماژول سئو (فاز ۴b)
        SeoExtension::get()?->apply($page); // ماژول سئو: canonical/robots/og دلخواه، بعد از متای پایه
    }

    /**
     * آدرس مطلق تصویر شاخص برگه؛ '' اگر ندارد (یا ستونش هنوز migrate نشده).
     *
     * @param  Page  $page
     * @return string
     */
    public static function imageUrl(Page $page): string
    {
        $path = trim((string) ($page->featured_image ?? ''));

        return $path !== '' ? asset('storage/' . $path) : '';
    }
}
