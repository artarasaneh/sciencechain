<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «مگامنو» — منبع واحد رندر PHP برای هر آیتم سطح ۱ منو که در «فهرست‌ها»ی
 * کاستومایزر سوییچ «مگامنو» را روشن دارد (`mega: true`, `mega_columns: 2..6`).
 *
 * ساختار داده (همون ۳ سطح موجود منو، بدون مدل جدید):
 *   سطح ۱ = آیتم مگامنو (دکمه‌ی باز کردن پنل)
 *   سطح ۲ = عنوان هر ستون (پررنگ؛ اگر URL دارد لینک است، وگرنه فقط متن)
 *   سطح ۳ = لینک‌های زیر هر ستون
 *
 * مصرف‌کننده‌ها (هر دو مسیر رندر منوی قالب bootstrap-classic):
 *   - نوار ناوبری پیش‌فرض: resources/themes/bootstrap-classic/views/components/theme/header.blade.php
 *   - المان «منو» در نوارهای سربرگ/پاورقی: bs_render_topbar_element() در app/helpers.php
 * آینه‌ی JS (فقط برای پیش‌نمایش زنده‌ی المان‌های نوار): bsMegaRenderItem() در
 * resources/themes/bootstrap-classic/views/frontend/partials/_mega_menu_assets.blade.php
 * — خروجی این دو باید همیشه یکسان بمونه.
 *
 * «تأخیر رندر» (سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ مگامنو): وقتی روشن است،
 * محتوای پنل به‌جای DOM زنده داخل یک <template> قرار می‌گیرد و فقط با اولین
 * تعامل کاربر (یا باز شدن خودِ پنل) ساخته می‌شود — جزئیات در همون partial.
 */
class MegaMenu
{
    public const COLUMNS_MIN = 2;
    public const COLUMNS_MAX = 6;

    /**
     * آیا این آیتم باید به‌صورت مگامنو رندر شود؟ بدون زیرمنو، پنلی برای نمایش
     * وجود ندارد — همون لینک ساده رندر می‌شود.
     *
     * @param  array<string, mixed>  $item
     */
    public static function isMega(array $item): bool
    {
        return ($item['mega'] ?? false) === true && ! empty($item['children']);
    }

    /**
     * تعداد ستون پنل، محدود به بازه‌ی مجاز.
     *
     * @param  array<string, mixed>  $item
     */
    public static function columns(array $item): int
    {
        return max(self::COLUMNS_MIN, min(self::COLUMNS_MAX, (int) ($item['mega_columns'] ?? self::COLUMNS_MIN)));
    }

    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ مگامنو».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_mega_menu', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * <li> کامل یک آیتم مگامنو برای ناوبری دسکتاپ (Bootstrap dropdown با کلیک).
     * `data-bs-display="static"` تا Popper موقعیت پنل را با transform به‌هم
     * نریزد — پنل با CSS به عرض کانتینر سایت چیده می‌شود (absolute نسبت به
     * خودِ کانتینر/نوار، نه کلاس `.container` روی پنل — چون حالت «تمام عرض»
     * طرح‌بندی با `!important` پدینگ هر `.container` را صفر می‌کند).
     *
     * @param  array<string, mixed>  $item
     */
    public static function renderNavItem(array $item): string
    {
        $inner = self::panelInner($item);
        $body = self::delayEnabled()
            ? '<template class="bs-mega-tpl">' . $inner . '</template>'
            : $inner;

        return '<li class="nav-item dropdown bs-mega">'
            . '<a href="' . e($item['url'] ?? '#') . '"' . bs_menu_link_attrs($item, 'nav-link dropdown-toggle') . ' role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">'
            . bs_menu_label_html($item) . '</a>'
            . '<div class="dropdown-menu bs-mega-menu">' . $body . '</div>'
            . '</li>';
    }

    /**
     * گرید ستون‌ها (محتوای داخل پنل).
     *
     * @param  array<string, mixed>  $item
     */
    public static function panelInner(array $item): string
    {
        $html = '<div class="bs-mega-grid" style="--bs-mega-cols:' . self::columns($item) . '">';
        foreach ($item['children'] ?? [] as $col) {
            $html .= '<div class="bs-mega-col">' . self::columnTitle($col);
            if (! empty($col['children'])) {
                $html .= '<ul class="bs-mega-links list-unstyled mb-0">';
                foreach ($col['children'] as $link) {
                    $html .= '<li><a href="' . e($link['url'] ?? '#') . '"' . bs_menu_link_attrs($link, 'dropdown-item bs-mega-link') . '>' . e($link['label'] ?? '') . '</a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }

        return $html . '</div>';
    }

    /**
     * فهرست تودرتوی موبایل (بوم خاموش) برای زیرمنوهای یک آیتم مگامنو — روی
     * صفحه‌ی گوشی پنل چندستونه معنی نداره، پس همون ۳ سطح به‌صورت لیست
     * تودرتو نمایش داده می‌شه (عنوان ستون + لینک‌هاش).
     *
     * @param  array<string, mixed>  $item
     */
    public static function renderMobileChildren(array $item): string
    {
        $html = '<ul class="list-unstyled ps-3 bs-mm-mega">';
        foreach ($item['children'] ?? [] as $col) {
            $colUrl = $col['url'] ?? null;
            $html .= $colUrl !== null && $colUrl !== ''
                ? '<li><a href="' . e($colUrl) . '"' . bs_menu_link_attrs($col, 'd-block py-1 text-decoration-none fw-semibold bs-mm-sub') . '>' . e($col['label'] ?? '') . '</a>'
                : '<li><span class="d-block py-1 fw-semibold bs-mm-sub">' . e($col['label'] ?? '') . '</span>';
            if (! empty($col['children'])) {
                $html .= '<ul class="list-unstyled ps-3">';
                foreach ($col['children'] as $link) {
                    $html .= '<li><a href="' . e($link['url'] ?? '#') . '"' . bs_menu_link_attrs($link, 'd-block py-1 text-decoration-none bs-mm-sub') . '>' . e($link['label'] ?? '') . '</a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</li>';
        }

        return $html . '</ul>';
    }

    /**
     * عنوان ستون: لینک اگر URL دارد، وگرنه فقط متن (هر دو پررنگ).
     *
     * @param  array<string, mixed>  $col
     */
    private static function columnTitle(array $col): string
    {
        $label = e($col['label'] ?? '');
        $url = $col['url'] ?? null;

        return $url !== null && $url !== ''
            ? '<a href="' . e($url) . '"' . bs_menu_link_attrs($col, 'bs-mega-title') . '>' . $label . '</a>'
            : '<span class="bs-mega-title">' . $label . '</span>';
    }
}
