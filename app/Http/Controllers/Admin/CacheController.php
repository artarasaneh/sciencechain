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
     */
    public function clear(): RedirectResponse
    {
        Artisan::call('optimize:clear');

        return redirect()
            ->route('admin.cache.index')
            ->with('success', 'کش با موفقیت پاک شد.');
    }
}
