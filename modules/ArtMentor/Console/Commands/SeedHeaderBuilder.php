<?php

namespace Modules\ArtMentor\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;

/**
 * یک هدر نمونه با همه 5 widget هدر می‌سازد
 * اجرا: php artisan header:seed
 */
class SeedHeaderBuilder extends Command
{
    protected $signature   = 'header:seed {--force : صفحه موجود را نیز بازنویسی کند}';
    protected $description = 'هدر نمونه با لوگو، منو، جستجو، سبد خرید و دکمه CTA می‌سازد';

    public function handle(): int
    {
        $existing = Page::where('slug', '__header__')->first();

        if ($existing && !$this->option('force')) {
            $this->warn('صفحه __header__ از قبل وجود دارد. برای بازنویسی --force را اضافه کنید.');
            return self::FAILURE;
        }

        // ────────────────────────────────────────────────────────────────────
        // Helper — ساختار پایه widget
        // ────────────────────────────────────────────────────────────────────
        $widget = function (string $type, array $content, array $paddingOverride = []) {
            $padding = array_merge(['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true], $paddingOverride);
            return [
                'id'      => 'w_' . uniqid() . '_' . substr(md5($type), 0, 5),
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
                    'padding' => $padding,
                    'margin'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
                ],
                'advanced' => ['cssId' => '', 'cssClass' => '', 'customCss' => '', 'hideDesktop' => false, 'hideTablet' => false, 'hideMobile' => false],
            ];
        };

        // ────────────────────────────────────────────────────────────────────
        // Helper — ساختار پایه container
        // ────────────────────────────────────────────────────────────────────
        $container = function (array $layoutOverride = [], array $styleOverride = [], array $advancedOverride = [], array $children = []) {
            $defaultLayout = [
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
            ];
            $defaultStyle = [
                'background' => ['type' => 'classic', 'color' => ''],
                'border' => ['type' => 'none', 'width' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => true], 'color' => '#e5e7eb', 'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px', 'linked' => true]],
                'shadow'   => ['enabled' => false, 'x' => 0, 'y' => 4, 'blur' => 16, 'spread' => 0, 'color' => 'rgba(0,0,0,0.1)'],
                'shapeDividers' => [
                    'top'    => ['type' => 'none', 'color' => '#ffffff', 'width' => 100, 'height' => 100, 'flip' => false, 'front' => false],
                    'bottom' => ['type' => 'none', 'color' => '#ffffff', 'width' => 100, 'height' => 100, 'flip' => false, 'front' => false],
                ],
                'overlay'      => ['enabled' => false, 'type' => 'color', 'color' => 'rgba(0,0,0,0.5)', 'opacity' => 50],
                'overlayHover' => ['enabled' => false, 'type' => 'color', 'color' => 'rgba(0,0,0,0.5)', 'opacity' => 50],
                'globalColors' => ['containerBg' => '', 'linkColor' => '', 'useBgLayer' => false],
            ];
            $defaultAdvanced = [
                'margin'  => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'padding' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'alignSelf' => 'auto',
                'order'     => 0,
                'flexSize'  => 'default',
                'cssId'     => '',
                'cssClass'  => '',
                'customCss' => '',
                'zIndex'    => 0,
                'position'  => 'default',
                'hideDesktop' => false,
                'hideTablet'  => false,
                'hideMobile'  => false,
            ];

            return [
                'id'                      => 'c_' . uniqid() . '_' . substr(md5(uniqid()), 0, 5),
                'type'                    => 'container',
                'layout'                  => array_merge($defaultLayout, $layoutOverride),
                'style'                   => array_merge($defaultStyle, $styleOverride),
                'advanced'                => array_merge($defaultAdvanced, $advancedOverride),
                'children'                => $children,
                'structurePickerDismissed'=> true,
            ];
        };

        // ════════════════════════════════════════════════════════════════════
        // 1. widget لوگو — سمت راست
        // ════════════════════════════════════════════════════════════════════
        $logoWidget = $widget('site-logo', [
            'logoUrl'      => '',          // اگر خالی باشد سیستم site_logo از settings میخواند
            'alt'          => 'لوگوی سایت',
            'width'        => 140,
            'link'         => '/',
            'showSiteName' => true,
            'siteNameColor'=> '#1e293b',
        ]);

