<?php

namespace Modules\ArtMentor\Support;

/**
 * ویجت «پنل کناری» آرت‌منتور (Off-Canvas المنتور پرو؛ گام ۶ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹) — کادری که تا کلیک روی
 * لینک ‎#نام‌پنل‎ پنهان است و با آن (یا همان لینک دوباره = بستن) کنار/بالا/پایین صفحه روی یک «پوشش» باز می‌شود.
 *
 * برچسب‌ها و گزینه‌ها از پنل فارسی Off-Canvas المنتور کاربر (۸ اسکرین‌شات ۲۰۲۶-۱۲-۰۹): «طرح‌بندی» (Editing Mode،
 * Off-Canvas Name، جایگاه افقی، موقعیت عمودی، عرض، ارتفاع، ارتفاع دلخواه)، «تنظیمات» (انیمیشن ورود/خروج، سه
 * Interaction، تگ HTML)؛ تب استایل «پیش زمینه» و «پوشش». پیش‌فرض‌های ظاهری از رفتار خود المنتور (عرض ۴۰۰px، ارتفاع
 * ۱۰۰vh، اولِ خط افقی و بالا، پوشش ۵۰٪ سیاه، پنل سفید با سایه، بی‌انیمیشن). رفتار و همه‌ی keyframeها از نو نوشته
 * شده‌اند — هیچ کد/CSS از المنتور یا Animate.css.
 *
 * چون رفتارش همان پاپ‌آپ است (کادر روی صفحه، تله‌ی فوکوس، Esc، قفل اسکرول، کادر باز در انتهای <body>، کانواس)، مارک‌آپ
 * همان قلاب‌های پاپ‌آپ را دارد ([data-pb-popup]، .pb-popup__dialog/__body/__backdrop) و runtime
 * public/js/artmentor/popup.js + کانواس (canvas-frame.js) بدون نسخه‌ی دوم کار می‌کنند؛ تفاوت‌ها: جای کادر با
 * margin خودکار، انیمیشن keyframe ورود/خروج جدا (public/css/artmentor/off-canvas.css)، لینک ‎#نام‎ «تغییر وضعیت»
 * است (data-toggle) و هیچ نمایش خودکاری ندارد.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت + کانواس نسخه‌ی ۲: views/widgets/off-canvas.blade.php (از pbRenderWidget)
 *  - CSS: public/css/artmentor/popup.css (پایه) + off-canvas.css (چیدمان، keyframeها) — assets()
 *  - پیش‌فرض‌ها/شناسه‌ی یکتا در ویرایشگر: Resources/js/widgets/off-canvas.js
 *  - پنل تنظیمات: partials/widget-settings/off-canvas.blade.php
 *  - تب استایل: «پوشش» (خودش) + پس‌زمینه/روکش/حاشیه/جدا کننده‌ی مشترک روی خودِ پنل (RULES.md ۳.۵؛ «پیش زمینه»ی
 *    المنتور = نوع پس‌زمینه، نوع حاشیه، حاشیه گرد، سایه جعبه ⇒ همان دو آکاردئون مشترک)
 */
final class OffCanvas
{
    /** «جایگاه افقی» (فیزیکی: کاربر همان را می‌بیند که انتخاب می‌کند). */
    public const H_POSITIONS = ['right', 'center', 'left'];

    /** «موقعیت عمودی». */
    public const V_POSITIONS = ['top', 'center', 'bottom'];

    /** «ارتفاع»: متناسب با محتوا | دلخواه (پیش‌فرض المنتور). */
    public const HEIGHT_MODES = ['fit', 'custom'];

    /** «تگ HTML» — همان هشت گزینه‌ی پنل المنتور کاربر. */
    public const TAGS = ['div', 'main', 'article', 'header', 'footer', 'section', 'aside', 'nav'];

