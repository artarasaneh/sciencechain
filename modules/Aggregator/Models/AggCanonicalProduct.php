<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AggCanonicalProduct extends Model
{
    protected $table = 'agg_canonical_products';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'representative_image_url',
        'created_by_agg_site_id',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function rawProducts(): HasMany
    {
        return $this->hasMany(AggRawProduct::class, 'canonical_product_id');
    }

    public function createdByAggSite(): BelongsTo
    {
        return $this->belongsTo(AggSite::class, 'created_by_agg_site_id');
    }

    public function mergeRequests(): HasMany
    {
        return $this->hasMany(AggMergeRequest::class, 'agg_canonical_product_id');
    }
}
