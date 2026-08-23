<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAttributeProduct extends Model
{
    protected $table = 'product_attribute_product';

    protected $fillable = ['product_id', 'attribute_id', 'value_ids', 'used_for_variations'];

    protected $casts = [
        'value_ids'            => 'array',
        'used_for_variations'  => 'boolean',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductAttribute, $this> */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }
}
