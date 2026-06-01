<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * مدل دسته‌بندی محصولات فروشگاه
 *
 * هر دسته‌بندی می‌تواند زیرمجموعه‌های تودرتو (parent/children) داشته باشد
 * و محصولات متعددی به آن تعلق داشته باشند.
 *
 * @property int         $id
 * @property string      $name
 * @property string      $slug
 * @property string|null $description
 * @property int|null    $parent_id
 */
class ProductCategory extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'parent_id',
    ];

    // -------------------------------------------------------------------------
    // روابط (Relationships)
    // -------------------------------------------------------------------------

    /**
     * محصولات این دسته‌بندی
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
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
        return $this->hasMany(ProductCategory::class, 'parent_id');
    }
}
