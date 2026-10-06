<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ شبکه‌های اجتماعی» (بوت‌استرپ کاستومایزر) — منبع واحد داده‌ی لیست
 * شبکه‌ها روی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
 *
 * مصرف‌کننده‌ها (هرکدوم پس‌پردازش خودش رو نگه داشته — is_array / ?: []):
 * bs_render_topbar_element() (app/helpers.php، المان «شبکه‌های اجتماعی» نوار بالا)،
 * var BSC_SOCIALS (frontend/partials/_header_social_preview.blade.php قالب، آینه‌ی JS همون المان + پیش‌نمایش زنده) و آیکون‌های
 * پایین منوی موبایل (components/theme/header.blade.php قالب).
 */
class HeaderSocial
{
    /**
     * خروجی خام json_decode لیست شبکه‌ها (آرایه، یا null اگه JSON نامعتبر باشه)
     * — دقیقاً همون عبارت قبلیِ هر سه مصرف‌کننده.
     */
    public static function networks(): mixed
    {
        return json_decode((string) Setting::get('bootstrap_theme_header_social_networks', '[]'), true);
    }
}
