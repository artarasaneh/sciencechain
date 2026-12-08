<?php

namespace App\Http\Middleware;

use App\Support\CanonicalUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * canonical خودارجاع برای هر صفحه‌ی HTML عمومی که خودش canonical نداده — ۲۰۲۶-۱۲-۰۷ (منطق: App\Support\CanonicalUrl).
 *
 * چرا روی پاسخ و نه داخل لایوت: هر قالب لایوت مستقل خودش را دارد و ویوهای فروشگاه/فروشندگی از
 * `frontend.layouts.theme` ارث می‌برند که SEOMeta را چاپ نمی‌کند؛ تزریق سطح پاسخ مستقل از قالب است
 * (همان الگوی hreflang در Modules\Translation\Http\Middleware\LocalizeHtml).
 *
 * فقط GET/HEAD با کد ۲۰۰ و HTML؛ پنل مدیریت، API، مسیرهای داخلی «_» و درخواست‌های AJAX/JSON دست نمی‌خورند. پاسخ با
 * هدر `X-Robots-Tag: noindex` هم canonical نمی‌گیرد.
 */
class InjectCanonicalTag
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! self::applies($request, $response)) {
            return $response;
        }

        $html = (string) $response->getContent();
        $injected = CanonicalUrl::inject($html, CanonicalUrl::resolve($request));
        if ($injected !== $html) {
            // setContent() خودِ `original` (شیء View) را هم با رشته عوض می‌کند ⇒ assertViewIs/assertViewHas و هر کدی
            // که بعداً ویو را از پاسخ می‌خواند می‌شکست
            $original = $response->original;
            $response->setContent($injected);
            $response->original = $original;
        }

        return $response;
    }

    /**
     * @param  Request  $request
     * @param  Response  $response
     * @return bool
     */
    private static function applies(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }
        if ($request->expectsJson() || $request->ajax()) {
            return false;
        }
        $path = trim($request->path(), '/');
        if (str_starts_with($path, '_') || $request->is('admin', 'admin/*', 'api/*', 'builder/*')) {
            return false;
        }
        if (! $response instanceof LaravelResponse || $response->getStatusCode() !== 200) {
            return false;
        }
        if (str_contains(strtolower((string) $response->headers->get('X-Robots-Tag', '')), 'noindex')) {
            return false;
        }
        $type = (string) $response->headers->get('Content-Type', '');

        return ($type === '' || str_contains($type, 'text/html')) && is_string($response->getContent());
    }
}
