<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderShipped;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\OrderStatusHistory;
use Modules\Shop\Models\Payment;
use RuntimeException;

class OrderService
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
    ) {}

    /**
     * ساخت سفارش از Payment تکمیل‌شده
     * فراخوانی از UpdateOrderStatus Listener
     *
     * با `$paid = false` سفارش «در انتظار/پرداخت‌نشده» ساخته می‌شود: برای فیش
     * کارت‌به‌کارت که اقلام باید همان لحظه از سبد ثبت شوند (سبد بلافاصله خالی
     * و دوباره استفاده می‌شود) ولی پرداخت تا تأیید ادمین قطعی نیست.
     *
     * @throws \Throwable
     */
    public function createFromPayment(Payment $payment, bool $paid = true): Order
    {
        if ($payment->order_id) {
            return Order::findOrFail($payment->order_id);
        }

        $gd = $payment->gateway_data ?? [];

        $cartId    = $gd['cart_id']        ?? null;
        $addressId = $gd['address_id']     ?? null;
        $shipping  = $gd['shipping_method']?? null;
        $shipCost  = (int) ($gd['shipping_cost'] ?? 0);

        $cart = $cartId ? Cart::with(['items.product.mainImage', 'items.variation', 'coupon'])->find($cartId) : null;

        if (! $cart || $cart->isEmpty()) {
            throw new RuntimeException('سبد خرید برای ساخت سفارش یافت نشد.');
        }

        $address = $addressId ? Address::find($addressId) : null;

        return DB::transaction(function () use ($payment, $cart, $address, $shipping, $shipCost, $paid) {
            $subtotal       = $cart->subtotal();
            $couponDiscount = $cart->couponDiscount();
            $total          = $payment->amount;

            $order = Order::create([
                'order_number'   => $this->generateOrderNumber(),
                'user_id'        => $payment->user_id,
                // زبان مشتری در لحظه‌ی ثبت، تا ایمیل‌های صف در همین زبان ساخته شوند
                'locale'         => app()->getLocale(),
                'status'         => $paid ? Order::STATUS_PROCESSING : Order::STATUS_PENDING,
                'payment_status' => $paid ? Order::PAYMENT_PAID : Order::PAYMENT_UNPAID,
                'subtotal'       => $subtotal,
                'discount_amount'=> $couponDiscount,
                'coupon_code'    => $cart->coupon?->code,
                'coupon_discount'=> $couponDiscount,
                'shipping_cost'  => $shipCost,
                'tax_amount'     => 0,
                'total'          => $total,
                'shipping_address' => $address ? $this->addressSnapshot($address) : null,
                'shipping_method'  => $shipping,
            ]);

            // ثبت آیتم‌ها با snapshot محصول
            foreach ($cart->items as $item) {
                $product = $item->product;
                OrderItem::create([
                    'order_id'         => $order->id,
                    'product_id'       => $item->product_id,
                    'variation_id'     => $item->variation_id,
                    'product_snapshot' => $this->productSnapshot($item),
                    'quantity'         => $item->quantity,
                    'unit_price'       => $item->price,
                    'subtotal'         => $item->price * $item->quantity,
                    'discount'         => 0,
                    'total'            => $item->price * $item->quantity,
                ]);
            }

            // تاریخچه وضعیت
            OrderStatusHistory::create([
                'order_id'             => $order->id,
                'from_status'          => null,
                'to_status'            => $paid ? Order::STATUS_PROCESSING : Order::STATUS_PENDING,
                'comment'              => $paid ? 'سفارش پس از پرداخت موفق ثبت شد.' : 'سفارش ثبت شد؛ در انتظار تأیید پرداخت.',
                'is_customer_notified' => true,
                'created_at'           => now(),
            ]);

            // اتصال payment به order
            $payment->update(['order_id' => $order->id]);

            event(new OrderPlaced($order));

            return $order;
        });
    }

    /**
     * تغییر وضعیت سفارش با اعتبارسنجی state machine
     *
     * «مرجوع شده» یعنی پول برگشته، پس وضعیت پرداختِ «پرداخت‌شده» یا «مرجوع جزئی» هم «مرجوع» می‌شود (۲۰۲۶-۱۲-۰۸)،
     * همان کاری که استرداد درگاه (`UpdateOrderStatus::handleRefunded`) می‌کند؛ وگرنه گزارش‌های فروش (`payment_status`
     * پرداخت‌شده) پول برگشته را درآمد می‌شمردند.
     *
     * «تکمیل‌شده» بدون «پرداخت‌شده» رد می‌شود (۲۰۲۶-۱۲-۰۸): تحویل (دانلود، دسترسی) با `payment_status = paid`
     * باز می‌شود، پس سفارش تکمیلِ پرداخت‌نشده یعنی مشتری‌ای که ایمیل «تکمیل شد» گرفته و چیزی تحویل نگرفته.
     * پول بیرون از سایت با `ManualPaymentService::confirm()` (دکمه‌ی «تأیید پرداخت») ثبت می‌شود.
     *
     * @throws RuntimeException
     */
    public function changeStatus(
        Order  $order,
        string $newStatus,
        string $comment          = '',
        bool   $notifyCustomer   = true,
        ?int   $changedBy        = null,
    ): void {
        $this->stateMachine->transition($order, $newStatus);

        if ($newStatus === Order::STATUS_COMPLETED && ! $order->isPaid()) {
            throw new RuntimeException(
                'سفارش پرداخت‌نشده تکمیل نمی‌شود؛ اول در صفحه‌ی همین سفارش «تأیید پرداخت» را بزنید.'
            );
        }

        $fromStatus = $order->status;

        $timestamps = match ($newStatus) {
            Order::STATUS_SHIPPED   => ['shipped_at'   => now()],
            Order::STATUS_DELIVERED => ['delivered_at' => now()],
            Order::STATUS_COMPLETED => ['completed_at' => now()],
            default                 => [],
        };

        $payment = $newStatus === Order::STATUS_REFUNDED
            && in_array($order->payment_status, [Order::PAYMENT_PAID, Order::PAYMENT_PARTIAL_REFUND], true)
                ? ['payment_status' => Order::PAYMENT_REFUNDED]
                : [];

        $order->update(array_merge(['status' => $newStatus], $timestamps, $payment));

        OrderStatusHistory::create([
            'order_id'             => $order->id,
            'from_status'          => $fromStatus,
            'to_status'            => $newStatus,
            'comment'              => $comment,
            'is_customer_notified' => $notifyCustomer,
            'changed_by'           => $changedBy ?? auth()->id(),
            'created_at'           => now(),
        ]);

        event(new OrderStatusChanged($order, $fromStatus, $newStatus, $comment, $notifyCustomer));

        if ($newStatus === Order::STATUS_SHIPPED) {
            event(new OrderShipped($order, $notifyCustomer, $comment));
        }
    }

    /**
     * لغو سفارش
     *
     * @throws RuntimeException
     */
    public function cancel(Order $order, string $reason = '', ?int $changedBy = null): void
    {
        $this->changeStatus($order, Order::STATUS_CANCELLED, $reason, true, $changedBy);
        $order->update(['cancelled_reason' => $reason]);

        // بازگشت موجودی
        foreach ($order->items as $item) {
            if ($item->variation) {
                if ($item->variation->manage_stock) {
                    $item->variation->increment('stock', $item->quantity);
                }
            } elseif ($item->product?->manage_stock) {
                $item->product->increment('stock', $item->quantity);
            }
        }
    }

    /**
     * ذخیره‌ی کد رهگیری و شرکت حمل، بی تغییر وضعیت (۲۰۲۶-۱۲-۰۸؛ فرم تغییر وضعیت پنل از آن استفاده می‌کند).
     *
     * @param  Order   $order
     * @param  string  $trackingCode
     * @param  string  $carrier
     * @return void
     */
    public function saveTracking(Order $order, string $trackingCode, string $carrier = ''): void
    {
        $order->update([
            'tracking_code' => $trackingCode,
            'carrier'       => $carrier,
        ]);
    }

    /**
     * ثبت کد رهگیری ارسال، و سفارشِ «در حال پردازش» را «ارسال شده» می‌کند
     *
     * @throws RuntimeException
     */
    public function addTracking(Order $order, string $trackingCode, string $carrier = ''): void
    {
        $this->saveTracking($order, $trackingCode, $carrier);

        if ($order->status === Order::STATUS_PROCESSING) {
            $this->changeStatus($order, Order::STATUS_SHIPPED, "کد رهگیری: {$trackingCode}");
        }
    }

    /**
     * تولید شماره سفارش یکتا: ORD-YYYY-XXXXX
     */
    private function generateOrderNumber(): string
    {
        $year = now()->format('Y');

        do {
            $number = 'ORD-' . $year . '-' . strtoupper(Str::random(5));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * snapshot آدرس
     * @return array<string, mixed>
     */
    private function addressSnapshot(Address $address): array
    {
        return [
            'title'         => $address->title,
            'receiver_name' => $address->receiver_name,
            'phone'         => $address->phone,
            'province'      => $address->province,
            'city'          => $address->city,
            'district'      => $address->district,
            'address'       => $address->address,
            'postal_code'   => $address->postal_code,
        ];
    }

    /**
     * snapshot محصول در لحظه خرید
     * @return array<string, mixed>
     */
    private function productSnapshot(\Modules\Shop\Models\CartItem $item): array
    {
        $product = $item->product;
        return [
            'title'        => $product?->title,
            'slug'         => $product?->slug,
            'sku'          => $item->variation?->sku ?? $product?->sku,
            'price'        => $item->price,
            // محصول بی‌تصویر (دوره) تصویرش را از ماژول صاحبش می‌گیرد تا صفحه‌ی سفارش هم آن را نشان دهد
            'image'        => $product?->mainImage?->image_path
                ?? ($product ? \Modules\Shop\Support\ProductImages::pathFor($product) : null),
            'variation'    => $item->variation?->attributes,
        ];
    }
}
