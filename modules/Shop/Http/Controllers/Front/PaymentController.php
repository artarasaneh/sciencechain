<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Payment;
use Modules\Shop\Services\CartService;
use Modules\Shop\Services\PaymentService;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly CartService    $cartService,
    ) {}

    /**
     * شروع پرداخت — ساخت Payment و ریدایرکت به درگاه
     */
    public function initiate(Request $request): RedirectResponse
    {
        if (! session('checkout.ready')) {
            return redirect()->route('shop.checkout.review')
                ->with('error', 'لطفاً ابتدا فرایند سفارش را تکمیل کنید.');
        }

        $cart = $this->cartService->getCart();

        if ($cart->isEmpty()) {
            return redirect()->route('shop.cart.index')
                ->with('error', 'سبد خرید شما خالی است.');
        }

        // محاسبه مبلغ نهایی از session checkout
        $subtotal  = $cart->subtotal();
        $discount  = $cart->couponDiscount();
        $shipping  = (int) session('checkout.shipping_cost', 0);

        if ($cart->coupon?->type === 'free_shipping') {
            $shipping = 0;
        }

        $total = max(0, $subtotal - $discount + $shipping);

        // درگاه پیش‌فرض از config — می‌توان از form هم دریافت کرد
        $gateway = $request->input('gateway', config('payment.default_gateway', 'zarinpal'));

        $response = $this->paymentService->initiate(
            amount:   $total,
            gateway:  $gateway,
            userId:   auth()->id(),
            currency: config('shop.currency', 'IRR'),
        );

        // ذخیره اطلاعات checkout در gateway_data — OrderService در فاز ۵ از آن استفاده می‌کند
        $payment = Payment::where('user_id', auth()->id())
            ->where('status', Payment::STATUS_PROCESSING)
            ->latest()
            ->first();

        if ($payment) {
            $payment->update([
                'gateway_data' => array_merge($payment->gateway_data ?? [], [
                    'cart_id'         => $cart->id,
                    'address_id'      => session('checkout.address_id'),
                    'shipping_method' => session('checkout.shipping_method'),
                    'shipping_cost'   => session('checkout.shipping_cost', 0),
                ]),
            ]);
        }

        if (! $response->success) {
            return redirect()->route('shop.checkout.review')
                ->with('error', 'خطا در اتصال به درگاه پرداخت: ' . $response->errorMessage);
        }

        // برای درگاه آفلاین ریدایرکت به صفحه آپلود رسید
        return redirect()->away($response->redirectUrl);
    }

    /**
     * بازگشت از درگاه — تایید پرداخت
     */
    public function callback(Request $request, string $gateway): RedirectResponse
    {
        $ref = $request->query('payment_ref', '');

        if (! $ref) {
            return redirect()->route('shop.payment.failed')
                ->with('error', 'رفرنس پرداخت یافت نشد.');
        }

        try {
            $payment  = $this->paymentService->findByRef($ref);
            $response = $this->paymentService->verify($request, $payment);
        } catch (\Throwable $e) {
            return redirect()->route('shop.payment.failed')
                ->with('error', 'خطا در تایید پرداخت: ' . $e->getMessage());
        }

        if ($response->success) {
            // پاک کردن session checkout
            session()->forget(['checkout.address_id', 'checkout.shipping_method',
                               'checkout.shipping_cost', 'checkout.cart_id', 'checkout.ready']);

            $this->cartService->clear();

            return redirect()->route('shop.payment.success', ['payment_ref' => $payment->payment_ref]);
        }

        return redirect()->route('shop.payment.failed')
            ->with('error', $response->errorMessage);
    }

    /**
     * لغو پرداخت توسط کاربر (Stripe cancel_url)
     */
    public function cancel(Request $request): RedirectResponse
    {
        $ref = $request->query('payment_ref', '');

        if ($ref) {
            Payment::where('payment_ref', $ref)
                ->where('status', Payment::STATUS_PROCESSING)
                ->update(['status' => Payment::STATUS_FAILED, 'error_message' => 'لغو توسط کاربر']);
        }

        return redirect()->route('shop.checkout.review')
            ->with('error', 'پرداخت لغو شد. می‌توانید دوباره تلاش کنید.');
    }

    /**
     * صفحه موفقیت
     */
    public function success(Request $request): View|RedirectResponse
    {
        $ref = $request->query('payment_ref', '');

        try {
            $payment = $this->paymentService->findByRef($ref);
        } catch (\Throwable) {
            return redirect()->route('shop.cart.index');
        }

        if (! $payment->isCompleted()) {
            return redirect()->route('shop.payment.failed');
        }

        return view('shop::front.payment.success', compact('payment'));
    }

    /**
     * صفحه شکست پرداخت
     */
    public function failed(Request $request): View
    {
        $error = session('error', 'پرداخت ناموفق بود.');
        return view('shop::front.payment.failed', compact('error'));
    }

    /**
     * فرم آپلود رسید پرداخت آفلاین
     */
    public function offlineForm(Request $request): View|RedirectResponse
    {
        $ref = $request->query('payment_ref', '');

        try {
            $payment = $this->paymentService->findByRef($ref);
        } catch (\Throwable) {
            return redirect()->route('shop.cart.index');
        }

        $bankAccounts = config('payment.gateways.offline.bank_accounts', []);

        return view('shop::front.payment.offline', compact('payment', 'bankAccounts'));
    }

    /**
     * ثبت رسید پرداخت آفلاین
     */
    public function offlineStore(Request $request): RedirectResponse
    {
        $ref = $request->query('payment_ref', '');

        try {
            $payment  = $this->paymentService->findByRef($ref);
            $response = $this->paymentService->verify($request, $payment);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($response->success) {
            session()->forget(['checkout.address_id', 'checkout.shipping_method',
                               'checkout.shipping_cost', 'checkout.cart_id', 'checkout.ready']);
            $this->cartService->clear();

            return redirect()->route('shop.payment.success', ['payment_ref' => $payment->payment_ref]);
        }

        return back()->withErrors($response->errorMessage);
    }
}
