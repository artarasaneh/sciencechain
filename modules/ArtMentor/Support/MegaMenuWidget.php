<?php

namespace Modules\ArtMentor\Support;

use App\Support\BuilderRuntime;

/**
 * ویجت «منو» آرت‌منتور (mega-menu؛ «Menu»ی تودرتوی المنتور، که قبلاً Mega Menu نام داشت) — گام ۶ نقشه‌ی راه،
 * ویجت ۳ از ۱۱ (۲۰۲۶-۱۲-۰۹). رفتار از روی پنل فارسی المنتور کاربر بازسازی شده (عکس‌های menu-01 و menu-c02…c13 تب
 * محتوا و فیلم تب استایل)؛ هیچ کد/CSS المنتور.
 *
 * شکل داده (همان مدل ویجت‌های تودرتو — Support\NestedWidgets): هر «مورد» یک کانتینر پنل در `children` است که
 * محتوای کشویی همان مورد است؛ عنوان/پیوند/آیکون/«محتوای کشویی»/شناسه‌ی CSS روی خودِ پنل در `nestedItem` می‌نشیند.
 * پنلِ موردی که «محتوای کشویی»اش خاموش است در داده می‌ماند (روشن کردن دوباره محتوایش را برمی‌گرداند) ولی رندر نمی‌شود.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت و کانواس نسخه‌ی ۲: views/widgets/mega-menu.blade.php
 *  - CSS پایه: public/css/artmentor/mega-menu.css؛ رفتار: public/js/artmentor/mega-menu.js (window.pbMegaMenu)
 *  - پیش‌فرض‌ها: Resources/js/widgets/mega-menu.js؛ پنل: partials/widget-settings/mega-menu.blade.php
 *  - کانواس: canvas-frame.js (حفظ مورد باز با هر رندر، باز ماندن موردی که ویرایش می‌شود)
 *
 * این کلاس با App\Support\MegaMenu (ستون‌های مگامنوی «فهرست‌ها»ی کاستومایزر) فرق دارد؛ آن یکی را ویجت
 * «منوی ناوبری» رندر می‌کند.
 */
final class MegaMenuWidget
{
    /** حالت‌های تب استایل (پسوند کلیدها). */
    public const STATES = ['' => 'normal', 'Hover' => 'hover', 'Active' => 'active'];

    /** نوع حاشیه‌ها (همان فهرست پنل المنتور کاربر). */
    public const BORDER_TYPES = ['solid', 'double', 'dotted', 'dashed', 'groove'];

    /**
     * برچسب‌های فارسی فهرست‌ها (پنل و تست‌ها). «روشن را باز کنید» در پنل کاربر ترجمه‌ی ماشینی «Open On» بود ⇒
     * «باز شدن با».
     *
     * @return array<string, array<string, string>>
     */
    public static function labels(): array
    {
        return [
            'contentWidth' => ['full' => 'تمام عرض', 'fit' => 'متناسب با محتوا'],
            'itemLayout' => ['horizontal' => 'افقی', 'dropdown' => 'کرکره‌ای'],
            'openOn' => ['hover' => 'هاور', 'click' => 'کلیک'],
            'animation' => ['none' => 'هیچ', 'fadeIn' => 'محو به داخل'],
            'scroll' => ['off' => 'غیرفعال', 'on' => 'فعال'],
            'breakpoint' => ['none' => 'هیچکدام', 'mobile' => 'حالت عمودی موبایل (> 767px)', 'tablet' => 'حالت عمودی تبلت (> 1024px)'],
            'border' => ['' => 'پیش فرض', 'none' => 'هیچ', 'solid' => 'یکپارچه', 'double' => 'دوبل', 'dotted' => 'نقطه ای', 'dashed' => 'خط فاصله دار', 'groove' => 'شیاردار'],
            'divider' => ['solid' => 'ساده', 'double' => 'دوبرابر', 'dotted' => 'نقطه چین', 'dashed' => 'خط چین'],
        ];
    }

