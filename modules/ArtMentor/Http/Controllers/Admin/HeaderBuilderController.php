<?php

namespace Modules\ArtMentor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;

class HeaderBuilderController extends Controller
{
    /**
     * صفحه __header__ را پیدا یا می‌سازد و builder را باز می‌کند.
     */
    public function edit(): RedirectResponse
    {
        /** @var Page $headerPage */
        $headerPage = Page::firstOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'draft',
                'content' => '',
                'config'  => ['containers' => []],
            ]
        );

        return redirect()->route('builder.edit', $headerPage);
    }

    /**
     * یک هدر نمونه کامل با همه 5 widget می‌سازد.
     * فقط یک‌بار اجرا کنید: /admin/header-builder/seed
     *
     * اگر هدر از قبل محتوا داشته باشد بازنویسی نمی‌کند
     * مگر اینکه ?force=1 ارسال شود.
     */
    public function seed(): RedirectResponse
    {
        $existing = Page::where('slug', '__header__')->first();

        // اگر config دارد و force نبوده، مستقیم به builder برو
        if ($existing && !empty($existing->config['containers']) && !request()->boolean('force')) {
            return redirect()
                ->route('builder.edit', $existing)
                ->with('info', 'هدر از قبل ساخته شده. برای بازنویسی ?force=1 اضافه کنید.');
        }

        $config = $this->buildSampleConfig();

        $page = Page::updateOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'published',
                'content' => '',
                'config'  => $config,
            ]
        );

        return redirect()
            ->route('builder.edit', $page)
            ->with('success', '✅ هدر نمونه با موفقیت ساخته شد — می‌توانید آن را ویرایش کنید.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // سازنده config نمونه
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * ساختار کامل builder config برای یک هدر استاندارد.
     *
     * @return array<string, mixed>
     */
    private function buildSampleConfig(): array
    {
        return [
            'version'    => '1.0',
            'containers' => [$this->headerRoot()],
        ];
    }

    /**
     * container ریشه هدر — wrapper با سایه و border-bottom
     *
     * @return array<string, mixed>
     */
    private function headerRoot(): array
    {
        return $this->makeContainer(
            layout: [
                'direction'    => 'row',
                'align'        => 'center',
                'contentWidth' => 'full',
            ],
            style: [
                'background' => ['type' => 'classic', 'color' => '#ffffff'],
                'border' => [
                    'type'   => 'solid',
                    'width'  => ['top' => 0, 'right' => 0, 'bottom' => 1, 'left' => 0, 'linked' => false],
                    'color'  => '#e5e7eb',
                    'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px', 'linked' => true],
                ],
                'shadow' => ['enabled' => true, 'x' => 0, 'y' => 2, 'blur' => 8, 'spread' => 0, 'color' => 'rgba(0,0,0,0.06)', 'inset' => false],
            ],
            children: [$this->innerRow()]
        );
    }

    /**
     * ردیف داخلی boxed: لوگو | منو | اکشن‌ها
     *
     * @return array<string, mixed>
     */
    private function innerRow(): array
    {
        return $this->makeContainer(
            layout: [
                'direction'     => 'row',
                'justify'       => 'space-between',
                'align'         => 'center',
                'wrap'          => false,
                'contentWidth'  => 'boxed',
                'boxedMaxWidth' => 1200,
                'gap'           => ['row' => 0, 'col' => 16, 'unit' => 'px', 'linked' => false],
            ],
            style: [
                'background' => ['type' => 'classic', 'color' => '#ffffff'],
            ],
            advanced: [
                'padding' => ['top' => 12, 'right' => 24, 'bottom' => 12, 'left' => 24, 'unit' => 'px', 'linked' => false],
            ],
            children: [
                $this->logoCell(),
                $this->menuCell(),
                $this->actionsCell(),
            ]
        );
    }

    /**
     * سلول لوگو — سمت راست
     *
     * @return array<string, mixed>
     */
    private function logoCell(): array
    {
        return $this->makeContainer(
            layout: ['align' => 'center'],
            children: [
                $this->makeWidget('site-logo', [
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
     * سلول منوی ناوبری — وسط (flex-grow:1)
     *
     * @return array<string, mixed>
     */
    private function menuCell(): array
    {
        return $this->makeContainer(
            layout: [
                'justify'  => 'center',
                'align'    => 'center',
            ],
            advanced: [
                'flexSize'   => 'custom',
                'flexCustom' => ['grow' => 1, 'shrink' => 1, 'basis' => 'auto'],
                'padding'    => ['top' => 0, 'right' => 24, 'bottom' => 0, 'left' => 24, 'unit' => 'px', 'linked' => false],
            ],
            children: [
                $this->makeWidget('nav-menu', [
                    'menuSlug'   => 'main_menu',   // location در جدول menus
                    'direction'  => 'horizontal',
                    'linkColor'  => '#1e293b',
                    'hoverColor' => '#6366f1',
                    'fontSize'   => 14,
                    'fontWeight' => 500,
                    'gap'        => 28,
                ]),
            ]
        );
    }

    /**
     * سلول اکشن‌ها — سمت چپ: جستجو + سبد + دکمه
     *
     * @return array<string, mixed>
     */
    private function actionsCell(): array
    {
        return $this->makeContainer(
            layout: [
                'direction' => 'row',
                'align'     => 'center',
                'justify'   => 'flex-end',
                'gap'       => ['row' => 8, 'col' => 8, 'unit' => 'px', 'linked' => true],
            ],
            children: [
                $this->makeWidget('search-bar', [
                    'placeholder'  => 'جستجو...',
                    'action'       => '/search',
                    'paramName'    => 'q',
                    'bgColor'      => '#f1f5f9',
                    'iconColor'    => '#6366f1',
                    'width'        => '180px',
                    'borderRadius' => 20,
                ]),
                $this->makeWidget('header-cart', [
                    'cartUrl'    => '/cart',
                    'iconColor'  => '#1e293b',
                    'badgeColor' => '#6366f1',
                    'iconSize'   => 22,
                    'showLabel'  => false,
                ], ['top' => 0, 'right' => 8, 'bottom' => 0, 'left' => 8, 'unit' => 'px', 'linked' => false]),
                $this->makeWidget('header-button', [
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
                ]),
            ]
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * ساختار پایه یک container با مقادیر default.
     *
     * @param  array<string, mixed> $layout
     * @param  array<string, mixed> $style
     * @param  array<string, mixed> $advanced
     * @param  array<mixed>         $children
     * @return array<string, mixed>
     */
    private function makeContainer(
        array $layout   = [],
        array $style    = [],
        array $advanced = [],
        array $children = []
    ): array {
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
                'margin'     => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'padding'    => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true],
                'alignSelf'  => 'auto',
                'order'      => 0,
                'flexSize'   => 'default',
                'flexCustom' => ['grow' => 0, 'shrink' => 1, 'basis' => 'auto'],
                'cssId'      => '',
                'cssClass'   => '',
                'customCss'  => '',
                'zIndex'     => 0,
                'position'   => 'default',
                'hideDesktop'=> false,
                'hideTablet' => false,
                'hideMobile' => false,
            ], $advanced),
            'children' => $children,
        ];
    }

    /**
     * ساختار پایه یک widget node.
     *
     * @param  string               $type
     * @param  array<string, mixed> $content
     * @param  array<string, mixed> $paddingOverride
     * @return array<string, mixed>
     */
    private function makeWidget(string $type, array $content, array $paddingOverride = []): array
    {
        $padding = array_merge(
            ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
            $paddingOverride
        );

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
                'padding' => $padding,
                'margin'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
            ],
            'advanced' => [
                'cssId'       => '',
                'cssClass'    => '',
                'customCss'   => '',
                'hideDesktop' => false,
                'hideTablet'  => false,
                'hideMobile'  => false,
            ],
        ];
    }
}
