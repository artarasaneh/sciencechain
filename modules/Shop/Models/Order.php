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

    public function isPending(): bool    { return $this->status === self::STATUS_PENDING; }
    public function isCancelled(): bool  { return $this->status === self::STATUS_CANCELLED; }
    public function isCompleted(): bool  { return $this->status === self::STATUS_COMPLETED; }
    public function isPaid(): bool       { return $this->payment_status === self::PAYMENT_PAID; }

    public function statusLabelAttribute(): string
    {
        return self::statusLabel($this->status);
    }
}
