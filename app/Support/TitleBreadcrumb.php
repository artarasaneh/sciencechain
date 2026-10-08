<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ عنوان و راهنمای مسیر» (بوت‌استرپ کاستومایزر) — منطق رندر سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php
 *
 * مصرف‌کننده‌ها: رشته‌ی کلاس <body> در layouts/app.blade.php قالب (bodyClasses) و بلوک @php بالای
 * frontend/partials/_title_bar.blade.php (همون متغیرهای $bsTb* قبلی). آینه‌ی JS پیش‌نمایش:
 * frontend/partials/_header_title_breadcrumb_preview.blade.php — هر دو باید هم‌زمان تغییر کنند.
 */
class TitleBreadcrumb
{
    /**
     * «مکان» ← [نمایش عنوان، نمایش راهنمای مسیر، چیدمان] — همون نقشه‌ی قبلی (آینه‌ی LM در پیش‌نمایش).
     */
    private const LOCATION_MAP = [
        'default' => [true, true, 'stack'], 'breadcrumb-and-title' => [true, true, 'stack'], 'title-only' => [true, false, 'stack'],
        'breadcrumb-only' => [false, true, 'stack'], 'title-above-content' => [true, false, 'start'],
        'title-right-breadcrumb-left' => [true, true, 'row'], 'breadcrumb-left' => [true, true, 'bcleft'],
        'breadcrumb-title-above-content' => [true, true, 'start'],
        // «راهنمای مسیر + عنوان مطالب در بالا» (تصمیم کاربر ۲۰۲۶-۱۰-۰۸): نوار فقط راهنمای مسیر، عنوانِ خودِ صفحه
        // (h1.bs-tb-inline) بالای محتوا می‌مونه — کلاس body bs-tb-keep-title.
        'breadcrumb-plus-title-above' => [false, true, 'stack'],
    ];

    /**
     * کلاس‌های body: bs-tb-on / bs-tb-off (پنهان‌کردن عنوان/راهنمای مسیرِ خودِ صفحه)، bs-hp-overlay-* (سربرگ روی
     * نوار) و bs-tb-keep-title (مکان «راهنمای مسیر + عنوان مطالب در بالا»: عنوانِ خودِ صفحه پنهان نمی‌شه) — همون
     * جای قبلی رشته‌ی کلاس <body> لایوت.
     */
    public static function bodyClasses(): string
    {
        $type = Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
        $headerPos = Setting::get('bootstrap_theme_title_breadcrumb_header_position', 'default');

        return ($type === 'title-breadcrumb' ? ' bs-tb-on' : '')
            . ($type === 'disabled' ? ' bs-tb-off' : '')
            . ($type === 'title-breadcrumb' && str_starts_with($headerPos, 'overlay') ? ' bs-hp-' . $headerPos : '')
            . ($type === 'title-breadcrumb' && self::location() === 'breadcrumb-plus-title-above' ? ' bs-tb-keep-title' : '');
    }

    /**
     * «نوع عنوان» (نوار فقط برای 'title-breadcrumb' دیده می‌شه).
     */
    public static function type(): mixed
    {
        return Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
    }

    /**
     * «مکان».
     */
    public static function location(): mixed
    {
        return Setting::get('bootstrap_theme_title_breadcrumb_location', 'default');
    }

    /**
     * «مخفی کردن راهنمای مسیر».
     */
    public static function hideBreadcrumb(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_title_breadcrumb_hide', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * «نوع صفحه اصلی» (icon / title).
     */
    public static function homeType(): mixed
    {
        return Setting::get('bootstrap_theme_title_breadcrumb_home_type', 'icon');
    }

    /**
     * آیکون صفحه‌ی اصلی (خالی ⇒ fa-solid fa-house).
     */
    public static function homeIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_title_breadcrumb_home_icon', '')) ?: 'fa-solid fa-house';
    }

    /**
     * آیکون «جداکننده منو» (خالی ⇒ fa-solid fa-angle-left).
     */
    public static function separatorIcon(): string
    {
        return trim((string) Setting::get('bootstrap_theme_title_breadcrumb_separator_icon', '')) ?: 'fa-solid fa-angle-left';
    }

    /**
     * پیکربندی «ذرات» — همون کلیدها و همون ترتیب قبلی (data-cfg با @json).
     */
    public static function particles(): array
    {
        return [
            'enabled' => filter_var(Setting::get('bootstrap_theme_title_breadcrumb_particles_enabled', false), FILTER_VALIDATE_BOOLEAN),
            'color' => (string) Setting::get('bootstrap_theme_title_breadcrumb_particles_color', ''),
            'shape' => (string) Setting::get('bootstrap_theme_title_breadcrumb_particles_shape', 'circle'),
            'sizeMin' => (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_size_min', 2),
            'sizeMax' => (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_size_max', 5),
            'density' => (int) Setting::get('bootstrap_theme_title_breadcrumb_particles_density', 80),
            'speed' => (float) Setting::get('bootstrap_theme_title_breadcrumb_particles_speed', 1),
            'opacity' => (float) Setting::get('bootstrap_theme_title_breadcrumb_particles_opacity', 1),
        ];
    }

    /**
     * [نمایش عنوان، نمایش راهنمای مسیر، چیدمان] برای یک «مکان» (ناشناخته ⇒ پیش‌فرض).
     */
    public static function locationLayout(mixed $location): array
    {
        return self::LOCATION_MAP[$location] ?? self::LOCATION_MAP['default'];
    }
}
