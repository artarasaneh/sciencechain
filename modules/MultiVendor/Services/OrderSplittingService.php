<?php

namespace Modules\MultiVendor\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

/**
 * تقسیم سفارش بین چند فروشنده
 *
 * جریان:
 *  ۱. سفارش اصلی ساخته می‌شود (parent)
 *  ۲. آیتم‌ها بر اساس vendor گروه‌بندی می‌شوند
 *  ۳. به ازای هر vendor یک sub-order ایجاد می‌شود
 *  ۴. vendor_id روی آیتم‌های parent و sub-order ثبت می‌شود
 *
 * ⚠️ به هیچ مسیری وصل نیست (۲۰۲۶-۱۲-۰۸) و عمداً وصل نشد: هیچ صفحه‌ای جز پنل
 * فروشنده `is_sub_order` را فیلتر نمی‌کند ⇒ مشتری و ادمین هر خرید را دو بار
 * می‌دیدند. فروشنده و کمیسیونِ فروش تازه را {@see VendorSaleService} ثبت می‌کند.
 */
class OrderSplittingService
{
    public function __construct(private readonly CommissionService $commissionService) {}

    /**
     * تقسیم سفارش parent به sub-order های per-vendor
     *
     * @return Collection<int, Order> sub-orders ایجادشده
     * @throws \Throwable
     */
    public function split(Order $parentOrder): Collection
    {
        return DB::transaction(function () use ($parentOrder) {
            // گروه‌بندی آیتم‌ها بر اساس vendor_id
            $groups = $parentOrder->items->groupBy(function (OrderItem $item) {
                return $this->resolveVendorId($item->product_id);
            });

            $subOrders = collect();

            foreach ($groups as $vendorId => $items) {
                if (! $vendorId) {
                    // آیتم‌های بدون vendor (محصولات پلتفرم) — در parent می‌مانند
                    continue;
                }

                $subOrder = $this->createSubOrder($parentOrder, (int) $vendorId, $items);
                $subOrders->push($subOrder);

                // کمیسیون برای این sub-order
                $this->commissionService->calculateForOrder($subOrder);

                // بروزرسانی آمار vendor
                Vendor::where('id', $vendorId)->increment('total_orders');
            }

            // اگر sub-order داریم، parent را بی-vendor نگه می‌داریم
            if ($subOrders->isNotEmpty()) {
                $parentOrder->update(['vendor_id' => null]);
            }

            return $subOrders;
        });
    }

    /**
     * ساخت sub-order برای یک vendor
     *
     * @param Collection<int, OrderItem> $items
     */
    private function createSubOrder(Order $parent, int $vendorId, Collection $items): Order
    {
        $subtotal = $items->sum('subtotal');
        $discount = $items->sum('discount');
        $total    = $items->sum('total');

        $subOrder = Order::create([
            'order_number'    => $this->subOrderNumber($parent->order_number, $vendorId),
            'user_id'         => $parent->user_id,
            // زبان سفارش مادر به زیرسفارش ارث می‌رسد (ایمیل فروشنده/مشتری همان زبان)
            'locale'          => $parent->locale,
            'vendor_id'       => $vendorId,
            'parent_order_id' => $parent->id,
            'is_sub_order'    => true,
            'status'          => $parent->status,
            'payment_status'  => $parent->payment_status,
            'subtotal'        => $subtotal,
            'discount_amount' => $discount,
            'total'           => $total,
            'shipping_cost'   => 0,
            'tax_amount'      => 0,
            'shipping_address'=> $parent->shipping_address,
            'billing_address' => $parent->billing_address,
            'shipping_method' => $parent->shipping_method,
        ]);

        // کپی آیتم‌ها و تنظیم vendor_id
        foreach ($items as $item) {
            OrderItem::create([
                'order_id'         => $subOrder->id,
                'product_id'       => $item->product_id,
                'variation_id'     => $item->variation_id,
                'vendor_id'        => $vendorId,
                'product_snapshot' => $item->product_snapshot,
                'quantity'         => $item->quantity,
                'unit_price'       => $item->unit_price,
                'subtotal'         => $item->subtotal,
                'discount'         => $item->discount,
                'total'            => $item->total,
            ]);

            // vendor_id را روی آیتم parent هم ثبت کن
            $item->update(['vendor_id' => $vendorId]);
        }

        return $subOrder;
    }

    /** شماره سفارش فرعی: ORD-12345-V7 */
    private function subOrderNumber(string $parentNumber, int $vendorId): string
    {
        return $parentNumber . '-V' . $vendorId;
    }

    /** پیدا کردن vendor_id محصول از طریق seller_id */
    private function resolveVendorId(?int $productId): ?int
    {
        if (! $productId) {
            return null;
        }

        $sellerId = DB::table('products')->where('id', $productId)->value('seller_id');
        if (! $sellerId) {
            return null;
        }

        return DB::table('vendors')->where('user_id', $sellerId)->where('status', 'active')->value('id');
    }
}
