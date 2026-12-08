<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CacheGuestPages;
use App\Http\Middleware\CheckPermissionMiddleware;
use App\Http\Middleware\CheckPostOwnership;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\InjectAdminToolbar;
use App\Http\Middleware\LoadActiveTheme;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin'       => AdminMiddleware::class,
            'permission'  => CheckPermissionMiddleware::class,
            'post.owner'  => CheckPostOwnership::class,
        ]);

        // مکانیزم تعویض قالب (Theme::active → prependLocation روی view finder)
        // قبلاً تعریف شده بود ولی هیچ‌جا در استک میدل‌ور ثبت نشده بود — یعنی
        // هیچ‌وقت واقعاً اجرا نمی‌شد. باید روی هر درخواست وب (هم فرانت هم ادمین،
        // چون theme_asset() و $activeTheme هردو جا لازم است) اجرا شود.
        // CacheGuestPages عمداً **آخر** گروه web می‌آید (بعد از StartSession/CSRF): کش
        // کامل صفحه‌ی مهمان به سشن نیاز دارد، چون توکن CSRF لحظه‌ی سرو با توکن سشن همان
        // بازدیدکننده پر می‌شود و هرگز کش نمی‌شود — App\Support\PageCache (۲۰۲۶-۱۱-۱۴).
        // CanonicalQueryRedirect اول: ?page=1، ?amp و پارامترهای وردپرس روی / ⇒ 301 به آدرس اصلی (۲۰۲۶-۱۱-۲۴)
        // EnsureUserIsActive قبل از نوار ادمین و کش مهمان: نشستِ حساب غیرفعال‌شده همان‌جا بسته می‌شود (۲۰۲۶-۱۲-۰۷)
        $middleware->web(append: [\App\Http\Middleware\CanonicalQueryRedirect::class, EnsureUserIsActive::class, LoadActiveTheme::class, InjectAdminToolbar::class, CacheGuestPages::class]);

        // صفحه‌ی «به‌روزرسانی سیستم» باید وسط حالت تعمیرِ خودِ آپدیت در دسترس
        // بماند تا مراحل بعدی (و ادامه بعد از بستن مرورگر) اجرا شوند
        $middleware->preventRequestsDuringMaintenance(except: [
            'admin/system-update',
            'admin/system-update/*',
        ]);

        // وبهوک‌های درگاه پرداخت از CSRF معاف هستند — امضا داخل WebhookController تایید می‌شود
        $middleware->validateCsrfTokens(except: [
            'webhooks/payment/*',
            'api/builder/*/save',
            'api/builder/*/publish',
            'api/builder/upload',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // مسیرهای api/* همیشه JSON برگردانند (حتی بدون هدر Accept) —
        // لازم برای پاسخ‌های خطای واضح (مثل 429 rate limit) به TouchVers
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request, \Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // صفحه‌ی خطای آدرسی که به هیچ مسیری نخورده (مثل /a/b/c) از میدل‌ورهای گروه web
        // — از جمله LoadActiveTheme — رد نمی‌شود؛ تا ۲۰۲۶-۱۲-۰۸ همین خطا با ویوهای ریشه‌ی
        // کپی‌شده از RedParts رندر می‌شد که حذف شدند ⇒ مسیر قالب را همین‌جا ثبت می‌کنیم
        // و رندر پیش‌فرض لاراول (null) ادامه پیدا می‌کند.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            try {
                app(\App\Services\ThemeService::class)->applyToViewFinder();
            } catch (\Throwable) {
                // DB هنوز آماده نیست (نصب) — صفحه‌ی خطای پیش‌فرض لاراول کافی است
            }

            return null;
        });
    })->create();
