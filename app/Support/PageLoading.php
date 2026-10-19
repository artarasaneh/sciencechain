<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;

/**
 * «عمومی ‹ بارگذاری صفحه» — پوشش تمام‌صفحه‌ی #bscPageLoading. طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده
 * (markup: frontend/partials/_page_loading.blade.php، CSS: _page_loading_styles، پیش‌نمایش: _page_loading_preview).
 * نوع «کل دلخواه» Honest Gap است (هیچ محتوایی رندر نمی‌شود). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php
 */
class PageLoading
{
    /**
     * سوییچ اصلی.
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_page_loading_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * افکت خروج (کلاس bsc-pl-{effect}).
     */
    public static function effect(): string
    {
        return (string) Setting::get('bootstrap_theme_page_loading_effect', 'fade');
    }

    /**
     * image / percentage. «کل دلخواه» (custom) قدیمی — بدون هیچ فیلد محتوایی، ۲۰۲۶-۱۰-۱۵ حذف شد ⇒ image.
     */
    public static function type(): string
    {
        $type = (string) Setting::get('bootstrap_theme_page_loading_type', 'image');

        return $type === 'percentage' ? 'percentage' : 'image';
    }

    /**
     * آدرس/دیتا-URI تصویر؛ '' ⇒ اسپینر پیش‌فرض.
     */
    public static function image(): string
    {
        return (string) Setting::get('bootstrap_theme_page_loading_image', '');
    }

    /**
     * آپلود واقعی تصویر پوشش — به‌جای data-URI داخل DB (سقف قبلی ~۳۰KB). بلندترین ضلع ۲۵۶px
     * (روی سایت با `max-width:120px;max-height:120px` رندر می‌شه، کافی برای رتینا).
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'page_loading_', 256, 'تصویر');
    }
}
