<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariation extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'price', 'compare_price',
        'stock', 'weight', 'is_default', 'attributes', 'images', 'is_active',
    ];

    protected $casts = [
        'price'         => 'integer',
        'compare_price' => 'integer',
        'stock'         => 'integer',
        'is_default'    => 'boolean',
        'is_active'     => 'boolean',
        'attributes'    => 'array',
        'images'        => 'array',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price) . ' تومان';
    }
}
