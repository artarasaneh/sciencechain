<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AggRawProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'agg_raw_products';

    /**
     * توجه: is_visible عمداً در fillable نیست — فقط از طریق toggleVisibility()
     * تغییر می‌کند تا payload های sync (که از TouchVers می‌آیند) هرگز نتوانند
     * این فیلد را دستکاری کنند؛ این فقط با تصمیم فروشنده یا ادمین عوض می‌شود.
     *
     * @var list<string>
     */
    protected $fillable = [
        'agg_site_id',
        'external_product_id',
        'external_parent_id',
        'title',
        'slug',
        'description',
        'price',
        'stock_quantity',
        'stock_status',
        'sku',
        'barcode_gtin',
        'image_url',
        'product_url',
        'category_raw',
        'attributes_json',
        'is_variation',
        'raw_payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price'            => 'decimal:2',
            'is_variation'     => 'boolean',
            'is_visible'       => 'boolean',
            'attributes_json'  => 'array',
            'raw_payload'      => 'array',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function site(): BelongsTo
    {
        return $this->belongsTo(AggSite::class, 'agg_site_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * فقط محصولاتی که هم سایت‌شان تایید شده (status = active) و هم خودشان
     * is_visible هستند — تنها این‌ها در فرانت عمومی (لیست و صفحه محصول) دیده می‌شوند
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true)
            ->whereHas('site', fn (Builder $q) => $q->where('status', 'active'));
    }

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /** تغییر وضعیت نمایش عمومی — هم فروشنده هم ادمین می‌توانند صدا بزنند */
    public function toggleVisibility(): void
    {
        $this->is_visible = ! $this->is_visible;
        $this->save();
    }
}
