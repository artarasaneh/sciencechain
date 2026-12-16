<?php

namespace Modules\ArtMentor\Support;

/**
 * ویجت‌های تودرتوی آرت‌منتور (۲۰۲۶-۱۲-۰۸): «زبانه‌ها» (tabs)، «آکاردئون» (accordion) و
 * «کاروسل» (nested-carousel) — هر تب/آیتم/اسلاید یک کانتینر واقعی است که هر ویجت و کانتینری
 * داخلش می‌رود (رفتار ویجت‌های nested المنتور، با کد خودمان؛ هیچ کد/CSS المنتور).
 *
 * شکل داده: یک گره‌ی ویجت با `children` = فهرست کانتینرهای «پنل» (یکی برای هر تب/آیتم/اسلاید).
 * عنوان و آیکون هر آیتم روی خودِ کانتینر پنل در `nestedItem` است (نه یک آرایه‌ی موازی در content)
 * ⇒ حذف/تکثیر/جابه‌جایی پنل با ابزارهای عمومی درخت هرگز عنوان‌ها را از کانتینرها جدا نمی‌کند.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت + کانواس نسخه‌ی ۲: views/widgets/{tabs,accordion,nested-carousel}.blade.php
 *    (از pbRenderWidget؛ پنل‌ها با همان renderContainer() سایت ساخته می‌شوند)
 *  - CSS/JS سایت: public/css/artmentor/nested.css و public/js/artmentor/nested.js (window.pbNested)
 *  - پیش‌فرض‌ها و عملیات ویرایشگر: Resources/js/widgets/nested.js
 *  - پنل تنظیمات: partials/widget-settings/nested-*.blade.php
 *  - کانواس: canvas-v2.js (_canvasNodeIndex/_canvasCanMove) + canvas-frame.js (حفظ تب/اسلاید باز)
 *  - کانواس قدیمی: container-node.blade.php (نوار عنوان + پنل‌ها با pbMountNode)
 *  - داده‌ی قدیمی (تب/آکاردئون متنی): upgradeLegacy() ⇐ LegacyWidgets + migration
 *    2026_12_08_000005_nest_tabs_and_accordion_widgets (با پشتیبان JSON)
 */
final class NestedWidgets
{
    /**
     * نوع‌هایی که پنل‌هایشان کانتینر است (پاپ‌آپ: یک کانتینر محتوا — Support\Popup، ۲۰۲۶-۱۲-۰۹؛ «منو»: هر مورد یک
     * کانتینر = محتوای کشویی‌اش — Support\MegaMenuWidget، ۲۰۲۶-۱۲-۰۹).
     */
    public const TYPES = ['tabs', 'accordion', 'nested-carousel', 'popup', 'off-canvas', 'mega-menu'];

    /**
     * آیا این گره یکی از ویجت‌های تودرتو است؟
     *
     * @param  array<mixed>  $node
     */
    public static function isNested(array $node): bool
    {
        return ($node['type'] ?? null) === 'widget' && in_array($node['widget'] ?? null, self::TYPES, true);
    }

    /**
     * تب‌بندی/آکاردئون قدیمی (قبل از ۲۰۲۶-۱۲-۰۸): متن هر تب در `content.items[].content` بود و
     * هیچ پنلی نداشت. ویجت تازه هرگز `content.items` ندارد.
     *
     * @param  array<mixed>  $widget
     */
    public static function isLegacyShape(array $widget): bool
    {
        if (($widget['type'] ?? 'widget') !== 'widget' || ! in_array($widget['widget'] ?? null, ['tabs', 'accordion'], true)) {
            return false;
        }
        $items = $widget['content']['items'] ?? null;
        $children = $widget['children'] ?? [];

        return is_array($items) && (! is_array($children) || $children === []);
    }

