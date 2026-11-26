<?php

namespace Modules\Translation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Modules\Translation\Support\HeadTags;
use Modules\Translation\Support\LocaleUrl;
use Symfony\Component\HttpFoundation\Response;

/**
 * تزریق سئوی چندزبانگی در خروجی نهایی HTML سایت: `<html lang/dir>`، `og:locale` و تگ‌های
 * `hreflang` (+ `x-default`).
 *
 * در **ابتدای** گروه `web` ثبت می‌شود (prepend)، یعنی بیرونی‌ترین لایه؛ پس حتی وقتی
 * `CacheGuestPages` یک صفحه‌ی کش‌شده را برمی‌گرداند هم این تگ‌ها برای همان درخواست ساخته
 * می‌شوند (و در کش بار نمی‌شوند).
 */
class LocalizeHtml
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $response;
        }
        if (LocaleUrl::isExcluded('/' . trim($request->path(), '/'))) {
            return $response; // پنل مدیریت/API
        }
        if (! $response instanceof LaravelResponse || ! in_array($response->getStatusCode(), [200, 404], true)) {
            return $response;
        }

        $type = (string) $response->headers->get('Content-Type', '');
        if ($type !== '' && ! str_contains($type, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || ! str_contains($content, '<html')) {
            return $response;
        }

        $response->setContent(HeadTags::inject($content));

        return $response;
    }
}