    /**
     * انیمیشن‌های «ورود» به ترتیب گروه‌های پنل المنتور (Fading، Zooming، Bouncing، Sliding، Rotating، Attention
     * Seekers، Light Speed، Specials). کلید = نام رایج همان حرکت؛ keyframeها در off-canvas.css (pb-oc-{کلید})، از نو.
     * چپ/راست فیزیکی است: fadeInLeft یعنی «از چپ می‌آید».
     *
     * @var array<string, list<string>>
     */
    public const ENTRANCE = [
        'fading' => ['fadeIn', 'fadeInDown', 'fadeInLeft', 'fadeInRight', 'fadeInUp'],
        'zooming' => ['zoomIn', 'zoomInDown', 'zoomInLeft', 'zoomInRight', 'zoomInUp'],
        'bouncing' => ['bounceIn', 'bounceInDown', 'bounceInLeft', 'bounceInRight', 'bounceInUp'],
        'sliding' => ['slideInDown', 'slideInLeft', 'slideInRight', 'slideInUp'],
        'rotating' => ['rotateIn', 'rotateInDownLeft', 'rotateInDownRight', 'rotateInUpLeft', 'rotateInUpRight'],
        'attention' => ['bounce', 'flash', 'pulse', 'rubberBand', 'shake', 'headShake', 'swing', 'tada', 'wobble', 'jello'],
        'lightspeed' => ['lightSpeedIn'],
        'specials' => ['rollIn'],
    ];

    /**
     * «خروج»: هر خروج همان حرکت ورودِ هم‌خانواده، برعکس پخش‌شده (animation-direction: reverse) — fadeOutUp = برعکسِ
     * fadeInDown (از بالا آمدن ⇔ به بالا رفتن)، چپ/راست همان سمت.
     *
     * @var array<string, string>  خروج ⇒ keyframe ورودی که برعکس پخش می‌شود
     */
    public const EXIT = [
        'fadeOut' => 'fadeIn', 'fadeOutDown' => 'fadeInUp', 'fadeOutLeft' => 'fadeInLeft', 'fadeOutRight' => 'fadeInRight', 'fadeOutUp' => 'fadeInDown',
        'zoomOut' => 'zoomIn', 'zoomOutDown' => 'zoomInUp', 'zoomOutLeft' => 'zoomInLeft', 'zoomOutRight' => 'zoomInRight', 'zoomOutUp' => 'zoomInDown',
        'bounceOut' => 'bounceIn', 'bounceOutDown' => 'bounceInUp', 'bounceOutLeft' => 'bounceInLeft', 'bounceOutRight' => 'bounceInRight', 'bounceOutUp' => 'bounceInDown',
        'slideOutDown' => 'slideInUp', 'slideOutLeft' => 'slideInLeft', 'slideOutRight' => 'slideInRight', 'slideOutUp' => 'slideInDown',
        'rotateOut' => 'rotateIn', 'rotateOutDownLeft' => 'rotateInUpLeft', 'rotateOutDownRight' => 'rotateInUpRight', 'rotateOutUpLeft' => 'rotateInDownLeft', 'rotateOutUpRight' => 'rotateInDownRight',
        'lightSpeedOut' => 'lightSpeedIn',
        'rollOut' => 'rollIn',
    ];

