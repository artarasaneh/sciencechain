<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «فروشگاه ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر
 * محاسبه‌شده‌ی این بخش برای رندر واقعی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/shop-archive.blade.php
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/vendor/shop/front/shop/index.blade.php
 * (مارک‌آپ خودش همین‌جا نمی‌ماند — آن فایل خودش قبلاً مستقل/تک‌منظوره است و علاوه‌براین
 * تنگاتنگ با تنظیمات «شوپ ‹ کاتالوگ محصول»/«شوپ ‹ تنظیمات برای هر نوشته» (خارج از scope
 * این بخش) تویش هم‌بافته، همون الگوی RULES.md ۴.۱۰.۶ که برای BlogArchiveSettings هم
 * به کار رفت).
 */
class ShopArchive
{
    private static function get(string $key, mixed $default = null): mixed
    {
        return Setting::get('bootstrap_theme_shop_archive_' . $key, $default);
    }

    private static function bool(string $key, bool $default): bool
    {
        return filter_var(self::get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    private static function inList(string $value, array $options, string $fallback): string
    {
        return in_array($value, $options, true) ? $value : $fallback;
    }

    public static function columns(): int
    {
        $cols = (int) self::get('columns', '3');

        return in_array($cols, [2, 3, 4, 5, 6, 8], true) ? $cols : 3;
    }

    /** «نوار دسته‌بندی‌ها»: disabled یا type-1..5. */
    public static function categoryBar(): string
    {
        return self::inList((string) self::get('category_bar', 'type-2'), ['disabled', 'type-1', 'type-2', 'type-3', 'type-4', 'type-5'], 'type-2');
    }

    public static function saleBadgeMode(): string
    {
        return (string) self::get('sale_badge', 'text-percent');
    }

    /** متن بج «حراج» بر اساس حالت ذخیره‌شده (درصد / حراج+درصد / درصد-). */
    public static function saleBadgeText(int $percent, ?string $mode = null): string
    {
        $mode ??= self::saleBadgeMode();

        return match ($mode) {
            'percent' => $percent . '%',
            'text-percent' => 'حراج ' . $percent . '%',
            default => $percent . '%-',
        };
    }

    public static function newBadgeEnabled(): bool
    {
        return self::bool('new_badge_enabled', true);
    }

    public static function newBadgeDays(): int
    {
        return max(1, min(365, (int) self::get('new_badge_days', 14)));
    }

    /** «افکت هاور تصویر»: disabled = بدون افکت (مقدار قدیمی ذخیره‌شده‌ی 'default' هم روی همین fallback می‌افته، چون هیچ CSSای برایش نبود)؛ zoom/blur روی تصویر اصلی؛ بقیه = تعویض با تصویر دوم گالری. */
    public static function imageHoverEffect(): string
    {
        return self::inList((string) self::get('image_hover_effect', 'appear-fast'), [
            'disabled', 'zoom-simple', 'fade-slow', 'appear-fast',
            'flip-horizontal', 'flip-vertical', 'fade-up', 'fade-down', 'fade-left',
            'fade-right', 'zoom-in', 'zoom-out', 'blur',
        ], 'disabled');
    }

    public static function shortTitleEnabled(): bool
    {
        return self::bool('short_title_enabled', false);
    }

    public static function shortDescriptionEnabled(): bool
    {
        return self::bool('short_description_enabled', false);
    }

    public static function mobileTwoCol(): bool
    {
        return self::bool('mobile_two_col', false);
    }

    public static function productSubtitle(): string
    {
        return (string) self::get('product_subtitle', 'category');
    }

    public static function wishlistIconEnabled(): bool
    {
        return self::bool('wishlist_icon_enabled', true);
    }

    public static function compareIconEnabled(): bool
    {
        return self::bool('compare_icon_enabled', true);
    }

    public static function quickviewIconEnabled(): bool
    {
        return self::bool('quickview_icon_enabled', true);
    }

    public static function hoverIconsCentered(): bool
    {
        return self::bool('hover_icons_centered', false);
    }

    public static function soldOutBadgeEnabled(): bool
    {
        return self::bool('sold_out_badge_enabled', true);
    }

    public static function hideSoldOutPurchase(): bool
    {
        return self::bool('hide_sold_out_purchase', false);
    }

    public static function addToCartTitle(): string
    {
        return trim((string) self::get('add_to_cart_title', '')) ?: 'افزودن به سبد';
    }

    public static function translateSoldOut(): string
    {
        return trim((string) self::get('translate_sold_out', 'فروخته شده')) ?: 'فروخته شده';
    }

    public static function translateQuickview(): string
    {
        return trim((string) self::get('translate_quickview', 'نمای سریع')) ?: 'نمای سریع';
    }

    public static function translateFreeShipping(): string
    {
        return trim((string) self::get('translate_free_shipping', 'ارسال رایگان')) ?: 'ارسال رایگان';
    }

    public static function translateCheckout(): string
    {
        return trim((string) self::get('translate_checkout', 'تسویه حساب')) ?: 'تسویه حساب';
    }

    public static function cartNoticeEnabled(): bool
    {
        return self::bool('cart_notice_enabled', true);
    }

    /** ابزارک‌های سایدبار: default = همه باز، hide-all = همه بسته، open-first = فقط اولی باز. */
    public static function widgetToggleBehavior(): string
    {
        return self::inList((string) self::get('widget_toggle_behavior', 'default'), ['default', 'hide-all', 'open-first'], 'default');
    }

    public static function gridDisplayChange(): bool
    {
        return self::bool('grid_display_change', false);
    }

    public static function freeShippingBarEnabled(): bool
    {
        return self::bool('free_shipping_bar_enabled', false);
    }

    public static function saleAnimationEnabled(): bool
    {
        return self::bool('sale_animation_enabled', true);
    }

    public static function saleAnimationText(): string
    {
        return trim((string) self::get('sale_animation_text', ''));
    }

    public static function descriptionBelow(): bool
    {
        return self::bool('description_below', false);
    }

    /** «کشویی شمارش»: دراپ‌داون «تعداد نمایش» کنار «مرتب‌سازی». */
    public static function perPageDropdownEnabled(): bool
    {
        return self::bool('accordion_dropdown', false);
    }

    public static function productsPerPage(): int
    {
        return max(1, min(50, (int) self::get('products_per_page', 12)));
    }

    /** گزینه‌های دراپ‌داون «کشویی شمارش» — همیشه شامل مقدار پیش‌فرض ادمین، مرتب‌شده. */
    public static function perPageOptions(): array
    {
        $options = array_values(array_unique(array_merge([12, 24, 48, 96], [self::productsPerPage()])));
        sort($options);

        return $options;
    }

    public const TITLE_TYPE_DEFAULT = 'default';

    public static function titleType(): string
    {
        return (string) self::get('title_type', self::TITLE_TYPE_DEFAULT);
    }

    public static function titleImage(): string
    {
        return (string) self::get('title_image', '');
    }

    public static function titleShortcode(): string
    {
        return (string) self::get('title_shortcode', '');
    }

    public static function titlePage(): string
    {
        return (string) self::get('title_page', '');
    }

    /** محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛ محتوای خالی = پیش‌فرض. */
    public static function titleContentFor(string $type, ?string $image, ?string $shortcode, mixed $pageId): string
    {
        if ($type === 'custom-image' && $image) {
            return '<img src="' . e($image) . '" alt="" class="img-fluid w-100 rounded">';
        }
        if ($type === 'custom-shortcode' && $shortcode) {
            return $shortcode;
        }
        if ($type === 'custom-page-content' && is_numeric($pageId)) {
            return PatternPage::html((int) $pageId);
        }

        return '';
    }

    public static function titleTag(bool $titleOff): string
    {
        if ($titleOff) {
            return 'disabled';
        }

        return self::inList((string) self::get('title_tag', 'h2'), ['disabled', 'h1', 'h2', 'h3', 'h4'], 'h2');
    }

    /**
     * «نوار کناری» آرشیو ⇒ کلاس‌های ستون‌بندی/کانتینر — آینه‌ی JS در
     * frontend/partials/_shop_archive_settings_preview.blade.php.
     *
     * @return array{value:string,has:bool,both:bool,narrow:bool,left:bool,mainClass:string,prodClass:string,containerClass:string,containerStyle:string}
     */
    public static function sidebarLayout(): array
    {
        $value = self::inList((string) self::get('sidebar', 'default'), [
            'default', 'none', 'full-width', 'centered', 'right', 'left', 'right-narrow', 'left-narrow', 'both',
        ], 'default');

        $has = ! in_array($value, ['none', 'full-width', 'centered'], true);
        $both = $value === 'both';
        $narrow = str_ends_with($value, 'narrow');
        $left = in_array($value, ['left', 'left-narrow'], true);

        return [
            'value' => $value,
            'has' => $has,
            'both' => $both,
            'narrow' => $narrow,
            'left' => $left,
            'mainClass' => ($narrow ? 'col-lg-2' : 'col-lg-3') . ($left ? ' order-lg-last' : '') . ($has ? '' : ' d-none'),
            'prodClass' => $both ? 'col-lg-6' : ($has ? ($narrow ? 'col-lg-10' : 'col-lg-9') : 'col-12'),
            'containerClass' => $value === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4',
            'containerStyle' => $value === 'centered' ? 'max-width:960px;' : '',
        ];
    }
}
