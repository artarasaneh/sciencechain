<?php

namespace Modules\Translation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route as RouteFacade;
use Modules\Translation\Support\AdminLocale;
use Modules\Translation\Support\AdminUiTranslator;
use Modules\Translation\Support\TranslationSelfMigrate;
use Symfony\Component\HttpFoundation\Response;

/**
 * سه کاری که ماژول را روی هاست بدون SSH «خودکفا» می‌کند (همان الگوی
 * `Modules\Seo\Http\Middleware\SeoAdminMenu`):
 *
 * ۱. اجرای migrationهای اجرانشده‌ی ماژول وقتی مدیر صفحه‌ی «زبان‌ها» را باز می‌کند.
 * ۲. اعمال زبان انتخابیِ پنل روی درخواست‌های `/admin/...`.
 * ۳. تزریق پیوند «زبان‌ها» در سایدبار ادمین، اگر هسته‌ی نصب‌شده آن را نداشته باشد (تا
 *    به‌روزرسانی ماژول بدون به‌روزرسانی هسته هم کار کند).
 * ۴. ترجمه‌ی رابط پنل روی خروجی HTML وقتی زبان پنل، زبان پیش‌فرض نیست
 *    (`Support\AdminUiTranslator` — چرا روی خروجی و نه `__()` در ۱۹۳ ویو، آنجا توضیح داده شده).
 */
class TranslationAdminMenu
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName() ?? '';
        $isAdminPage = str_starts_with($routeName, 'admin.');

        if (str_starts_with($routeName, 'admin.languages.') && $request->user()?->hasAnyRole(['admin', 'super-admin'])) {
            TranslationSelfMigrate::run();
        }

        if ($isAdminPage) {
            AdminLocale::apply();
        }

        $response = $next($request);

        if (! $isAdminPage || ! $request->isMethod('GET')) {
            return $response;
        }
        if (! ($response instanceof \Illuminate\Http\Response) || $response->getStatusCode() !== 200) {
            return $response;
        }
        $type = (string) $response->headers->get('Content-Type', '');
        if ($type !== '' && ! str_contains($type, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content)) {
            return $response;
        }

        if (RouteFacade::has('admin.languages.index')) {
            $url = route('admin.languages.index');
            // اگر هسته خودش این آیتم را دارد، دوباره تزریق نشود
            if (! str_contains($content, self::path($url) . '"')) {
                $content = self::inject($content, $url, 'زبان‌ها', $routeName === 'admin.languages.index');
            }
        }

        // ترجمه‌ی رابط پنل (بعد از تزریق منو، تا خودِ آن آیتم هم ترجمه شود).
        // ⚠️ صفحه‌ی «ترجمه‌ی رشته‌ها» استثناست: ستون «متن زبان پیش‌فرض» همان رشته‌هایی است که
        // مدیر دارد ترجمه‌شان می‌کند؛ اگر ترجمه شود، دیگر معلوم نیست چه چیزی ترجمه می‌شود.
        if ($routeName !== 'admin.languages.strings') {
            $content = AdminUiTranslator::apply($content, AdminLocale::current());
        }

        $response->setContent($content);

        return $response;
    }

    /**
     * مسیرِ یک آدرس (بدون scheme/دامنه) — تطبیق مستقل از http/https و دامنه.
     *
     * @param  string  $url
     * @return string
     */
    private static function path(string $url): string
    {
        return (string) (parse_url($url, PHP_URL_PATH) ?: $url);
    }

    /**
     * پیوند را دقیقاً قبل از آیتم «ماژول‌ها»ی سایدبار می‌گذارد.
     *
     * @param  string  $content
     * @param  string  $url
     * @param  string  $label
     * @param  bool  $active
     * @return string
     */
    public static function inject(string $content, string $url, string $label, bool $active): string
    {
        if (! RouteFacade::has('admin.modules.index')) {
            return $content;
        }

        $pos = strpos($content, self::path(route('admin.modules.index')) . '"');
        if ($pos === false) {
            return $content;
        }

        $tagStart = strrpos(substr($content, 0, $pos), '<a ');
        if ($tagStart === false) {
            return $content;
        }

        $classes = 'sidebar-link flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition '
            . ($active ? 'active' : 'text-blue-100 hover:bg-white/10');
        $link = '<a href="' . e($url) . '" class="' . $classes . '">' . e($label) . '</a>' . "\n                ";

        return substr($content, 0, $tagStart) . $link . substr($content, $tagStart);
    }
}
