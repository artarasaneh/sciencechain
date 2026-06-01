<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id', 'variation_id', 'warehouse_id',
        'type', 'quantity', 'quantity_before', 'quantity_after',
        'reference_type', 'reference_id',
        'unit_cost', 'note', 'created_by',
    ];

    protected $casts = [
        'quantity'        => 'integer',
        'quantity_before' => 'integer',
        'quantity_after'  => 'integer',
        'unit_cost'       => 'integer',
        'created_at'      => 'datetime',
    ];

    public const TYPE_PURCHASE      = 'purchase';
    public const TYPE_SALE          = 'sale';
    public const TYPE_RETURN        = 'return';
    public const TYPE_ADJUSTMENT    = 'adjustment';
    public const TYPE_TRANSFER_IN   = 'transfer_in';
    public const TYPE_TRANSFER_OUT  = 'transfer_out';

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

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo('reference');
    }

    /** برچسب فارسی نوع جابجایی */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_PURCHASE     => 'خرید/ورود',
            self::TYPE_SALE         => 'فروش/خروج',
            self::TYPE_RETURN       => 'مرجوعی',
            self::TYPE_ADJUSTMENT   => 'تعدیل',
            self::TYPE_TRANSFER_IN  => 'انتقال ورودی',
            self::TYPE_TRANSFER_OUT => 'انتقال خروجی',
            default                 => $this->type,
        };
    }

    /** رنگ badge */
    public function typeColor(): string
    {
        return match ($this->type) {
            self::TYPE_PURCHASE, self::TYPE_RETURN, self::TYPE_TRANSFER_IN  => 'green',
            self::TYPE_SALE,     self::TYPE_TRANSFER_OUT                    => 'red',
            self::TYPE_ADJUSTMENT                                           => 'yellow',
            default                                                         => 'gray',
        };
    }
}
