<?php

namespace Modules\Translation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\LocaleUrl;
use Modules\Translation\Support\PageContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * تشخیص زبان از آدرس — **قبل از مسیریابی** (global middleware، prepend شده).
 *
 * چرا قبل از مسیریابی و با بازنویسی آدرس؟ چون این‌طور همه‌ی روت‌های موجود — هسته و
 * **هر ماژول دیگری** (فروشگاه، آرت‌منتور، تجمیع‌کننده، ماژول‌های آینده) — بدون یک خط
 * تغییر زیر پیشوند زبان کار می‌کنند: `/en/cart` → زبان en + مسیر `/cart` که همان روت
 * همیشگی ماژول فروشگاه را می‌گیرد. جایگزینش (ثبت دوباره‌ی همه‌ی روت‌ها با پیشوند) هم
 * شکننده بود هم فقط روت‌هایی را می‌گرفت که ماژول از وجودشان خبر داشت.
 *
 * نکته‌ی سئو: پیشوند زبان پیش‌فرض خالی است، پس آدرس‌های فعلی سایت از این میدل‌ور بدون
 * هیچ تغییری رد می‌شوند. اگر کسی دستی `/fa/...` بزند (کد زبان پیش‌فرض)، با ۳۰۱ به آدرس
 * بدون پیشوند می‌رود تا هیچ‌وقت دو آدرس برای یک محتوا ایندکس نشود.
 */
class DetectLocale
{
    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/' . trim($request->path(), '/');

        // وضعیت درخواست قبلی در پردازه‌های ماندگار (Octane/worker/تست) نشت نکند
        Locales::resetRequestState();
        \Modules\Translation\Support\Strings::flush();
        \Modules\Translation\Support\TranslationLinks::flushMemo();
        \Modules\Translation\Support\Translatable::flush();
        PageContext::flush();

        if (! Locales::multilingual()) {
            Locales::setCurrent(Locales::default());
            $request->attributes->set(PageContext::PATH_ATTR, $path);

            return $next($request);
        }

        [$language, $rest] = LocaleUrl::split($path);

        // `/fa/...` وقتی زبان پیش‌فرض پیشوند ندارد ⇒ ۳۰۱ به آدرس اصلی (جلوگیری از محتوای تکراری)
        if ($language === null && ($redirect = $this->redirectDefaultPrefix($request, $path)) !== null) {
            return $redirect;
        }

        // بخش‌های مستثنا (`/en/admin`, `/en/api/...`) هیچ‌وقت زبانی نمی‌شوند
        if ($language !== null && LocaleUrl::isExcluded($rest)) {
            $language = null;
        }

        if ($language === null) {
            Locales::setCurrent(Locales::default());
            $request->attributes->set(PageContext::PATH_ATTR, $path);

            return $next($request);
        }

        Locales::setCurrent($language);

        $localized = $this->withoutPrefix($request, $rest);
        $localized->attributes->set(PageContext::PATH_ATTR, $rest);
        $localized->attributes->set(Locales::REQUEST_ATTR, $language->code);
        app()->instance('request', $localized);

        return $next($localized);
    }

    /**
     * ساخت نسخه‌ی بدون‌پیشوندِ درخواست، تا مسیریابی دقیقاً مثل سایت تک‌زبانه انجام شود.
     *
     * `duplicate()` سیمفونی مقادیر مشتق‌شده‌ی کش‌شده (`pathInfo`, `requestUri`, `baseUrl`,
     * `method`) را null می‌کند، پس مسیر تازه واقعاً اثر می‌گذارد.
     *
     * @param  Request  $request
     * @param  string  $path
     * @return Request
     */
    private function withoutPrefix(Request $request, string $path): Request
    {
        $query = (string) $request->server->get('QUERY_STRING', '');
        $uri = ($path === '' ? '/' : $path) . ($query !== '' ? '?' . $query : '');

        $server = array_replace($request->server->all(), ['REQUEST_URI' => $uri]);

        return $request->duplicate(null, null, null, null, null, $server);
    }

    /**
     * اگر مسیر با کد زبانی شروع شده که پیشوند خالی دارد (زبان پیش‌فرض)، ۳۰۱ به آدرس بی‌پیشوند.
     *
     * @param  Request  $request
     * @param  string  $path
     * @return Response|null
     */
    private function redirectDefaultPrefix(Request $request, string $path): ?Response
    {
        if (! $request->isMethod('GET')) {
            return null;
        }

        $first = explode('/', trim($path, '/'))[0] ?? '';
        if ($first === '') {
            return null;
        }

        $language = Locales::byCode($first);
        if ($language === null || $language->url_prefix !== '') {
            return null;
        }

        $rest = '/' . trim(substr(trim($path, '/'), strlen($first)), '/');
        $query = (string) $request->server->get('QUERY_STRING', '');

        return redirect()->to($rest . ($query !== '' ? '?' . $query : ''), 301);
    }
}
