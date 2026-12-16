<?php

namespace Modules\MultiVendor\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\MultiVendor\Models\CommissionRule;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

class CommissionService
{
    /**
     * محاسبه و ثبت کمیسیون برای تمام آیتم‌های یک سفارش
     *
     * @throws \Throwable
     */
    public function calculateForOrder(Order $order): Collection
    {
        $commissions = collect();

        DB::transaction(function () use ($order, &$commissions) {
            foreach ($order->items as $item) {
                if (! $item->vendor_id) {
                    continue;
                }

                $vendor = Vendor::find($item->vendor_id);
                if (! $vendor) {
                    continue;
                }

                $commission = $this->calculateForItem($item, $vendor);
                $commissions->push($commission);
            }
        });

        return $commissions;
    }

    /**
     * محاسبه کمیسیون یک آیتم سفارش
     *
     * @param  int|null  $gross   مبلغِ پرداخت‌شده‌ی این قلم (بعد از سهمش از کوپن،
     *                            `Order::paidAmountsByItem()`)؛ null یعنی جمع خودِ قلم
     * @param  string    $status  `cleared` برای آزادسازی فوری (مهلت صفر)
     */
    public function calculateForItem(
        OrderItem $item,
        Vendor $vendor,
        ?int $gross = null,
        string $status = VendorCommission::STATUS_PENDING,
    ): VendorCommission {
        $rate        = $this->resolveRate($vendor, $item->product_id);
        $gross       = $gross ?? (int) $item->total;
        $commAmount  = (int) round($gross * $rate / 100);
        $net         = $gross - $commAmount;

        return VendorCommission::create([
            'order_id'         => $item->order_id,
            'order_item_id'    => $item->id,
            'vendor_id'        => $vendor->id,
            'product_id'       => $item->product_id,
            'gross_amount'     => $gross,
            'commission_rate'  => $rate,
            'commission_amount'=> $commAmount,
            'net_amount'       => $net,
            'status'           => $status,
            'cleared_at'       => $status === VendorCommission::STATUS_CLEARED ? now() : null,
        ]);
    }

    /**
     * آزاد کردن کمیسیون‌های pending که از دوره نگهداری گذشته‌اند
     *
     * دوره‌ی نگهداری (`multi-vendor.commission_clear_days`) از تحویل سفارش شمرده می‌شود. سفارش «تحویل داده شده» از
     * `delivered_at`، و سفارش «تکمیل شده» هم (۲۰۲۶-۱۲-۰۸) از `delivered_at` و اگر هرگز «تحویل داده شده» نبوده (مثل سفارش
     * تماماً دوره که از «در حال پردازش» مستقیم تکمیل می‌شود) از `completed_at`؛ پیش از این فقط «تحویل داده شده» آزاد
     * می‌شد و کمیسیونِ سفارشی که «تکمیل شده» شده بود برای همیشه در انتظار می‌ماند. «درخواست مرجوعی» و «مرجوع شده»
     * آزاد نمی‌شوند.
     *
     * محصول دانلودی (۲۰۲۶-۱۲-۰۸): تحویلش همان لحظه‌ی پرداخت است و سفارشش ممکن است هیچ‌وقت «تحویل» یا «تکمیل»
     * نشود (پرداخت ⇐ «در حال پردازش») ⇐ N روز بعد از ساخت کمیسیون (= لحظه‌ی پرداخت) آزاد می‌شود، اگر سفارش هنوز
     * پرداخت‌شده و لغو/مرجوع نیست.
     *
     * @return int تعداد کمیسیون‌های آزادشده
     */
    public function clearDueCommissions(): int
    {
        $days     = max(0, (int) config('multi-vendor.commission_clear_days', 14));
        $cutoff   = now()->subDays($days);

        $digital = DB::table('vendor_commissions as c')
            ->join('orders as o', 'o.id', '=', 'c.order_id')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('c.status', VendorCommission::STATUS_PENDING)
            ->where('p.is_downloadable', true)
            ->whereIn('o.payment_status', [Order::PAYMENT_PAID, Order::PAYMENT_PARTIAL_REFUND])
            ->whereNotIn('o.status', [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED, Order::STATUS_REFUND_REQUESTED])
            ->where('c.created_at', '<=', $cutoff)
            ->pluck('c.id');

        $cleared = 0;
        foreach ($digital->chunk(500) as $ids) {
            $cleared += VendorCommission::whereIn('id', $ids->all())
                ->where('status', VendorCommission::STATUS_PENDING)
                ->update(['status' => VendorCommission::STATUS_CLEARED, 'cleared_at' => now()]);
        }

        return $cleared + DB::table('vendor_commissions')
            ->join('orders', 'orders.id', '=', 'vendor_commissions.order_id')
            ->where('vendor_commissions.status', VendorCommission::STATUS_PENDING)
            ->where(function ($due) use ($cutoff) {
                $due->where(fn ($q) => $q->where('orders.status', Order::STATUS_DELIVERED)
                        ->where('orders.delivered_at', '<=', $cutoff))
                    ->orWhere(fn ($q) => $q->where('orders.status', Order::STATUS_COMPLETED)
                        ->whereRaw('COALESCE(orders.delivered_at, orders.completed_at) <= ?', [$cutoff->toDateTimeString()]));
            })
            ->update([
                'vendor_commissions.status'     => VendorCommission::STATUS_CLEARED,
                'vendor_commissions.cleared_at' => now(),
            ]);
    }

