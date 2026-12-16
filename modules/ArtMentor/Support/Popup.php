<?php

namespace Modules\ArtMentor\Support;

/**
 * ویجت «پاپ‌آپ» آرت‌منتور (گام ۵ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹) — پنجره‌ی روی صفحه که با لینک ‎#شناسه‌ی واحد‎،
 * کلاس هم‌نام شناسه یا خودکار (پس از چند ثانیه، پس از درصدی اسکرول، هنگام ترک صفحه) باز می‌شود.
 * فیلدها از پنل ویجت پاپ‌آپ قالب XTRA که کاربر فرستاد (شناسه واحد، حالت نمایش، نمایش پس از مدت زمان/
 * اسکرول، آیکون بستن) + چند رفتار پاپ‌آپ المنتور پرو (ترک صفحه، بستن با کلیک بیرون/Esc، قفل اسکرول)؛
 * رفتار از نو نوشته شده، هیچ کد/CSS از XTRA یا المنتور.
 *
 * شکل داده: ویجت با `children` = یک کانتینر «پنل» (محتوای پاپ‌آپ؛ هر المانی داخلش می‌رود) — همان مدل
 * ویجت‌های تودرتو (NestedWidgets)، پس کانواس/درخت/کشیدن و رها کردن بدون کد تازه کار می‌کنند.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت + کانواس نسخه‌ی ۲: views/widgets/popup.blade.php (از pbRenderWidget)
 *  - CSS/JS سایت: public/css/artmentor/popup.css و public/js/artmentor/popup.js (window.pbPopup)، فقط وقتی
 *    پاپ‌آپی در صفحه هست (assets())
 *  - پیش‌فرض‌ها و شناسه‌ی یکتا در ویرایشگر: Resources/js/widgets/popup.js
 *  - پنل تنظیمات: partials/widget-settings/popup.blade.php (محتوا + استایل)
 *  - کانواس: canvas-frame.js (پاپ‌آپ باز به انتهای <body> می‌رود ⇒ انتخاب/خط راهنما از راه pbPopup.homeOf)
 *  - تب استایل: پس‌زمینه/روکش/حاشیه/جدا کننده‌ی مشترک روی خودِ کادر پاپ‌آپ (RULES.md ۳.۵)، نه wrapper
 */
final class Popup
{
    /**
     * «حالت نمایش؟» — همان پنج گزینه‌ی پنل XTRA که کاربر فرستاد (۲۰۲۶-۱۲-۰۹): '' («انتخاب») = خودکار باز نمی‌شود؛
     * open-* = به محض باز شدن صفحه (DOMContentLoaded)، load-* = به محض کامل لود شدن صفحه (load)؛ *-once = یک بار در هر
     * بازدید از سایت (sessionStorage؛ تصمیم کاربر)، *-always = هر بار. «پس از مدت زمان» و «پس از اسکرول ٪» تریگرهای جدای
     * همیشه‌فعال‌اند (مثل همان پنل)؛ اولین تریگری که برسد باز می‌کند و بقیه در همان بازدید صفحه خاموش می‌شوند.
     */
    public const MODES = ['', 'open-once', 'open-always', 'load-once', 'load-always'];

    /** جایگاه کادر روی صفحه. */
    public const POSITIONS = ['center', 'top', 'bottom', 'right', 'left', 'top-right', 'top-left', 'bottom-right', 'bottom-left'];

    /** انیمیشن ورود. */
    public const ANIMATIONS = ['none', 'fade', 'zoom', 'from-bottom', 'from-top', 'from-right', 'from-left'];

    /** جای دکمه‌ی بستن (داخل/بیرون کادر، گوشه‌ی چپ/راست). */
    public const CLOSE_POSITIONS = ['in-left', 'in-right', 'out-left', 'out-right'];

    public const DEFAULT_CLOSE_ICON = 'fa-solid fa-xmark';

