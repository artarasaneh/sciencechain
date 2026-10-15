<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * «عمومی ‹ صفحه خطا ۴۰۴» ‹ «برگه ۴۰۴» — یک برگه‌ی دلخواه (ساده یا آرت‌منتوری، پیش‌نویس یا منتشرشده)
 * که هر آدرس اشتباه/لینک شکسته به‌جای ۴۰۴ پیش‌فرض قالب نشانش می‌دهد (کد پاسخ همچنان ۴۰۴).
 *
 * نقشه‌ی فایل‌ها: پنل `resources/views/admin/themes/bootstrap-customizer/page-404.blade.php`؛ ذخیره
 * `page404Defaults()/page404Rules()/applyPage404Settings()` در BootstrapCustomizerController؛ رندر
 * `resources/themes/bootstrap-classic/views/errors/404.blade.php`؛ بستن آدرس مستقیم برگه در
 * Front\PageController؛ حذف از نقشه‌ی سایت در Front\SitemapController؛ برگه‌ی پیش‌فرض با migration
 * `2026_10_15_000001_create_default_404_page`.
 */
class Page404
{
    /** کلید Setting؛ مقدار '' (پیش‌فرض قالب) یا `page:{id}`. */
    public const SETTING = 'bootstrap_theme_page_404_page';

    /** پارامتر پیش‌نمایش زنده‌ی آیفریم پنل (فقط برای ادمین). */
    public const PREVIEW_PARAM = 'bsc_404_page';

    /**
     * شناسه‌ی برگه‌ی ۴۰۴ ذخیره‌شده؛ null یعنی «پیش‌فرض قالب».
     */
    public static function selectedId(): ?int
    {
        return self::parse((string) Setting::get(self::SETTING, ''));
    }

    /**
     * شناسه‌ی برگه برای همین درخواست: مقدار ذخیره‌شده، یا (فقط ادمین) مقدار انتخاب‌شده‌ی منتشرنشده‌ی پنل.
     */
    public static function currentId(): ?int
    {
        $request = request();
        if ($request->has(self::PREVIEW_PARAM) && auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            return self::parse((string) $request->query(self::PREVIEW_PARAM, ''));
        }

        return self::selectedId();
    }

    /**
     * آیا این برگه همان برگه‌ی ۴۰۴ ذخیره‌شده است (آدرس مستقیمش باید ۴۰۴ بدهد).
     */
    public static function isSelected(Page $page): bool
    {
        return self::selectedId() === (int) $page->id;
    }

    /**
     * محتوای برگه‌ی ۴۰۴ برای رندر: ['html' => ..., 'builder' => bool]؛ null وقتی برگه‌ای انتخاب نشده،
     * حذف شده یا خالی است (⇒ ۴۰۴ پیش‌فرض قالب).
     */
    public static function content(): ?array
    {
        $id = self::currentId();
        if ($id === null) {
            return null;
        }
        $html = PatternPage::html($id, false);
        if (trim($html) === '') {
            return null;
        }
        $config = module_active('art-mentor') ? Page::whereKey($id)->value('config') : null;
        $config = is_string($config) ? json_decode($config, true) : $config;

        return ['html' => $html, 'builder' => ! empty($config['containers'] ?? null)];
    }

    /**
     * `page:{id}` ⇒ id؛ هر چیز دیگر ⇒ null.
     */
    private static function parse(string $value): ?int
    {
        return preg_match('/^page:(\d+)$/', $value, $m) ? (int) $m[1] : null;
    }
}
