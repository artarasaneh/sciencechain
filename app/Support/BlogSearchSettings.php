<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «وبلاگ ‹ صفحه جستجو» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/blog-search.blade.php
 *
 * مصرف‌کننده‌ها: app/Http/Controllers/Front/SearchController.php،
 * resources/themes/bootstrap-classic/views/frontend/search/index.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل قبلاً خودش مستقل/تک‌منظوره است،
 * طبق RULES.md ۴.۱۰.۶ جابه‌جا نشد).
 *
 * «پست تایپ‌ها» (postTypes()) هیچ‌جا مصرف نمی‌شود — این پروژه سیستم
 * post-type متعدد ندارد (فقط «نوشته»)؛ طبق اصل «هانست گپ» (RULES.md ۴.۵)
 * فقط UI+ذخیره است، بدون اثر واقعی روی سایت.
 *
 * گزینه‌ی «ترتیب منو» (menu_order) از دراپ‌داون «مرتب با» حذف شد (audit دوم
 * ۲۰۲۶-۱۰-۱۷، تصمیم صریح کاربر): جدول posts ستون order_column/menu_order
 * ندارد و این گزینه دقیقاً مثل 'default' عمل می‌کرد (Honest Gap واقعی).
 */
class BlogSearchSettings
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get('bootstrap_theme_blog_search_' . $key, $default);
    }

    public static function sidebar(): string
    {
        // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
        return GeneralLayout::resolveSidebar((string) self::get('sidebar', 'default'));
    }

    public static function titlePrefix(): string
    {
        return trim((string) self::get('title_prefix', 'نتایج جستجو برای')) ?: 'نتایج جستجو برای';
    }

    public static function postTypes(): string
    {
        return (string) self::get('post_types', '');
    }

    public static function postsPerPage(): int
    {
        return max(1, min(50, (int) self::get('posts_per_page', 4)));
    }

    public static function sortOrder(): string
    {
        return (string) self::get('sort_order', 'default');
    }

    public static function sortBy(): string
    {
        return (string) self::get('sort_by', 'default');
    }
}