    /**
     * تبدیل تب‌بندی/آکاردئون متنی قدیمی به نسخه‌ی تودرتو با حفظ ظاهر: متن هر تب ⇒ یک ویجت «متن»
     * (richtext) داخل کانتینر پنل همان تب، رنگ‌ها/انحنا/فاصله‌ها ⇒ کلیدهای استایل تازه با همان
     * مقدار. شناسه‌ها قطعی‌اند (`{id}-p{i}`) تا تبدیل لحظه‌ی رندر و migration یک خروجی بدهند.
     * id، style و advanced ویجت دست نمی‌خورند.
     *
     * @param  array<mixed>  $widget
     * @return array<mixed>
     */
    public static function upgradeLegacy(array $widget): array
    {
        if (! self::isLegacyShape($widget)) {
            return $widget;
        }
        $c = is_array($widget['content'] ?? null) ? $widget['content'] : [];
        $id = (string) ($widget['id'] ?? 'w');
        $items = array_values(array_filter($c['items'] ?? [], 'is_array'));
        $isTabs = ($widget['widget'] ?? '') === 'tabs';
        $radius = (int) ($c['borderRadius'] ?? 8);

        $children = [];
        foreach ($items as $i => $item) {
            $title = (string) ($isTabs ? ($item['label'] ?? '') : ($item['title'] ?? ''));
            if ($isTabs && $title === '') {
                $title = 'تب ' . self::fa($i + 1);
            }
            $pane = self::pane($id . '-p' . $i, $title);
            $html = (string) ($item['content'] ?? '');
            if (trim($html) !== '') {
                // ظاهر متن قدیمی: تب ۱۴px و آکاردئون ۱۳px، هر دو ‎#374151
                $pane['children'][] = [
                    'id' => $id . '-p' . $i . '-t',
                    'type' => 'widget',
                    'widget' => 'richtext',
                    'content' => [
                        'html' => $html,
                        'color' => (string) ($isTabs ? '#374151' : ($c['contentColor'] ?? '#374151')),
                        'fontSize' => ['value' => $isTabs ? 14 : 13, 'unit' => 'px'],
                    ],
                    'style' => [],
                    'advanced' => [],
                ];
            }
            $children[] = $pane;
        }

        if ($isTabs) {
            $active = (string) ($c['activeTabBg'] ?? '#6366f1');
            $content = [
                'activeTab' => max(0, (int) ($c['activeTab'] ?? 0)),
                'position' => 'top',
                'justify' => 'start',
                'titleAlign' => 'center',
                'navWidth' => ['value' => 25, 'unit' => '%'],
                'scroll' => false,
                // رفتار قدیمی: روی موبایل عنوان‌ها فقط می‌شکستند (به آکاردئون تبدیل نمی‌شدند)
                'breakpoint' => 'none',
                'iconPosition' => 'start',
                'tabsStyle' => [
                    'titleBg' => (string) ($c['tabBg'] ?? '#f1f5f9'),
                    'titleBgActive' => $active,
                    'titleColor' => (string) ($c['tabColor'] ?? '#374151'),
                    'titleColorActive' => (string) ($c['activeTabColor'] ?? '#ffffff'),
                    // عنوان قدیمی: ۱۳px، وزن ۵۰۰ و تب فعال ۷۰۰
                    'titleTypography' => ['fontSize' => ['value' => 13, 'unit' => 'px'], 'fontWeight' => '500'],
                    'titleWeightActive' => '700',
                    'titleRadius' => ['top' => $radius, 'right' => $radius, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => false],
                    'contentBg' => (string) ($c['contentBg'] ?? '#ffffff'),
                    'contentBorderColor' => $active,
                    // گوشه‌ی بالا-چپ قدیمی صاف بود
                    'contentRadius' => ['top' => 0, 'right' => $radius, 'bottom' => $radius, 'left' => $radius, 'unit' => 'px', 'linked' => false],
                ],
            ];
        } else {
            $content = [
                'defaultState' => ($c['openFirst'] ?? true) !== false ? 'first' : 'collapsed',
                // رفتار قدیمی: هر آیتم مستقل باز/بسته می‌شد
                'maxExpanded' => 'multiple',
                'duration' => 400,
                'titleTag' => 'div',
                'iconOpen' => (string) ($c['iconOpen'] ?? 'fa-solid fa-minus'),
                'iconClosed' => (string) ($c['iconClosed'] ?? 'fa-solid fa-plus'),
                'iconPosition' => 'end',
                'faqSchema' => false,
                'accStyle' => [
                    'borderColor' => (string) ($c['borderColor'] ?? '#e5e7eb'),
                    'radius' => ['top' => $radius, 'right' => $radius, 'bottom' => $radius, 'left' => $radius, 'unit' => 'px', 'linked' => true],
                    'headerBg' => (string) ($c['headerBg'] ?? '#f8fafc'),
                    'headerColor' => (string) ($c['headerColor'] ?? '#1e293b'),
                    'contentBg' => (string) ($c['contentBg'] ?? '#ffffff'),
                ],
            ];
        }

        $widget['content'] = $content;
        $widget['children'] = $children;

        return $widget;
    }

