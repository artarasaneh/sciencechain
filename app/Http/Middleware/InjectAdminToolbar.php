<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * نوار ادمین سراسری رو مستقیم توی خروجیِ HTML تزریق می‌کنه — نه با یک
 * @include توی یک layout خاص. دلیل: هر تمی می‌تونه یک override کاملاً
 * مستقل از master layout داشته باشه (دقیقاً همون چیزی که برای
 * bootstrap-classic کشف شد — resources/themes/bootstrap-classic/views/
 * layouts/app.blade.php)، پس یک @include توی یک فایل layout خاص فقط
 * همون یک تم رو پوشش می‌ده؛ تمِ بعدی که اضافه بشه (یا فعال بشه) دوباره
 * همون باگ «نوار دیده نمی‌شه» رو تکرار می‌کنه. تزریق سطح-response یعنی
 * مستقل از اینکه کدوم تم/layout واقعاً رندر کرده، همیشه کار می‌کنه.
 */
class InjectAdminToolbar
{
    /**
     * این route name ها عمداً از تزریق مستثنا هستن: کل پنل ادمین (که
     * خودش رابط کاربری کامل داره، نیازی به این نوار نداره) + دو
     * route واقعیِ رندر ویرایشگر آرت‌منتور (Header/Footer Builder هم
     * نهایتاً به همین دو تا redirect می‌شن، پس جداگانه لازم نیست).
     */
    private const EXCLUDED_ROUTE_NAMES = ['builder.edit', 'post-builder.edit'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->isMethod('GET')) {
            return $response;
        }

        if (!auth()->check() || !auth()->user()->hasAnyRole(['admin', 'super-admin'])) {
            return $response;
        }

        $routeName = $request->route()?->getName();
        if ($routeName !== null && (str_starts_with($routeName, 'admin.') || in_array($routeName, self::EXCLUDED_ROUTE_NAMES, true))) {
            return $response;
        }

        // فقط یک پاسخ HTML معمولی (نه JSON/ریدایرکت/فایل/استریم) با
        // status موفق — دقیقاً همون دامنه‌ای که یک @include توی layout
        // قبلاً پوشش می‌داد.
        if (!($response instanceof \Illuminate\Http\Response) || $response->getStatusCode() !== 200) {
            return $response;
        }
        $contentType = $response->headers->get('Content-Type', '');
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        // ⚠️ باگ واقعی پیدا شد حین تست: یک regex ساده‌ی `/<body[^>]*>/`
        // روی کل محتوا، اولین رخداد رشته‌ی «<body» رو توی **هر جای سند**
        // پیدا می‌کنه — حتی اگه داخل یک کامنت JS یا رشته‌ی جاوااسکریپت
        // باشه (مثلاً یک کامنت که توضیح می‌ده چیزی «before <body>» اجرا
        // می‌شه). برای صفحات بزرگ (مثل خروجی آرت‌منتور با کلی اسکریپت
        // تعبیه‌شده)، این خیلی محتمله. راه‌حل درست: فقط به تگ `<body`ای
        // که بلافاصله بعد از `</head>` واقعی میاد تکیه کن — اون یک مرز
        // ساختاری واقعیه، نه یک substring قابل‌تکرار توی متن دلخواه.
        if ($content === false || !preg_match('/<\/head>\s*<body[^>]*>/i', $content)) {
            return $response;
        }

        try {
            $toolbarHtml = view('frontend.partials._admin_toolbar')->render();
        } catch (\Throwable $e) {
            return $response;
        }

        $injected = preg_replace('/(<\/head>\s*<body[^>]*>)/i', '$1' . $toolbarHtml, $content, 1);
        if ($injected !== null) {
            $response->setContent($injected);
        }

        return $response;
    }
}
