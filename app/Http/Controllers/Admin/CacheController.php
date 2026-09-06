<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class CacheController extends Controller
{
    /**
     * نمایش صفحه‌ی مدیریت کش
     */
    public function index(): View
    {
        return view('admin.cache.index');
    }

    /**
     * پاک کردن کامل کش (view, config, route, application) — معادل optimize:clear
     *
     * optimize:clear فقط کش‌های خودِ لاراول رو پاک می‌کنه — OPcache (کش
     * بایت‌کد کامپایل‌شده‌ی خودِ PHP، یک لایه‌ی کاملاً جدا و پایین‌تر) رو
     * دست‌نخورده می‌ذاره. روی هاست اشتراکی بدون SSH که opcache معمولاً
     * validate_timestamps غیرفعال یا بازه‌ی طولانی داره، این یعنی بعد از
     * آپلود یک فایل PHP جدید، سرور می‌تونه هنوز نسخه‌ی قدیمیِ کامپایل‌شده
     * رو اجرا کنه — حتی بعد از پاک‌کردن کش لاراول. opcache_reset() هم
     * اضافه شد تا همین دکمه این مشکل رو هم رفع کنه.
     */
    public function clear(): RedirectResponse
    {
        Artisan::call('optimize:clear');

        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        return redirect()
            ->route('admin.cache.index')
            ->with('success', 'کش با موفقیت پاک شد.');
    }
}
