<?php

namespace Modules\MultiVendor\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

/**
 * فروشِ تازه ⇒ فروشنده و کمیسیون.
 *
 * 🐛 تا ۲۰۲۶-۱۲-۰۸ هیچ مسیرِ فروشی (درگاه، فیش کارت‌به‌کارت) نه `vendor_id` می‌نشاند و نه کمیسیون می‌ساخت:
 * `OrderSplittingService::split()` هیچ‌جا صدا زده نمی‌شد. یعنی فروش تازه نه در
 * فهرست سفارش و نمودار پنل فروشنده دیده می‌شد، نه در درآمد و موجودی‌اش.
 *
 * **چرا تقسیم سفارش (sub-order) نه:** هیچ صفحه‌ای جز پنل فروشنده
 * `is_sub_order` را فیلتر نمی‌کند ⇒ مشتری هر خرید را دو بار در «سفارش‌های من»
 * می‌دید، جمع فروش ادمین دو برابر می‌شد و زیرسفارش هم وضعیت/پرداختِ مادر را دنبال نمی‌کرد. به‌جایش
 * فروشنده روی **هر قلم** ثبت می‌شود (`order_items.vendor_id`) و اگر همه‌ی
 * اقلام مال یک فروشنده باشند روی خودِ سفارش هم.
 *
 * پنل فروشنده سفارش‌هایش را با `Order::ofVendor()` پیدا می‌کند (سر سفارش یا اقلام) و در
 * سفارش چندفروشنده‌ای فقط اقلام و جمعِ خودش را می‌بیند.
 *
 * **یک نقطه برای «پرداخت شد»:** {@see recordPaid()}. سه ورودی دارد چون
 * پرداخت‌شدن از سه راه نوشته می‌شود و هیچ‌کدام همه را نمی‌پوشاند (ثبت در
 * `MultiVendorServiceProvider`):
 *  - `OrderPlaced`: سفارشی که همان لحظه‌ی ساخت پرداخت‌شده است (درگاه) — رویداد بعد از ساخت اقلام و داخل همان تراکنش می‌آید؛
 *  - `Order::updated` وقتی `payment_status` به paid رسید (تأیید فیش) — داخل همان تراکنش، پس با rollback کمیسیون هم برمی‌گردد؛
 *  - `PaymentSucceeded`: مسیری که با query builder می‌نویسد و رویداد مدل ندارد
 * هر سه idempotent‌اند: کلید یکتا (سفارش، فروشنده)، پس کمیسیونی که از قبل
 * هست (مثلاً واردشده از سایت دیگر) دوبار ساخته نمی‌شود.
 *
 * **مبلغ:** سهمِ همین قلم از پولی که مشتری واقعاً داد ({@see Order::paidAmountsByItem()}:
 * تخفیف کوپن فقط بین اقلام مشمولش پخش می‌شود). قلمِ صفر تومانی (رایگان) کمیسیون
 * نمی‌سازد — موجودی‌ای ندارد؛ سفارشش با همان `vendor_id` در پنل دیده می‌شود.
 *
 * **آزادسازی:** با `commission_clear_days <= 0` کمیسیونِ محصول دانلودی همان
 * لحظه `cleared` ساخته می‌شود (بی‌نیاز از کران)؛ وگرنه `pending` و
 * {@see CommissionService::clearDueCommissions()} بعد از مهلت آزادش می‌کند.
 */
class VendorSaleService
{
    public function __construct(private readonly CommissionService $commissions) {}

