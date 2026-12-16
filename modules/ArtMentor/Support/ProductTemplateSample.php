<?php

namespace Modules\ArtMentor\Support;

use App\Models\Page;

/**
 * چیدمان آماده‌ی «قالب تک‌محصول» — ۲۰۲۶-۱۲-۰۸. نقطه‌ی شروع برای کسی که نمی‌خواهد قالب را از صفر بچیند:
 * گالری در یک ستون؛ عنوان، امتیاز، قیمت، توضیح کوتاه، موجودی، انتخاب متغیر + سبد، و متا در ستون دیگر؛
 * زبانه‌ها (توضیحات/اطلاعات تکمیلی/دیدگاه‌ها) و «محصولات مرتبط» زیرش. همه ویجت‌های معمولی آرت‌منتورند و
 * بعد از ساخت مثل هر برگه‌ی دیگری ویرایش می‌شوند.
 *
 * مصرف: کاستومایزر «فروشگاه ‹ تنظیمات برای هر نوشته» ‹ «قالب تک‌محصول» ‹ «ساخت قالب آماده»
 * (BootstrapCustomizerController::createShopSingleTemplate).
 */
class ProductTemplateSample
{
    /**
     * برگه‌ی تازه با چیدمان آماده (پیش‌نویس؛ قالب‌ها خودشان آدرس عمومی لازم ندارند).
     *
     * @param  string  $title
     * @return Page
     */
    public static function create(string $title = 'قالب تک‌محصول'): Page
    {
        $slug = 'product-template';
        for ($i = 2; Page::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = 'product-template-' . $i;
        }

        return Page::create([
            'title'   => $title,
            'slug'    => $slug,
            'content' => '',
            'status'  => 'draft',
            'config'  => ['version' => '1.0', 'containers' => self::containers()],
        ]);
    }

    /**
     * درخت کانتینرهای چیدمان آماده.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function containers(): array
    {
        $uid = substr(md5(uniqid('', true)), 0, 6);
        $n = 0;
        $id = function (string $p) use ($uid, &$n) {
            return $p . '_pt' . $uid . '_' . (++$n);
        };
        $w = fn (string $type, array $content = [], array $style = []) => [
            'id' => $id('w'), 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => $style, 'advanced' => [],
        ];
        $gapBelow = fn (int $px) => ['margin' => ['top' => 0, 'right' => 0, 'bottom' => $px, 'left' => 0, 'unit' => 'px']];
        // فاصله‌ی کناری بخش‌ها: ۲۴px (در تبلت ۱۰px لبه‌ی صفحه خیلی تنگ بود)، موبایل ۱۶px
        $pad = fn (int $top, int $bottom) => [
            'padding' => ['top' => $top, 'right' => 24, 'bottom' => $bottom, 'left' => 24, 'unit' => 'px'],
            'padding_mobile' => ['top' => $top, 'right' => 16, 'bottom' => $bottom, 'left' => 16, 'unit' => 'px'],
        ];
        $section = fn (array $children, array $layout = [], array $advanced = []) => [
            'id' => $id('c'), 'type' => 'container',
            'layout' => $layout + ['direction' => 'column', 'contentWidth' => 'boxed', 'boxedMaxWidth' => 1140],
            'style' => [], 'advanced' => $advanced, 'children' => $children,
        ];
        $column = fn (int $width, array $children) => [
            'id' => $id('c'), 'type' => 'container',
            'layout' => ['direction' => 'column', 'width' => ['value' => $width, 'unit' => '%'], 'width_mobile' => ['value' => 100, 'unit' => '%']],
            'style' => [], 'advanced' => ['padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px']], 'children' => $children,
        ];

        return [
            // ── بالای صفحه: مسیر راهنما
            $section([$w('breadcrumb', ['showCurrent' => true, 'skipUrls' => '', 'styled' => true])], [], $pad(24, 0)),
            // ── گالری + خلاصه‌ی خرید
            $section([
                $column(54, [$w('product-images', [
                    // قاب به نسبت عکس اصلی و عکس کامل (بدون برش)؛ زوم فقط وقتی عکس اصلی بزرگ‌تر از قاب است
                    'thumbsPosition' => 'bottom', 'thumbsColumns' => 5, 'imageRatio' => 'main', 'imageFit' => 'contain',
                    'showArrows' => true, 'zoom' => true, 'lightbox' => true, 'showBadge' => true,
                ])]),
                $column(46, [
                    $w('heading', ['text' => 'عنوان محصول', 'tag' => 'h1', 'dynamicSource' => 'title', 'fontSize' => ['value' => 28, 'unit' => 'px'], 'fontSize_mobile' => ['value' => 22, 'unit' => 'px'], 'fontWeight' => 700], $gapBelow(12)),
                    $w('product-rating', ['showCount' => true, 'countLabel' => 'دیدگاه', 'linkToReviews' => true], $gapBelow(20)),
                    $w('product-price', ['showCompare' => true, 'showDiscount' => true, 'layout' => 'inline'], $gapBelow(16)),
                    $w('post-content', ['placeholderNote' => false, 'productField' => 'short'], $gapBelow(20)),
                    // تعداد دقیق انبار نه (فقط «تنها N عدد» زیر آستانه)؛ انتخاب متغیر با دراپ‌داون
                    $w('product-stock', ['showQuantity' => false, 'lowThreshold' => 5, 'showIcon' => true], $gapBelow(20)),
                    $w('add-to-cart', ['target' => ['type' => 'all'], 'showQuantity' => true, 'showVariations' => 'show', 'variationStyle' => 'select', 'stickyMobile' => true, 'buttonText' => 'افزودن به سبد خرید'], $gapBelow(28)),
                    $w('product-meta', ['showSku' => true, 'showCategories' => true, 'showTags' => true, 'showBrand' => true, 'layout' => 'stacked']),
                ]),
            ], ['direction' => 'row', 'direction_mobile' => 'column', 'gap' => ['row' => 32, 'col' => 48, 'unit' => 'px', 'linked' => false], 'align' => 'flex-start'],
               $pad(24, 56)),
            // ── زبانه‌ها
            $section([$w('product-tabs', [
                'showDescription' => true, 'showAdditional' => true, 'showReviews' => true,
                'showShipping' => true, 'showSizeGuide' => true, 'showFaq' => true, 'reviewsLimit' => 10, 'tabsAlign' => '', 'mobileLayout' => 'accordion',
            ])], [], $pad(0, 56)),
            // ── محصولات مرتبط (بدون محصول مرجع دستی ⇒ محصول جاری)
            $section([
                $w('heading', ['text' => 'محصولات مرتبط', 'tag' => 'h2', 'fontSize' => ['value' => 22, 'unit' => 'px'], 'fontWeight' => 700], $gapBelow(20)),
                $w('products', ['querySource' => 'related', 'columns' => 4, 'columns_tablet' => 3, 'columns_mobile' => 2, 'rows' => 1, 'postsPerPage' => 4]),
            ], [], $pad(0, 72)),
        ];
    }
}
