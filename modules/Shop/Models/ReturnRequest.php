<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    protected $fillable = [
        'return_number', 'order_id', 'order_item_id', 'user_id',
        'reason', 'description', 'images', 'status',
        'admin_note', 'refund_amount', 'refund_method',
    ];

    protected $casts = [
        'images'        => 'array',
        'refund_amount' => 'integer',
    ];

    public const REASON_DEFECTIVE        = 'defective';
    public const REASON_WRONG_ITEM       = 'wrong_item';
    public const REASON_NOT_AS_DESCRIBED = 'not_as_described';
    public const REASON_CHANGED_MIND     = 'changed_mind';
    public const REASON_OTHER            = 'other';

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_REFUNDED = 'refunded';

    public static function reasonLabel(string $reason): string
    {
        return match ($reason) {
            self::REASON_DEFECTIVE        => 'معیوب/خراب',
            self::REASON_WRONG_ITEM       => 'کالای اشتباه',
            self::REASON_NOT_AS_DESCRIBED => 'عدم تطابق با توضیحات',
            self::REASON_CHANGED_MIND     => 'پشیمانی از خرید',
            self::REASON_OTHER            => 'سایر',
            default                       => $reason,
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING  => 'در انتظار بررسی',
            self::STATUS_APPROVED => 'تأیید شده',
            self::STATUS_REJECTED => 'رد شده',
            self::STATUS_RECEIVED => 'کالا دریافت شد',
            self::STATUS_REFUNDED => 'مبلغ برگشت داده شد',
            default               => $status,
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING  => 'yellow',
            self::STATUS_APPROVED => 'blue',
            self::STATUS_REJECTED => 'red',
            self::STATUS_RECEIVED => 'indigo',
            self::STATUS_REFUNDED => 'green',
            default               => 'gray',
        };
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @param Builder<ReturnRequest> $query */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
