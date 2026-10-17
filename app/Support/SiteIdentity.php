<?php

namespace App\Support;

/**
 * «هویت سایت» (بوت‌استرپ کاستومایزر) — منبع واحد مقادیر محاسبه‌شده‌ی این بخش برای رندر واقعی سایت
 * (عنوان `<title>`، `.bs-tagline`، favicon). منطق عیناً همون چیزیه که قبلاً داخل
 * `app/helpers.php::bs_site_title()`/`bs_site_tagline()` و inline در layouts/app.blade.php بود؛
 * آن دو تابع سراسری (که ده‌ها جای دیگر پروژه هم صداشون می‌زنن) الان فقط delegate می‌کنن، تا جابه‌جایی
 * هیچ caller دیگری رو نشکنه.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/site-identity.blade.php
 */
class SiteIdentity
{
    private static function get(string $key, mixed $default = ''): mixed
    {
        return \App\Models\Setting::get('bootstrap_theme_site_identity_' . $key, $default);
    }

    /** عنوان سایت: مقدار «هویت سایت ‹ عنوان سایت» اگر ذخیره شده باشد، وگرنه نام سایت سراسری. */
    public static function title(): string
    {
        $t = trim((string) self::get('title'));

        return $t !== '' ? $t : site_name();
    }

    /** «هویت سایت ‹ معرفی کوتاه» (خالی اگر ذخیره نشده باشد). */
    public static function tagline(): string
    {
        return trim((string) self::get('tagline'));
    }

    /** آدرس «نمادک سایت» (favicon) — خالی اگر ذخیره نشده باشد. */
    public static function icon(): string
    {
        return trim((string) self::get('icon'));
    }
}
