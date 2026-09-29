<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Aggregator\Http\Controllers\Front\PublicCatalogController;

/**
 * فاز ۰۸ — نقطه‌ی تصمیم‌گیری homepage بر اساس وضعیت فعال‌سازی ماژول‌ها.
 * این یک استثنای عمدی و یک‌بار مصرف در الگوی isolation ماژول‌هاست (طبق
 * یادداشت اسپک فاز ۰۸) — چون «کدام ماژول در صفحه اصلی رندر شود» ذاتاً یک
 * تصمیم cross-module/core است و نمی‌تواند درست داخل ServiceProvider ایزوله‌ی
 * هیچ‌کدام از دو ماژول زندگی کند. این کلاس فقط تصمیم می‌گیرد و رندر واقعی
 * را به کنترلر خود همان ماژول واگذار می‌کند — منطق رندر هیچ‌کدام را
 * بازنویسی نمی‌کند.
 *
 * اولویت (طبق تصمیم صاحب سایت، هاردکد — بدون UI تنظیمات دستی):
 * ۱. Shop فعال          → HomeController::index() (بدون تغییر)
 * ۲. Shop غیرفعال، Aggregator فعال → PublicCatalogController::homepage()
 * ۳. هیچ‌کدام فعال نیست  → resources/views/homepage-fallback.blade.php
 */
class HomepageResolver extends Controller
{
    /**
     * رندر صفحه اصلی. اگر در «تنظیمات صفحه خانه» کاستومایزر یک برگه‌ی
     * ساخته‌شده با آرت‌منتور انتخاب شده باشد، آن را نمایش می‌دهد؛ وگرنه
     * همان منطق قبلی (Shop / Aggregator / fallback) بدون تغییر اجرا می‌شود.
     *
     * @param  Request  $request
     * @return View
     */
    public function render(Request $request): View
    {
        $builderPage = $this->resolveBuilderFrontPage();
        if ($builderPage !== null) {
            return view('artmentor::render', ['page' => $builderPage]);
        }

        if (module_active('shop')) {
            return app(HomeController::class)->index();
        }

        if (module_active('aggregator')) {
            return app(PublicCatalogController::class)->homepage($request);
        }

        // ─── جایگزین موقت — طبق فاز ۰۸، بخش C ────────────────────────────
        // صاحب سایت بعداً یک طرح واقعی «صفحه شرکتی» می‌دهد؛ تعویض آن فقط با
        // جایگزین کردن محتوای همین یک فایل انجام می‌شود — بدون هیچ تغییری
        // در این resolver، routing، یا شاخه‌های Shop/Aggregator بالا.
        return view('homepage-fallback');
    }

    /**
     * برگه‌ی آرت‌منتوریِ انتخاب‌شده به‌عنوان صفحه اصلی را برمی‌گرداند.
     * فقط وقتی معتبر است که: نمایش = برگه‌ی ایستا، مقدار به شکل `page:ID`،
     * برگه منتشر شده و دارای چیدمان builder باشد، و ماژول art-mentor فعال.
     *
     * @return Page|null
     */
    private function resolveBuilderFrontPage(): ?Page
    {
        if (Setting::get('bootstrap_theme_home_display', 'static-page') !== 'static-page') {
            return null;
        }

        $value = (string) Setting::get('bootstrap_theme_home_front_page', '');
        if (! preg_match('/^page:(\d+)$/', $value, $m) || ! module_active('art-mentor')) {
            return null;
        }

        $page = Page::find((int) $m[1]);
        if ($page === null || str_starts_with($page->slug, '__')
            || $page->status !== 'published'
            || empty($page->config['containers'] ?? null)) {
            return null;
        }

        return $page;
    }
}
