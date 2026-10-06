<?php

namespace Modules\Aggregator\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AggMergeRequest extends Model
{
    protected $table = 'agg_merge_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'agg_raw_product_id',
        'agg_canonical_product_id',
        'requested_by_user_id',
        'confidence_score',
        'status',
        'owner_decided_at',
        'owner_decided_by_user_id',
        'admin_decided_at',
        'admin_decided_by_user_id',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'owner_decided_at' => 'datetime',
            'admin_decided_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function rawProduct(): BelongsTo
    {
        return $this->belongsTo(AggRawProduct::class, 'agg_raw_product_id');
    }

    public function canonicalProduct(): BelongsTo
    {
        return $this->belongsTo(AggCanonicalProduct::class, 'agg_canonical_product_id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function ownerDecidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_decided_by_user_id');
    }

    public function adminDecidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_decided_by_user_id');
    }
}
