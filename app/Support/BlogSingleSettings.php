<?php

namespace App\Support;

/**
 * «وبلاگ ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/blog-single-settings.blade.php
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل قبلاً خودش مستقل/تک‌منظوره است،
 * طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد).
 *
 * ⚠️ «هانست گپ» باقی‌مانده (از قبل موجود): related_image_size عمداً اینجا متد ندارد — در
 * render واقعی خوانده نمی‌شود (RULES.md ۴.۵). title_meta_enabled/meta_block_enabled در
 * ۲۰۲۶-۱۰-۱۰ طبق مرجع تصویری کاربر (پنل کاستومایزر وردپرسی codevz) پیاده‌سازی شدن — رفتار
 * دقیق: «عنوان متا پست» = پیشوند متنی توصیفی («منتشر شده توسط»/«منتشر شده در») فقط جلوی
 * نویسنده/تاریخ (نه دسته‌بندی/بازدید)؛ «بلوک متا پست» = چیدمان ردیف افقی ← ستون عمودی.
 */
class BlogSingleSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get('bootstrap_theme_blog_single_' . $key, $default);
    }

    public static function sidebar(): string
    {
        return (string) self::get('sidebar', 'default');
    }

    /**
     * @return list<string>
     */
    public static function features(): array
    {
        $decoded = json_decode((string) self::get('features', ''), true);

        return is_array($decoded) ? $decoded : ['featured-image', 'author', 'date', 'categories', 'tags', 'prev-next'];
    }

    public static function isFeatureOn(string $feature, array $features): bool
    {
        return in_array($feature, $features, true);
    }

    public static function relatedColumns(): string
    {
        return (string) self::get('related_columns', '3');
    }

    public static function relatedColumnClass(string $relatedColumns): string
    {
        return ['2' => 'col-md-6', '3' => 'col-md-4', '4' => 'col-md-3'][$relatedColumns] ?? 'col-md-4';
    }

    public static function relatedTitle(): string
    {
        return trim((string) self::get('related_title', 'نوشته های مرتبط')) ?: 'نوشته های مرتبط';
    }

    public static function titleMetaEnabled(): bool
    {
        return filter_var(self::get('title_meta_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function metaBlockEnabled(): bool
    {
        return filter_var(self::get('meta_block_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }
}
