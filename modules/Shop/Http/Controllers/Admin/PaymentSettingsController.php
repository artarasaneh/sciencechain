<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Modules\Shop\Services\PaymentService;
use Modules\Shop\Support\PaymentSettings;

/**
 * فروشگاه ‹ تنظیمات پرداخت — ۲۰۲۶-۱۲-۰۷.
 *
 * درگاه پیش‌فرض، کارت‌به‌کارت و زرین‌پال. هر فیلدی که خالی بماند از `.env`
 * خوانده می‌شود (`PaymentSettings`). درگاه‌هایی که ماژول جدا دارند (بله)
 * صفحه‌ی تنظیمات خودشان را دارند و این‌جا فقط لینکشان می‌آید.
 */
class PaymentSettingsController extends Controller
{
    public function edit(PaymentService $payments): View
    {
        $stored = [];
        foreach (array_keys(PaymentSettings::FIELDS) as $key) {
            $stored[$key] = PaymentSettings::stored($key);
        }

        return view('shop::admin.payment-settings.edit', [
            'stored'    => $stored,
            'env'       => collect(array_keys(PaymentSettings::FIELDS))
                ->mapWithKeys(fn ($k) => [$k => PaymentSettings::envValue($k)])->all(),
            'effective' => [
                'default'          => (string) config('payment.default_gateway'),
                'offline_enabled'  => (bool) config('payment.gateways.offline.enabled'),
                'zarinpal_enabled' => (bool) config('payment.gateways.zarinpal.enabled'),
                'zarinpal_sandbox' => (bool) config('payment.gateways.zarinpal.sandbox'),
            ],
            'merchantMask' => PaymentSettings::mask($stored['payment_zarinpal_merchant_id']),
            'gateways'     => $this->gatewayChoices(),
            'active'       => $payments->getActiveGateways(),
            'baleSettings' => Route::has('admin.bale-pay.settings') ? route('admin.bale-pay.settings') : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_default_gateway'  => ['nullable', 'string', 'in:' . implode(',', array_keys($this->gatewayChoices()))],
            'payment_offline_bank'     => ['nullable', 'string', 'max:100'],
            'payment_offline_owner'    => ['nullable', 'string', 'max:100'],
            // ارقام فارسی/عربی هم پذیرفته و یکدست می‌شوند (پایین)
            'payment_offline_card'     => ['nullable', 'string', 'max:30', 'regex:/^[\d۰-۹٠-٩\s\-]+$/u'],
            'payment_offline_sheba'    => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z\d۰-۹٠-٩\s]+$/u'],
            'payment_zarinpal_merchant_id' => ['nullable', 'string', 'max:64'],
        ], [
            'payment_default_gateway.in' => 'درگاه پیش‌فرض انتخاب‌شده معتبر نیست.',
            'payment_offline_card.regex' => 'شماره کارت فقط رقم و خط تیره است.',
            'payment_offline_sheba.regex' => 'شماره شبا فقط حروف لاتین و رقم است.',
        ]);

        $data['payment_offline_card']  = $this->digits($data['payment_offline_card'] ?? null);
        $data['payment_offline_sheba'] = $this->sheba($data['payment_offline_sheba'] ?? null);

        // کلید محرمانه: خالی یعنی «همان قبلی بماند»؛ پاک‌کردن فقط با تیک «حذف»
        if (($data['payment_zarinpal_merchant_id'] ?? null) === null) {
            if ($request->boolean('clear_zarinpal_merchant_id')) {
                $data['payment_zarinpal_merchant_id'] = '';
            } else {
                unset($data['payment_zarinpal_merchant_id']);
            }
        }

        $data['payment_offline_enabled']  = $request->boolean('payment_offline_enabled');
        $data['payment_zarinpal_enabled'] = $request->boolean('payment_zarinpal_enabled');
        $data['payment_zarinpal_sandbox'] = $request->boolean('payment_zarinpal_sandbox');

        PaymentSettings::save($data);

        $message = 'تنظیمات پرداخت ذخیره شد.';
        if ($data['payment_offline_enabled'] && ! config('payment.gateways.offline.enabled')) {
            $message .= ' کارت‌به‌کارت تا شماره کارت یا شبا وارد نشود در تسویه‌حساب نشان داده نمی‌شود.';
        }

        return redirect()->route('admin.shop.payment-settings.edit')->with('success', $message);
    }

    /**
     * همه‌ی درگاه‌هایی که می‌شود پیش‌فرض کرد: آن‌هایی که در config ردیف دارند
     * (درگاه ماژولی مثل بله ردیفش را خودش وقتی پیکربندی شده می‌گذارد).
     *
     * @return array<string, string>
     */
    private function gatewayChoices(): array
    {
        $choices = [];
        foreach ((array) config('payment.gateways', []) as $name => $settings) {
            $choices[$name] = (string) ($settings['label'] ?? $name);
        }

        return $choices;
    }

    /** ارقام فارسی/عربی ⇒ لاتین، و قالب ۴تایی برای کارت ۱۶ رقمی */
    private function digits(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $latin = strtr($value, array_combine(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ));
        $only = preg_replace('/\D/', '', $latin);

        return strlen($only) === 16 ? implode('-', str_split($only, 4)) : trim($latin);
    }

    private function sheba(?string $value): ?string
    {
        $digits = $this->digits($value);

        return $digits === null ? null : strtoupper(preg_replace('/\s+/', '', $digits));
    }
}
