<?php

namespace Modules\Academy\Import;

use Illuminate\Support\Carbon;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\OrderNote;
use Modules\Shop\Models\OrderStatusHistory;
use Modules\Shop\Models\Payment;
use Modules\Shop\Support\Currency;

/**
 * نوشتن سفارش تاریخی در فروشگاه، مشترک واردکننده‌های ووکامرس و Rocket — ۲۰۲۶-۱۲-۰۷.
 *
 * بی‌صدا: مدل‌ها مستقیم نوشته می‌شوند و هیچ رویدادی (`OrderPlaced`، `PaymentSucceeded`…) نمی‌رود،
 * پس نه ایمیلی فرستاده می‌شود و نه شنونده‌ی ثبت‌نام اجرا می‌شود؛ ثبت‌نام را خود واردکننده می‌دهد.
 *
 * تکرارپذیر: سفارش با شماره‌اش پیدا می‌شود؛ سرستون و قلم‌ها هر بار از مبدأ نوشته می‌شوند (داده‌ی
 * تاریخی فقط از مبدأ می‌آید)، ولی تاریخچه و یادداشت فقط بار اول، تا یادداشتی که مدیر در سایت تازه
 * گذاشته نماند یا تکرار نشود. تاریخ‌ها همان تاریخ‌های مبدأ‌اند، نه لحظه‌ی ورود.
 */
final class HistoricalOrders
{
    /**
     * @param  ImportReport  $report
     */
    public function __construct(private readonly ImportReport $report) {}

    /**
     * ساخت یا به‌روزرسانی یک سفارش با قلم‌ها، و بار اول تاریخچه و یادداشت‌ها.
     *
     * @param  array{number: string, user_id: int|null, status: string, payment_status: string, subtotal: int, discount: int, coupon_code: string|null, shipping: int, tax: int, total: int, billing: array<string, string>|null, customer_notes: string|null, admin_notes: string, cancelled_reason: string|null, completed_at: Carbon|null, created_at: Carbon, updated_at: Carbon}  $data
     * @param  list<array{product_id: int|null, title: string, slug: string|null, quantity: int, unit_price: int, subtotal: int, discount: int, total: int, legacy: array<string, mixed>}>  $lines
     * @param  list<array{note: string, is_private: bool, created_at: Carbon}>  $notes
     * @return array{0: Order, 1: bool} سفارش، و این‌که تازه ساخته شد
     */
    public function write(array $data, array $lines, array $notes = []): array
    {
        $order = Order::query()->where('order_number', $data['number'])->first();
        $created = $order === null;
        $order ??= new Order();
        $order->timestamps = false;
        $order->forceFill([
            'order_number'     => $data['number'],
            'user_id'          => $data['user_id'],
            'status'           => $data['status'],
            'payment_status'   => $data['payment_status'],
            'subtotal'         => $data['subtotal'],
            'discount_amount'  => $data['discount'],
            'coupon_code'      => $data['coupon_code'],
            'coupon_discount'  => $data['discount'],
            'shipping_cost'    => $data['shipping'],
            'tax_amount'       => $data['tax'],
            'total'            => $data['total'],
            'billing_address'  => $data['billing'],
            'customer_notes'   => $data['customer_notes'],
            'admin_notes'      => $data['admin_notes'],
            'cancelled_reason' => $data['cancelled_reason'],
            'completed_at'     => $data['completed_at'],
            'created_at'       => $data['created_at'],
            'updated_at'       => $data['updated_at'],
        ])->save();

        OrderItem::query()->where('order_id', $order->id)->delete();
        foreach ($lines as $line) {
            $item = new OrderItem();
            $item->timestamps = false;
            $item->forceFill([
                'order_id'         => $order->id,
                'product_id'       => $line['product_id'],
                'product_snapshot' => [
                    'title'     => $line['title'],
                    'slug'      => $line['slug'],
                    'sku'       => null,
                    'price'     => $line['unit_price'],
                    'image'     => null,
                    'variation' => null,
                    'legacy'    => $line['legacy'],
                ],
                'quantity'         => $line['quantity'],
                'unit_price'       => $line['unit_price'],
                'subtotal'         => $line['subtotal'],
                'discount'         => $line['discount'],
                'total'            => $line['total'],
                'created_at'       => $data['created_at'],
                'updated_at'       => $data['created_at'],
            ])->save();
        }

        if ($created) {
            OrderStatusHistory::query()->create([
                'order_id'             => $order->id,
                'from_status'          => null,
                'to_status'            => $data['status'],
                'comment'              => 'ورود از سایت قدیم.',
                'is_customer_notified' => false,
                'created_at'           => $data['completed_at'] ?? $data['created_at'],
            ]);
            foreach ($notes as $note) {
                OrderNote::query()->create(['order_id' => $order->id, 'user_id' => null] + $note);
                $this->report->add('یادداشت سفارش', 'وارد شد');
            }
        }

        return [$order, $created];
    }

    /**
     * ردیف پرداخت سفارش پرداخت‌شده یا مسترد، با شناسه‌ی یکتای مبدأ.
     *
     * @param  Order  $order
     * @param  string  $reference  مثل `WC-123`
     * @param  string  $gateway
     * @param  string|null  $transactionId
     * @param  array<string, mixed>  $gatewayData
     * @param  Carbon  $paidAt
     * @return void
     */
    public function payment(Order $order, string $reference, string $gateway, ?string $transactionId, array $gatewayData, Carbon $paidAt): void
    {
        $payment = Payment::query()->firstOrNew(['payment_ref' => $reference]);
        $payment->timestamps = false;
        $payment->forceFill([
            'order_id'       => $order->id,
            'user_id'        => $order->user_id,
            'gateway'        => $gateway,
            'amount'         => $order->total,
            'currency'       => Currency::code(),
            'status'         => $order->payment_status === Order::PAYMENT_REFUNDED ? Payment::STATUS_REFUNDED : Payment::STATUS_COMPLETED,
            'transaction_id' => $transactionId !== null && trim($transactionId) !== '' ? mb_substr(trim($transactionId), 0, 190) : null,
            'gateway_data'   => $gatewayData,
            'initiated_at'   => $order->created_at,
            'paid_at'        => $paidAt,
            'created_at'     => $order->created_at,
            'updated_at'     => $paidAt,
        ])->save();

        $this->report->add('پرداخت', 'درگاه ' . $gateway);
    }

    /**
     * سفارشی که دیگر پرداخت‌شده نیست (مسترد یا لغو در دامپ تازه‌تر): ثبت‌نامی که از آن آمده بود لغو.
     *
     * @param  Order  $order
     * @return void
     */
    public function revokeEnrollments(Order $order): void
    {
        $revoked = CourseEnrollment::query()->where('order_id', $order->id)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoke_reason' => 'سفارش قدیمی ' . $order->order_number . ' دیگر پرداخت‌شده نیست.']);
        if ($revoked > 0) {
            $this->report->add('ثبت‌نام', 'لغو شد (سفارشش مسترد یا لغو شده)', $revoked);
        }
    }
}
