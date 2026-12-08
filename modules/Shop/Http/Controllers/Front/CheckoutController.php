<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Address;
use Modules\Shop\Services\CartService;
use Modules\Shop\Services\CouponService;
use Modules\Shop\Services\ShippingService;
use Modules\Shop\Services\TaxService;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
        private readonly ShippingService $shippingService,
        private readonly TaxService $taxService,
    ) {}

    /** گام ۱ — انتخاب یا ثبت آدرس تحویل */
    public function stepAddress(): View|RedirectResponse
    {
        $cart = $this->cartService->getCart();
        if ($cart->isEmpty()) {
            return redirect()->route('shop.cart.index')->with('error', 'سبد خرید شما خالی است.');
        }

        // سبد مجازی (دوره، فایل) نه آدرس می‌خواهد نه روش ارسال. همه‌ی پیوندهای «تسویه‌حساب» به همین
        // گام می‌آیند، پس رد شدن همین‌جا کافی است.
        if (! $cart->needsShipping()) {
            $this->forgetShipping();

            return redirect()->route('shop.checkout.coupon');
        }

        $addresses = Address::where('user_id', auth()->id())->latest()->get();

        return view('shop::front.checkout.step-address', compact('cart', 'addresses'));
    }

    /** پردازش گام ۱ */
    public function postAddress(Request $request): RedirectResponse
    {
        if ($request->input('address_action') === 'new') {
            // «فیلد تلفن» از پنل Customizer: hidden/optional = اختیاری، required = اجباری
            $phoneMode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_phone', 'required');
            // «نام شرکت»/«ادامه‌ی آدرس»: hidden = نادیده‌گرفته می‌شود، optional = اختیاری، required = اجباری
            $companyMode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_company', 'optional');
            $address2Mode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_address2', 'optional');
            $data = $request->validate([
                'company'       => [$companyMode === 'required' ? 'required' : 'nullable', 'string', 'max:100'],
                'address2'      => [$address2Mode === 'required' ? 'required' : 'nullable', 'string', 'max:300'],
                'title'         => ['required', 'string', 'max:50'],
                'receiver_name' => ['required', 'string', 'max:100'],
                'phone'         => [$phoneMode === 'required' ? 'required' : 'nullable', 'string', 'max:15'],
                'province'      => ['required', 'string', 'max:60'],
                'city'          => ['required', 'string', 'max:60'],
                'district'      => ['nullable', 'string', 'max:60'],
                'address'       => ['required', 'string', 'max:300'],
                'postal_code'   => ['nullable', 'string', 'max:10'],
            ]);

            $data['user_id'] = auth()->id();
            $data['phone'] = $data['phone'] ?? ''; // ستون phone در DB اجباری (NOT NULL) است
            // فیلد پنهان‌شده هرگز ذخیره نمی‌شود (حتی اگر دستی ارسال شود)
            if ($companyMode === 'hidden') { $data['company'] = null; }
            if ($address2Mode === 'hidden') { $data['address2'] = null; }
            $address = Address::create($data);
            $addressId = $address->id;
        } else {
            $request->validate(['address_id' => ['required', 'exists:addresses,id']]);
            $addressId = (int) $request->address_id;
            // بررسی مالکیت آدرس
            Address::where('id', $addressId)->where('user_id', auth()->id())->firstOrFail();
        }

        session(['checkout.address_id' => $addressId]);

        return redirect()->route('shop.checkout.shipping');
    }

    /** گام ۲ — انتخاب روش ارسال */
    public function stepShipping(): View|RedirectResponse
    {
        $cart = $this->cartService->getCart();
        if (! $cart->needsShipping()) {
            $this->forgetShipping();

            return redirect()->route('shop.checkout.coupon');
        }

        if (! session('checkout.address_id')) {
            return redirect()->route('shop.checkout.address');
        }

        $address = Address::find(session('checkout.address_id'));

        // روش‌های ارسال واقعی از ShippingService
        if ($address) {
            $shippingMethods = $this->shippingService->getAvailableMethods($cart, $address)
                ->map(fn ($method) => [
                    'id'   => $method->id,
                    'name' => $method->name . ' (' . $method->estimatedDeliveryText() . ')',
                    'cost' => $this->shippingService->calculateCost($method, $cart),
                ]);
        } else {
            $shippingMethods = collect();
        }

        // fallback اگر هیچ روشی تعریف نشده
        if ($shippingMethods->isEmpty()) {
            $shippingMethods = collect([
                ['id' => 'standard', 'name' => 'ارسال معمولی (۳–۵ روز)', 'cost' => 30000],
            ]);
        }

        return view('shop::front.checkout.step-shipping', compact('cart', 'shippingMethods'));
    }

    /** پردازش گام ۲ */
    public function postShipping(Request $request): RedirectResponse
    {
        $request->validate(['shipping_method' => ['required']]);

        $methodId = $request->shipping_method;
        $cart     = $this->cartService->getCart();

        // تلاش برای یافتن روش واقعی
        $method = \Modules\Shop\Models\ShippingMethod::find($methodId);

        if ($method) {
            $cost = $this->shippingService->calculateCost($method, $cart);
            session([
                'checkout.shipping_method'      => $method->name,
                'checkout.shipping_method_id'   => $method->id,
                'checkout.shipping_cost'        => $cost,
            ]);
        } else {
            // fallback برای روش‌های از‌پیش‌تعریف‌شده
            $fallbackCosts = ['standard' => 30000, 'express' => 60000];
            session([
                'checkout.shipping_method' => $methodId,
                'checkout.shipping_cost'   => $fallbackCosts[$methodId] ?? 0,
            ]);
        }

        return redirect()->route('shop.checkout.coupon');
    }

    /** گام ۳ — اعمال کد تخفیف */
    public function stepCoupon(): View|RedirectResponse
    {
        $cart          = $this->cartService->getCart();
        $needsShipping = $cart->needsShipping();

        if (! $needsShipping) {
            $this->forgetShipping();
        } elseif (! session('checkout.shipping_method')) {
            return redirect()->route('shop.checkout.shipping');
        }

        $summary = $this->buildSummary($cart);

        return view('shop::front.checkout.step-coupon', compact('cart', 'summary', 'needsShipping'));
    }

    /** پردازش گام ۳ */
    public function postCoupon(Request $request): RedirectResponse
    {
        if ($request->filled('code')) {
            try {
                $cart   = $this->cartService->getCart();
                $coupon = $this->couponService->validate($request->code, $cart);
                $cart->update(['coupon_id' => $coupon->id]);
            } catch (\RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return redirect()->route('shop.checkout.review');
    }

    /** گام ۴ — مرور نهایی و پرداخت */
    public function stepReview(): View|RedirectResponse
    {
        $cart          = $this->cartService->getCart();
        $needsShipping = $cart->needsShipping();

        if (! $needsShipping) {
            $this->forgetShipping();
            $address = null;
        } elseif (! session('checkout.address_id')) {
            return redirect()->route('shop.checkout.address');
        } else {
            $address = Address::findOrFail(session('checkout.address_id'));
        }

        $summary = $this->buildSummary($cart);

        return view('shop::front.checkout.step-review', compact('cart', 'address', 'summary', 'needsShipping'));
    }

    /**
     * نهایی کردن سفارش — رد به درگاه پرداخت (فاز ۴)
     */
    public function placeOrder(Request $request): RedirectResponse
    {
        // «متن قوانین» از پنل Customizer: اگر خالی نباشد، پذیرش قوانین اجباری است
        if (trim((string) \App\Models\Setting::get('bootstrap_theme_shop_checkout_terms_text', 'من [terms] سایت را خوانده‌ام و آن را می‌پذیرم.')) !== '') {
            $request->validate(['accept_terms' => ['accepted']], ['accept_terms.accepted' => 'برای ادامه باید قوانین را بپذیرید.']);
        }

        $cart = $this->cartService->getCart();
        if ($cart->isEmpty()) {
            return redirect()->route('shop.cart.index')->with('error', 'سبد خرید خالی است.');
        }

        // اطلاعات checkout از session ذخیره می‌شود تا OrderService در فاز ۵ استفاده کند
        session([
            'checkout.cart_id'  => $cart->id,
            'checkout.ready'    => true,
        ]);

        // فاز ۴: PaymentController::initiate() رد می‌شود
        return $this->toPaymentInitiate();
    }

    /**
     * رد به `shop.payment.initiate` — با **307**، نه 302.
     *
     * آن روت فقط POST است (پرداخت می‌سازد، پس پشت CSRF می‌ماند). 302 مرورگر
     * را با GET به آن می‌فرستاد ⇒ ۴۰۴، یعنی هیچ سفارشی از تسویه‌حساب به
     * درگاه نمی‌رسید. تست‌ها این را نمی‌دیدند چون خودِ initiate را مستقیم POST
     * می‌کردند. 307 همان POST (با همان توکن CSRF) را تکرار می‌کند.
     */
    private function toPaymentInitiate(): RedirectResponse
    {
        return redirect()->route('shop.payment.initiate', [], 307)
            ->with('info', 'در حال انتقال به درگاه پرداخت...');
    }

    /**
     * پاک‌کردن آدرس و ارسالِ session برای سبد مجازی، تا انتخابِ تسویه‌ی ناتمامِ قبلی (با کالای فیزیکی)
     * به خلاصه‌ی مالی و سفارش نرسد.
     *
     * @return void
     */
    private function forgetShipping(): void
    {
        session()->forget(['checkout.address_id', 'checkout.shipping_method',
                           'checkout.shipping_method_id', 'checkout.shipping_cost']);
    }

    /**
     * ساخت خلاصه مالی سفارش
     *
     * @return array{subtotal: int, discount: int, shipping: int, tax: int, total: int}
     */
    private function buildSummary(object $cart): array
    {
        $subtotal     = $cart->subtotal();
        $discount     = $cart->couponDiscount();
        $shipping     = (int) session('checkout.shipping_cost', 0);

        // ارسال رایگان از طریق کوپن free_shipping
        if ($cart->coupon?->type === 'free_shipping') {
            $shipping = 0;
        }

        $afterDiscount = max(0, $subtotal - $discount);
        // محاسبه مالیات از TaxService
        $address = Address::find(session('checkout.address_id'));
        $taxData = ($address)
            ? $this->taxService->calculateForCart($cart, $address)
            : ['amount' => 0, 'breakdown' => []];
        $tax   = $taxData['amount'];
        $total = $afterDiscount + $shipping + $tax;

        return compact('subtotal', 'discount', 'shipping', 'tax', 'total');
    }
}
