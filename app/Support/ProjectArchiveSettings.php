<?php

namespace App\Support;

use App\Models\Setting;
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