    /**
     * انیمیشن‌های هاور (همان کلاس‌های pb-hover-anim-* در public/css/builder-animations.css — بازنویسی Hover.css).
     *
     * @return array<string, string>
     */
    public static function hoverAnimations(): array
    {
        return [
            '' => 'هیچ', 'grow' => 'بزرگ‌شدن', 'shrink' => 'کوچک‌شدن', 'pulse' => 'ضربان', 'pulse-grow' => 'ضربان بزرگ‌شونده',
            'pulse-shrink' => 'ضربان کوچک‌شونده', 'push' => 'فشار', 'pop' => 'جهش', 'bounce-in' => 'پرش به داخل',
            'bounce-out' => 'پرش به بیرون', 'rotate' => 'چرخش', 'grow-rotate' => 'بزرگ‌شدن+چرخش', 'float' => 'شناور بالا',
            'sink' => 'فرورفتن', 'bob' => 'تاب‌خوردن عمودی', 'hang' => 'آویزان‌شدن', 'skew' => 'کج‌شدن',
            'skew-forward' => 'کج‌شدن به جلو', 'skew-backward' => 'کج‌شدن به عقب', 'wobble-vertical' => 'لرزش عمودی',
            'wobble-horizontal' => 'لرزش افقی', 'wobble-to-bottom-right' => 'لرزش به پایین‌چپ', 'wobble-to-top-right' => 'لرزش به بالا‌چپ',
            'wobble-top' => 'لرزش بالا', 'wobble-bottom' => 'لرزش پایین', 'wobble-skew' => 'لرزش کج', 'buzz' => 'وزوز', 'buzz-out' => 'وزوز کاهشی',
        ];
    }

    /**
     * کلاس انیمیشن هاور امن ('' ⇒ بدون کلاس).
     *
     * @param  mixed  $v
     */
    public static function hoverClass($v): string
    {
        $v = (string) ($v ?? '');

        return ($v !== '' && array_key_exists($v, self::hoverAnimations())) ? ' pb-hover-anim-' . $v : '';
    }

    /**
     * مقدار یکی از گزینه‌های مجاز، وگرنه پیش‌فرض.
     *
     * @param  mixed  $v
     * @param  list<string>  $allowed
     */
    public static function pick($v, array $allowed, string $default): string
    {
        $v = (string) ($v ?? '');

        return in_array($v, $allowed, true) ? $v : $default;
    }

    /**
     * «نوع پس‌زمینه» (کلاسیک = رنگ، یا گرادیان) ⇒ declarationها.
     * شکل: {type: ''|'classic'|'gradient', color, color2, loc, loc2, gType: linear|radial, angle}
     *
     * @param  mixed  $bg
     * @return list<string>
     */
    public static function bgCss($bg): array
    {
        if (! is_array($bg)) {
            return [];
        }
        $type = (string) ($bg['type'] ?? '');
        if ($type === 'classic') {
            $c = NestedWidgets::color($bg['color'] ?? null);

            return $c !== null ? ['background-color:' . $c] : [];
        }
        if ($type === 'gradient') {
            $c1 = NestedWidgets::color($bg['color'] ?? null) ?? 'transparent';
            $c2 = NestedWidgets::color($bg['color2'] ?? null) ?? 'transparent';
            $l1 = max(0, min(100, (float) (is_numeric($bg['loc'] ?? null) ? $bg['loc'] : 0)));
            $l2 = max(0, min(100, (float) (is_numeric($bg['loc2'] ?? null) ? $bg['loc2'] : 100)));
            $stops = $c1 . ' ' . $l1 . '%,' . $c2 . ' ' . $l2 . '%';
            if (($bg['gType'] ?? 'linear') === 'radial') {
                return ['background-color:transparent', 'background-image:radial-gradient(circle at center,' . $stops . ')'];
            }
            $angle = is_numeric($bg['angle'] ?? null) ? (float) $bg['angle'] : 180;

            return ['background-color:transparent', 'background-image:linear-gradient(' . $angle . 'deg,' . $stops . ')'];
        }

        return [];
    }

