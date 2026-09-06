<?php

if (! function_exists('theme_asset')) {
    /**
     * URL صحیح یک asset از قالب فعال را برمی‌گرداند.
     *
     * @param string $path   مسیر نسبی به پوشه assets قالب (مثلاً 'css/style.rtl.css')
     */
    function theme_asset(string $path): string
    {
        return app(\App\Services\ThemeService::class)->asset($path);
    }
}

if (! function_exists('module_active')) {
    /**
     * آیا ماژول داده‌شده (بر اساس slug) هم‌اکنون فعال است؟ — فاز ۰۸،
     * برای گارد کردن جاهایی از core که به route()های یک ماژول وابسته‌اند
     * (مثلاً هدر/فوتر که به route('shop.*') نیاز دارند) بدون فعال بودن
     * تضمینی آن ماژول.
     *
     * @param string $slug   نام ماژول (مثلاً 'shop', 'aggregator')
     */
    function module_active(string $slug): bool
    {
        return app(\App\Modules\ModuleManager::class)->isActive($slug);
    }
}

if (! function_exists('real_public_path')) {
    /**
     * مسیر واقعیِ ریشه‌ی وب سرور — نه public_path()/storage_path() خامِ لاراول.
     *
     * روی هاست اشتراکی این پروژه، ریشه‌ی وب (public_html) از پوشه‌ی کد
     * لاراول (public_html/artacms) جداست، پس public_path() به یک پوشه‌ی
     * داخلی و غیرقابل‌دسترس از اینترنت اشاره می‌کنه — و چون هاست SSH نداره،
     * symlink پوشه‌ی storage هم قابل‌اعتماد نیست. $_SERVER['DOCUMENT_ROOT']
     * همیشه (چه لوکال با php artisan serve، چه روی هر هاستی) دقیقاً همون
     * ریشه‌ی واقعیِ وب رو می‌ده، بدون نیاز به دونستن مسیر مطلق سرور از قبل.
     *
     * فقط داخل یک درخواست واقعی HTTP معتبره؛ در کانتکست artisan/queue/seeder
     * (که DOCUMENT_ROOT وجود نداره) به public_path() برمی‌گرده.
     */
    function real_public_path(string $path = ''): string
    {
        $docRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $base    = ($docRoot !== '' && is_dir($docRoot)) ? $docRoot : public_path();

        return $path !== '' ? $base . '/' . ltrim($path, '/') : $base;
    }
}

if (! function_exists('site_name')) {
    /**
     * نام سایت — از تنظیمات عمومی ادمین («تنظیمات» > نام سایت، Setting:
     * site_name)، با fallback به APP_NAME (.env) وقتی هنوز چیزی توی
     * ادمین تنظیم نشده. هیچ‌جای frontend نباید مستقیم config('app.name')
     * رو برای نمایش عمومی بخونه — این تابع تنها منبعیه که ادمین می‌تونه
     * از پنل تغییرش بده.
     */
    function site_name(): string
    {
        return \App\Models\Setting::get('site_name') ?: config('app.name');
    }
}

if (! function_exists('module_path')) {
    /**
     * مسیر کامل پوشه یک ماژول را برمی‌گرداند.
     *
     * @param string $slug   نام ماژول (مثلاً 'shop')
     * @param string $path   مسیر داخلی نسبت به پوشه ماژول
     */
    function module_path(string $slug, string $path = ''): string
    {
        $studly   = \Illuminate\Support\Str::studly($slug);
        $basePath = base_path("modules/{$studly}");

        return $path ? $basePath . '/' . ltrim($path, '/') : $basePath;
    }
}
