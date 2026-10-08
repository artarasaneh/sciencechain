<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — پاورقی ثابت (بازگشت به بالا + دکمه‌ی تماس).
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_footer_extra.blade.php
 *
 * جعبه‌ی «تماس سریع» (محتوا/تأخیر/پیش‌نمایش) از قبل جدا بود و اینجا دست‌نخورده
 * می‌ماند: App\Support\QuickContactBox.
 */
class FooterExtra
{
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_footer_extra_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function topIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_footer_extra_back_to_top_icon', '')) ?: 'fa-solid fa-chevron-up';
    }

    public static function link(): string
    {
        return trim((string) Setting::get('bootstrap_theme_footer_extra_direct_link', ''));
    }

    public static function contactIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_footer_extra_contact_icon', '')) ?: 'fa-brands fa-whatsapp';
    }
}
