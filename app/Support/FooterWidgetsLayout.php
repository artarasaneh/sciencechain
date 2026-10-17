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

    /** بیشترین تعداد خونه‌ی یک الگوی «ستون‌ها» (sixth-x6) — DOM کامل مدیر برای پیش‌نمایش زنده تا این‌قدر خونه داره */
    private const MAX_SLOTS = 6;

    /**
     * تعداد خونه‌های الگوی انتخابی «ستون‌ها» (۰ = «~ انتخاب ~»، یعنی همون رفتار قبلی: ستون‌های غیرخالی، چهار ستون مساوی).
     */
    public static function slotCount(): int
    {
        return count(bs_footer_column_widths((string) Setting::get('bootstrap_theme_footer_widgets_columns', '')));
    }

    /**
     * (تصمیم کاربر ۲۰۲۶-۱۰-۱۷، رفتار مرسوم Woodmart و مشابه‌ها) خونه‌های ستون‌های پاورقی به ترتیب شماره‌ی zone
     * (`footer-col-1` = خونه‌ی ۱، ...): الگو تعداد خونه‌ها رو تعیین می‌کنه، ستون خالی جای خودش رو نگه می‌داره، ستون‌های بیشتر
     * از الگو نمایش داده نمی‌شن. 🐛 قبلاً عرض‌ها به ترتیبِ ستون‌های **غیرخالی** نگاشت می‌شد ⇒ ستون خالی بعدی‌ها رو جابه‌جا
     * می‌کرد و ستون اضافه با عرض پیش‌فرض ۲۵٪ به ردیف بعد می‌شکست.
     * `$full` (فقط مدیر — پیش‌نمایش زنده‌ی کاستومایزر الگو رو بدون بارگذاری عوض می‌کنه): همه‌ی خونه‌ها تا ۶ (یا آخرین zone
     * پُر)؛ نمایش/پنهان با visibilityCss(). بازدیدکننده فقط همون خونه‌های الگو.
     *
     * @return list<array{zone: ?\App\Models\WidgetZone, widgets: \Illuminate\Support\Collection}>
     */
    public static function slots(int $count, bool $full): array
    {
        $byNumber = [];
        foreach (\App\Models\WidgetZone::where('name', 'like', 'footer-col-%')->get() as $zone) {
            if (preg_match('/^footer-col-(\d+)$/', $zone->name, $m)) {
                $byNumber[(int) $m[1]] = $zone;
            }
        }
        $manager = app(\App\Services\WidgetManager::class);
        $widgets = [];
        foreach ($byNumber as $n => $zone) {
            $widgets[$n] = $manager->getZone($zone->name);
        }
        $last = $count;
        if ($full) {
            $filled = array_keys(array_filter($widgets, fn ($w) => $w->isNotEmpty()));
            $last = max(self::MAX_SLOTS, $filled ? max($filled) : 0);
        }
        $slots = [];
        for ($n = 1; $n <= $last; $n++) {
            $slots[] = ['zone' => $byNumber[$n] ?? null, 'widgets' => $widgets[$n] ?? collect()];
        }

        return $slots;
    }

    /**
     * CSS نمایش خونه‌ها در DOM کامل مدیر (همه‌ی عرض‌ها، بیرون از @media): الگو ⇒ خونه‌های بعد از تعداد الگو پنهان؛ «~ انتخاب ~»
     * ⇒ خونه‌های خالی پنهان (همون ظاهر قبلی). آینه‌ی JS: bscFooterWidgetsColumnsPreview (_footer_widgets_preview).
     */
    public static function visibilityCss(int $count): string
    {
        return $count > 0
            ? '#bsFooterRow>.bs-fw-col:nth-child(n+' . ($count + 1) . '){display:none}'
            : '#bsFooterRow>.bs-fw-col[data-fw-empty]{display:none}';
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
