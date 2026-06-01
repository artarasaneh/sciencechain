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