    /**
     * برچسب‌های فارسی دراپ‌داون «ورود»/«خروج» پنل (partials/widget-settings/off-canvas)، گروه‌به‌گروه به ترتیب المنتور.
     * پنل المنتور کاربر این نام‌ها را انگلیسی نشان می‌داد؛ پنل ما کاملاً فارسی است. چپ/راست فیزیکی.
     *
     * @return array<string, array<string, string>>  عنوان گروه ⇒ [کلید ⇒ برچسب]
     */
    public static function entranceOptions(): array
    {
        return [
            'محو شدن' => ['fadeIn' => 'ظاهر شدن', 'fadeInDown' => 'ظاهر شدن از بالا', 'fadeInLeft' => 'ظاهر شدن از چپ', 'fadeInRight' => 'ظاهر شدن از راست', 'fadeInUp' => 'ظاهر شدن از پایین'],
            'بزرگ‌نمایی' => ['zoomIn' => 'بزرگ شدن', 'zoomInDown' => 'بزرگ شدن از بالا', 'zoomInLeft' => 'بزرگ شدن از چپ', 'zoomInRight' => 'بزرگ شدن از راست', 'zoomInUp' => 'بزرگ شدن از پایین'],
            'پرشی' => ['bounceIn' => 'پرش', 'bounceInDown' => 'پرش از بالا', 'bounceInLeft' => 'پرش از چپ', 'bounceInRight' => 'پرش از راست', 'bounceInUp' => 'پرش از پایین'],
            'لغزشی' => ['slideInDown' => 'لغزش از بالا', 'slideInLeft' => 'لغزش از چپ', 'slideInRight' => 'لغزش از راست', 'slideInUp' => 'لغزش از پایین'],
            'چرخشی' => ['rotateIn' => 'چرخش', 'rotateInDownLeft' => 'چرخش از پایین چپ', 'rotateInDownRight' => 'چرخش از پایین راست', 'rotateInUpLeft' => 'چرخش از بالا چپ', 'rotateInUpRight' => 'چرخش از بالا راست'],
            'جلب توجه' => ['bounce' => 'جهش', 'flash' => 'چشمک', 'pulse' => 'تپش', 'rubberBand' => 'کش آمدن', 'shake' => 'لرزش', 'headShake' => 'تکان سر', 'swing' => 'تاب خوردن', 'tada' => 'تادا', 'wobble' => 'لق زدن', 'jello' => 'ژله‌ای'],
            'سرعت نور' => ['lightSpeedIn' => 'سرعت نور'],
            'ویژه' => ['rollIn' => 'غلتیدن'],
        ];
    }

    /**
     * همان برای «خروج» (کلیدها = EXIT).
     *
     * @return array<string, array<string, string>>
     */
    public static function exitOptions(): array
    {
        return [
            'محو شدن' => ['fadeOut' => 'محو شدن', 'fadeOutDown' => 'محو شدن به پایین', 'fadeOutLeft' => 'محو شدن به چپ', 'fadeOutRight' => 'محو شدن به راست', 'fadeOutUp' => 'محو شدن به بالا'],
            'کوچک‌نمایی' => ['zoomOut' => 'کوچک شدن', 'zoomOutDown' => 'کوچک شدن به پایین', 'zoomOutLeft' => 'کوچک شدن به چپ', 'zoomOutRight' => 'کوچک شدن به راست', 'zoomOutUp' => 'کوچک شدن به بالا'],
            'پرشی' => ['bounceOut' => 'پرش', 'bounceOutDown' => 'پرش به پایین', 'bounceOutLeft' => 'پرش به چپ', 'bounceOutRight' => 'پرش به راست', 'bounceOutUp' => 'پرش به بالا'],
            'لغزشی' => ['slideOutDown' => 'لغزش به پایین', 'slideOutLeft' => 'لغزش به چپ', 'slideOutRight' => 'لغزش به راست', 'slideOutUp' => 'لغزش به بالا'],
            'چرخشی' => ['rotateOut' => 'چرخش', 'rotateOutDownLeft' => 'چرخش به پایین چپ', 'rotateOutDownRight' => 'چرخش به پایین راست', 'rotateOutUpLeft' => 'چرخش به بالا چپ', 'rotateOutUpRight' => 'چرخش به بالا راست'],
            'سرعت نور' => ['lightSpeedOut' => 'سرعت نور'],
            'ویژه' => ['rollOut' => 'غلتیدن'],
        ];
    }

    /** «مدت زمان انیمیشن» پیش‌فرض المنتور: ۱.۵ ثانیه (میلی‌ثانیه). */
    public const DEFAULT_DURATION = 1500;

