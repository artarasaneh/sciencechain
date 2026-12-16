<?php

namespace Modules\ArtMentor\Support;

use App\Models\Page;

/**
 * تنها مسیر رندر محتوای یک برگه‌ی آرت‌منتوری — هم برای صفحه‌ی منتشرشده
 * (render.blade.php) و هم برای کانواس ویرایشگر (iframe، PageBuilderController::canvasRender).
 *
 * قاعده‌ی کاربر (۲۰۲۶-۱۲-۰۸): «هیچ تفاوتی بین ویرایشگر و صفحه‌ی منتشرشده نباید باشد».
 * ریشه‌ی همه‌ی اختلاف‌های قبلی دو رندرر جدا بود (PHP برای سایت، JS/Alpine برای کانواس).
 * از این کلاس به بعد کانواس هم دقیقاً همین توابع PHP را با همین ترتیب صدا می‌زند؛
 * پس HTML و CSS هر بخش در کانواس و سایت بایت‌به‌بایت یکی است (تست:
 * tests/Feature/ArtMentorCanvasRenderParityTest.php).
 */
class PageRenderer
{
    /** گارد «بازدیدکننده»: همیشه بدون کاربر (فقط برای رندر کانواس). */
    public const VISITOR_GUARD = 'artmentor-visitor';

    /**
     * رندر را «مثل یک بازدیدکننده‌ی عادی» اجرا می‌کند و بعد کاربر واقعی را برمی‌گرداند.
     *
     * صفحه‌ی منتشرشده را بازدیدکننده‌ی مهمان می‌بیند؛ اگر کانواس با نشست ادمین رندر شود،
     * هر چیزی که به ورود وابسته است (ویجت «ورود»، لینک‌های حساب در سربرگ، @auth/@can)
     * در ویرایشگر چیز دیگری نشان می‌دهد — مثلاً فرم ورود اصلاً دیده نمی‌شود که بشود
     * طراحی‌اش کرد. گارد پیش‌فرض موقتاً به یک RequestGuard بی‌کاربر عوض می‌شود؛ نشست
     * و توکن CSRF دست نمی‌خورند و دسترسی ادمین endpoint قبلاً با middleware بررسی شده است.
     *
     * @template T
     * @param  callable(): T  $render
     * @return T
     */
    public static function asVisitor(callable $render): mixed
    {
        $auth = app('auth');
        if (config('auth.guards.' . self::VISITOR_GUARD) === null) {
            $auth->viaRequest(self::VISITOR_GUARD, fn () => null);
            config(['auth.guards.' . self::VISITOR_GUARD => ['driver' => self::VISITOR_GUARD]]);
        }

        $previous = $auth->getDefaultDriver();
        $auth->shouldUse(self::VISITOR_GUARD);
        try {
            return $render();
        } finally {
            $auth->shouldUse($previous);
        }
    }

    /**
     * توابع رندر را بارگذاری و زمینه‌ی برگه را مثل رندر سایت تنظیم می‌کند.
     *
     * @param  Page  $page
     * @param  array|null  $containers  درخت در حافظه‌ی ویرایشگر (کانواس) — برای تشخیص «قالب محصول» پیش از ذخیره
     * @return array  رکورد حلقه‌ی پیش‌فرض برگه (همان $pbLoopRecord سایت)
     */
    public static function boot(Page $page, ?array $containers = null): array
    {
        // توابع رندر داخل یک partial بلید تعریف شده‌اند (با function_exists محافظت‌شده)
        view('artmentor::partials._render_functions')->render();

        // ۲۰۲۶-۱۱-۱۶ — ویجت «دیدگاه‌ها» باید بداند روی کدام برگه است. renderContainer()
        // یک تابع ساده است و $page را نمی‌بیند، پس از request()->attributes می‌رود.
        request()->attributes->set('pb_current_page', $page);
        // ۲۰۲۶-۱۲-۰۹ — ویجت «فیلتر طبقه‌بندی» شبکه‌ی حلقه‌ی هدفش را در همین درخت پیدا می‌کند (کانواس: پیش‌نویس ویرایشگر)
        request()->attributes->set('pb_page_containers', $containers ?? (array) ($page->config['containers'] ?? []));

        // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول»: برگه‌ی قالب (یا برگه‌ای با ویجت مخصوص محصول) با یک محصول واقعی
        // رندر می‌شود، همان‌طور که صفحه‌ی محصول سایت با محصول جاری (ProductTemplate::recordFor)
        if (($productRecord = ProductTemplate::recordFor($page, $containers)) !== null) {
            return $productRecord;
        }

        // ۲۰۲۶-۱۱-۱۶ (دور دوم) — منبع پویای «برگه» تا فیلدهای تاریخ انتشار/به‌روزرسانی
        // روی برگه هم کار کنند (شمارش واقعی ریسک: صفر ویجت dynamicSource روی برگه‌های غیرقالب).
        return ['source' => 'pages', 'model' => $page];
    }

    /**
     * CSS واکنشگرا و CSS دلخواه/هاور کل برگه.
     *
     * @param  array  $containers  کانتینرهای ریشه‌ی برگه
     * @return array{responsive: string, custom: string}
     */
    public static function css(array $containers): array
    {
        // ادامه ۱۷۱ — کانتینرهای ریشه‌ی هر صفحه‌ی الگوی شبکه‌حلقه‌ی مرتبط هم به ورودی
        // تولید CSS اضافه می‌شن (فقط برای CSS، نه رندر HTML مستقیم) تا override های
        // ریسپانسیو/هاور تعریف‌شده داخل خودِ الگو هم در <style> این صفحه ظاهر بشن.
        $source = array_merge($containers, pbCollectLoopTemplateContainers($containers));

        return [
            'responsive' => pbBuildResponsiveCss($source),
            'custom'     => pbBuildCustomCss($source),
        ];
    }

    /**
     * HTML یک کانتینر ریشه (یک «بخش» برگه).
     *
     * @param  array  $container
     * @param  array  $loopRecord  خروجی boot()
     * @return string
     */
    public static function section(array $container, array $loopRecord): string
    {
        return renderContainer($container, 0, [], null, $loopRecord);
    }
}
