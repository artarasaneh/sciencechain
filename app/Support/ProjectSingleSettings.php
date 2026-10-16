<?php

namespace App\Support;

/**
 * «پروژه‌ها ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/project-single-settings.blade.php
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/projects/show.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل قبلاً خودش مستقل/تک‌منظوره است،
 * طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد).
 *
 * title_meta_enabled/meta_block_enabled «هانست گپ»‌ان (RULES.md ۴.۵) — به همین دلیل این کلاس
 * برایشان متد ندارد (رندر واقعی وجود ندارد که محاسبه کند)، عیناً مثل خودِ
 * app/Support/BlogSingleSettings.php پیش از پیاده‌سازی ۲۰۲۶-۱۰-۱۰ (که با اسکرین‌شات مرجع
 * کاربر انجام شد). اینجا چون چنین مرجعی برای «پروژه‌ها» داده نشده، طبق RULES.md ۱.۱ حدس
 * زده نشد.
 */
class ProjectSingleSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get('bootstrap_theme_project_single_' . $key, $default);
    }

    public static function sidebar(): string
    {
        // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
        return GeneralLayout::resolveSidebar((string) self::get('sidebar', 'default'));
    }

    /**
     * @return list<string>
     */
    public static function features(): array
    {
        $decoded = json_decode((string) self::get('features', ''), true);

        return is_array($decoded) ? $decoded : ['date', 'categories', 'tags', 'author', 'featured-image', 'prev-next'];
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
        return trim((string) self::get('related_title', 'پروژه های مرتبط')) ?: 'پروژه های مرتبط';
    }
}
