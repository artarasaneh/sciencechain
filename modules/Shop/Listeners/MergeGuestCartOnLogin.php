<?php

namespace Modules\Shop\Listeners;

use Illuminate\Auth\Events\Login;
use Modules\Shop\Services\CartService;
use Throwable;

/**
 * سبد مهمان بعد از ورود نگه داشته می‌شود — ۲۰۲۶-۱۲-۰۹.
 *
 * مسیر واقعی بای‌سل: مهمان محصول را به سبد اضافه می‌کند ⇒ «تسویه‌حساب» (پشت
 * `auth`) ⇒ ورود با پیامک ⇒ برگشت به تسویه‌حساب. بدون این شنونده سبد کاربر
 * خالی بود و مشتری به «سبد خرید شما خالی است» برمی‌گشت. همه‌ی راه‌های ورود
 * (پیامک، ایمیل، ثبت‌نام، «مرا به خاطر بسپار») رویداد `Login` می‌زنند.
 *
 * شناسه‌ی سشن در این لحظه عوض شده است (`SessionGuard::login()` پیش از رویداد
 * `migrate(true)` می‌زند)؛ کلید سبد مهمان در *داده*‌ی سشن است و سالم مانده
 * (`CartService::sessionId()`).
 */
class MergeGuestCartOnLogin
{
    public function __construct(private readonly CartService $carts) {}

    public function handle(Login $event): void
    {
        // ورود بدون سشن (گارد توکنی/کنسول) سبد مهمانی ندارد
        if (! request()->hasSession()) {
            return;
        }

        try {
            $this->carts->mergeGuestCart((int) $event->user->getAuthIdentifier());
        } catch (Throwable $e) {
            // ورود مشتری نباید به‌خاطر سبد خرید بشکند
            report($e);
        }
    }
}