    /**
     * «نوع حاشیه» + عرض (چهار ضلع، ریسپانسیو) + رنگ ⇒ [دسکتاپ، تبلت، موبایل].
     * شکل: {type: ''|'none'|solid|…, width: {top,right,bottom,left,unit} (+ width_tablet/_mobile), color}
     *
     * @param  mixed  $b
     * @return array{0: list<string>, 1: list<string>, 2: list<string>}
     */
    public static function borderCss($b): array
    {
        $out = [[], [], []];
        if (! is_array($b)) {
            return $out;
        }
        $type = (string) ($b['type'] ?? '');
        if ($type === 'none') {
            $out[0][] = 'border-style:none';

            return $out;
        }
        if (! in_array($type, self::BORDER_TYPES, true)) {
            return $out;
        }
        $out[0][] = 'border-style:' . $type;
        $out[0][] = 'border-color:' . (NestedWidgets::color($b['color'] ?? null) ?? '#e5e7eb');
        $any = false;
        foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sx => $i) {
            if (($w = NestedWidgets::box($b['width' . $sx] ?? null)) !== null) {
                $out[$i][] = 'border-width:' . $w;
                $any = true;
            }
        }
        if (! $any) {
            $out[0][] = 'border-width:' . ($type === 'double' ? '3px' : '1px');
        }

        return $out;
    }

    /**
     * «سایه جعبه» ⇒ declaration یا ''. شکل: {enabled, color, x, y, blur, spread, inset}
     *
     * @param  mixed  $s
     */
    public static function shadowCss($s): string
    {
        if (! is_array($s) || empty($s['enabled'])) {
            return '';
        }
        $n = fn (string $k, int $d) => is_numeric($s[$k] ?? null) ? (float) $s[$k] : $d;

        return 'box-shadow:' . (! empty($s['inset']) ? 'inset ' : '') . $n('x', 0) . 'px ' . $n('y', 4) . 'px ' . $n('blur', 12) . 'px '
            . $n('spread', 0) . 'px ' . (NestedWidgets::color($s['color'] ?? null) ?? 'rgba(0,0,0,0.15)');
    }

    /**
     * «سایه» متن ⇒ declaration یا ''. شکل: {enabled, color, x, y, blur}
     *
     * @param  mixed  $s
     */
    public static function textShadowCss($s): string
    {
        if (! is_array($s) || empty($s['enabled'])) {
            return '';
        }
        $n = fn (string $k, int $d) => is_numeric($s[$k] ?? null) ? (float) $s[$k] : $d;

        return 'text-shadow:' . $n('x', 0) . 'px ' . $n('y', 1) . 'px ' . $n('blur', 2) . 'px '
            . (NestedWidgets::color($s['color'] ?? null) ?? 'rgba(0,0,0,0.3)');
    }

    /**
     * پیوند امن یک مورد: javascript:/data:/vbscript: ⇒ ''.
     *
     * @param  mixed  $url
     */
    public static function safeUrl($url): string
    {
        $url = trim((string) ($url ?? ''));
        if ($url === '' || preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
            return '';
        }

        return $url;
    }

    /**
     * شناسه‌ی CSS امن (حرف/عدد لاتین، خط تیره، زیرخط؛ با حرف شروع شود).
     *
     * @param  mixed  $v
     */
    public static function cssId($v): string
    {
        $v = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($v ?? '')) ?? '';

        return preg_match('/^[A-Za-z]/', $v) ? $v : '';
    }

    /**
     * CSS/JS ویجت — یک‌بار در هر صفحه.
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_mm_assets')) {
            return '';
        }
        $attrs->set('pb_mm_assets', true);
        $a = fn (string $p) => e(BuilderRuntime::asset($p));

        return '<link rel="stylesheet" href="' . $a('css/artmentor/mega-menu.css') . '">'
             . '<script src="' . $a('js/artmentor/mega-menu.js') . '" defer></script>';
    }
}
