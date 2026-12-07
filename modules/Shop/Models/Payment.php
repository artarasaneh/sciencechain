<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'user_id', 'locale', 'gateway', 'amount', 'currency', 'status',
        'payment_ref', 'transaction_id', 'ref_id', 'card_number',
        'gateway_data', 'error_message', 'initiated_at', 'paid_at',
    ];

    protected $casts = [
        'gateway_data'  => 'array',
        'initiated_at'  => 'datetime',
        'paid_at'       => 'datetime',
    ];

    // ─── Constants ────────────────────────────────────────────────────────────

    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    /** فیش کارت‌به‌کارت ثبت شده و منتظر تأیید/رد ادمین است — هنوز پرداخت‌شده نیست. */
    public const STATUS_AWAITING_REVIEW = 'awaiting_review';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_FAILED     = 'failed';
    public const STATUS_REFUNDED   = 'refunded';

    // ─── Relationships ────────────────────────────────────────────────────────

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Refund> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** @param Builder<Payment> $query */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /** @param Builder<Payment> $query */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /** @param Builder<Payment> $query */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AWAITING_REVIEW);
    }

    /** @param Builder<Payment> $query */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    // ─── Accessors / Helpers ─────────────────────────────────────────────────

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isAwaitingReview(): bool
    {
        return $this->status === self::STATUS_AWAITING_REVIEW;
    }

    /** مبلغ به تومان (تقسیم بر ۱۰) */
    public function getAmountInTomanAttribute(): int
    {
        return (int) round($this->amount / 10);
    }
}
