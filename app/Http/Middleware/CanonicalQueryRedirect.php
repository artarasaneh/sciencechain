<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * آدرس‌های تکراری که فقط با کوئری‌استرینگ فرق دارند ⇒ 301 به نسخه‌ی اصلی (۲۰۲۶-۱۱-۲۴).
 *
 * چرا: Search Console برای artarasaneh.com این آدرس‌ها را «Alternate page with proper canonical tag» گزارش کرد. آن‌ها
 * ۲۰۰ برمی‌گرداندند و فقط canonical به نسخه‌ی اصلی اشاره می‌کرد ⇒ گوگل خزش را خرجشان می‌کرد. با 301 یک آدرس می‌ماند:
 * - `?page=1` (صفحه‌ی اول بایگانی‌ها؛ canonical از قبل بدون page بود — App\Support\ArchiveSeo)
 * - `?amp` (نسخه‌ی AMP وردپرس قدیمی؛ این سایت AMP ندارد)
 * - صفحه‌ی اصلی با پارامترهای وردپرس (`?p=…`، `?page_id=…`، `?post_type=…`، `?attachment_id=…`) که صفحه‌ی اصلی را
 *   تکرار می‌کردند ⇒ `post_type=podcast` به برگه‌ی /podcast (اگر هست)، بقیه به /.
 * فقط GET/HEAD صفحه‌های عمومی؛ پنل مدیریت، API و درخواست‌های AJAX/JSON دست نمی‌خورند.
 */
class CanonicalQueryRedirect
{
    /** پارامترهای وردپرس که روی صفحه‌ی اصلی فقط آن را تکرار می‌کنند. */
    private const WP_HOME_PARAMS = ['p', 'page_id', 'post_type', 'attachment_id'];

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
        if ($request->expectsJson() || $request->ajax() || $request->is('admin', 'admin/*', 'api/*', 'builder/*', 'login', 'register')) {
            return $next($request);
        }
        $query = $request->query();
        if ($query === []) {
            return $next($request);
        }

        // صفحه‌ی اصلی با پارامترهای وردپرس
        if ($request->path() === '/' && array_intersect(array_keys($query), self::WP_HOME_PARAMS) !== []) {
            $target = ($query['post_type'] ?? null) === 'podcast' && \App\Models\Page::where('slug', 'podcast')->where('status', 'published')->exists()
                ? url('/podcast') : url('/');

            return redirect()->to($target, 301);
        }

        $clean = $query;
        if (array_key_exists('page', $clean) && (string) $clean['page'] === '1') {
            unset($clean['page']);
        }
        unset($clean['amp']);
        if ($clean === $query) {
            return $next($request);
        }

        $url = $request->url() . ($clean !== [] ? '?' . http_build_query($clean) : '');

        return redirect()->to($url, 301);
    }
}
