<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;

/**
 * سفارشِ با جمع ۰ (محصول رایگان، یا کد تخفیف ۱۰۰٪): بدون درگاه.
 *
 * قبلاً مبلغ ۰ مثل هر مبلغ دیگری به درگاه می‌رفت: زرین‌پال رد می‌کند و
 * کارت‌به‌کارت از مشتری فیش ۰ تومانی و انتظار برای ادمین می‌خواست. فروشگاهی
 * که محصول رایگان دارد (بای‌سل: ۹۳۰ محصول) باید آن را با «۰ تومان» و تحویلِ
 * فوری بدهد.
 *
 * سفارش **همین‌جا و هم‌زمان** ساخته می‌شود، نه در شنونده‌ی صف‌دارِ
 * `PaymentSucceeded`: صفحه‌ی موفقیت بلافاصله سفارش را نشان می‌دهد و محصول
 * دانلودی همان لحظه باید قابل تحویل باشد.
 *
 * دو محافظ در برابر ساخت انبوه سفارش جعلی (ورود از قبل اجباری است — گروه
 * روت `payment` پشت `auth` است):
 *  - سبدی که همه‌ی محصولاتش از قبل در سفارشی پرداخت‌شده‌ی همین کاربر هست،
 *    سفارش تازه نمی‌سازد (`ownsAll()`).
 *  - سقف تعداد سفارش رایگان در ساعت، برای هر کاربر و هر IP
 *    (`shop.free_orders_per_hour`).
 */
class FreeOrderService
{
    public const GATEWAY = 'free';

    public function __construct(private readonly OrderService $orders) {}

    /**
     * آیا کاربر همه‌ی محصولات این سبد را از قبل (در سفارشی پرداخت‌شده) دارد؟
     *
     * فقط برای سبدِ تماماً دانلودی: فایل یک‌بار گرفته می‌شود و برای همیشه در
     * «دانلودها» می‌ماند، ولی نمونه‌ی رایگانِ فیزیکی را می‌شود دوباره خواست.
     */
    public function ownsAll(int $userId, Cart $cart): bool
    {
        if ($cart->items->contains(fn ($item) => ! $item->product?->is_downloadable)) {
            return false;
        }

        $productIds = $cart->items->pluck('product_id')->filter()->unique();

        if ($productIds->isEmpty()) {
            return false;
        }

        $owned = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $userId)
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->whereIn('order_items.product_id', $productIds)
            ->distinct()
            ->count('order_items.product_id');

        return $owned >= $productIds->count();
    }

    /** از سقف سفارش رایگانِ این ساعت گذشته است؟ */
    public function tooManyAttempts(int $userId, ?string $ip): bool
    {
        $max = $this->maxPerHour();

        if ($max <= 0) {
            return false;   // ۰ یعنی بدون سقف
        }

        foreach ($this->limiterKeys($userId, $ip) as $key) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return true;
            }
        }

        return false;
    }

    /**
     * ساخت پرداختِ تکمیل‌شده‌ی ۰ تومانی + سفارش پرداخت‌شده از سبد.
     *
     * باید **پیش از خالی‌شدن سبد** صدا زده شود: اقلام سفارش از سبد خوانده
     * می‌شوند.
     *
     * @param  array{address_id?: int|null, shipping_method?: string|null, shipping_cost?: int|null}  $checkout
     *
     * @throws \Throwable
     */
    public function place(Cart $cart, int $userId, ?string $ip, array $checkout = []): Payment
    {
        $payment = DB::transaction(function () use ($cart, $userId, $checkout) {
            $ref = 'PAY-' . strtoupper(Str::random(12));

            $payment = Payment::create([
                'user_id'        => $userId,
                'locale'         => app()->getLocale(),
                'gateway'        => self::GATEWAY,
                'amount'         => 0,
                'currency'       => config('shop.currency', 'IRR'),
                'status'         => Payment::STATUS_COMPLETED,
                'payment_ref'    => $ref,
                'transaction_id' => "FREE-{$ref}",
                'initiated_at'   => now(),
                'paid_at'        => now(),
                'gateway_data'   => [
                    'cart_id'         => $cart->id,
                    'address_id'      => $checkout['address_id'] ?? null,
                    'shipping_method' => $checkout['shipping_method'] ?? null,
                    'shipping_cost'   => (int) ($checkout['shipping_cost'] ?? 0),
                ],
            ]);

            $order = $this->orders->createFromPayment($payment, paid: true);

            // موجودی همین‌جا کم می‌شود و `cart_id` از پرداخت برداشته می‌شود تا
            // `StockReservation` (صف‌دار) موجودیِ سبدِ *بعدیِ* کاربر را کم نکند —
            // همان کاری که `OfflinePaymentReviewService::openOrder()` می‌کند.
            foreach ($order->items()->with('product', 'variation')->get() as $item) {
                if ($item->variation) {
                    if ($item->variation->manage_stock) {
                        $item->variation->decrement('stock', $item->quantity);
                    }
                } elseif ($item->product?->manage_stock) {
                    $item->product->decrement('stock', $item->quantity);
                }
            }

            $data = $payment->fresh()->gateway_data ?? [];
            $payment->update(['gateway_data' => Arr::except($data, ['cart_id']) + [
                'order_cart_id' => $data['cart_id'] ?? null,
            ]]);

            return $payment->fresh();
        });

        foreach ($this->limiterKeys($userId, $ip) as $key) {
            RateLimiter::hit($key, 3600);
        }

        // بعد از commit؛ سفارش از قبل وصل است، پس `UpdateOrderStatus` سفارش
        // دوم نمی‌سازد و ماژول‌های دیگر همان رویداد همیشگی را می‌گیرند.
        event(new PaymentSucceeded($payment));

        return $payment;
    }

    private function maxPerHour(): int
    {
        return (int) config('shop.free_orders_per_hour', 20);
    }

    /** @return array<int, string> */
    private function limiterKeys(int $userId, ?string $ip): array
    {
        return array_values(array_filter([
            "shop:free-order:user:{$userId}",
            $ip ? "shop:free-order:ip:{$ip}" : null,
        ]));
    }
}
