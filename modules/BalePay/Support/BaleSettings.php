<?php

namespace Modules\BalePay\Support;

use App\Models\Setting;
use App\Support\SettingsMemo;
use Throwable;

/**
 * تنظیمات «پرداخت با بله» از پنل ادمین (فروشگاه ‹ تنظیمات بله‌پی) — ۲۰۲۶-۱۲-۰۷.
 *
 * منبع هر مقدار: اول جدول `settings` (پنل)، وگرنه `.env` / `Config/config.php`.
 * مقدارها روی `config('bale-pay.*')` سوار می‌شوند و همین‌جا درگاه در
 * `config('payment.gateways.bale')` معرفی می‌شود — یک منبع حقیقت برای درگاه،
 * وب‌هوک و کلاینت.
 */
class BaleSettings
{
    /** کلید تنظیم ⇒ [کلید config، نوع] */
    public const FIELDS = [
        'bale_enabled'        => ['bale-pay.enabled', 'bool'],
        'bale_bot_username'   => ['bale-pay.bot_username', 'string'],
        'bale_bot_token'      => ['bale-pay.bot_token', 'string'],
        'bale_provider_token' => ['bale-pay.provider_token', 'string'],
        'bale_webhook_secret' => ['bale-pay.webhook_secret', 'string'],
    ];

    /** هرگز در HTML برنمی‌گردند — فقط «ذخیره شده» + چهار نویسه‌ی آخر */
    public const SECRETS = ['bale_bot_token', 'bale_provider_token', 'bale_webhook_secret'];

    public const LABEL = 'پرداخت با بله';


    public static function apply(): void
    {
        $baseline = self::baseline();

        foreach (self::FIELDS as $key => [$configKey, $type]) {
            $stored = self::stored($key);
            config([$configKey => $stored === null
                ? $baseline[$configKey]
                : ($type === 'bool' ? filter_var($stored, FILTER_VALIDATE_BOOLEAN) : $stored)]);
        }

        // ⚠️ `PaymentService::extend()` درگاه را فقط «قابل‌ساخت» می‌کند؛ فهرست
        // روش‌های پرداخت تسویه‌حساب از `config('payment.gateways')` می‌آید. ماژول
        // خودش را معرفی می‌کند — فقط وقتی پیکربندی شده، چون گزینه‌ای که با
        // «پیکربندی نشده» رد شود از نبودش بدتر است. خاموش‌شده از پنل ردیفش
        // می‌ماند (enabled=false) تا در صفحه‌ی تنظیمات پرداخت دیده شود.
        $gateways = (array) config('payment.gateways', []);
        if (self::configured()) {
            $gateways['bale'] = ['enabled' => (bool) config('bale-pay.enabled'), 'label' => self::LABEL];
        } else {
            unset($gateways['bale']);
        }
        config(['payment.gateways' => $gateways]);
    }

    /** توکن و نام کاربری بازو هر دو هست */
    public static function configured(): bool
    {
        return (string) config('bale-pay.bot_token', '') !== ''
            && (string) config('bale-pay.bot_username', '') !== '';
    }

    /** مقدار خام ذخیره‌شده در پنل؛ null یعنی «ست نشده ⇒ .env» */
    public static function stored(string $key): ?string
    {
        // خام، نه `Setting::get()`: آن boolean را cast می‌کند (false ⇒ «خالی»)
        try {
            $row = app(SettingsMemo::class)->row($key);
        } catch (Throwable) {
            return null;   // جدول settings هنوز نیست (نصب تازه)
        }

        $value = $row[0] ?? null;

        return ($value === null || $value === '') ? null : (string) $value;
    }

    /** مقدار .env یک فیلد (برای نمایش «از .env» در فرم) */
    public static function envValue(string $key): mixed
    {
        return self::baseline()[self::FIELDS[$key][0]] ?? null;
    }

    /**
     * رشته‌ی خالی/null ردیف را پاک می‌کند (⇒ برگشت به .env).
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

            $bool = self::FIELDS[$key][1] === 'bool';
            Setting::updateOrCreate(['key' => $key], [
                'value' => $bool ? ($value ? '1' : '0') : trim((string) $value),
                'type'  => $bool ? 'boolean' : 'string',
                'group' => 'bale-pay',
            ]);
        }

        self::apply();
    }

    public static function mask(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : '••••' . mb_substr($value, -4);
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
        if (! app()->bound('bale-pay.settings.baseline')) {
            $baseline = [];
            foreach (self::FIELDS as [$configKey]) {
                $baseline[$configKey] = config($configKey);
            }
            app()->instance('bale-pay.settings.baseline', $baseline);
        }

        return app('bale-pay.settings.baseline');
    }
}
