<?php

namespace Modules\BalePay\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\BalePay\Services\BaleClient;
use Modules\BalePay\Support\BaleSettings;
use Modules\Shop\Services\PaymentService;
use Throwable;

/**
 * فروشگاه ‹ تنظیمات بله‌پی — ۲۰۲۶-۱۲-۰۷.
 *
 * توکن‌ها هرگز در HTML برنمی‌گردند: فیلد خالی یعنی «همان قبلی بماند»، پاک‌کردن
 * فقط با تیک «حذف». ثبت وب‌هوک فقط از آدرس https عمومی — نصب لوکال همان توکن
 * بازوی سایت زنده را دارد و ثبت وب‌هوک از آن، پرداخت‌های واقعی را به لپ‌تاپ
 * می‌فرستاد.
 */
class BaleSettingsController extends Controller
{
    public function edit(PaymentService $payments): View
    {
        $stored = [];
        foreach (array_keys(BaleSettings::FIELDS) as $key) {
            $stored[$key] = BaleSettings::stored($key);
        }

        $secrets = [];
        foreach (BaleSettings::SECRETS as $key) {
            $secrets[$key] = [
                'mask'   => BaleSettings::mask($stored[$key]),
                'source' => $stored[$key] !== null ? 'panel' : (filled(BaleSettings::envValue($key)) ? 'env' : null),
            ];
        }

        $secret = (string) config('bale-pay.webhook_secret', '');
        $url    = $secret !== '' ? route('bale-pay.webhook', ['secret' => $secret]) : null;

        return view('bale-pay::admin.settings', [
            'stored'      => $stored,
            'envUsername' => BaleSettings::envValue('bale_bot_username'),
            'secrets'     => $secrets,
            'enabled'     => (bool) config('bale-pay.enabled'),
            'configured'  => BaleSettings::configured(),
            'active'      => (module_active('shop') && array_key_exists('bale', $payments->getActiveGateways()))
                || (module_active('academy') && \Modules\Academy\Services\AcademyBalePayment::configured()),
            'webhookUrl'  => $url ? $this->maskUrl($url) : null,
            'urlProblem'  => $url ? $this->publicUrlProblem($url) : null,
            'paymentSettings' => Route::has('admin.shop.payment-settings.edit') ? route('admin.shop.payment-settings.edit') : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bale_bot_username'   => ['nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]+$/'],
            'bale_bot_token'      => ['nullable', 'string', 'max:200', 'regex:/^\S+$/'],
            'bale_provider_token' => ['nullable', 'string', 'max:200', 'regex:/^\S+$/'],
            // در مسیر وب‌هوک می‌نشیند ⇒ فقط نویسه‌های امن آدرس
            'bale_webhook_secret' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{16,128}$/'],
        ], [
            'bale_bot_username.regex'   => 'نام کاربری بازو فقط حروف لاتین، رقم و _ است.',
            'bale_bot_token.regex'      => 'توکن بازو فاصله ندارد.',
            'bale_provider_token.regex' => 'توکن پرداخت فاصله ندارد.',
            'bale_webhook_secret.regex' => 'راز وب‌هوک ۱۶ تا ۱۲۸ نویسه از حروف لاتین، رقم، - و _ است.',
        ]);

        if (filled($data['bale_bot_username'] ?? null)) {
            $data['bale_bot_username'] = ltrim($data['bale_bot_username'], '@');
        }

        $oldSecret = (string) config('bale-pay.webhook_secret', '');
        if ($request->boolean('generate_webhook_secret')) {
            $data['bale_webhook_secret'] = Str::random(48);
        }

        // محرمانه‌ها: خالی ⇒ دست نخورد؛ تیک «حذف» ⇒ برگشت به .env
        foreach (BaleSettings::SECRETS as $key) {
            if (($data[$key] ?? null) !== null) {
                continue;
            }
            if ($request->boolean('clear_' . $key)) {
                $data[$key] = '';
            } else {
                unset($data[$key]);
            }
        }

        $data['bale_enabled'] = $request->boolean('bale_enabled');

        BaleSettings::save($data);

        $message = 'تنظیمات بله‌پی ذخیره شد.';
        if ($oldSecret !== '' && (string) config('bale-pay.webhook_secret', '') !== $oldSecret) {
            $message .= ' راز وب‌هوک عوض شد: «ثبت وب‌هوک در بله» را دوباره بزنید، وگرنه پرداخت‌ها به سایت نمی‌رسند.';
        }

