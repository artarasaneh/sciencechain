<?php

namespace Modules\FlashSale\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shop\Models\Product;

/**
 * @property int $id
 * @property int $flash_sale_id
 * @property int $product_id
 * @property int $sale_price
 * @property int $sort_order
 */
class FlashSaleItem extends Model
{
    protected $fillable = ['flash_sale_id', 'product_id', 'sale_price', 'sort_order'];

    protected $casts = [
        'sale_price'  => 'integer',
        'sort_order'  => 'integer',
    ];

    /** @return BelongsTo<FlashSale, $this> */
    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** درصد تخفیف نسبت به قیمت اصلی محصول */
    public function getDiscountPercentAttribute(): int
    {
        if (! $this->product || $this->product->price <= 0) {
            return 0;
        }

        return (int) round((($this->product->price - $this->sale_price) / $this->product->price) * 100);
    }
}