    /**
     * علامت‌گذاری کمیسیون‌های یک payout به‌عنوان پرداخت‌شده
     *
     * @param Collection<int, VendorCommission> $commissions
     */
    public function markAsPaid(Collection $commissions): void
    {
        VendorCommission::whereIn('id', $commissions->pluck('id'))
            ->update([
                'status'  => VendorCommission::STATUS_PAID,
                'paid_at' => now(),
            ]);
    }

    /**
     * موجودی قابل تسویه فروشنده (کمیسیون‌های cleared)
     */
    public function getAvailableBalance(Vendor $vendor): int
    {
        return (int) $vendor->commissions()
            ->where('status', VendorCommission::STATUS_CLEARED)
            ->sum('net_amount');
    }

    /**
     * موجودی در انتظار (کمیسیون‌های pending)
     */
    public function getPendingBalance(Vendor $vendor): int
    {
        return (int) $vendor->commissions()
            ->where('status', VendorCommission::STATUS_PENDING)
            ->sum('net_amount');
    }

    /**
     * مجموع درآمد پرداخت‌شده تا الان
     */
    public function getPaidBalance(Vendor $vendor): int
    {
        return (int) $vendor->commissions()
            ->where('status', VendorCommission::STATUS_PAID)
            ->sum('net_amount');
    }

    /**
     * مرجوع کردن کمیسیون وقتی سفارش بازگشت داده می‌شود
     */
    public function refundForOrder(Order $order): void
    {
        VendorCommission::where('order_id', $order->id)
            ->whereIn('status', [VendorCommission::STATUS_PENDING, VendorCommission::STATUS_CLEARED])
            ->update(['status' => VendorCommission::STATUS_REFUNDED]);
    }

    /**
     * نرخ کمیسیون برای یک فروشنده و محصول خاص
     * اولویت: product > vendor > category > global
     */
    private function resolveRate(Vendor $vendor, ?int $productId = null): float
    {
        // override مستقیم روی vendor
        if ($vendor->commission_rate !== null) {
            return (float) $vendor->commission_rate;
        }

        $rules = CommissionRule::active()
            ->orderByDesc('priority')
            ->get();

        // ۱. قانون محصول
        if ($productId) {
            $productRule = $rules->where('type', CommissionRule::TYPE_PRODUCT)
                ->where('reference_id', $productId)
                ->first();
            if ($productRule) {
                return (float) $productRule->rate;
            }

            // دسته‌بندی‌های محصول
            $categoryIds = DB::table('category_product')
                ->where('product_id', $productId)
                ->pluck('product_category_id');

            $categoryRule = $rules->where('type', CommissionRule::TYPE_CATEGORY)
                ->whereIn('reference_id', $categoryIds->toArray())
                ->first();

            if ($categoryRule) {
                return (float) $categoryRule->rate;
            }
        }

        // ۲. قانون vendor
        $vendorRule = $rules->where('type', CommissionRule::TYPE_VENDOR)
            ->where('reference_id', $vendor->id)
            ->first();

        if ($vendorRule) {
            return (float) $vendorRule->rate;
        }

        // ۳. قانون global
        $globalRule = $rules->where('type', CommissionRule::TYPE_GLOBAL)->first();

        return $globalRule ? (float) $globalRule->rate : (float) config('multi-vendor.default_commission_rate', 10);
    }
}
