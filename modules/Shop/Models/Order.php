<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id', 'locale', 'vendor_id', 'status', 'payment_status',
        'subtotal', 'discount_amount', 'coupon_code', 'coupon_discount',
        'shipping_cost', 'tax_amount', 'total',
        'shipping_address', 'billing_address', 'shipping_method',
        'tracking_code', 'carrier', 'customer_notes', 'admin_notes',
        'cancelled_reason', 'shipped_at', 'delivered_at', 'completed_at',
    ];

    protected $casts = [
        'shipping_address' => 'array',
        'billing_address'  => 'array',
        'shipped_at'       => 'datetime',
        'delivered_at'     => 'datetime',
        'completed_at'     => 'datetime',
    ];

    // ─── Status Constants ─────────────────────────────────────────────────────

    public const STATUS_PENDING          = 'pending';
    public const STATUS_PROCESSING       = 'processing';
    public const STATUS_SHIPPED          = 'shipped';
    public const STATUS_DELIVERED        = 'delivered';
    public const STATUS_COMPLETED        = 'completed';
    public const STATUS_CANCELLED        = 'cancelled';
    public const STATUS_REFUND_REQUESTED = 'refund_requested';
    public const STATUS_REFUNDED         = 'refunded';

    public const PAYMENT_UNPAID         = 'unpaid';
    public const PAYMENT_PAID           = 'paid';
    public const PAYMENT_REFUNDED       = 'refunded';
    public const PAYMENT_PARTIAL_REFUND = 'partial_refund';

    /** برچسب فارسی وضعیت */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING          => 'در انتظار پرداخت',
            self::STATUS_PROCESSING       => 'در حال پردازش',
            self::STATUS_SHIPPED          => 'ارسال شده',
            self::STATUS_DELIVERED        => 'تحویل داده شده',
            self::STATUS_COMPLETED        => 'تکمیل شده',
            self::STATUS_CANCELLED        => 'لغو شده',
            self::STATUS_REFUND_REQUESTED => 'درخواست مرجوعی',
            self::STATUS_REFUNDED         => 'مرجوع شده',
            default                       => $status,
        };
    }

    /**
     * برچسب فارسی وضعیت پرداخت (۲۰۲۶-۱۲-۰۸). پیش از این پنل هر چیزی جز «پرداخت‌شده» را «پرداخت‌نشده» نشان
     * می‌داد، حتی سفارشی که پولش برگشته بود. «مرجوع» همان برچسب فیلتر فهرست سفارش‌های پنل است.
     *
     * @param  string|null  $status
     * @return string
     */
    public static function paymentStatusLabel(?string $status): string
    {
        return match ($status) {
            self::PAYMENT_PAID           => 'پرداخت‌شده',
            self::PAYMENT_REFUNDED       => 'مرجوع',
            self::PAYMENT_PARTIAL_REFUND => 'مرجوع جزئی',
            default                      => 'پرداخت‌نشده',
        };
    }

    /** رنگ badge وضعیت */
    public static function statusColor(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING          => 'yellow',
            self::STATUS_PROCESSING       => 'blue',
            self::STATUS_SHIPPED          => 'indigo',
            self::STATUS_DELIVERED        => 'teal',
            self::STATUS_COMPLETED        => 'green',
            self::STATUS_CANCELLED        => 'red',
            self::STATUS_REFUND_REQUESTED => 'orange',
            self::STATUS_REFUNDED         => 'gray',
            default                       => 'gray',
        };
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return HasMany<OrderItem> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderStatusHistory> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /** @return HasMany<OrderNote> */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->orderByDesc('id');
    }

    /** @return HasOne<Payment> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** @param Builder<Order> $query */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /** @param Builder<Order> $query */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', self::PAYMENT_PAID);
    }

    /** @param Builder<Order> $query */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * سفارش‌هایی که این فروشنده در آن‌ها فروش دارد (پنل فروشنده، ۲۰۲۶-۱۲-۰۸).
     *
     * سفارش تک‌فروشنده‌ای `vendor_id` را روی خودش دارد؛ سفارش چندفروشنده‌ای سرش `vendor_id` ندارد و فروشنده فقط روی
     * اقلامش ثبت است (`VendorSaleService` ماژول MultiVendor) ⇐ از روی `order_items.vendor_id` پیدا می‌شود. پنل تا
     * امروز فقط `is_sub_order = true` را نشان می‌داد، ولی هیچ مسیری زیرسفارش نمی‌سازد ⇐ پنل همیشه خالی بود.
     *
     * @param Builder<Order> $query
     */
    public function scopeOfVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('vendor_id', $vendorId)
            ->orWhere(fn (Builder $mixed) => $mixed
                ->whereNull('vendor_id')
                ->whereIn('id', fn ($items) => $items->select('order_id')
                    ->from('order_items')
                    ->where('vendor_id', $vendorId))));
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * همه‌ی اقلام را ماژولی تحویل می‌دهد (مثل دسترسی دوره)، نه ارسال و نه دانلود فروشگاه؟
     * چنین سفارشی چرخه‌ی بی‌ارسال دارد (`OrderStateMachine::allowedFor()`، `VirtualProducts`).
     */
    public function fulfilledByModules(): bool
    {
        $productIds = $this->relationLoaded('items')
            ? $this->items->pluck('product_id')->all()
            : $this->items()->pluck('product_id')->all();

        return \Modules\Shop\Support\VirtualProducts::claimsAll($productIds);
    }

    /**
     * مبلغی که مشتری برای هر قلم پرداخته: جمع قلم منهای سهمش از تخفیف کوپن سفارش.
     *
     * جمع اقلام (`total`) پیش از کوپن است و تخفیف کوپن فقط روی سفارش ثبت می‌شود (`coupon_discount`). کوپن روی
     * جمع اقلام مشمولش حساب می‌شود (`Cart::couponSubtotal()`: کل سبد، یا با کوپن محدود به محصول یا دسته فقط همان
     * اقلام)، پس سهم هر قلم مشمول به نسبت مبلغ آن است و قلم نامشمول سهمی ندارد. سهم‌ها عدد صحیح‌اند و باقی‌مانده‌ی
     * گردکردن به قلم‌هایی با بیشترین کسر می‌رسد (برابر ⇐ قلم زودتر)، تا جمع سهم‌ها دقیقاً همان تخفیف باشد. کوپن
     * ۱۰۰٪ ⇐ همه‌ی اقلام مشمول صفر؛ هیچ قلمی منفی نمی‌شود. مبلغ‌های آن‌قدر بزرگ که ضربشان از عدد صحیح ۶۴ بیتی بیرون
     * بزند با اعشار گرد می‌شوند و جمعشان ممکن است چند واحد جابه‌جا شود.
     *
     * @return array<int, int> شناسه‌ی قلم ⇒ مبلغ پرداختی
     */
    public function paidAmountsByItem(): array
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $totals = $items->mapWithKeys(fn (OrderItem $item) => [(int) $item->getKey() => max(0, (int) $item->total)])->all();
        $pool = array_intersect_key($totals, array_flip($this->couponItemIds($items)));
        $base = array_sum($pool);
        $discount = min(max(0, (int) $this->coupon_discount), $base);

        $shares = array_fill_keys(array_keys($pool), 0);
        if ($discount > 0 && $discount === $base) {
            $shares = $pool;
        } elseif ($discount > 0) {
            $remainders = [];
            foreach ($pool as $id => $total) {
                if ($total > 0 && $discount > intdiv(PHP_INT_MAX, $total)) {
                    $shares[$id] = min($total, (int) round($total / $base * $discount));
                    $remainders[$id] = -1; // بی سهم از باقی‌مانده
                } else {
                    $shares[$id] = intdiv($discount * $total, $base);
                    $remainders[$id] = $discount * $total % $base;
                }
            }
            uksort($remainders, fn (int $a, int $b) => [$remainders[$b], $a] <=> [$remainders[$a], $b]);
            foreach (array_slice(array_keys($remainders), 0, max(0, $discount - array_sum($shares))) as $id) {
                $shares[$id]++;
            }
        }

        $paid = [];
        foreach ($totals as $id => $total) {
            $paid[$id] = max(0, $total - ($shares[$id] ?? 0));
        }

        return $paid;
    }

    /**
     * اقلامی که تخفیف کوپن سفارش بینشان پخش می‌شود (۲۰۲۶-۱۲-۰۸).
     *
     * همه، مگر کوپنِ `coupon_code` به محصول یا دسته محدود باشد (`Coupon::eligibleProductIds()`، همان قاعده‌ی
     * سبد). کوپن پاک‌شده، یا محدودیتی که دیگر هیچ قلمی را نمی‌گیرد ⇐ همه، مثل پیش از این تغییر.
     *
     * @param  \Illuminate\Support\Collection<int, OrderItem>  $items
     * @return array<int, int> شناسه‌ی اقلام
     */
    private function couponItemIds(\Illuminate\Support\Collection $items): array
    {
        $all = $items->map(fn (OrderItem $item) => (int) $item->getKey())->values()->all();
        $coupon = $this->coupon_code ? Coupon::query()->where('code', $this->coupon_code)->first() : null;
        if (! $coupon?->isRestricted()) {
            return $all;
        }

        $products = $coupon->eligibleProductIds($items->pluck('product_id')->all());
        $eligible = $items->filter(fn (OrderItem $item) => in_array((int) $item->product_id, $products, true))
            ->map(fn (OrderItem $item) => (int) $item->getKey())->values()->all();

        return $eligible === [] ? $all : $eligible;
    }

    public function isPending(): bool    { return $this->status === self::STATUS_PENDING; }
    public function isCancelled(): bool  { return $this->status === self::STATUS_CANCELLED; }
    public function isCompleted(): bool  { return $this->status === self::STATUS_COMPLETED; }
    public function isPaid(): bool       { return $this->payment_status === self::PAYMENT_PAID; }

    public function statusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }
}
