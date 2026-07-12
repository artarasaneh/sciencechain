<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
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
    public function render(Request $request): View
    {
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
}
