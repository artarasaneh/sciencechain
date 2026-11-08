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
 * title_meta_enabled/meta_block_enabled/related_image_size همه در ۲۰۲۶-۱۰-۱۰ پیاده‌سازی شدن.
 * «عنوان متا پست» = پیشوند متنی توصیفی («منتشر شده توسط»/«منتشر شده در») فقط جلوی نویسنده/تاریخ
 * (نه دسته‌بندی/بازدید)؛ «بلوک متا پست» = چیدمان ردیف افقی ← ستون عمودی؛ هر دو طبق مرجع تصویری
 * کاربر (پنل کاستومایزر وردپرسی codevz).
 * «اندازه تصاویر مرتبط» (related_image_size): ۱۶ گزینه‌ی این دراپ‌داون عیناً اسلاگ‌های اندازه‌ی
 * تصویر وردپرس/ووکامرسن؛ چون این پروژه (Laravel، بدون pipeline واقعی تغییر-اندازه‌ی تصویر مثل
 * Intervention) معادل واقعی «فایل تصویر با این اندازه» نداره، این مقادیر به‌عنوان **نسبت ابعاد
 * نمایشی** (aspect-ratio، نه عرض پیکسلی قطعی) روی کارت تصویر «نوشته‌های مرتبط» اعمال می‌شن — تفسیر
 * گزارش‌شده (نه حدس کورکورانه)، چون عرض پیکسلی ثابت با گرید ریسپانسیو Bootstrap تداخل می‌کرد.
 * ۸ گزینه‌ای که عدد توی اسمشونه (1536x1536، codevz_۶۰۰_۱۰۰۰ و...) مستقیم parse شدن؛ ۷ گزینه‌ی
 * نام‌دار (thumbnail/medium/large/woocommerce_*) با مقادیر پیش‌فرض رسمی وردپرس/ووکامرس
 * (thumbnail=۱۵۰×۱۵۰, medium=۳۰۰×۳۰۰, large=۱۰۲۴×۱۰۲۴, woocommerce_thumbnail=۳۰۰×۳۰۰,
 * woocommerce_single=۶۰۰×۶۰۰, woocommerce_gallery_thumbnail=۱۰۰×۱۰۰). `medium_large` در خودِ
 * وردپرس هم ارتفاع ثابت نداره (فقط عرض=۷۶۸، بدون کراپ) — نسبت ثابتی نداره، مثل `default` دست‌نخورده
 * می‌مونه (همون ۱۶/۹ فعلی). آینه‌ی دقیق این نگاشت سمت JS: resources/js/bootstrap-customizer/sections/blog-single-settings.js
 * (برای پیش‌نمایش زنده، RULES.md ۴.۱) — هر تغییری اینجا باید اونجا هم اعمال بشه.
 */
class BlogSingleSettings
{
    /**
     * ۲۰۲۶-۱۱-۰۸ — «قالب تک‌نوشته (آرت‌منتور)»: شناسه‌ی برگه‌ی آرت‌منتوری که همه‌ی نوشته‌ها با آن نمایش داده
     * می‌شوند (null = قالب پیش‌فرض). پیش‌نمایش زنده‌ی کاستومایزر (فقط مدیر): ?bs_pv_single_tpl=page:N|''.
     * مصرف: App\Http\Controllers\Front\PostController::show() ⇒ artmentor::single-post
     */
    public static function templatePageId(): ?int
    {
        $v = (string) self::get('template', '');
        $req = request();
        if ($req->has('bs_pv_single_tpl') && auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            $v = (string) $req->query('bs_pv_single_tpl', '');
        }

        return preg_match('/^page:(\d+)$/', $v, $m) ? (int) $m[1] : null;
    }

    private static function get(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get('bootstrap_theme_blog_single_' . $key, $default);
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

    public static function relatedImageSize(): string
    {
        return (string) self::get('related_image_size', 'default');
    }

    /**
     * نسبت ابعاد (مثل "۳۰۰/۳۰۰") برای کلید اندازه‌ی داده‌شده، یا null اگر این اندازه نسبت ثابتی
     * ندارد (`default`/`medium_large`) — یعنی نسبت پیش‌فرض ۱۶/۹ فعلی سایت دست‌نخورده می‌مونه.
     */
    public static function relatedImageAspectRatio(string $size): ?string
    {
        if (preg_match('/^(\d+)x(\d+)$/', $size, $m)) {
            return $m[1] . '/' . $m[2];
        }
        if (preg_match('/^codevz_(\d+)_(\d+)$/', $size, $m)) {
            return $m[1] . '/' . $m[2];
        }

        return match ($size) {
            'thumbnail' => '150/150',
            'medium' => '300/300',
            'large' => '1024/1024',
            'woocommerce_thumbnail' => '300/300',
            'woocommerce_single' => '600/600',
            'woocommerce_gallery_thumbnail' => '100/100',
            default => null,
        };
    }
}
