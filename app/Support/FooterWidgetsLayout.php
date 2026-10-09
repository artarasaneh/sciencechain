<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «پاورقی ‹ ابزارک‌ها» (بوت‌استرپ کاستومایزر) — ستون‌بندی + ذرات پس‌زمینه‌ی
 * ستون‌های فوتر پیش‌فرض قالب bootstrap-classic.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/footer-widgets.blade.php
 *
 * ⚠️ با App\Support\FooterWidgets اشتباه نگیر: آن مربوط به فیچر کاملاً جدای
 * «سرعت و عملکرد ‹ تأخیر رندر ابزارک‌های پاورقی» (lazy-hydration محتوای
 * ستون‌ها) است، نه استایل/چیدمان این بخش.
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_footer_widgets.blade.php
 * جدول عرض‌های کسری خودِ `bs_footer_column_widths()` (app/helpers.php) دست‌نخورده
 * ماند (تست مستقیم دارد: tests/Feature/BootstrapThemeRenderTest.php)؛ این کلاس
 * فقط آن را صدا می‌زند.
 */
class FooterWidgetsLayout
{
    /**
     * سوییچ «ذرات» این بخش.
     */
    public static function particlesEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_footer_widgets_particles_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * payload کامل «ذرات» برای data-cfg سمت سایت (آینه‌ی پیام footer_particles).
     */
    public static function particlesConfig(): array
    {
        return [
            'color' => (string) Setting::get('bootstrap_theme_footer_widgets_particles_color', ''),
            'shape' => (string) Setting::get('bootstrap_theme_footer_widgets_particles_shape', 'circle'),
            'sizeMin' => (int) Setting::get('bootstrap_theme_footer_widgets_particles_size_min', 2),
            'sizeMax' => (int) Setting::get('bootstrap_theme_footer_widgets_particles_size_max', 5),
            'density' => (int) Setting::get('bootstrap_theme_footer_widgets_particles_density', 80),
            'speed' => (float) Setting::get('bootstrap_theme_footer_widgets_particles_speed', 1),
            'opacity' => (float) Setting::get('bootstrap_theme_footer_widgets_particles_opacity', 1),
        ];
    }

    /**
     * قانون CSS عرض ستون‌های دسکتاپ («پاورقی ‹ ابزارک‌ها ‹ ستون‌ها»)، بدون
     * پوشش `@media` (مصرف‌کننده خودش می‌پوشونه، همون رفتار قبلی).
     */
    public static function columnsCssRule(): string
    {
        $widths = bs_footer_column_widths((string) Setting::get('bootstrap_theme_footer_widgets_columns', ''));
        $css = '';
        foreach ($widths as $i => $w) {
            $css .= '#bsFooterRow>[data-fw-col="' . $i . '"]{flex:0 0 auto;width:' . round($w, 3) . '%}';
        }

        return $css;
    }
}