    /**
     * شناسه‌ی واحد پاپ‌آپ (لینک ‎#…‎ و کلاس): فقط حرف/عدد لاتین، خط تیره و زیرخط؛ خالی ⇒ popup-{شناسه‌ی ویجت}.
     *
     * @param  mixed  $raw
     */
    public static function popupId($raw, string $wid): string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($raw ?? '')) ?? '';

        return $id !== '' ? $id : 'popup-' . (preg_replace('/[^A-Za-z0-9_-]/', '', $wid) ?: 'w');
    }

    /**
     * یک مقدار enum امن.
     *
     * @param  mixed  $v
     * @param  list<string>  $allowed
     */
    public static function pick($v, array $allowed, string $default): string
    {
        $v = is_string($v) ? $v : $default;

        return in_array($v, $allowed, true) ? $v : $default;
    }

    /**
     * عدد نامنفی (ثانیه/درصد)؛ خالی یا نامعتبر ⇒ null.
     *
     * @param  mixed  $v
     */
    public static function number($v, float $max = 100000): ?float
    {
        if ($v === '' || $v === null || ! is_numeric($v)) {
            return null;
        }

        return max(0, min($max, (float) $v));
    }

    /**
     * پس‌زمینه‌ی کادر از «پس‌زمینه»ی مشترک تب استایل (widget.style.background): رنگ/گرادیان/تصویر ⇒ declaration؛
     * خالی ⇒ '' (کادر پیش‌فرض سفید از popup.css). ویدیو لایه است (layers()).
     *
     * @param  array<string, mixed>  $bg
     */
    public static function backgroundCss(array $bg): string
    {
        $type = $bg['type'] ?? 'color';
        if ($type === 'gradient' && ! empty($bg['gradient']['stops']) && is_array($bg['gradient']['stops'])) {
            $stops = [];
            foreach ($bg['gradient']['stops'] as $st) {
                $c = NestedWidgets::color($st['color'] ?? null) ?? '#cccccc';
                $stops[] = $c . ' ' . (float) ($st['position'] ?? 0) . '%';
            }
            $g = $bg['gradient'];

            return ($g['type'] ?? 'linear') === 'radial'
                ? 'background:radial-gradient(circle,' . implode(',', $stops) . ')'
                : 'background:linear-gradient(' . (float) ($g['angle'] ?? 135) . 'deg,' . implode(',', $stops) . ')';
        }
        if ($type === 'image' && ! empty($bg['image']['src'])) {
            $img = $bg['image'];
            $safe = fn ($v, $d) => preg_match('/^[a-z0-9 %.-]+$/i', (string) ($v ?? '')) ? (string) $v : $d;

            // داخل <style> می‌نشیند (موجودیت HTML آن‌جا رمزگشایی نمی‌شود) ⇒ فقط نویسه‌های شکننده حذف می‌شوند
            $src = str_replace(['\\', "'", '"', '<', '>', "\n", "\r"], '', (string) $img['src']);

            return "background-image:url('" . $src . "')"
                . ';background-position:' . $safe($img['position'] ?? null, 'center center')
                . ';background-size:' . $safe($img['size'] ?? null, 'cover')
                . ';background-repeat:' . $safe($img['repeat'] ?? null, 'no-repeat');
        }
        $c = NestedWidgets::color($bg['color'] ?? null);

        return $c !== null ? 'background-color:' . $c : '';
    }

    /**
     * «حاشیه»ی مشترک (widget.style.border/shadow) روی کادر: [border، radius، shadow] — هر کدام تنظیم‌نشده ⇒ ''
     * (پیش‌فرض‌ها از popup.css: بدون حاشیه، گوشه‌ی ۱۲px، سایه‌ی نرم). گوشه‌ی عددی (حتی ۰) و سایه‌ی خاموش‌شده
     * (enabled=false) خودشان اثر دارند ⇒ کاربر می‌تواند گوشه‌ی تیز و کادر بی‌سایه بسازد. ویجت تازه این ظاهر پیش‌فرض را
     * از همان اول در داده دارد (js/widgets/popup.js ‹ boxStyleDefaults) تا پنل همان را نشان دهد که روی صفحه است.
     *
     * @param  array<string, mixed>  $style
     * @return array{0: string, 1: string, 2: string}
     */
    public static function borderCss(array $style): array
    {
        $b = is_array($style['border'] ?? null) ? $style['border'] : [];
        $border = '';
        $type = $b['type'] ?? 'none';
        if (is_string($type) && $type !== 'none' && preg_match('/^[a-z]+$/', $type)) {
            $w = is_array($b['width'] ?? null) ? $b['width'] : [];
            $border = 'border-style:' . $type . ';border-color:' . (NestedWidgets::color($b['color'] ?? null) ?? '#e5e7eb')
                . ';border-width:' . (float) ($w['top'] ?? 0) . 'px ' . (float) ($w['right'] ?? 0) . 'px '
                . (float) ($w['bottom'] ?? 0) . 'px ' . (float) ($w['left'] ?? 0) . 'px';
        }
        $radius = '';
        $r = is_array($b['radius'] ?? null) ? $b['radius'] : [];
        $set = array_filter(['tl', 'tr', 'br', 'bl'], fn ($k) => is_numeric($r[$k] ?? null));
        $vals = array_map(fn ($k) => (float) (is_numeric($r[$k] ?? null) ? $r[$k] : 0), ['tl', 'tr', 'br', 'bl']);
        if ($set !== []) {
            $u = in_array($r['unit'] ?? 'px', ['px', '%', 'em', 'rem'], true) ? ($r['unit'] ?? 'px') : 'px';
            $radius = 'border-radius:' . implode(' ', array_map(fn ($v) => $v . $u, $vals));
        }
        $shadow = '';
        $sh = is_array($style['shadow'] ?? null) ? $style['shadow'] : [];
        if (! empty($sh['enabled'])) {
            $n = fn ($k, $d) => is_numeric($sh[$k] ?? null) ? (float) $sh[$k] : $d;
            $shadow = 'box-shadow:' . (! empty($sh['inset']) ? 'inset ' : '') . $n('x', 0) . 'px ' . $n('y', 4) . 'px '
                . $n('blur', 16) . 'px ' . $n('spread', 0) . 'px ' . (NestedWidgets::color($sh['color'] ?? null) ?? 'rgba(0,0,0,0.1)');
        } elseif (array_key_exists('enabled', $sh)) {
            $shadow = 'box-shadow:none';
        }

        return [$border, $radius, $shadow];
    }

    /**
     * لایه‌های پشت محتوای کادر: ویدیوی پس‌زمینه، «روکش پس‌زمینه» و «جدا کننده» (تب استایل) — داخل یک قاب با
     * overflow:hidden و گوشه‌ی کادر، تا دکمه‌ی بستنِ «بیرون کادر» بریده نشود.
     *
     * @param  array<string, mixed>  $widget
     */
    public static function layers(array $widget): string
    {
        $style = is_array($widget['style'] ?? null) ? $widget['style'] : [];
        $bg = is_array($style['background'] ?? null) ? $style['background'] : [];
        $html = '';
        if (($bg['type'] ?? '') === 'video' && ! empty($bg['video']['url'])) {
            $html .= '<video autoplay muted loop playsinline poster="' . e((string) ($bg['video']['fallbackImage'] ?? '')) . '"'
                . ' style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover">'
                . '<source src="' . e((string) $bg['video']['url']) . '" type="video/mp4"></video>';
        }
        $overlay = function_exists('pbOverlayStyle') ? pbOverlayStyle(is_array($style['overlay'] ?? null) ? $style['overlay'] : []) : '';
        if ($overlay !== '') {
            $html .= '<div class="pb-popup__overlay" style="position:absolute;inset:0;' . $overlay . '"></div>';
        }
        if (function_exists('pbShapeDividers')) {
            $html .= pbShapeDividers($widget);
        }

        return $html === '' ? '' : '<div class="pb-popup__layers" aria-hidden="true">' . $html . '</div>';
    }

    /**
     * CSS/JS پایه — فقط اولین پاپ‌آپ هر درخواست (کانواس هر بخش را جدا رندر می‌کند؛ اسکریپت تکراری خودش را
     * کنار می‌گذارد).
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_popup_assets')) {
            return '';
        }
        $attrs->set('pb_popup_assets', true);

        return '<link rel="stylesheet" href="' . e(\App\Support\BuilderRuntime::asset('css/artmentor/popup.css')) . '">'
             . '<script src="' . e(\App\Support\BuilderRuntime::asset('js/artmentor/popup.js')) . '" defer></script>';
    }
}
