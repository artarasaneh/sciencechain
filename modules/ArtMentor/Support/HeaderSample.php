<?php

namespace Modules\ArtMentor\Support;

/**
 * «سربرگ نمونه»ی سربرگ‌ساز (برگه‌ی __header__): لوگو | منو | جستجو + سبد + دکمه.
 *
 * تنها منبع نمونه — هم `/admin/header-builder/seed` (HeaderBuilderController::seed) و هم
 * `php artisan header:seed` همین را می‌سازند (تا ۲۰۲۶-۱۲-۰۸ دو نسخه‌ی کپی جدا بودند).
 *
 * ۲۰۲۶-۱۲-۰۸ — چیدمان از نو: هر سه سلول عرض پیش‌فرض ۱۰۰٪ داشتند و در ردیف flex هم‌اندازه (⅓) جمع
 * می‌شدند ⇒ سلول لوگو جای خالی می‌گرفت، منو زیر جستجو می‌رفت و «تماس با ما» در هر عرضی دو خط می‌شد.
 * حالا لوگو و اکشن‌ها به اندازه‌ی محتوایشان‌اند (`flex: 0 0 content`) و فقط منو باقی جا را می‌گیرد؛
 * منو از تبلت همبرگر می‌شود و روی موبایل جستجو و دکمه پنهان‌اند تا سربرگ در یک خط بماند.
 */
final class HeaderSample
{
    /** رنگ تأکید پروژه (همان accent ویرایشگر). */
    private const ACCENT = '#1967d2';

