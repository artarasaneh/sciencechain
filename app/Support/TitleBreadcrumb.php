<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;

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
     * ۲۰۲۶-۱۱-۰۹ (سئو): کدام عنوان h1 صفحه است؟ قبلاً هم h1 نوار عنوان (حتی پنهان با hidden) و هم h1 خودِ صفحه
     * در HTML بودند ⇒ دو h1. قاعده: اگر نوار عنوان روشن است و عنوان را نشان می‌دهد ⇒ h1 مال نوار؛ در غیر این صورت
     * (پیش‌فرض/غیرفعال/فقط راهنمای مسیر/محتوای دلخواه) ⇒ h1 مال عنوانِ خودِ صفحه. ظاهر با کلاس‌ها تعیین می‌شود، نه تگ.
     *
     * @return bool
     */
    public static function barHoldsH1(): bool
    {
        return self::type() === 'title-breadcrumb'
            && self::customHtml() === ''
            && self::locationLayout(self::location())[0];
    }

    /**
     * تگ عنوانِ خودِ صفحه (h1.bs-tb-inline در نوشته/برگه/پروژه/بایگانی‌ها): وقتی نوار عنوان h1 را دارد ⇒ div.
     *
     * @return string
     */
    public static function inlineTitleTag(): string
    {
        return self::barHoldsH1() ? 'div' : 'h1';
    }

    /**
     * کلاس‌های body: bs-tb-on / bs-tb-off (پنهان‌کردن عنوان/راهنمای مسیرِ خودِ صفحه)، bs-hp-overlay-* (سربرگ روی
     * نوار) و bs-tb-keep-title (مکان «راهنمای مسیر + عنوان مطالب در بالا»: عنوانِ خودِ صفحه پنهان نمی‌شه) — همون
     * جای قبلی رشته‌ی کلاس <body> لایوت.
     *
     * @return string
     */
    public static function bodyClasses(): string
    {
        $type = self::type();
        $headerPos = Setting::get('bootstrap_theme_title_breadcrumb_header_position', 'default');
        $custom = self::customHtml() !== '';
        $on = $type === 'title-breadcrumb' || $custom;

        return ($on ? ' bs-tb-on' : '')
            . ($custom ? ' bs-tb-custom' : '')
            . ($type === 'disabled' ? ' bs-tb-off' : '')
            . ($on && str_starts_with((string) $headerPos, 'overlay') ? ' bs-hp-' . $headerPos : '')
            . ($type === 'title-breadcrumb' && self::location() === 'breadcrumb-plus-title-above' ? ' bs-tb-keep-title' : '');
    }

    /** بلندترین ضلع «تصویر دلخواه» ذخیره‌شده (px) — تمام‌عرض بالای صفحه نمایش داده می‌شه. */
    public const IMAGE_MAX_SIDE = 1920;

    /**
     * «نوع عنوان: تصویر دلخواه» — فایل واقعی با کوچک‌سازی (App\Support\BrandingImageUpload)، نه data-URI.
     *
     * @throws \InvalidArgumentException فایل نامعتبر (پیام فارسی برای کاربر)
     */
    public static function storeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'title_bar_', self::IMAGE_MAX_SIDE, 'تصویر');
    }

    /**
     * محتوای «نوع عنوان» دلخواه (تصویر / کد کوتاه / محتوای برگه) — جای نوار عنوان و راهنمای مسیر می‌شینه (همون معنای
     * «وبلاگ ‹ بایگانی»)؛ خالی (یا گزینه‌ی دیگه) ⇒ ''. آینه‌ی JS: bscTitleBarPreview. هر درخواست یک بار حساب می‌شه
     * (bodyClasses() + _title_bar هر دو صداش می‌زنن و محتوای برگه می‌تونه سنگین باشه).
     */
    public static function customHtml(): string
    {
        $req = request();
        $memo = $req->attributes->get('bs_tb_custom_html');
        if (is_string($memo)) {
            return $memo;
        }
        $type = (string) self::type();
        $html = '';
        if ($type === 'custom-image') {
            $img = trim((string) Setting::get('bootstrap_theme_title_breadcrumb_custom_image', ''));
            $html = $img !== '' ? '<img src="' . e($img) . '" alt="" class="d-block w-100">' : '';
        } elseif ($type === 'custom-shortcode') {
            $html = trim((string) Setting::get('bootstrap_theme_title_breadcrumb_custom_shortcode', ''));
        } elseif ($type === 'custom-page-content') {
            $html = PatternPage::fromValue((string) Setting::get('bootstrap_theme_title_breadcrumb_custom_page', 'default'));
        }
        $req->attributes->set('bs_tb_custom_html', $html);

        return $html;
    }

    /**
     * «موقعیت سربرگ: سربرگ بعد از عنوان» — نوار عنوان (وقتی دیده می‌شه) بالای سربرگ، بلافاصله بعد از «بنر سربرگ»
     * (@stack('bsTitleBarTop') در components/theme/header.blade.php).
     */
    public static function headerAfterTitle(): bool
    {
        $on = self::type() === 'title-breadcrumb' || self::customHtml() !== '';

        return $on && Setting::get('bootstrap_theme_title_breadcrumb_header_position', 'default') === 'after-title';
    }

    /** کلید request attribute برای «نوع عنوان»ِ یک صفحه‌ی خاص که جای تنظیم سراسری رو می‌گیره. */
    public const TYPE_OVERRIDE_ATTR = 'bs_tb_type_override';

    /**
     * «نوع عنوان» (نوار فقط برای 'title-breadcrumb' دیده می‌شه). یک بخش (مثلاً «وبلاگ ‹ تنظیمات بایگانی») می‌تونه
     * قبل از @include نوار، با request attribute بالا مقدار سراسری رو برای همون صفحه عوض کنه (الگوی Xtra: تنظیم هر
     * بخش جای تنظیم سراسری). آینه‌ی JS: window.bscTbTypeOverride در bscTitleBarPreview.
     */
    public static function type(): mixed
    {
        $override = request()->attributes->get(self::TYPE_OVERRIDE_ATTR);

        return is_string($override) ? $override : Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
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
