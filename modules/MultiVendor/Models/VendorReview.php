<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorReview extends Model
{
    protected $fillable = ['vendor_id', 'user_id', 'order_id', 'rating', 'title', 'body', 'status'];

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @param Builder<self> $q */
    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved');
    }
}
