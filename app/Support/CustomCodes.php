<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عمومی ‹ کدهای دلخواه» — ۴ کد خام مدیر (مستقل از «CSS اضافی»). طبق قانون ۴.۱۰ RULES.md منطق از layouts/app.blade.php
 * جدا شده (markup سه‌خطیِ <style>/<script>/HTML خام عمداً همون‌جا ماند — PhpEngine خروجی partial را ltrim می‌کند)؛ چاپ بدون escape (کنترلر قبل از ذخیره </style و </script را حذف می‌کند). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/custom-codes.blade.php
 */
class CustomCodes
{
    /**
     * «کد CSS دلخواه» — داخل <style id="bsc-custom-codes-css">.
     */
    public static function css(): string
    {
        return (string) Setting::get('bootstrap_theme_custom_codes_css', '');
    }

    /**
     * «کد JS دلخواه» — داخل <script id="bsc-custom-codes-js"> قبل از </body>.
     */
    public static function js(): string
    {
        return (string) Setting::get('bootstrap_theme_custom_codes_js', '');
    }

    /**
     * HTML خام «قبل از بسته شدن </head>».
     */
    public static function beforeHead(): string
    {
        return (string) Setting::get('bootstrap_theme_custom_codes_before_head', '');
    }

    /**
     * HTML خام «قبل از بسته شدن </body>».
     */
    public static function beforeBody(): string
    {
        return (string) Setting::get('bootstrap_theme_custom_codes_before_body', '');
    }
}
