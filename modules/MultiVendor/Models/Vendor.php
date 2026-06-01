<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_REJECTED  = 'rejected';

    protected $fillable = [
        'user_id', 'shop_name', 'slug', 'logo', 'banner',
        'description', 'short_description', 'phone', 'email', 'website', 'address',
        'status', 'commission_rate', 'rating', 'review_count',
        'total_sales', 'total_orders', 'is_verified', 'verified_at',
        'documents', 'rejection_reason', 'payout_method', 'payout_details',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'rating'          => 'decimal:2',
        'is_verified'     => 'boolean',
        'verified_at'     => 'datetime',
        'documents'       => 'array',
        'payout_details'  => 'array',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return HasMany<VendorSetting> */
    public function settings(): HasMany
    {
        return $this->hasMany(VendorSetting::class);
    }

    /** @return HasMany<VendorCommission> */
    public function commissions(): HasMany
    {
        return $this->hasMany(VendorCommission::class);
    }

    /** @return HasMany<VendorPayout> */
    public function payouts(): HasMany
    {
        return $this->hasMany(VendorPayout::class);
    }

    /** @return HasMany<VendorReview> */
    public function reviews(): HasMany
    {
        return $this->hasMany(VendorReview::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /** @param Builder<self> $q */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_ACTIVE);
    }

    /** @param Builder<self> $q */
    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** برچسب فارسی وضعیت */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE    => 'فعال',
            self::STATUS_PENDING   => 'در انتظار تایید',
            self::STATUS_SUSPENDED => 'معلق',
            self::STATUS_REJECTED  => 'رد شده',
            default                => $this->status,
        };
    }

    /** تنظیم خاص فروشنده */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->settings()->where('key', $key)->value('value') ?? $default;
    }

    public function setSetting(string $key, mixed $value): void
    {
        $this->settings()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /** URL صفحه فروشگاه */
    public function shopUrl(): string
    {
        return url('/shops/' . $this->slug);
    }
}
