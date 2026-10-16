<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (نوار بالا)» (بوت‌استرپ کاستومایزر) — داده‌ی سه ناحیه‌ی نوار بالا روی سایت.
 *
 * فهرست کامل فایل‌های این بخش: بالای
 * resources/views/admin/themes/bootstrap-customizer/header-topbar.blade.php
 *
 * طبق تصمیم صریح کاربر (۲۰۲۶-۰۹-۱۳) همیشه هر ۳ ناحیه رندر می‌شن (حتی خالی) تا پیش‌نمایش زنده همیشه یک
 * container واقعی برای تزریق پیدا کنه؛ نوار بالای کاملاً خالی با CSS (:has) پنهانه (layouts/app.blade.php قالب).
 * مصرف‌کننده: frontend/partials/_header_topbar.blade.php قالب. هر خطا ⇒ سه ناحیه‌ی خالی (همون try/catch قبلی).
 */
class HeaderTopbar
{
    /**
     * سه ناحیه‌ی چپ/وسط/راست (آرایه‌ی آیتم‌های `{id, type, ...}`) — دقیقاً همون عبارت قبلی header.blade.php.
     *
     * @return array{left: array, center: array, right: array}
     */
    public static function zones(): array
    {
        try {
            return [
                'left'   => json_decode(Setting::get('bootstrap_theme_header_topbar_left', '[]'), true) ?: [],
                'center' => json_decode(Setting::get('bootstrap_theme_header_topbar_center', '[]'), true) ?: [],
                'right'  => json_decode(Setting::get('bootstrap_theme_header_topbar_right', '[]'), true) ?: [],
            ];
        } catch (\Throwable $e) {
            return ['left' => [], 'center' => [], 'right' => []];
        }
    }
}
