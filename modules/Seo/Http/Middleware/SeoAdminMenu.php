<?php

namespace Modules\Seo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Seo\Support\SeoSelfMigrate;
use Symfony\Component\HttpFoundation\Response;

/**
 * دو کار که ماژول را «خودکفا» می‌کند تا به‌روزرسانی فقط با جایگزینی پوشه‌ی `modules/Seo` انجام شود
 * (۲۰۲۶-۱۱-۱۵ — درخواست کاربر: روش قبلی «فایل هسته + cron» سخت بود):
 *
 * ۱. اجرای migrationهای اجرانشده‌ی ماژول وقتی مدیر یک صفحه‌ی «سئو» را باز می‌کند (بدون نیاز به SSH/cron).
 * ۲. تزریق آیتم‌های منوی ماژول در سایدبار ادمین، بدون دست‌زدن به فایل هسته‌ی
 *    `resources/views/admin/layouts/app.blade.php` (همان الگوی `App\Http\Middleware\InjectAdminToolbar`:
 *    تزریق سطح-response تا مستقل از نسخه‌ی هسته/قالب کار کند).
 */
class SeoAdminMenu
{
    /**
     * آیتم‌هایی که ممکن است در هسته‌ی قدیمی نباشند: route ⇒ برچسب.
     */
    private const ITEMS = ['admin.seo.index-status' => 'وضعیت ایندکس'];

    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName() ?? '';

        // migrationهای عقب‌مانده فقط در صفحه‌های «سئو» و فقط برای مدیر
        if (str_starts_with($routeName, 'admin.seo.') && $request->user()?->hasAnyRole(['admin', 'super-admin'])) {
            SeoSelfMigrate::run();
        }

        $response = $next($request);

        if (! str_starts_with($routeName, 'admin.') || ! $request->isMethod('GET')) {
            return $response;
        }
        if (! ($response instanceof \Illuminate\Http\Response) || $response->getStatusCode() !== 200) {
            return $response;
        }
        $type = $response->headers->get('Content-Type', '');
        if ($type !== '' && ! str_contains($type, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content)) {
            return $response;
        }

        foreach (self::ITEMS as $route => $label) {
            if (! \Illuminate\Support\Facades\Route::has($route)) {
                continue;
            }
            $url = route($route);
            // ⚠️ تطبیق بر اساس **مسیر** نه آدرس کامل: روی هاست پشت پراکسی ممکن است صفحه با https رندر شود
            // ولی APP_URL روی http باشد (یا برعکس) ⇒ مقایسه‌ی آدرس کامل هیچ‌وقت match نمی‌شد.
            if (str_contains($content, self::path($url) . '"')) {
                continue; // هسته‌ی تازه خودش این آیتم را دارد ⇒ دوباره تزریق نشود
            }
            $content = self::inject($content, $url, $label, $routeName === $route);
        }

        $response->setContent($content);

        return $response;
    }

    /**
     * مسیرِ یک آدرس (بدون scheme و دامنه) — برای تطبیق مستقل از http/https و دامنه.
     *
     * @param  string  $url
     * @return string
     */
    private static function path(string $url): string
    {
        return (string) (parse_url($url, PHP_URL_PATH) ?: $url);
    }

    /**
     * آیتم را دقیقاً قبل از پیوند «ریدایرکت‌ها»ی گروه «سئو» می‌گذارد (همان ترتیب هسته‌ی تازه).
     *
     * @param  string  $content
     * @param  string  $url
     * @param  string  $label
     * @param  bool  $active
     * @return string
     */
    public static function inject(string $content, string $url, string $label, bool $active): string
    {
        if (! \Illuminate\Support\Facades\Route::has('admin.seo.redirects')) {
            return $content;
        }
        $pos = strpos($content, self::path(route('admin.seo.redirects')) . '"');
        if ($pos === false) {
            return $content; // گروه «سئو» در این صفحه رندر نشده
        }
        // ابتدای همان تگ <a>
        $tagStart = strrpos(substr($content, 0, $pos), '<a ');
        if ($tagStart === false) {
            return $content;
        }

        $classes = 'sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition '
            . ($active ? 'active' : 'text-blue-200');
        $link = '<a href="' . e($url) . '" class="' . $classes . '">' . e($label) . '</a>' . "\n                        ";

        return substr($content, 0, $tagStart) . $link . substr($content, $tagStart);
    }
}
