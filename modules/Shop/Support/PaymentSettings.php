<?php

namespace Modules\Shop\Support;

use App\Models\Setting;
use App\Support\SettingsMemo;
use Throwable;

/**
 * تنظیمات درگاه‌های پرداخت از پنل ادمین (فروشگاه ‹ تنظیمات پرداخت) — ۲۰۲۶-۱۲-۰۷.
 *
 * منبع مقدار هر فیلد به این ترتیب است:
 *  ۱. مقداری که در پنل ذخیره شده (جدول `settings`)
 *  ۲. وگرنه همان `.env` / `Config/payment.php` (پشتیبان)
 *
 * «خالی در پنل» یعنی «همان مقدار .env»، نه «خالی». مقدارها روی `config('payment.*')`
 * سوار می‌شوند تا بقیه‌ی کد (درگاه‌ها، `PaymentService::getActiveGateways()`) فقط
 * یک منبع حقیقت ببینند — همان الگوی ماژول BalePay.
 */
class PaymentSettings
{
    /** کلید تنظیم ⇒ [کلید config، نوع] */
    public const FIELDS = [
        'payment_default_gateway'      => ['payment.default_gateway', 'string'],
        'payment_offline_enabled'      => ['payment.gateways.offline.enabled', 'bool'],
        'payment_offline_bank'         => ['payment.gateways.offline.bank_accounts.0.bank', 'string'],
        'payment_offline_owner'        => ['payment.gateways.offline.bank_accounts.0.owner', 'string'],
        'payment_offline_card'         => ['payment.gateways.offline.bank_accounts.0.card', 'string'],
        'payment_offline_sheba'        => ['payment.gateways.offline.bank_accounts.0.sheba', 'string'],
        'payment_zarinpal_enabled'     => ['payment.gateways.zarinpal.enabled', 'bool'],
        'payment_zarinpal_merchant_id' => ['payment.gateways.zarinpal.merchant_id', 'string'],
        'payment_zarinpal_sandbox'     => ['payment.gateways.zarinpal.sandbox', 'bool'],
    ];

    /** فیلدهایی که هرگز در HTML برنمی‌گردند (فقط «ذخیره شده» + چهار نویسه‌ی آخر) */
    public const SECRETS = ['payment_zarinpal_merchant_id'];


    /**
     * سوارکردن مقدارهای پنل روی config. هر بار از روی همان پایه‌ی .env، پس صدا
     * زدن دوباره (بعد از ذخیره) مقدار پاک‌شده را به .env برمی‌گرداند.
     */
    public static function apply(): void
    {
        $baseline = self::baseline();

        foreach (self::FIELDS as $key => [$configKey, $type]) {
            $stored = self::stored($key);
            config([$configKey => $stored === null ? $baseline[$configKey] : self::cast($stored, $type)]);
        }

        // کارت‌به‌کارت بدون شماره کارت یا شبا در تسویه‌حساب نشان داده نمی‌شود:
        // گزینه‌ی پرداختی با حساب خالی/ساختگی از نبودش بدتر است.
        $account = (array) config('payment.gateways.offline.bank_accounts.0', []);
        $hasAccount = filled($account['card'] ?? null) || filled($account['sheba'] ?? null);
        config(['payment.gateways.offline.enabled' => (bool) config('payment.gateways.offline.enabled') && $hasAccount]);
    }

    /**
     * مقدار ذخیره‌شده در پنل؛ null یعنی «ست نشده ⇒ .env».
     */
    public static function stored(string $key): ?string
    {
        // مقدار خام، نه `Setting::get()`: آن مقدار boolean را به true/false تبدیل
        // می‌کند (false ⇒ '' ⇒ «ست نشده») و قلاب ترجمه‌ی زبان را هم رویش می‌زند.
        try {
            $row = app(SettingsMemo::class)->row($key);
        } catch (Throwable) {
            return null;   // جدول settings هنوز نیست (نصب تازه)
        }

        $value = $row[0] ?? null;

        return ($value === null || $value === '') ? null : (string) $value;
    }

    /** مقدار .env / فایل config یک فیلد (برای نمایش «از .env» در فرم) */
    public static function envValue(string $key): mixed
    {
        return self::baseline()[self::FIELDS[$key][0]] ?? null;
    }

    /**
     * ذخیره‌ی فرم پنل. رشته‌ی خالی ردیف را پاک می‌کند (⇒ برگشت به .env).
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::FIELDS)) {
                continue;
            }

            if ($value === null || $value === '') {
                Setting::where('key', $key)->delete();
                app(SettingsMemo::class)->flush();   // حذف گروهی رویداد مدل نمی‌زند

                continue;
            }

            $type = self::FIELDS[$key][1];
            Setting::updateOrCreate(['key' => $key], [
                'value' => $type === 'bool' ? ($value ? '1' : '0') : trim((string) $value),
                'type'  => $type === 'bool' ? 'boolean' : 'string',
                'group' => 'payment',
            ]);
        }

        self::apply();
    }

    /** «••••ab12» برای نمایش یک مقدار محرمانه‌ی ذخیره‌شده */
    public static function mask(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return '••••' . mb_substr($value, -4);
    }

    /**
     * مقدارهای .env/فایل config پیش از سوارشدن پنل. در container نگه داشته
     * می‌شود نه در property ایستا، تا با هر نمونه‌ی تازه‌ی برنامه (هر تست) از نو
     * خوانده شود و config دست‌کاری‌شده‌ی یک تست به تست بعدی نشت نکند.
     *
     * @return array<string, mixed>
     */
    private static function baseline(): array
    {
        if (! app()->bound('shop.payment-settings.baseline')) {
            $baseline = [];
            foreach (self::FIELDS as [$configKey]) {
                $baseline[$configKey] = config($configKey);
            }
            app()->instance('shop.payment-settings.baseline', $baseline);
        }

        return app('shop.payment-settings.baseline');
    }

    private static function cast(string $value, string $type): mixed
    {
        return $type === 'bool' ? filter_var($value, FILTER_VALIDATE_BOOLEAN) : $value;
    }
}
