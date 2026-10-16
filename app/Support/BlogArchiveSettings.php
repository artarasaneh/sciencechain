<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * «وبلاگ ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/posts/index.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل قبلاً خودش مستقل/تک‌منظوره است،
 * طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد).
 */
class BlogArchiveSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get('bootstrap_theme_blog_archive_' . $key, $default);
    }

    public static function titleType(): string
    {
        return (string) self::get('title_type', 'default');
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
     * محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛ محتوای خالی = پیش‌فرض.
     */
    public static function titleContentFor(string $type, ?string $image, ?string $shortcode, mixed $pageId): string
    {
        if ($type === 'custom-image' && $image) {
            return '<img src="' . e($image) . '" alt="" class="img-fluid w-100 rounded">';
        }
        if ($type === 'custom-shortcode' && $shortcode) {
            return $shortcode;
        }
        if ($type === 'custom-page-content' && is_numeric($pageId)) {
            return PatternPage::html((int) $pageId);
        }
        return '';
    }

    public static function sidebar(): string
    {
        // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
        return GeneralLayout::resolveSidebar((string) self::get('sidebar', 'default'));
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
        return trim((string) self::get('readmore_text', 'ادامه مطلب')) ?: 'ادامه مطلب';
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

    /**
     * چکیده: خلاصه‌ی دستی نوشته، وگرنه متن محتوا بدون تگ.
     */
    public static function excerptFor(mixed $post, string $excerptBy, int $excerptLength): string
    {
        $src = trim((string) ($post->excerpt ?: strip_tags((string) $post->content)));
        $src = trim(preg_replace('/\s+/u', ' ', $src));
        return $excerptBy === 'chars' ? Str::limit($src, $excerptLength) : Str::words($src, $excerptLength);
    }
}