    /**
     * فروشنده‌ی هر قلم از صاحب محصول (`products.seller_id` ⇒ `vendors.user_id`)؛
     * قلمی که از قبل فروشنده دارد (سفارش منتقل‌شده) دست نمی‌خورد.
     *
     * فروشنده‌ی تعلیق‌شده هم فروشنده‌ی همان فروش است: سهمش نباید بی‌صدا به
     * سایت برسد. فروشنده‌ی حذف‌شده (soft delete) نه.
     */
    public function attribute(Order $order): void
    {
        $items = $order->items()->get();

        $sellerByProduct = DB::table('products')
            ->whereIn('id', $items->whereNull('vendor_id')->pluck('product_id')->filter()->unique())
            ->pluck('seller_id', 'id');

        $vendorByUser = $sellerByProduct->isEmpty() ? collect() : Vendor::query()
            ->whereIn('user_id', $sellerByProduct->filter()->unique())
            ->pluck('id', 'user_id');

        foreach ($items as $item) {
            if ($item->vendor_id !== null || $item->product_id === null) {
                continue;
            }

            $vendorId = $vendorByUser[$sellerByProduct[$item->product_id] ?? 0] ?? null;

            if ($vendorId !== null) {
                $item->update(['vendor_id' => (int) $vendorId]);
            }
        }

        // سرِ سفارش فقط وقتی همه‌ی اقلام مال یک فروشنده‌اند؛ سفارش چندفروشنده‌ای
        // null می‌ماند و فروشنده فقط روی اقلامش است
        $vendors = $items->pluck('vendor_id')->unique();

        if ($order->vendor_id === null && $vendors->count() === 1 && $vendors->first() !== null) {
            $order->forceFill(['vendor_id' => (int) $vendors->first()])->saveQuietly();
        }
    }

    /**
     * کمیسیونِ فروشنده‌ها برای سفارشی که پرداخت‌شده است — یک‌بار برای هر
     * (سفارش، فروشنده). سفارش پرداخت‌نشده فقط فروشنده‌اش را می‌گیرد.
     *
     * @return Collection<int, VendorCommission> کمیسیون‌هایی که همین حالا ساخته شد
     */
    public function recordPaid(Order $order): Collection
    {
        return DB::transaction(function () use ($order) {
            // قفل: دو ورودی (مثلاً `updated` و `PaymentSucceeded`) هم‌زمان دوبار نسازند
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                return collect();
            }

            $this->attribute($locked);

            if (! $locked->isPaid()) {
                return collect();
            }

            $items = $locked->items()->with('product')->get();
            $gross = $locked->setRelation('items', $items)->paidAmountsByItem();

            $done = VendorCommission::where('order_id', $locked->id)
                ->distinct()->pluck('vendor_id')->map(fn ($id) => (int) $id)->all();

            $made = collect();

            foreach ($items->whereNotNull('vendor_id')->groupBy('vendor_id') as $vendorId => $vendorItems) {
                if (in_array((int) $vendorId, $done, true)) {
                    continue;   // از قبل ساخته شده
                }

                $vendor = Vendor::find($vendorId);
                if ($vendor === null) {
                    continue;
                }

                foreach ($vendorItems as $item) {
                    if ($gross[$item->id] <= 0) {
                        continue;   // رایگان
                    }

                    $made->push($this->commissions->calculateForItem(
                        $item,
                        $vendor,
                        $gross[$item->id],
                        $this->clearsAtOnce($item) ? VendorCommission::STATUS_CLEARED : VendorCommission::STATUS_PENDING,
                    ));
                }

            }

            return $made;
        });
    }

    /**
     * فروش برگشت خورد (استرداد، لغو): کمیسیونی که هنوز پرداخت نشده مرجوع
     * می‌شود. کمیسیونِ `paid` (تسویه‌شده) دست نمی‌خورد — پس‌گرفتن پولِ واریزشده
     * کار دستی است.
     */
    public function reverse(Order $order): void
    {
        $this->commissions->refundForOrder($order);
    }

    /** محصول دانلودی با مهلت صفر ⇒ همان لحظه قابل تسویه */
    private function clearsAtOnce(OrderItem $item): bool
    {
        return (int) config('multi-vendor.commission_clear_days', 14) <= 0
            && (bool) $item->product?->is_downloadable;
    }
}
