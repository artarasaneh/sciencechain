<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayoutItem extends Model
{
    protected $fillable = ['payout_id', 'commission_id', 'amount'];

    /** @return BelongsTo<VendorPayout, $this> */
    public function payout(): BelongsTo
    {
        return $this->belongsTo(VendorPayout::class);
    }

    /** @return BelongsTo<VendorCommission, $this> */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(VendorCommission::class);
    }
}
