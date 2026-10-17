<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * «پروژه‌ها ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/projects/index.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل قبلاً خودش مستقل/تک‌منظوره است،
 * طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد).
 */
class ProjectArchiveSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get('bootstrap_theme_project_' . $key, $default);
    }

    public static function archiveTitle(): string
    {
        $title = trim((string) self::get('archive_title', 'پروژه ها'));
        return $title !== '' ? $title : 'پروژه ها';
    }

    public static function titleType(): string
    {
        return (string) self::get('title_type', 'default');
    }

    /** بلندترین ضلع «نوع عنوان: تصویر دلخواه» ذخیره‌شده (px) — تمام‌عرض بالای آرشیو نمایش داده می‌شه. */
    public const IMAGE_MAX_SIDE = 1920;

    /**
     * «نوع عنوان: تصویر دلخواه» — فایل واقعی با کوچک‌سازی (App\Support\BrandingImageUpload)، عیناً همون
     * روش «وبلاگ ‹ تنظیمات بایگانی»/«سربرگ ‹ عنوان و راهنمای مسیر».
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'project_title_', self::IMAGE_MAX_SIDE, 'تصویر');
    }

    public static function titleImage(): string
    {
        return (string) self::get('title_image', '');
    }

    public static function titleShortcode(): string
    {
        return (string) self::get('title_shortcode', '');
    }

    public static function titlePage(): string
    {
        return (string) self::get('title_page', '');
    }

    /**
     * محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛ محتوای خالی = پیش‌فرض — عیناً منطق
     * BlogArchiveSettings::titleContentFor().
     */
    public static function titleContentFor(string $type, ?string $image, ?string $shortcode, mixed $pageId): string
    {
        return BlogArchiveSettings::titleContentFor($type, $image, $shortcode, $pageId);
    }

    /**
     * «نوع عنوان» بایگانی جای «سربرگ ‹ عنوان و راهنمای مسیر ‹ نوع عنوان» رو روی همین صفحه می‌گیره — عیناً
     * منطق BlogArchiveSettings::titleBarOverride() (همون الگوی Xtra، تصمیم کاربر ۲۰۲۶-۱۰-۱۷ برای وبلاگ،
     * با تصمیم صریح کاربر الان برای پروژه‌ها هم پیاده شد).
     */
    public static function titleBarOverride(string $type, string $customHtml): ?string
    {
        return BlogArchiveSettings::titleBarOverride($type, $customHtml);
    }

    public static function sidebar(): string
    {
        // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
        return GeneralLayout::resolveSidebar((string) self::get('sidebar', 'default'));
    }

    /**
     * «الگو» (دراپ‌داون ۱۵کاشی‌ای پنل — از قبل reuse شده از BlogArchiveSettings::PATTERNS، طبق RULES.md
     * ۴.۱۰.۶) ⇒ چیدمان واقعی. تا این audit (۲۰۲۶-۱۰-۱۷) هیچ مصرف‌کننده‌ای نداشت (Honest Gap)؛ با تصمیم
     * صریح کاربر الان واقعی شد — همون منبع تعریف الگوهای وبلاگ، بدون کپی/دوبار تعریف.
     */
    public static function pattern(): string
    {
        $p = (string) self::get('pattern', '');

        return array_key_exists($p, BlogArchiveSettings::PATTERNS) ? $p : '';
    }

    /** «ارتفاع تصویر ۲ تایی»: تصویرِ کنار متن هم‌ارتفاع متن (همون تصمیم کاربر ۲۰۲۶-۱۰-۱۷ برای وبلاگ). */
    public static function dualImageHeight(): bool
    {
        return filter_var(self::get('dual_image_height', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * چیدمان نهایی گرید — عیناً منطق BlogArchiveSettings::layout() (پروژه‌ها «اندازه تصویر» ندارد، پس
     * همیشه نسبت پیش‌فرض الگو/۱۶:۹ به کار می‌رود).
     */
    public static function layout(string $pattern, bool $dual): array
    {
        return BlogArchiveSettings::layout($pattern, 'default', $dual);
    }

    /** کلاس ستون + کلاس کارت پروژه‌ی شماره‌ی $i در این چیدمان — عیناً منطق BlogArchiveSettings::itemClasses(). */
    public static function itemClasses(array $layout, int $i): array
    {
        return BlogArchiveSettings::itemClasses($layout, $i);
    }

    public static function excerptBy(): string
    {
        return self::get('excerpt_by', 'words') === 'chars' ? 'chars' : 'words';
    }

    public static function excerptLength(): int
    {
        return max(0, min(200, (int) self::get('excerpt_length', 20)));
    }

    public static function readmoreText(): string
    {
        return trim((string) self::get('readmore_text', 'اطلاعات بیشتر')) ?: 'اطلاعات بیشتر';
    }

    public static function readmoreIcon(): string
    {
        return trim((string) self::get('readmore_icon', '')) ?: 'fa-solid fa-arrow-left';
    }

    public static function hoverIcon(): string
    {
        return trim((string) self::get('hover_icon', '')) ?: 'fa-solid fa-link';
    }

    public static function placeholderEnabled(): bool
    {
        return filter_var(self::get('placeholder_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function archiveDescription(): string
    {
        return trim((string) self::get('archive_description', ''));
    }

    /**
     * چکیده: خلاصه‌ی دستی پروژه، وگرنه متن محتوا بدون تگ.
     */
    public static function excerptFor(mixed $project, string $excerptBy, int $excerptLength): string
    {
        $src = trim((string) ($project->excerpt ?: strip_tags((string) $project->content)));
        $src = trim(preg_replace('/\s+/u', ' ', $src));
        return $excerptBy === 'chars' ? Str::limit($src, $excerptLength) : Str::words($src, $excerptLength);
    }
}