        $logoCell = $container(
            ['align' => 'center', 'gap' => ['row' => 0, 'col' => 0, 'unit' => 'px', 'linked' => true]],
            [],
            ['padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true]],
            [$logoWidget]
        );

        // ════════════════════════════════════════════════════════════════════
        // 2. widget منوی ناوبری — مرکز
        // ════════════════════════════════════════════════════════════════════
        $menuWidget = $widget('nav-menu', [
            'menuSlug'   => 'main_menu',      // slug منوی اصلی از DB
            'direction'  => 'horizontal',
            'linkColor'  => '#1e293b',
            'hoverColor' => '#6366f1',
            'fontSize'   => 14,
            'fontWeight' => 500,
            'gap'        => 28,
        ]);

        $menuCell = $container(
            ['justify' => 'center', 'align' => 'center', 'flexSize' => 'default'],
            [],
            [
                'flexSize' => 'custom',
                'flexCustom' => ['grow' => 1, 'shrink' => 1, 'basis' => 'auto'],
                'padding' => ['top' => 0, 'right' => 24, 'bottom' => 0, 'left' => 24, 'unit' => 'px', 'linked' => false],
            ],
            [$menuWidget]
        );

        // ════════════════════════════════════════════════════════════════════
        // 3. نوار جستجو
        // ════════════════════════════════════════════════════════════════════
        $searchWidget = $widget('search-bar', [
            'placeholder'  => 'جستجو...',
            'action'       => '/search',
            'paramName'    => 'q',
            'bgColor'      => '#f1f5f9',
            'iconColor'    => '#6366f1',
            'width'        => '180px',
            'borderRadius' => 20,
        ]);

        // ════════════════════════════════════════════════════════════════════
        // 4. سبد خرید
        // ════════════════════════════════════════════════════════════════════
        $cartWidget = $widget('header-cart', [
            'cartUrl'    => '/cart',
            'iconColor'  => '#1e293b',
            'badgeColor' => '#6366f1',
            'iconSize'   => 22,
            'showLabel'  => false,
        ], ['top' => 0, 'right' => 8, 'bottom' => 0, 'left' => 8, 'unit' => 'px', 'linked' => false]);

        // ════════════════════════════════════════════════════════════════════
        // 5. دکمه CTA
        // ════════════════════════════════════════════════════════════════════
        $btnWidget = $widget('header-button', [
            'text'         => 'تماس با ما',
            'url'          => '/page/contact',
            'target'       => '_self',
            'bgColor'      => '#6366f1',
            'textColor'    => '#ffffff',
            'fontSize'     => 14,
            'borderRadius' => 8,
            'paddingX'     => 18,
            'paddingY'     => 9,
            'icon'         => 'fa-solid fa-phone',
        ]);

        // گروه سمت چپ: جستجو + سبد + دکمه
        $actionsCell = $container(
            ['direction' => 'row', 'align' => 'center', 'justify' => 'flex-end', 'gap' => ['row' => 8, 'col' => 8, 'unit' => 'px', 'linked' => true]],
            [],
            ['padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true]],
            [$searchWidget, $cartWidget, $btnWidget]
        );

        // ════════════════════════════════════════════════════════════════════
        // ردیف اصلی هدر — wrapper با inner boxed
        // ════════════════════════════════════════════════════════════════════
        $innerRow = $container(
            [
                'direction'     => 'row',
                'justify'       => 'space-between',
                'align'         => 'center',
                'wrap'          => false,
                'contentWidth'  => 'boxed',
                'boxedMaxWidth' => 1200,
                'gap'           => ['row' => 0, 'col' => 16, 'unit' => 'px', 'linked' => false],
            ],
            [
                'background' => ['type' => 'classic', 'color' => '#ffffff'],
            ],
            [
                'padding' => ['top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24, 'unit' => 'px', 'linked' => false],
            ],
            [$logoCell, $menuCell, $actionsCell]
        );

        // wrapper کل هدر — border-bottom جداکننده
        $headerRoot = $container(
            ['direction' => 'row', 'align' => 'center'],
            [
                'background' => ['type' => 'classic', 'color' => '#ffffff'],
                'border' => [
                    'type'   => 'solid',
                    'width'  => ['top' => 0, 'right' => 0, 'bottom' => 1, 'left' => 0, 'linked' => false],
                    'color'  => '#e5e7eb',
                    'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px', 'linked' => true],
                ],
                'shadow' => ['enabled' => true, 'x' => 0, 'y' => 2, 'blur' => 8, 'spread' => 0, 'color' => 'rgba(0,0,0,0.06)', 'inset' => false],
            ],
            [
                'padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
            ],
            [$innerRow]
        );

        // ════════════════════════════════════════════════════════════════════
        // ذخیره در DB
        // ════════════════════════════════════════════════════════════════════
        $config = [
            'version'    => '1.0',
            'containers' => [$headerRoot],
        ];

        Page::updateOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'published',
                'content' => '',
                'config'  => $config,
            ]
        );

        $this->info('✅ هدر نمونه با موفقیت ساخته شد.');
        $this->line('');
        $this->line('  widget‌های فعال:');
        $this->line('  ✓ site-logo     — لوگوی سایت (از settings خوانده می‌شود)');
        $this->line('  ✓ nav-menu      — منوی main_menu');
        $this->line('  ✓ search-bar    — جستجو با /search');
        $this->line('  ✓ header-cart   — سبد خرید با badge');
        $this->line('  ✓ header-button — دکمه «تماس با ما»');
        $this->line('');
        $this->line('برای ویرایش: /admin/header-builder');

        return self::SUCCESS;
    }
}
