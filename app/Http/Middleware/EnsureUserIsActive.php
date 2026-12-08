<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\UserMerge\UserMerger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * کاربری که وسط نشست غیرفعال شده را بیرون می‌اندازد — ۲۰۲۶-۱۲-۰۷.
 *
 * LoginRequest جلوی ورود تازه‌ی حساب غیرفعال را می‌گیرد، ولی نشستی که قبل از غیرفعال‌شدن باز شده
 * (یا کوکی «مرا به خاطر بسپار») بدون این میدل‌ور تا انقضا معتبر می‌ماند. روی کل گروه web اجرا
 * می‌شود، نه فقط مسیرهای auth، چون صفحه‌های عمومی هم به نام کاربر واردشده کار می‌کنند (دیدگاه،
 * سبد خرید، نوار ادمین). برای مهمان هیچ کوئری اضافه‌ای ندارد: کاربر فقط از سشن خوانده می‌شود.
 */
class EnsureUserIsActive
{
    /**
     * اگر کاربر واردشده غیرفعال باشد، از همه‌ی دستگاه‌ها خارج و به صفحه‌ی ورود فرستاده می‌شود.
     *
     * خروج با `logout()` توکن «مرا به خاطر بسپار» را هم عوض می‌کند، پس کوکی دستگاه‌های دیگر هم
     * دیگر کاربر را برنمی‌گرداند. درخواست JSON به‌جای ریدایرکت 401 می‌گیرد.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): \Symfony\Component\HttpFoundation\Response  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isActive()) {
            return $next($request);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // حساب ادغام‌شده با `users:merge`: باید با حساب دیگرش وارد شود
        $message = __(UserMerger::mergedInto($user) !== null ? 'auth.merged' : 'auth.inactive');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
