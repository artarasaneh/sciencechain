<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * سرو HTML کش‌شده به بازدیدکننده‌ی مهمان (App\Support\PageCache) — بهینه‌سازی TTFB، ۲۰۲۶-۱۱-۱۴.
 *
 * داخل گروه `web` و **بعد از** StartSession ثبت می‌شود (bootstrap/app.php): سشن و توکن CSRF
 * باید وجود داشته باشند، چون PageCache توکن را لحظه‌ی سرو با توکن سشن همین بازدیدکننده پر
 * می‌کند. منطق «کش بشود یا نه» کامل در PageCache است (قانون ۴.۱۰ — میدل‌ور فقط سیم‌کشی).
 */
class CacheGuestPages
{
    public function handle(Request $request, Closure $next): BaseResponse
    {
        if (! PageCache::cacheable($request)) {
            return $next($request);
        }

        // 🐛 ۲۰۲۶-۱۲-۰۹: بازدیدکننده‌ای که از یک فرم برگشته (پیام فلش، خطای اعتبارسنجی،
        // ورودی قبلی) نباید نسخه‌ی کش‌شده را ببیند — آن نسخه پیامش را ندارد. روی سایت زنده
        // «فراموشی رمز» بعد از ارسال همان فرم خالی را نشان می‌داد، بی هیچ پیام موفق یا خطا.
        if ($this->carriesFlash($request)) {
            return $next($request);
        }

        $cached = PageCache::get($request);
        if ($cached !== null) {
            return new Response($cached, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Arta-Page-Cache' => 'hit',
            ]);
        }

        $response = $next($request);

        if ($this->storable($response)) {
            PageCache::put($request, (string) $response->getContent());
            $response->headers->set('X-Arta-Page-Cache', 'miss');
        }

        return $response;
    }

    /**
     * فقط پاسخ HTML موفق و بدون داده‌ی مخصوص همین بازدیدکننده ذخیره می‌شود.
     *
     * - ۲۰۰ و `text/html`: ریدایرکت/۴۰۴/JSON/فایل کش نمی‌شوند.
     * - بدون پیام فلش یا خطای اعتبارسنجی: یک صفحه که «نظر شما ثبت شد» یا خطای فرم
     *   نشان می‌دهد مال همان یک بازدیدکننده است، نه بقیه.
     * - بدون کوکی تازه‌ی غیرسشنی: هر چیز دیگری که پاسخ ست می‌کند (مثلاً رضایت کوکی،
     *   سبد مهمان) یعنی وضعیت مخصوص کاربر، پس کش نمی‌شود.
     */
    private function storable(BaseResponse $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }
        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }
        if (! $response instanceof \Illuminate\Http\Response) {
            return false; // استریم/دانلود: محتوا در حافظه نیست
        }
        if ($this->carriesFlash(request())) {
            return false;
        }
        foreach ($response->headers->getCookies() as $cookie) {
            if (! in_array($cookie->getName(), [config('session.cookie'), 'XSRF-TOKEN'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * سشنِ این درخواست داده‌ی فلش دارد (هر کلیدی که درخواست قبلی flash کرده، به‌علاوه‌ی
     * کلیدهای رایج برای اطمینان)؟ چنین صفحه‌ای مال همین یک بازدیدکننده است: نه از کش سرو
     * می‌شود، نه در کش ذخیره.
     */
    private function carriesFlash(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }
        $session = $request->session();

        return $session->get('_flash.old', []) !== []
            || $session->getOldInput() !== []
            || $session->has('errors') || $session->has('success') || $session->has('error') || $session->has('status');
    }
}
