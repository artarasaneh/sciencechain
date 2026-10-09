<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * مدل محصول فروشگاه ساده‌ی قدیمی (جدول legacy_products، نه products ماژول Shop).
 *
 * ⚠️ این مدل جدا از `Modules\Shop\Models\Product` است (آن مدل واقعیِ ماژول فروشگاه با
 * جدول `products` است، ۳۳+ فایل از آن استفاده می‌کنن). قبلاً هر دو مدل روی جدول هم‌نام
 * `products` تداخل داشتن (migrate ریشه‌ای + نصب ماژول Shop هر دو fail می‌شدن)؛ این مدل به
 * `legacy_products` منتقل شد تا تداخل نکنه. فیلدهای پایین (seller_id/title/is_downloadable/...)
 * عمداً دست‌نخورده ماندن چون `ProductSeeder`/`MenuController::productsSearch` با همین shape کار
 * می‌کنن (even though $fillable با ستون‌های واقعی legacy_products — name/badge/rating/... —
 * یکی نیست؛ این mismatch از قبل بوده، خارج از scope همین رفع باگ).
 *
 * @property int         $id
 * @property int|null    $seller_id
 * @property string      $title
 * @property string      $slug
 * @property string|null $sku
 * @property string|null $description
 * @property string|null $short_description
 * @property int         $price
 * @property int|null    $compare_price
 * @property string|null $image
 * @property array|null  $gallery
 * @property int|null    $category_id
 * @property string      $status  draft|published|archived
 * @property int         $stock
 * @property bool        $is_featured
 * @property string      $stock_status  in_stock|out_of_stock|on_backorder
 */
class Product extends Model
{
    use SoftDeletes;

    protected $table = 'legacy_products';

    /** @var list<string> */
    protected $fillable = [
        'seller_id',
        'title',
        'slug',
        'sku',
        'barcode',
        'description',
        'short_description',
        'price',
        'compare_price',
        'cost_price',
        'image',
        'gallery',
        'stock',
        'manage_stock',
        'stock_status',
        'weight',
        'dimensions',
        'is_featured',
        'is_downloadable',
        'status',
        'tax_class_id',
        'published_at',
    ];

    /**
     * تبدیل نوع داده ستون‌ها
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price'         => 'integer',
            'compare_price' => 'integer',
            'cost_price'    => 'integer',
            'stock'         => 'integer',
            'manage_stock'  => 'boolean',
            'is_featured'   => 'boolean',
            'is_downloadable' => 'boolean',
            'gallery'       => 'array',
            'dimensions'    => 'array',
            'published_at'  => 'datetime',
            'deleted_at'    => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // روابط (Relationships)
    // -------------------------------------------------------------------------

    /**
     * فروشنده محصول
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // -------------------------------------------------------------------------
    // اسکوپ‌ها (Scopes)
    // -------------------------------------------------------------------------

    /**
     * فقط محصولات منتشرشده
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    /**
     * نمایش قیمت با فرمت تومان
     */
    public function getFormattedPriceAttribute(): string
    {
        $amount = $this->compare_price ?? $this->price;

        return number_format((int) $amount) . ' تومان';
    }
}
