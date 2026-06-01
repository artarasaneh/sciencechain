<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorPayout extends Model
{
    public const STATUS_PENDING    = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_FAILED     = 'failed';

    protected $fillable = [
        'vendor_id', 'amount', 'fee', 'net_amount', 'method',
        'account_details', 'status', 'reference_number', 'notes',
        'requested_at', 'processed_at', 'processed_by',
    ];

    protected $casts = [
        'account_details' => 'array',
        'requested_at'    => 'datetime',
        'processed_at'    => 'datetime',
    ];

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return HasMany<VendorPayoutItem> */
    public function items(): HasMany
    {
        return $this->hasMany(VendorPayoutItem::class, 'payout_id');
    }

    /** @param Builder<self> $q */
    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING    => 'در انتظار',
            self::STATUS_PROCESSING => 'در حال پردازش',
            self::STATUS_COMPLETED  => 'تکمیل شده',
            self::STATUS_FAILED     => 'ناموفق',
            default                 => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING    => 'amber',
            self::STATUS_PROCESSING => 'blue',
            self::STATUS_COMPLETED  => 'emerald',
            self::STATUS_FAILED     => 'rose',
            default                 => 'gray',
        };
    }
}