    /**
     * یک کانتینر پنل تازه (ستونی، تمام‌عرض، بدون فاصله‌ی داخلی — فاصله را جعبه‌ی محتوای خودِ ویجت
     * دارد). شکل کامل کانتینر را ویرایشگر هنگام بارگذاری پر می‌کند (_normalizeContainerDefaults).
     *
     * @return array<mixed>
     */
    public static function pane(string $id, string $title): array
    {
        return [
            'id' => $id,
            'type' => 'container',
            'nestedItem' => ['title' => $title, 'icon' => ''],
            'structurePickerDismissed' => true,
            'layout' => [
                'containerType' => 'flex',
                'direction' => 'column',
                'justify' => null,
                'align' => null,
                'wrap' => null,
                'gap' => ['row' => 0, 'col' => 0, 'unit' => 'px', 'linked' => true],
                'width' => ['value' => 100, 'unit' => '%'],
                'minHeight' => ['value' => 0, 'unit' => 'px'],
                'contentWidth' => 'full',
                'htmlTag' => 'div',
            ],
            'style' => [
                'background' => ['type' => null, 'color' => ''],
            ],
            'advanced' => [
                'padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'unit' => 'px', 'linked' => true],
            ],
            'children' => [],
        ];
    }

    // ── کمک‌تابع‌های CSS اختصاصی هر نمونه (همان قرارداد ویجت «نمونه کار») ─────────────────

    /**
     * مقدار {value,unit} ⇒ «12px»؛ خالی ⇒ null.
     *
     * @param  mixed  $v
     */
    public static function size($v, string $defUnit = 'px'): ?string
    {
        if (is_numeric($v)) {
            return ((float) $v) . $defUnit;
        }
        if (! is_array($v)) {
            return null;
        }
        $val = $v['value'] ?? '';
        if ($val === '' || $val === null || ! is_numeric($val)) {
            return null;
        }
        $unit = preg_match('/^(px|em|rem|%|vw|vh)$/', (string) ($v['unit'] ?? '')) ? $v['unit'] : $defUnit;

        return ((float) $val) . $unit;
    }

    /**
     * رنگ امن (hex، rgb()/hsl()، نام) ⇒ خودش؛ خالی یا مشکوک ⇒ null.
     *
     * @param  mixed  $v
     */
    public static function color($v): ?string
    {
        $v = trim((string) ($v ?? ''));

        return ($v !== '' && preg_match('/^[#a-zA-Z0-9(),.%\s-]+$/', $v)) ? $v : null;
    }

    /**
     * کنترل چهارضلعی {top,right,bottom,left,unit} ⇒ «8px 16px 8px 16px» (برای padding یا
     * border-radius به ترتیب گوشه‌ها)؛ همه خالی ⇒ null. ضلع خالی کنار ضلع پر ⇒ ۰.
     *
     * @param  mixed  $b
     */
    public static function box($b): ?string
    {
        if (! is_array($b)) {
            return null;
        }
        $any = false;
        $vals = [];
        foreach (['top', 'right', 'bottom', 'left'] as $k) {
            $v = $b[$k] ?? '';
            if ($v !== '' && $v !== null && is_numeric($v)) {
                $any = true;
            }
            $vals[] = is_numeric($v) ? (float) $v : 0;
        }
        if (! $any) {
            return null;
        }
        $unit = preg_match('/^(px|em|rem|%)$/', (string) ($b['unit'] ?? '')) ? $b['unit'] : 'px';

        return implode(' ', array_map(fn ($v) => $v . $unit, $vals));
    }

    /**
     * تایپوگرافی (شکل _typography_field) ⇒ [desktop, tablet, mobile] فهرست declarationها.
     *
     * @param  mixed  $t
     * @return array{0: list<string>, 1: list<string>, 2: list<string>}
     */
    public static function typography($t): array
    {
        $t = is_array($t) ? $t : [];
        $out = [[], [], []];
        // نام فونت داخل <style> می‌نشیند ⇒ فقط حرف/عدد/فاصله/خط تیره (نه کوتیشن یا </style>)
        $family = trim(preg_replace('/[^\p{L}\p{N} _-]/u', '', (string) ($t['fontFamily'] ?? '')) ?? '');
        if ($family !== '') {
            $out[0][] = "font-family:'" . $family . "',Vazirmatn,sans-serif";
        }
        if (($t['fontWeight'] ?? '') !== '' && is_numeric($t['fontWeight'])) {
            $out[0][] = 'font-weight:' . (int) $t['fontWeight'];
        }
        foreach (['textTransform' => 'text-transform', 'fontStyle' => 'font-style', 'textDecoration' => 'text-decoration'] as $k => $prop) {
            if (! empty($t[$k]) && preg_match('/^[a-z-]+$/', (string) $t[$k])) {
                $out[0][] = $prop . ':' . $t[$k];
            }
        }
        foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
            foreach (['fontSize' => 'font-size', 'lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing', 'wordSpacing' => 'word-spacing'] as $k => $prop) {
                $s = self::size($t[$k . $sfx] ?? null);
                if ($s !== null) {
                    $out[$i][] = $prop . ':' . $s;
                }
            }
        }

