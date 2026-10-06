<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «فرم جستجوی سربرگ» — منبع واحد رندر فرم جستجوی المان «جستجو»ی سربرگ‌ساز،
 * به‌علاوه‌ی جزء «فرم جستجوی سربرگ» در «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده‌ها:
 *   - المان «جستجو»: bs_render_topbar_element() در app/helpers.php
 *     (آینه‌ی JS: bsHeaderSearchDeferred() در
 *     resources/themes/bootstrap-classic/views/frontend/partials/_header_search_assets.blade.php)
 *   - فرم جستجوی منوی موبایل (بوم خاموش #bsMobileMenu) در header.blade.php تم
 *
 * تأخیر رندر — تصمیم کاربر (۲۰۲۶-۱۰-۰۶): **فقط فرم‌های مخفی** (فرم داخل
 * کشویی المان «جستجو» و فرم داخل منوی موبایل) تا اولین تعامل یا باز شدن
 * کشویی/بوم خاموش داخل <template class="bs-hs-tpl"> می‌مونن. فرم‌های
 * همیشه-دیده‌شده (المان «جستجو» در حالت فرم، و فرم نوار ناوبری پیش‌فرض)
 * عمداً تأخیر نمی‌گیرن: جای خالیِ یک input کاربردی تا اولین تعامل، تجربه‌ی
 * بدی‌ه و لمسِ همون جای خالی فرم رو می‌سازه ولی فوکوسش نمی‌کنه.
 */
class HeaderSearchForm
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ فرم جستجوی سربرگ».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_header_search_form', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * فرم جستجوی المان «جستجو» (markup بدون تغییر نسبت به قبل).
     *
     * @param  array<string, mixed>  $item  آیتم المان سربرگ‌ساز
     */
    public static function elementForm(array $item): string
    {
        $title = trim((string) ($item['searchTitle'] ?? '')) ?: 'جستجو...';

        return '<form action="' . e(route('search')) . '" method="GET" class="bsc-el-search-box d-flex align-items-center gap-1" role="search">'
            . '<span class="bsc-el-search-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span>'
            . '<input type="search" name="q" class="form-control form-control-sm bsc-el-search-input" placeholder="' . e($title) . '"></form>';
    }

    /**
     * یک فرم «مخفی» (داخل کشویی/بوم خاموش): وقتی تأخیر روشنه داخل template.
     *
     * @param  string  $formHtml  HTML کامل فرم
     */
    public static function hidden(string $formHtml): string
    {
        return self::delayEnabled() ? '<template class="bs-hs-tpl">' . $formHtml . '</template>' : $formHtml;
    }
}
