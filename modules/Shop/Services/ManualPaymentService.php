<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderNote;
use Modules\Shop\Models\Payment;
use RuntimeException;

/**
 * تأیید دستیِ پرداخت از پنل ادمین — وقتی پول بیرون از سایت رسیده است
 * (کارت‌به‌کارت با فیشی که خارج از سایت فرستاده شد، یا سفارش منتقل‌شده از سایت
 * قبلی که بعد از انتقال پرداخت شد).
 *
 * چرا لازم شد (۲۰۲۶-۱۲-۰۸، اول در fork بای‌سل): تحویل (دانلود فایل، دسترسی) با
 * `orders.payment_status = paid` باز می‌شود و تغییر وضعیت سفارش به‌تنهایی به آن
 * دست نمی‌زد. نتیجه: ادمین سفارش را «در حال پردازش» یا «تکمیل» می‌کرد و مشتری
 * چیزی تحویل نمی‌گرفت. این کلاس تنها راهِ دستیِ «پرداخت‌شده» کردن است.
 *
 * هر تأیید دستی ثبت می‌شود: چه ادمینی و کی — روی `gateway_data.manual_confirmation`
 * پرداخت و یک یادداشت خصوصی روی سفارش (همان‌جا که ادمین‌ها یادداشت می‌بینند).
 *
 * موجودی کم **نمی‌شود**: سفارش کارت‌به‌کارت موقع ثبت فیش رزرو کرده و سفارش
 * منتقل‌شده موجودیِ این نصب را هرگز نگرفته بود. `cart_id` هم از پرداخت برداشته
 * می‌شود تا `StockReservation` (شنونده‌ی `PaymentSucceeded`) موجودیِ سبدِ *فعلی*
 * مشتری را کم نکند — همان کاری که `OfflinePaymentReviewService::openOrder()` می‌کند.
 */
class ManualPaymentService
{
    /** درگاهِ پرداختی که برای سفارشِ بی‌پرداخت (معمولاً منتقل‌شده) ساخته می‌شود */
    public const GATEWAY = 'manual';

    public function __construct(private readonly OrderService $orders) {}

    /**
     * پرداخت سفارش را دستی تأیید می‌کند — همان نتیجه‌ی تأیید فیش کارت‌به‌کارت:
     * سفارش «پرداخت‌شده» و اگر «در انتظار» بود «در حال پردازش» می‌شود.
     *
     * سفارش را خودش «تکمیل» **نمی‌کند** (تصمیم کاربر، ۲۰۲۶-۱۲-۰۸): سفارش فیزیکی
     * همچنان از مسیر ارسال می‌گذرد و سفارشی که ماژولی تحویلش می‌دهد (دوره) را
     * همان ماژول با `PaymentSucceeded` تحویل و تکمیل می‌کند. سفارشی که وضعیت دیگری
     * دارد (مثلاً منتقل‌شده و از قبل «تکمیل») فقط پرداخت‌شده می‌شود.
     *
     * @throws RuntimeException سفارش لغو/مرجوع‌شده، یا از قبل پرداخت‌شده
     */
    public function confirm(Order $order, ?int $adminId, string $comment = '', bool $notifyCustomer = true): Order
    {
        $succeeded = null;

        $order = DB::transaction(function () use ($order, $adminId, $comment, $notifyCustomer, &$succeeded) {
            // قفل: دو کلیک یا دو ادمین هم‌زمان دو پرداخت نسازند
            /** @var Order $locked */
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)
                || $locked->payment_status === Order::PAYMENT_REFUNDED) {
                throw new RuntimeException('سفارش لغو یا مرجوع‌شده را نمی‌شود پرداخت‌شده کرد.');
            }

            if ($locked->isPaid()) {
                throw new RuntimeException('این سفارش از قبل پرداخت‌شده است.');
            }

            $succeeded = $this->markPaid($locked, $adminId);

            if ($locked->status === Order::STATUS_PENDING) {
                $this->orders->changeStatus(
                    $locked,
                    Order::STATUS_PROCESSING,
                    $comment !== '' ? $comment : 'پرداخت به‌صورت دستی تأیید شد.',
                    $notifyCustomer,
                    $adminId,
                );
            }

            return $locked;
        });

        // بعد از commit: شنونده‌های صف‌دار باید وضعیت نهایی را ببینند. سفارش از
        // قبل وصل است، پس `UpdateOrderStatus` سفارش دوم نمی‌سازد؛ ماژولِ تحویل
        // (دوره) همین‌جا دسترسی می‌دهد و سفارشش را تکمیل می‌کند.
        if ($succeeded !== null) {
            event(new PaymentSucceeded($succeeded));
        }

        return $order->fresh();
    }

    /**
     * سفارش را پرداخت‌شده می‌کند و پرداختش را کامل (یا اگر ندارد، می‌سازد).
     *
     * @return Payment|null پرداختی که تازه کامل شد (برای `PaymentSucceeded`)؛
     *                      null اگر پرداخت از قبل کامل بود و رویدادش رفته است
     */
    private function markPaid(Order $order, ?int $adminId): ?Payment
    {
        $stamp   = ['by' => $adminId, 'at' => now()->toDateTimeString()];
        $payment = Payment::where('order_id', $order->id)->latest('id')->lockForUpdate()->first();

        if ($payment?->status === Payment::STATUS_REFUNDED) {
            throw new RuntimeException('پرداخت این سفارش مسترد شده است.');
        }

        $fresh = null;

        if ($payment === null) {
            $ref   = 'PAY-' . strtoupper(Str::random(12));
            $fresh = Payment::create([
                'order_id'       => $order->id,
                'user_id'        => $order->user_id,
                'locale'         => $order->locale,
                'gateway'        => self::GATEWAY,
                'amount'         => (int) $order->total,
                'currency'       => config('shop.currency', 'IRR'),
                'status'         => Payment::STATUS_COMPLETED,
                'payment_ref'    => $ref,
                'transaction_id' => "MANUAL-{$ref}",
                'initiated_at'   => now(),
                'paid_at'        => now(),
                'gateway_data'   => ['manual_confirmation' => $stamp + ['previous_status' => null]],
            ]);
        } elseif (! $payment->isCompleted()) {
            $data  = $payment->gateway_data ?? [];
            $extra = ['manual_confirmation' => $stamp + ['previous_status' => $payment->status]];

            if ($payment->isAwaitingReview()) {
                // فیش هم بود: پنل سفارش همان «تأییدشده» را نشان دهد
                $extra['status'] = 'approved';
                $extra['review'] = ['decision' => 'approved', 'by' => $adminId, 'at' => $stamp['at'], 'manual' => true];
            }

            if (array_key_exists('cart_id', $data)) {
                $extra['order_cart_id'] = $data['cart_id'];
                $data = Arr::except($data, ['cart_id']);
            }

            $payment->update([
                'status'         => Payment::STATUS_COMPLETED,
                'transaction_id' => $payment->transaction_id ?: "MANUAL-{$payment->payment_ref}",
                'paid_at'        => $payment->paid_at ?? now(),
                'error_message'  => null,
                'gateway_data'   => array_merge($data, $extra),
            ]);

            $fresh = $payment->fresh();
        }

        $order->update(['payment_status' => Order::PAYMENT_PAID]);

        OrderNote::create([
            'order_id'   => $order->id,
            'user_id'    => $adminId,
            'note'       => 'پرداخت به‌صورت دستی تأیید شد (بیرون از درگاه)؛ سفارش پرداخت‌شده شد.',
            'is_private' => true,
            'created_at' => now(),
        ]);

        return $fresh;
    }
}