        return $out;
    }

    /**
     * فیلد اندازه‌ی ریسپانسیو (key، key_tablet، key_mobile — قرارداد getResponsiveField ویرایشگر) ⇒
     * قاعده در هر سه دسته‌ی $bp. $decl الگوی declaration با %s (مثلاً 'gap:%s' یا 'width:%s;height:%s').
     *
     * @param  array{0: list<array>, 1: list<array>, 2: list<array>}  $bp
     * @param  array<mixed>  $src
     * @param  mixed  $default  مقدار دسکتاپ وقتی کاربر چیزی نگذاشته
     */
    public static function sizeRule(array &$bp, string $sel, string $decl, array $src, string $key, $default = null): void
    {
        foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
            $v = self::size($src[$key . $sfx] ?? ($i === 0 ? $default : null));
            if ($v !== null) {
                $bp[$i][] = [$sel, [str_replace('%s', $v, $decl)]];
            }
        }
    }

    /**
     * همان sizeRule برای کنترل چهارضلعی (فاصله‌ی داخلی/انحنا).
     *
     * @param  array{0: list<array>, 1: list<array>, 2: list<array>}  $bp
     * @param  array<mixed>  $src
     * @param  mixed  $default
     */
    public static function boxRule(array &$bp, string $sel, string $decl, array $src, string $key, $default = null): void
    {
        foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
            $v = self::box($src[$key . $sfx] ?? ($i === 0 ? $default : null));
            if ($v !== null) {
                $bp[$i][] = [$sel, [str_replace('%s', $v, $decl)]];
            }
        }
    }

    /**
     * [[selector, [decl, …]], …] ⇒ متن CSS.
     *
     * @param  list<array{0: string, 1: list<string>}>  $rules
     */
    public static function emit(array $rules): string
    {
        $s = '';
        foreach ($rules as [$selector, $decls]) {
            $decls = array_values(array_filter($decls, fn ($d) => $d !== null && $d !== ''));
            if ($decls) {
                $s .= $selector . '{' . implode(';', $decls) . '}';
            }
        }

        return $s;
    }

    /**
     * سه دسته قاعده (دسکتاپ/تبلت/موبایل) ⇒ CSS با @media همان مرزهای رندرر سایت.
     *
     * @param  array{0: list<array>, 1: list<array>, 2: list<array>}  $bp
     */
    public static function emitResponsive(array $bp): string
    {
        $css = self::emit($bp[0]);
        if ($t = self::emit($bp[1])) {
            $css .= '@media (max-width:' . self::tabletMax() . 'px){' . $t . '}';
        }
        if ($t = self::emit($bp[2])) {
            $css .= '@media (max-width:' . self::mobileMax() . 'px){' . $t . '}';
        }

        return $css;
    }

    public static function tabletMax(): int
    {
        return defined('PB_BREAKPOINT_TABLET') ? (int) PB_BREAKPOINT_TABLET : 1024;
    }

    public static function mobileMax(): int
    {
        return defined('PB_BREAKPOINT_MOBILE') ? (int) PB_BREAKPOINT_MOBILE : 767;
    }

    /**
     * آیکون Font Awesome امن ⇒ <i>؛ خالی ⇒ ''.
     *
     * @param  mixed  $cls
     */
    public static function icon($cls, string $extraClass = ''): string
    {
        $cls = trim((string) ($cls ?? ''));
        if ($cls === '' || ! preg_match('/^[a-z0-9 _-]+$/i', $cls)) {
            return '';
        }

        return '<i class="' . e(trim($cls . ' ' . $extraClass)) . '" aria-hidden="true"></i>';
    }

    /**
     * عدد با رقم فارسی (شماره‌ی اسلاید، کسر صفحه‌شمار، عنوان پیش‌فرض).
     */
    public static function fa(int|string $n): string
    {
        return strtr((string) $n, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * عنوان یک تب/آیتم؛ خالی ⇒ «زبانه ۱» / «آیتم ۲» — همان که فهرست آیتم‌های پنل ویرایشگر نشان می‌دهد
     * (pagebuilder.js ‹ nestedItemTitle)، تا عنوان روی سایت هرگز خالی نماند (نام دسترس‌پذیر دکمه/summary).
     *
     * @param  array<string, mixed>  $pane
     */
    public static function itemTitle(array $pane, string $noun, int $i): string
    {
        $title = trim((string) (is_array($pane['nestedItem'] ?? null) ? ($pane['nestedItem']['title'] ?? '') : ''));

        return $title !== '' ? $title : $noun . ' ' . self::fa($i + 1);
    }

    /**
     * متن ساده‌ی یک پنل رندرشده (برای اسکیمای «سؤالات متداول» آکاردئون).
     */
    public static function plainText(string $html): string
    {
        $html = preg_replace('#<(script|style|template|noscript)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
