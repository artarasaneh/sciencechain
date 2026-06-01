<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id', 'product_id', 'variation_id', 'quantity',
        'price', 'original_price', 'options',
    ];

    protected $casts = [
        'price'          => 'integer',
        'original_price' => 'integer',
        'quantity'       => 'integer',
        'options'        => 'array',
    ];

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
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

    /** قیمت کل این آیتم */
    public function lineTotal(): int
    {
        return $this->price * $this->quantity;
    }

    public function getLineTotalAttribute(): int
    {
        return $this->lineTotal();
    }
}
