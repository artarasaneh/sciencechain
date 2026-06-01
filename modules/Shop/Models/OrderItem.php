<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variation_id', 'vendor_id',
        'product_snapshot', 'quantity', 'unit_price',
        'subtotal', 'discount', 'total', 'is_reviewed', 'reviewed_at',
    ];

    protected $casts = [
        'product_snapshot' => 'array',
        'is_reviewed'      => 'boolean',
        'reviewed_at'      => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariation, $this> */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class);
    }

    /** عنوان محصول از snapshot */
    public function getProductTitleAttribute(): string
    {
        return $this->product_snapshot['title'] ?? '';
    }

    /** تصویر اصلی محصول از snapshot */
    public function getProductImageAttribute(): string
    {
        return $this->product_snapshot['image'] ?? '';
    }
}
