<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariation extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'price', 'compare_price',
        'stock', 'manage_stock', 'stock_status', 'weight', 'is_default', 'attributes', 'images', 'description', 'is_active',
    ];

    protected $casts = [
        'price'         => 'integer',
        'compare_price' => 'integer',
        'stock'         => 'integer',
        'manage_stock'  => 'boolean',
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
        return \App\Support\Price::number($this->price) . ' تومان';
    }

    /** دقیقاً همان منطق Product::isInStock() — مستقل از موجودیِ محصول اصلی */
    public function isInStock(): bool
    {
        return $this->stock_status === 'in_stock' && (! $this->manage_stock || $this->stock > 0);
    }
}