    /**
     * کل config برگه‌ی __header__.
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        return [
            'version'    => '1.0',
            'containers' => [self::root()],
        ];
    }

    /**
     * کانتینر ریشه: تمام‌عرض، زمینه‌ی سفید و فقط یک خط زیرین (بدون سایه).
     *
     * @return array<string, mixed>
     */
    private static function root(): array
    {
        return self::container(
            layout: ['direction' => 'row', 'align' => 'center', 'contentWidth' => 'full'],
            style: [
                'background' => ['type' => 'classic', 'color' => '#ffffff'],
                'border' => [
                    'type'   => 'solid',
                    'width'  => ['top' => 0, 'right' => 0, 'bottom' => 1, 'left' => 0, 'linked' => false],
                    'color'  => '#e5e7eb',
                    'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px', 'linked' => true],
                ],
            ],
            children: [self::row()]
        );
    }

    /**
     * ردیف داخلی (boxed): لوگو | منو | اکشن‌ها.
     *
     * @return array<string, mixed>
     */
    private static function row(): array
    {
        return self::container(
            layout: [
                'direction'     => 'row',
                'justify'       => 'space-between',
                'align'         => 'center',
                'wrap'          => false,
                'contentWidth'  => 'boxed',
                'boxedMaxWidth' => 1200,
                'gap'           => ['row' => 0, 'col' => 24, 'unit' => 'px', 'linked' => false],
                'gap_mobile'    => ['row' => 0, 'col' => 12, 'unit' => 'px', 'linked' => false],
            ],
            advanced: [
                'padding'        => ['top' => 14, 'right' => 24, 'bottom' => 14, 'left' => 24, 'unit' => 'px', 'linked' => false],
                'padding_mobile' => ['top' => 10, 'right' => 16, 'bottom' => 10, 'left' => 16, 'unit' => 'px', 'linked' => false],
            ],
            children: [self::logoCell(), self::menuCell(), self::actionsCell()]
        );
    }

    /**
     * سلول لوگو (راست) — به اندازه‌ی محتوا، هرگز جمع نمی‌شود.
     *
     * @return array<string, mixed>
     */
    private static function logoCell(): array
    {
        return self::container(
            advanced: self::contentSized(),
            children: [
                self::widget('site-logo', [
                    'logoUrl'       => '',
                    'alt'           => 'لوگوی سایت',
                    'width'         => 140,
                    'link'          => '/',
                    'showSiteName'  => true,
                    'siteNameColor' => '#1e293b',
                ]),
            ]
        );
    }

    /**
     * سلول منو (وسط) — باقی جا را می‌گیرد؛ آیتم‌ها وسط، از تبلت به پایین همبرگر چسبیده به اکشن‌ها.
     *
     * @return array<string, mixed>
     */
    private static function menuCell(): array
    {
        return self::container(
            layout: ['justify' => 'center', 'align' => 'center'],
            advanced: [
                'padding'    => self::zero(),
                'flexSize'   => 'custom',
                'flexCustom' => ['grow' => 1, 'shrink' => 1, 'basis' => '0%'],
            ],
            children: [
                self::widget('nav-menu', [
                    'menuSlug'   => 'main_menu',
                    'direction'  => 'horizontal',
                    'align'       => 'center',
                    'breakpoint'  => 'tablet',
                    'toggleAlign' => 'left',
                    'linkColor'  => '#1e293b',
                    'hoverColor' => self::ACCENT,
                    'fontSize'   => 14,
                    'fontWeight' => 500,
                ]),
            ]
        );
    }

    /**
     * سلول اکشن‌ها (چپ): جستجو + سبد + دکمه — به اندازه‌ی محتوا؛ جستجو و دکمه روی موبایل پنهان.
     *
     * @return array<string, mixed>
     */
    private static function actionsCell(): array
    {
        return self::container(
            layout: [
                'direction' => 'row',
                'align'     => 'center',
                'justify'   => 'flex-end',
                'gap'       => ['row' => 12, 'col' => 12, 'unit' => 'px', 'linked' => true],
            ],
            advanced: self::contentSized(),
            children: [
                self::widget('search-bar', [
                    'placeholder'  => 'جستجو...',
                    'action'       => '/search',
                    'paramName'    => 'q',
                    'bgColor'      => '#f1f5f9',
                    'iconColor'    => self::ACCENT,
                    'width'        => '180px',
                    'borderRadius' => 20,
                ], hideMobile: true),
                // «سبد خرید» هدر در «سبد خرید منو» ادغام شد (LegacyWidgets؛ حالت «لینک به صفحه‌ی سبد» = رفتار قبلی)
                self::widget('cart-menu', LegacyWidgets::upgrade(['type' => 'widget', 'widget' => 'header-cart', 'content' => [
                    'cartUrl'    => '/cart',
                    'iconColor'  => '#1e293b',
                    'badgeColor' => self::ACCENT,
                    'iconSize'   => 22,
                    'showLabel'  => false,
                ]])[0]['content']),
                self::widget('header-button', [
                    'text'         => 'تماس با ما',
                    'url'          => '/page/contact',
                    'target'       => '_self',
                    'bgColor'      => self::ACCENT,
                    'textColor'    => '#ffffff',
                    'fontSize'     => 14,
                    'borderRadius' => 8,
                    'paddingX'     => 18,
                    'paddingY'     => 9,
                    'icon'         => 'fa-solid fa-phone',
                ], hideMobile: true),
            ]
        );
    }

    /**
     * تنظیمات «پیشرفته»ی سلولی که فقط به اندازه‌ی محتوایش است.
     *
     * عرض ۱۰۰٪ پیش‌فرض کانتینر را `flex-basis: content` نادیده می‌گیرد (پایه = عرض max-content)؛
     * shrink صفر یعنی دکمه/متن داخلش هرگز به دو خط نمی‌شکند.
     *
     * @return array<string, mixed>
     */
    private static function contentSized(): array
    {
        return [
            'padding'    => self::zero(),
            'flexSize'   => 'custom',
            'flexCustom' => ['grow' => 0, 'shrink' => 0, 'basis' => 'content'],
        ];
    }

    /**
     * فاصله‌ی صفر (برای نوشتن روی ۱۰px پیش‌فرض کانتینر).
     *
     * @return array<string, mixed>
     */
    private static function zero(): array
    {
        return ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true];
    }

    /**
     * ساختار پایه‌ی یک کانتینر با مقادیر پیش‌فرض ویرایشگر.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $style
     * @param  array<string, mixed>  $advanced
     * @param  array<int, mixed>     $children
     * @return array<string, mixed>
     */
    private static function container(array $layout = [], array $style = [], array $advanced = [], array $children = []): array
    {
        return [
            'id'   => 'c_' . substr(md5(uniqid('', true)), 0, 12),
            'type' => 'container',
            'structurePickerDismissed' => true,
            'layout' => array_merge([
                'containerType' => 'flex',
                'direction'     => 'row',
                'justify'       => 'flex-start',
                'align'         => 'center',
                'wrap'          => false,
                'gap'           => ['row' => 0, 'col' => 0, 'unit' => 'px', 'linked' => true],
                'width'         => ['value' => 100, 'unit' => '%'],
                'contentWidth'  => 'full',
                'boxedMaxWidth' => 1200,
                'htmlTag'       => 'div',
                'heightType'    => 'default',
                'alignContent'  => 'normal',
            ], $layout),
            'style' => array_merge([
                'background' => ['type' => 'classic', 'color' => ''],
                'border' => [
                    'type'   => 'none',
                    'width'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => true],
                    'color'  => '#e5e7eb',
                    'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px', 'linked' => true],
                ],
                'shadow'        => ['enabled' => false, 'x' => 0, 'y' => 4, 'blur' => 16, 'spread' => 0, 'color' => 'rgba(0,0,0,0.1)', 'inset' => false],
                'shapeDividers' => [
                    'top'    => ['type' => 'none', 'color' => '#ffffff', 'width' => 100, 'height' => 100, 'flip' => false, 'front' => false],
                    'bottom' => ['type' => 'none', 'color' => '#ffffff', 'width' => 100, 'height' => 100, 'flip' => false, 'front' => false],
                ],
                'overlay'      => ['enabled' => false, 'type' => 'color', 'color' => 'rgba(0,0,0,0.5)', 'opacity' => 50],
                'overlayHover' => ['enabled' => false, 'type' => 'color', 'color' => 'rgba(0,0,0,0.5)', 'opacity' => 50],
                'globalColors' => ['containerBg' => '', 'linkColor' => '', 'useBgLayer' => false],
            ], $style),
            'advanced' => array_merge([
                'margin'      => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'padding'     => self::zero(),
                'alignSelf'   => 'auto',
                'order'       => 0,
                'flexSize'    => 'default',
                'flexCustom'  => ['grow' => 0, 'shrink' => 1, 'basis' => 'auto'],
                'cssId'       => '',
                'cssClass'    => '',
                'customCss'   => '',
                'zIndex'      => 0,
                'position'    => 'default',
                'hideDesktop' => false,
                'hideTablet'  => false,
                'hideMobile'  => false,
            ], $advanced),
            'children' => $children,
        ];
    }

    /**
     * ساختار پایه‌ی یک ویجت.
     *
     * @param  string                $type
     * @param  array<string, mixed>  $content
     * @param  bool                  $hideMobile
     * @return array<string, mixed>
     */
    private static function widget(string $type, array $content, bool $hideMobile = false): array
    {
        return [
            'id'      => 'w_' . substr(md5(uniqid('', true)), 0, 12),
            'type'    => 'widget',
            'widget'  => $type,
            'content' => $content,
            'style'   => [
                'background' => ['type' => 'color', 'color' => ''],
                'border'     => [
                    'type'   => 'none',
                    'width'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0],
                    'color'  => '#e5e7eb',
                    'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px'],
                ],
                'shadow'  => ['enabled' => false, 'x' => 0, 'y' => 4, 'blur' => 16, 'spread' => 0, 'color' => 'rgba(0,0,0,0.1)'],
                'padding' => self::zero(),
                'margin'  => self::zero(),
            ],
            'advanced' => [
                'cssId'       => '',
                'cssClass'    => '',
                'customCss'   => '',
                'hideDesktop' => false,
                'hideTablet'  => false,
                'hideMobile'  => $hideMobile,
            ],
        ];
    }
}
