<?php

namespace Modules\Shop\Listeners\Concerns;

use Illuminate\Support\Facades\App;
use Throwable;

/**
 * ارسال ایمیل در زبان مشتری، نه زبان کارگر صف (۲۰۲۶-۱۱-۲۷).
 *
 * شنونده‌های ایمیل `ShouldQueue` هستند و روی صف `notifications` اجرا می‌شوند؛ آنجا
 * `app()->getLocale()` همیشه زبان پیش‌فرض سایت است. زبانی که روی خودِ سفارش/پرداخت
 * ذخیره شده را موقتاً فعال می‌کنیم و بعد از ارسال، زبان قبلی را برمی‌گردانیم
 * (حتی اگر ارسال خطا بدهد).
 */
trait SendsInCustomerLocale
{
    /**
     * اجرای $callback با زبان $locale و بازگرداندن زبان قبلی.
     *
     * @template TReturn
     * @param  \Closure():TReturn  $callback
     * @return TReturn
     */
    protected function inLocale(?string $locale, \Closure $callback): mixed
    {
        $locale = $this->normalizeLocale($locale);

        if ($locale === null || $locale === App::getLocale()) {
            return $callback();
        }

        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            return $callback();
        } finally {
            App::setLocale($previous);
        }
    }

    /**
     * زبان ذخیره‌شده را فقط وقتی می‌پذیریم که واقعاً یکی از زبان‌های فعال سایت باشد.
     * بدون ماژول چندزبانگی هیچ زبانی عوض نمی‌شود (سایت‌های تک‌زبانه دست‌نخورده).
     */
    private function normalizeLocale(?string $locale): ?string
    {
        if ($locale === null || $locale === '') {
            return null;
        }

        if (! class_exists(\Modules\Translation\Support\Locales::class)) {
            return null;
        }

        try {
            if (! module_active('translation')) {
                return null;
            }

            return \Modules\Translation\Support\Locales::byCode($locale) !== null ? $locale : null;
        } catch (Throwable) {
            // جدول زبان‌ها هنوز migrate نشده یا ماژول نیمه‌نصب است ⇒ زبان را عوض نکن
            return null;
        }
    }
}