        return redirect()->route('admin.bale-pay.settings')->with('success', $message);
    }

    /** `setWebhook` با آدرس همین سایت (فرم + تأیید با getWebhookInfo — BaleClient::setWebhook) */
    public function registerWebhook(): RedirectResponse
    {
        $back = redirect()->route('admin.bale-pay.settings');

        if (! BaleSettings::configured()) {
            return $back->with('error', 'اول توکن و نام کاربری بازو را ذخیره کنید.');
        }

        $secret = (string) config('bale-pay.webhook_secret', '');
        if ($secret === '') {
            return $back->with('error', 'راز وب‌هوک خالی است — اول یک راز بسازید و ذخیره کنید.');
        }

        $url = route('bale-pay.webhook', ['secret' => $secret]);
        if ($problem = $this->publicUrlProblem($url)) {
            return $back->with('error', $problem);
        }

        try {
            app(BaleClient::class)->setWebhook($url);
        } catch (Throwable $e) {
            return $back->with('error', 'ثبت وب‌هوک ناموفق بود: ' . $this->maskError($e->getMessage()));
        }

        return $back->with('success', 'وب‌هوک در بله ثبت شد.');
    }

    /** `getWebhookInfo` — فقط خواندنی؛ از نصب لوکال هم بی‌خطر است */
    public function webhookInfo(): RedirectResponse
    {
        $back = redirect()->route('admin.bale-pay.settings');

        if (! BaleSettings::configured()) {
            return $back->with('error', 'اول توکن و نام کاربری بازو را ذخیره کنید.');
        }

        try {
            $info = (array) app(BaleClient::class)->call('getWebhookInfo');
        } catch (Throwable $e) {
            return $back->with('error', 'دریافت وضعیت وب‌هوک ناموفق بود: ' . $this->maskError($e->getMessage()));
        }

        $secret     = (string) config('bale-pay.webhook_secret', '');
        $expected   = $secret !== '' ? route('bale-pay.webhook', ['secret' => $secret]) : '';
        $registered = (string) ($info['url'] ?? '');

        return $back->with('webhook_info', [
            'url'        => $registered !== '' ? $this->maskUrl($registered) : null,
            'matches'    => $expected !== '' && hash_equals($expected, $registered),
            'pending'    => (int) ($info['pending_update_count'] ?? 0),
            'last_error' => isset($info['last_error_message']) ? $this->maskError((string) $info['last_error_message']) : null,
            'last_error_at' => isset($info['last_error_date']) ? date('Y-m-d H:i', (int) $info['last_error_date']) : null,
        ]);
    }

    /**
     * بله فقط به https عمومی وب‌هوک می‌فرستد؛ و ثبت از نصب لوکال، وب‌هوک
     * سایت زنده را (همان توکن) جابه‌جا می‌کرد. null یعنی مشکلی نیست.
     */
    private function publicUrlProblem(string $url): ?string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host   = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));

        $local = $host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)
            || Str::endsWith($host, ['.localhost', '.test', '.local'])
            || (filter_var($host, FILTER_VALIDATE_IP) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));

        if ($local) {
            return 'این نصب روی آدرس لوکال (' . $host . ') است؛ وب‌هوک فقط از سایت اصلی ثبت می‌شود — وگرنه پرداخت‌های واقعی به این‌جا می‌آمد.';
        }

        if ($scheme !== 'https') {
            return 'بله فقط به آدرس https وب‌هوک می‌فرستد؛ APP_URL سایت را https کنید.';
        }

        return null;
    }

    /** راز وب‌هوک در آدرس ⇒ «••••» + چهار نویسه‌ی آخر */
    private function maskUrl(string $url): string
    {
        return (string) preg_replace_callback(
            '#(/webhooks/bale/)([^/?\#]+)#',
            fn ($m) => $m[1] . BaleSettings::mask(rawurldecode($m[2])),
            $url,
        );
    }

    private function maskError(string $message): string
    {
        foreach (['bot_token', 'provider_token', 'webhook_secret'] as $key) {
            $secret = (string) config('bale-pay.' . $key, '');
            if ($secret !== '') {
                $message = str_replace($secret, '••••', $message);
            }
        }

        return $message;
    }
}
