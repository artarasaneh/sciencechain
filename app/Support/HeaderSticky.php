<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (چسبان)» (بوت‌استرپ کاستومایزر) — کلاس‌های <body> سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php
 *
 * «نوع» تنظیم‌نشده (null) = «سربرگ اصلی چسبان» (main-sticky) — پیش‌فرض پنل هم همینه. سه کلاس در سه جای جدای
 * رشته‌ی کلاس <body> لایوت چاپ می‌شن (bsc-st-bot کنار bsc-st-top) (همون جاهای قبلی، تا HTML بایت‌به‌بایت یکسان بمونه).
 * آینه‌ی JS همین منطق: frontend/partials/_header_sticky_preview.blade.php.
 */
class HeaderSticky
{
    /**
     * مقدار «نوع» (bootstrap_theme_sticky_page_type)؛ null یعنی هرگز ذخیره نشده.
     */
    public static function type(): ?string
    {
        return Setting::get('bootstrap_theme_sticky_page_type', null);
    }

    /**
     * سربرگ اصلی چسبانه؟
     */
    public static function main(): bool
    {
        $type = self::type();
        return $type === null || in_array($type, ['main-sticky', 'all-headers', 'topbar-plus-main', 'bottombar-plus-main'], true);
    }

    /**
     * «ساخت سربرگ چسبان دلخواه»: موتور سربرگ چسبان دلخواهِ «الگوی دلخواه» (App\Support\HeaderCustomSticky)
     * با همون برگه‌ی انتخاب‌شده‌ی اون‌جا روشن می‌شه؛ خودِ سربرگ اصلی چسبان نمی‌شه (جاش رو اون می‌گیره).
     */
    public static function custom(): bool
    {
        return self::type() === 'custom';
    }

    /**
     * نوار بالا چسبانه؟
     */
    public static function top(): bool
    {
        return in_array(self::type(), ['topbar-sticky', 'all-headers', 'topbar-plus-main', 'topbar-plus-bottombar'], true);
    }

    /**
     * سلکتورهای ۵ کاشی «طرح» (تصمیم کاربر ۲۰۲۶-۱۰-۰۷: «فقط در حالت چسبیده») — فقط وقتی سربرگ
     * واقعاً چسبیده اعمال می‌شن: کلاس‌های body bsc-st-stuck (هر عرضی) / -d (۹۹۲px به بالا) / -m (زیرش)
     * رو اسکریپت _header_sticky_scroll با اسکرول می‌ذاره. کلید = پسوند Setting (bootstrap_theme_*)؛
     * با $bsGseSelectors لایوت ادغام می‌شه (رندر سایت) + BSC_GSE_SELECTORS (پیش‌نمایش زنده).
     *
     * @return array<string, string>
     */
    public static function gseSelectors(): array
    {
        return [
            'sticky_container_style' => 'body.bsc-st-stuck-d .bsc-main-header',
            'sticky_inner_row_style' => 'body.bsc-st-stuck-d .bsc-main-header > nav.navbar > .container, body.bsc-st-stuck-d .bsc-main-header > .bsc-bar-main',
            'sticky_mobile_container_style' => 'body.bsc-st-stuck-m .bsc-main-header',
            'sticky_mobile_inner_row_style' => 'body.bsc-st-stuck-m .bsc-main-header > .d-lg-none.d-flex, body.bsc-st-stuck-m .bsc-main-header > nav.navbar > .container, body.bsc-st-stuck-m .bsc-main-header > .bsc-bar-main',
            'sticky_menus_style' => 'body.bsc-st-stuck .bsc-main-header .navbar-nav .nav-link',
        ];
    }

    /**
     * وضعیت اولیه‌ی «ساخت سربرگ چسبان دلخواه» برای پیش‌نمایش زنده (BSC_CS_PAGE در
     * frontend/partials/_header_sticky_preview.blade.php).
     *
     * @return array{custom: bool, smart: bool}
     */
    public static function customPreviewState(): array
    {
        return ['custom' => self::custom(), 'smart' => self::smart()];
    }

    /**
     * نوار پائین سربرگ (نوار 'bottombar' موتور مشترک) چسبانه؟
     */
    public static function bot(): bool
    {
        return in_array(self::type(), ['bottombar-sticky', 'all-headers', 'bottombar-plus-main', 'topbar-plus-bottombar'], true);
    }

    /**
     * «چسبان هوشمند» روشنه؟ (فقط وقتی چیزی چسبان باشه اثر داره — smartClass()).
     */
    public static function smart(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_sticky_page_smart_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «موبایل چسبان» (زیر ۹۹۲px، تصمیم کاربر ۲۰۲۶-۱۰-۰۷: override موبایل): '' = همون تنظیم دسکتاپ،
     * 'sticky' = فقط سربرگ (با نوار موبایل داخلش) چسبان بدون هوشمند، 'smart-sticky' = همون + هوشمند.
     */
    public static function mobileType(): string
    {
        $v = (string) Setting::get('bootstrap_theme_sticky_page_mobile_type', '');
        return in_array($v, ['sticky', 'smart-sticky'], true) ? $v : '';
    }

    /**
     * ' bsc-stm-on' / ' bsc-stm-on bsc-stm-smart' / '' — CSS/اسکریپت فقط زیر ۹۹۲px بهشون نگاه می‌کنن.
     */
    public static function mobileClass(): string
    {
        return match (self::mobileType()) {
            'sticky' => ' bsc-stm-on',
            'smart-sticky' => ' bsc-stm-on bsc-stm-smart',
            default => '',
        };
    }

    /**
     * ' bsc-st-main' یا ''.
     */
    public static function mainClass(): string
    {
        return self::main() ? ' bsc-st-main' : '';
    }

    /**
     * ' bsc-st-top' یا ''.
     */
    public static function topClass(): string
    {
        return self::top() ? ' bsc-st-top' : '';
    }

    /**
     * ' bsc-st-bot' یا ''.
     */
    public static function botClass(): string
    {
        return self::bot() ? ' bsc-st-bot' : '';
    }

    /**
     * ' bsc-st-smart' یا ''.
     */
    public static function smartClass(): string
    {
        return (self::smart() && (self::main() || self::top() || self::bot())) ? ' bsc-st-smart' : '';
    }
}
