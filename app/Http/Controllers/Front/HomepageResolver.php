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
        // پیش‌نمایش زنده‌ی پنل (فقط ادمین): بدون ذخیره، مقدار «تنظیمات صفحه خانه» از query خوانده می‌شود
        if ($request->filled('bs_pv_display') && auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            config(['bs_preview.home_display' => (string) $request->query('bs_pv_display'), 'bs_preview.home_front' => (string) $request->query('bs_pv_front', '')]);
        }
        $builderPage = $this->resolveBuilderFrontPage();
        if ($builderPage !== null) {
            \App\Support\PageSeo::apply($builderPage); // ۲۰۲۶-۱۱-۰۹: canonical «/» + description/OG

            return view('artmentor::render', ['page' => $builderPage]);
        }

        // «تنظیمات صفحه خانه ‹ آخرین نوشته‌های شما»: صفحه اصلی = لیست نوشته‌ها
        if ($this->homeDisplay() === 'latest-posts') {
            $view = app(PostController::class)->index($request);
            \App\Support\SeoContext::set('home'); // صفحه اصلی = لیست نوشته‌ها ⇒ قالب «صفحه اصلی» ماژول سئو، نه «بایگانی وبلاگ»

            return $view;
        }

        // «برگه ایستا» با یک برگه‌ی ساده (غیر آرت‌منتور): همان برگه در صفحه اصلی
        $staticPage = $this->resolveStaticFrontPage();
        if ($staticPage !== null) {
            return app(PageController::class)->show($staticPage->slug);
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
        if ($this->homeDisplay() !== 'static-page') {
            return null;
        }

        $value = $this->homeFront();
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

    /**
     * برگه‌ی ساده‌ی (غیر builder) انتخاب‌شده به‌عنوان «صفحه نخست»؛ فقط وقتی نمایش = برگه‌ی ایستا و برگه منتشر شده باشد.
     *
     * @return Page|null
     */
    private function resolveStaticFrontPage(): ?Page
    {
        if ($this->homeDisplay() !== 'static-page') {
            return null;
        }
        $value = $this->homeFront();
        if (! preg_match('/^page:(\d+)$/', $value, $m)) {
            return null;
        }
        $page = Page::find((int) $m[1]);
        if ($page === null || str_starts_with($page->slug, '__') || $page->status !== 'published') {
            return null;
        }
        return $page;
    }

    /** نمایش صفحه خانه (با override پیش‌نمایش پنل). */
    private function homeDisplay(): string
    {
        return (string) (config('bs_preview.home_display') ?? Setting::get('bootstrap_theme_home_display', 'static-page'));
    }

    /** برگه‌ی صفحه نخست (با override پیش‌نمایش پنل). */
    private function homeFront(): string
    {
        return (string) (config('bs_preview.home_front') ?? Setting::get('bootstrap_theme_home_front_page', ''));
    }
}