    /**
     * «مدت زمان انیمیشن» ({value, unit: s|ms} یا عدد ثانیه) ⇒ میلی‌ثانیه (۰ تا ۱۰ ثانیه)؛ خالی ⇒ null (ارث/پیش‌فرض).
     *
     * @param  mixed  $v
     */
    public static function seconds($v): ?int
    {
        $unit = 's';
        if (is_array($v)) {
            $unit = ($v['unit'] ?? 's') === 'ms' ? 'ms' : 's';
            $v = $v['value'] ?? null;
        }
        if ($v === '' || $v === null || ! is_numeric($v)) {
            return null;
        }
        $ms = $unit === 'ms' ? (float) $v : (float) $v * 1000;

        return (int) round(max(0, min(10000, $ms)));
    }

    /**
     * «Off-Canvas Name» = نامی که لینک ‎#نام‎ پنل را با آن باز/بسته می‌کند: فقط حرف/عدد لاتین، خط تیره و زیرخط؛
     * خالی ⇒ offcanvas-{شناسه‌ی ویجت}.
     *
     * @param  mixed  $raw
     */
    public static function name($raw, string $wid): string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($raw ?? '')) ?? '';

        return $id !== '' ? $id : 'offcanvas-' . (preg_replace('/[^A-Za-z0-9_-]/', '', $wid) ?: 'w');
    }

    /**
     * نام keyframe ورود؛ '' (پیش‌فرض) و 'none' (هیچ) ⇒ 'none' (المنتور: پیش‌فرض بی‌جلوه ظاهر می‌شود).
     *
     * @param  mixed  $v
     */
    public static function entrance($v): string
    {
        $v = is_string($v) ? $v : '';
        foreach (self::ENTRANCE as $list) {
            if (in_array($v, $list, true)) {
                return 'pb-oc-' . $v;
            }
        }

        return 'none';
    }

    /**
     * نام keyframe خروج (که برعکس پخش می‌شود)؛ '' (پیش‌فرض) ⇒ برعکسِ همان ورود، 'none' (هیچ) ⇒ بی‌جلوه.
     *
     * @param  mixed  $exit
     * @param  string  $entranceKeyframe  خروجی entrance() همان نقطه‌ی شکست
     */
    public static function exit($exit, string $entranceKeyframe): string
    {
        $exit = is_string($exit) ? $exit : '';
        if ($exit === '') {
            return $entranceKeyframe;
        }

        return isset(self::EXIT[$exit]) ? 'pb-oc-' . self::EXIT[$exit] : 'none';
    }

    /**
     * جای کادر با margin خودکار (مستقل از جهت متن): راست ⇒ چسبیده به راست، وسط ⇒ دو طرف auto؛ همین برای عمودی.
     */
    public static function margin(string $h, string $v): string
    {
        $top = $v === 'top' ? '0' : 'auto';
        $bottom = $v === 'bottom' ? '0' : 'auto';
        $right = $h === 'right' ? '0' : 'auto';
        $left = $h === 'left' ? '0' : 'auto';

        return 'margin:' . $top . ' ' . $right . ' ' . $bottom . ' ' . $left;
    }

    /**
     * «پوشش» (تب استایل): لایه‌ی روی صفحه پشت پنل — کلاسیک (رنگ + تصویر) یا گرادیان. پوشش خاموش ⇒ شفاف (کلیک بیرون
     * همچنان می‌بندد، مگر «جلوگیری از بسته شدن روی روکش»).
     *
     * @param  array<string, mixed>  $s  content.ocStyle
     * @return list<string>  declarations
     */
    public static function overlayCss(array $s): array
    {
        if (($s['overlay'] ?? true) === false) {
            return ['background:transparent'];
        }
        $type = ($s['overlayType'] ?? 'classic') === 'gradient' ? 'gradient' : 'classic';
        if ($type === 'gradient') {
            $g = is_array($s['overlayGradient'] ?? null) ? $s['overlayGradient'] : [];
            $c1 = NestedWidgets::color($g['color'] ?? null) ?? 'rgba(0,0,0,0.6)';
            $c2 = NestedWidgets::color($g['color2'] ?? null) ?? 'rgba(0,0,0,0.2)';
            $l1 = is_numeric($g['location'] ?? null) ? max(0, min(100, (float) $g['location'])) : 0;
            $l2 = is_numeric($g['location2'] ?? null) ? max(0, min(100, (float) $g['location2'])) : 100;
            $stops = $c1 . ' ' . $l1 . '%,' . $c2 . ' ' . $l2 . '%';

            return [($g['type'] ?? 'linear') === 'radial'
                ? 'background:radial-gradient(circle,' . $stops . ')'
                : 'background:linear-gradient(' . (is_numeric($g['angle'] ?? null) ? (float) $g['angle'] : 180) . 'deg,' . $stops . ')'];
        }
        // کلید غایب ⇒ پیش‌فرض المنتور (۵۰٪ سیاه)؛ رنگ خالیِ انتخاب کاربر ⇒ بی‌رنگ (فقط تصویر)
        $color = array_key_exists('overlayColor', $s) ? (NestedWidgets::color($s['overlayColor']) ?? 'transparent') : 'rgba(0,0,0,0.5)';
        $out = ['background-color:' . $color];
        $img = is_array($s['overlayImage'] ?? null) ? $s['overlayImage'] : [];

        return array_merge($out, self::imageCss($img, (string) ($img['src'] ?? '')));
    }

    /**
     * «تصویر» پوشش در تبلت/موبایل (ریسپانسیو مثل المنتور: overlayImage.src_tablet / src_mobile؛ خالی ⇒ تصویر نقطه‌ی
     * بزرگ‌تر می‌ماند). فقط وقتی پوشش روشن و کلاسیک است.
     *
     * @param  array<string, mixed>  $s  content.ocStyle
     * @param  string  $suffix  '_tablet' | '_mobile'
     * @return list<string>
     */
    public static function overlayImageCss(array $s, string $suffix): array
    {
        if (($s['overlay'] ?? true) === false || ($s['overlayType'] ?? 'classic') === 'gradient') {
            return [];
        }
        $img = is_array($s['overlayImage'] ?? null) ? $s['overlayImage'] : [];

        return self::imageCss($img, (string) ($img['src' . $suffix] ?? ''));
    }

    /**
     * «پیش زمینه»ی تب استایل (خودِ پنل): نوع پس‌زمینه (کلاسیک = رنگ + تصویر، یا گرادیان)، نوع/عرض/رنگ حاشیه، حاشیه
     * گرد و سایه جعبه — همان داده‌ی widget.style که آکاردئون‌های مشترک «پس‌زمینه»/«حاشیه» هم نشان می‌دهند. عرض حاشیه
     * و حاشیه گرد ریسپانسیو‌اند (width/radius + _tablet/_mobile، مثل المنتور).
     *
     * @param  array<string, mixed>  $style  widget.style
     * @return array{0: list<string>, 1: list<string>, 2: list<string>}  دسکتاپ، تبلت، موبایل
     */
    public static function panelCss(array $style): array
    {
        $out = [[], [], []];
        $bg = is_array($style['background'] ?? null) ? $style['background'] : [];
        if (($bg['type'] ?? null) === 'classic') {
            // کلاسیکِ المنتور = رنگ + تصویر با هم
            if (($c = NestedWidgets::color($bg['color'] ?? null)) !== null) {
                $out[0][] = 'background-color:' . $c;
            }
            $img = is_array($bg['image'] ?? null) ? $bg['image'] : [];
            $out[0] = array_merge($out[0], self::imageCss($img, (string) ($img['src'] ?? '')));
        } elseif (($css = Popup::backgroundCss($bg)) !== '') {
            $out[0][] = $css;
        }

        $b = is_array($style['border'] ?? null) ? $style['border'] : [];
        $type = (string) ($b['type'] ?? 'none');
        if ($type === 'hidden') {
            $out[0][] = 'border-style:none';
        } elseif (in_array($type, ['solid', 'double', 'dotted', 'dashed', 'groove', 'ridge'], true)) {
            $out[0][] = 'border-style:' . $type;
            $out[0][] = 'border-color:' . (NestedWidgets::color($b['color'] ?? null) ?? '#e5e7eb');
            foreach (['', '_tablet', '_mobile'] as $i => $sx) {
                if (($w = self::sides($b['width' . $sx] ?? null, ['top', 'right', 'bottom', 'left'], ['px', 'em', 'rem', 'vw'])) !== null) {
                    $out[$i][] = 'border-width:' . $w;
                }
            }
        }
        foreach (['', '_tablet', '_mobile'] as $i => $sx) {
            if (($r = self::sides($b['radius' . $sx] ?? null, ['tl', 'tr', 'br', 'bl'], ['px', '%', 'em', 'rem'])) !== null) {
                $out[$i][] = 'border-radius:' . $r;
            }
        }

        [, , $shadow] = Popup::borderCss(['shadow' => $style['shadow'] ?? []]);
        if ($shadow !== '') {
            $out[0][] = $shadow;
        }

        return $out;
    }

    /**
     * چهار مقدار یک فیلد ابعادی ({top,right,bottom,left|tl,tr,br,bl, unit}) ⇒ «a b c d»؛ هیچ مقدار عددی ⇒ null
     * (تنظیم‌نشده: نقطه‌ی بزرگ‌تر یا CSS پایه می‌ماند). خانه‌ی خالیِ کنار خانه‌ی پر = ۰ (مثل المنتور).
     *
     * @param  mixed  $v
     * @param  list<string>  $keys
     * @param  list<string>  $units
     */
    private static function sides($v, array $keys, array $units): ?string
    {
        if (! is_array($v) || ! array_filter($keys, fn ($k) => is_numeric($v[$k] ?? null))) {
            return null;
        }
        $u = in_array($v['unit'] ?? 'px', $units, true) ? (string) ($v['unit'] ?? 'px') : 'px';

        return implode(' ', array_map(fn ($k) => (is_numeric($v[$k] ?? null) ? (float) $v[$k] : 0) . $u, $keys));
    }

    /**
     * تصویر پس‌زمینه + موقعیت/اندازه/تکرار (داخل <style> می‌نشیند ⇒ نویسه‌های شکننده‌ی آدرس حذف می‌شوند).
     *
     * @param  array<string, mixed>  $img
     * @return list<string>
     */
    private static function imageCss(array $img, string $src): array
    {
        if ($src === '') {
            return [];
        }
        $safe = fn ($v, $d) => preg_match('/^[a-z0-9 %.-]+$/i', (string) ($v ?? '')) ? (string) $v : $d;
        $src = str_replace(['\\', "'", '"', '<', '>', "\n", "\r"], '', $src);

        return ["background-image:url('" . $src . "')",
            'background-position:' . $safe($img['position'] ?? null, 'center center'),
            'background-size:' . $safe($img['size'] ?? null, 'cover'),
            'background-repeat:' . $safe($img['repeat'] ?? null, 'no-repeat')];
    }

    /**
     * CSS پایه — فقط اولین پنل کناری هر درخواست (+ همان CSS/JS پاپ‌آپ، که خودش یک بار است).
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        $popup = Popup::assets();
        if ($attrs->get('pb_offcanvas_assets')) {
            return $popup;
        }
        $attrs->set('pb_offcanvas_assets', true);

        return $popup . '<link rel="stylesheet" href="' . e(\App\Support\BuilderRuntime::asset('css/artmentor/off-canvas.css')) . '">';
    }
}
