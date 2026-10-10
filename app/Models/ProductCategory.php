<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * مدل دسته‌بندی محصولات ساده‌ی قدیمی (جدول legacy_product_categories، نه product_categories ماژول Shop).
 *
 * ⚠️ ماژول Shop یک `Modules\Shop\Models\ProductCategory` جدا با جدول هم‌نام `product_categories`
 * (schema متفاوت) دارد — قبلاً روی DB تازه تداخل می‌کرد (نصب ماژول Shop fail می‌شد)؛ این مدل به
 * `legacy_product_categories` منتقل شد. متد products() پایین به pivot `category_product` وصله که
 * فقط با migration ماژول Shop ساخته می‌شه (این مدل خودش چنین pivot ای نمی‌سازه) — اگه بدون نصب
 * Shop صدا زده بشه خطا می‌ده؛ این یک باگ از قبل موجود و جدا است، اینجا رفع نشد.
 *
 * هر دسته‌بندی می‌تواند زیرمجموعه‌های تودرتو (parent/children) داشته باشد
 * و محصولات متعددی به آن تعلق داشته باشند.
 *
 * @property int         $id
 * @property string      $name
 * @property string      $slug
 * @property string|null $description
 * @property int|null    $parent_id
 * @property int         $order_column
 */
class ProductCategory extends Model
{
    protected $table = 'legacy_product_categories';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'parent_id',
        'order_column',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_column' => 'integer',
        ];
    }

    // -------------------------------------------------------------------------
    // روابط (Relationships)
    // -------------------------------------------------------------------------

    /**
     * محصولات این دسته‌بندی — از طریق جدول pivot category_product
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product', 'product_category_id', 'product_id');
    }

    /**
     * دسته‌بندی والد (اگر زیرمجموعه باشد)
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    /**
     * زیرمجموعه‌های این دسته‌بندی
     */
    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id')
                    ->orderBy('order_column');
    }
}
