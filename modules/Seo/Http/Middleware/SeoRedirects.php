<?php

namespace Modules\Seo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Seo\Support\RedirectService;
use Symfony\Component\HttpFoundation\Response;

/**
 * ریدایرکت‌ها + مانیتور ۴۰۴ (ماژول سئو فاز ۴c). به انتهای گروه «web» اضافه می‌شود (SeoServiceProvider)، پس بعد از
 * LoadActiveTheme اجرا می‌شود (صفحه‌ی 410 با قالب فعال). ریدایرکت قبل از کنترلر ⇒ آدرس زنده را هم می‌شود ریدایرکت کرد.
 */
class SeoRedirects
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }
        $path = RedirectService::normalize($request->getPathInfo());
        if (! str_starts_with($path, '/admin')) {
            // مسیر خام هم داده می‌شود تا در ریدایرکت «شروع با»، حروف بزرگِ ادامه‌ی مسیر حفظ شود
            $rule = RedirectService::match($path, RedirectService::rawPath($request->getPathInfo()));
            if ($rule !== null) {
                try {
                    RedirectService::recordHit($rule['id']);
                } catch (\Throwable) {
                    // شمارش بازدید نباید خودِ ریدایرکت را خراب کند
                }
                if ($rule['code'] === 410 || $rule['target'] === null) {
                    return response()->view('errors.404', [], 410);
                }
                $target = $rule['target'];
                // کوئری‌استرینگ (مثل utm_*) حفظ شود، مگر مقصد خودش کوئری دارد
                if ($request->getQueryString() && ! str_contains($target, '?')) {
                    $target .= '?' . $request->getQueryString();
                }

                return redirect()->to($target, $rule['code']);
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404 && RedirectService::shouldLog($path)) {
            try {
                RedirectService::log404($path, $request->headers->get('referer'));
            } catch (\Throwable) {
                // لاگ ۴۰۴ هرگز نباید خودِ پاسخ را خراب کند (مثلاً جدول هنوز migrate نشده)
            }
        }

        return $response;
    }
}
