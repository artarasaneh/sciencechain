<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AggRawProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'agg_raw_products';

    /**
     * توجه: is_visible و canonical_product_id عمداً در fillable نیستند — این دو
     * فقط از طریق متدهای اختصاصی (toggleVisibility، لینک/آنلینک canonical) تغییر
     * می‌کنند تا payload های sync (که از TouchVers می‌آیند) هرگز نتوانند این
     * فیلدها را دستکاری کنند؛ این‌ها فقط با تصمیم فروشنده/ادمین یا منطق تطبیق
     * محصول عوض می‌شوند.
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
        'long_description',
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

    public function canonicalProduct(): BelongsTo
    {
        return $this->belongsTo(AggCanonicalProduct::class, 'canonical_product_id');
    }

    public function mergeRequests(): HasMany
    {
        return $this->hasMany(AggMergeRequest::class, 'agg_raw_product_id');
    }

    /**
     * فاز ۶ — دسته‌بندی‌های ساختاریافته (موازی با category_raw، نه جایگزین آن) —
     * یک محصول می‌تواند چند دسته داشته باشد (مطابق واقعیت داده منبع Botble)
     *
     * @return BelongsToMany<AggCategory>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(AggCategory::class, 'agg_category_product', 'agg_raw_product_id', 'category_id');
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

    /** اتصال به یک canonical product — فقط بعد از تایید ادمین یا first-mover */
    public function linkToCanonical(int $canonicalProductId): void
    {
        static::whereKey($this->id)->update(['canonical_product_id' => $canonicalProductId]);
        $this->canonical_product_id = $canonicalProductId;
    }

    /** لغو اتصال (un-merge) — فقط ادمین */
    public function unlinkCanonical(): void
    {
        static::whereKey($this->id)->update(['canonical_product_id' => null]);
        $this->canonical_product_id = null;
    }
}
