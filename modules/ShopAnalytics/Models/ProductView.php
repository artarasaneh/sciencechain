<?php

namespace Modules\ShopAnalytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductView extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'user_id', 'session_id', 'ip', 'source', 'created_at'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<\Modules\Shop\Models\Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(\Modules\Shop\Models\Product::class);
    }
}
