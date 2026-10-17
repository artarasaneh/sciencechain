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

    /**
     * (تصمیم کاربر ۲۰۲۶-۱۰-۱۷) «لینک مستقیم» فقط آدرس امن: http(s)://، //، آدرس داخلی (/…)، #، tel:، mailto:، sms:، whatsapp:.
     * قبلاً هر متنی (از جمله `javascript:…`) مستقیم href می‌شد. منبع واحد: همین الگو در قانون اعتبارسنجی کنترلر
     * (footerExtraRules) و آینه‌ی JS در sections/footer-extra.js (FX_SAFE_LINK).
     */
    public const SAFE_LINK_PATTERN = '#^(https?://|//|/|\#|tel:|mailto:|sms:|whatsapp:)#i';

    public static function isSafeLink(string $link): bool
    {
        return $link === '' || (bool) preg_match(self::SAFE_LINK_PATTERN, $link);
    }

    /** لینک ذخیره‌شده؛ مقدار قدیمیِ ناامن ⇒ '' (دکمه‌ی تماس بدون لینک، نه href خطرناک) */
    public static function link(): string
    {
        $link = trim((string) Setting::get('bootstrap_theme_footer_extra_direct_link', ''));

        return self::isSafeLink($link) ? $link : '';
    }

    /**
     * 🐛 لینک مستقیم فقط وقتی یک آدرس وب است (http/https یا //) در تب جدید باز می‌شه؛ قبلاً همیشه target="_blank" بود ⇒
     * لینک‌های tel:/mailto:/sms: در مرورگر دسکتاپ یک تب خالی اضافه باز می‌کردن. آینه‌ی JS: bscFooterExtraPreview.
     */
    public static function opensNewTab(string $link): bool
    {
        return (bool) preg_match('#^(https?:)?//#i', $link);
    }

    public static function contactIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_footer_extra_contact_icon', '')) ?: 'fa-brands fa-whatsapp';
    }
}
