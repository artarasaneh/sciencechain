<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * «قالب تک‌محصول (آرت‌منتور)» — ۲۰۲۶-۱۲-۰۸. هم‌ارز App\Support\BlogSingleSettings::templatePageId() برای
 * صفحه‌ی محصول: با انتخاب یک برگه‌ی آرت‌منتوری در «فروشگاه ‹ تنظیمات برای هر نوشته»، همه‌ی محصولات با همان
 * برگه نمایش داده می‌شوند و ویجت‌های محصول (تصاویر، قیمت، افزودن به سبد، ...) مقدار محصول جاری را می‌گیرند.
 *
 * فهرست فایل‌ها: modules/ArtMentor/Support/ProductTemplate.php (بالای کلاس).
 */
class ShopTemplateSettings
{
    /** کلید تنظیم (کاستومایزر). مقدار: '' | 'page:N' */
    public const SINGLE_KEY = 'bootstrap_theme_shop_single_template';

    /** پارامتر پیش‌نمایش زنده‌ی کاستومایزر (فقط مدیر). */
    public const SINGLE_PREVIEW_PARAM = 'bs_pv_product_tpl';

    /**
     * شناسه‌ی برگه‌ی «قالب تک‌محصول» (null = قالب پیش‌فرض تم).
     *
     * @param  bool  $withPreview  پیش‌نمایش زنده‌ی کاستومایزر را هم ببیند (فقط برای مدیر)
     * @return int|null
     */
    public static function singleTemplatePageId(bool $withPreview = true): ?int
    {
        $v = (string) Setting::get(self::SINGLE_KEY, '');
        $req = request();
        if ($withPreview && $req->has(self::SINGLE_PREVIEW_PARAM) && auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            $v = (string) $req->query(self::SINGLE_PREVIEW_PARAM, '');
        }

        return preg_match('/^page:(\d+)$/', $v, $m) ? (int) $m[1] : null;
    }

    /**
     * برگه‌ی «قالب تک‌محصول» — فقط وقتی آرت‌منتور فعال است و برگه واقعاً محتوای آرت‌منتوری دارد.
     *
     * @return Page|null
     */
    public static function singleTemplatePage(): ?Page
    {
        $id = self::singleTemplatePageId();
        if ($id === null || ! module_active('art-mentor') || ! view()->exists('artmentor::single-product')) {
            return null;
        }
        $page = Page::find($id);

        return ($page && ! empty($page->config['containers'])) ? $page : null;
    }

    /**
     * آیا این برگه «قالب تک‌محصول» ذخیره‌شده است (بدون پیش‌نمایش کاستومایزر)؟
     *
     * @param  Page  $page
     * @return bool
     */
    public static function isSingleTemplate(Page $page): bool
    {
        return self::singleTemplatePageId(false) === (int) $page->id;
    }
}
