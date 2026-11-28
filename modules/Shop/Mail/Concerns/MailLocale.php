<?php

namespace Modules\Shop\Mail\Concerns;

/**
 * جهت نوشتار ایمیل بر اساس زبانی که ایمیل در آن ساخته می‌شود (۲۰۲۶-۱۱-۲۷).
 *
 * ایمیل‌ها در زبان **خودِ مشتری** فرستاده می‌شوند (`orders.locale`)، پس `dir` نمی‌تواند مثل
 * قبل ثابت `rtl` بماند. اگر ماژول چندزبانگی فعال باشد جهت را از تعریف همان زبان می‌گیریم؛
 * بدون ماژول، همان `rtl` قبلی (رفتار سایت‌های موجود دست‌نخورده).
 */
trait MailLocale
{
    /**
     * جهت نوشتار زبان جاری: rtl یا ltr.
     */
    protected function mailDir(): string
    {
        $locale = app()->getLocale();

        if (class_exists(\Modules\Translation\Support\Locales::class) && module_active('translation')) {
            $language = \Modules\Translation\Support\Locales::byCode($locale);
            if ($language !== null) {
                return $language->dir();
            }
        }

        // زبان‌های LTR پرکاربرد، برای وقتی ماژول نصب نیست
        return in_array($locale, ['en', 'de', 'fr', 'es', 'it', 'tr', 'ru'], true) ? 'ltr' : 'rtl';
    }

    /**
     * برچسب وضعیت سفارش در زبان ایمیل.
     *
     * `Order::statusLabel()` عمداً دست‌نخورده می‌ماند (پنل مدیریت به آن وابسته است)؛
     * اگر کلید ترجمه نبود، همان برچسب فارسی قبلی برگردانده می‌شود.
     */
    protected function mailStatusLabel(string $status): string
    {
        $key = 'shop::mail.statuses.' . $status;

        return \Illuminate\Support\Facades\Lang::has($key)
            ? (string) __($key)
            : \Modules\Shop\Models\Order::statusLabel($status);
    }
}
