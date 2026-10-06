<?php

namespace Modules\Aggregator\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * فاز ۶ — تاکسونومی واقعی و سلسله‌مراتبی دسته‌بندی برای ماژول Aggregator.
 * الگوی adjacency list (parent_id) عمداً مشابه الگوی موجود در ماژول دسته‌بندی
 * محصولات فروشگاه است تا یک الگوی ناسازگار جدید در پروژه ساخته نشود (بخش ۰.۳
 * اسپک فاز ۶) — بدون هیچ وابستگی کدی به آن ماژول (isolation حفظ می‌شود).
 */
class AggCategory extends Model
{
    protected $table = 'agg_categories';

    protected $fillable = [
        'id',
        'parent_id',
        'name',
        'slug',
        'image',
        'order',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'order'       => 'integer',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /** @return BelongsTo<AggCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(AggCategory::class, 'parent_id');
    }

    /** @return HasMany<AggCategory> */
    public function children(): HasMany
    {
        return $this->hasMany(AggCategory::class, 'parent_id')->orderBy('order');
    }

    /** زیرمجموعه‌های تو‌در‌تو — بازگشتی */
    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    /** @return BelongsToMany<AggRawProduct> */
    public function rawProducts(): BelongsToMany
    {
        return $this->belongsToMany(AggRawProduct::class, 'agg_category_product', 'category_id', 'agg_raw_product_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order');
    }

    // -------------------------------------------------------------------------
    // Tree helpers
    // -------------------------------------------------------------------------

    /** @return Collection<int, AggCategory> */
    public static function tree(): Collection
    {
        return static::with('childrenRecursive')->roots()->ordered()->get();
    }

    /**
     * لیست مسطح برای dropdown/چک‌باکس تو‌در‌تو — با پیشوند نمایش سطح
     *
     * @return array<int, string>
     */
    public static function flatTree(?int $parentId = null, int $depth = 0): array
    {
        $items  = static::where('parent_id', $parentId)->ordered()->get();
        $result = [];
        $prefix = str_repeat('— ', $depth);

        foreach ($items as $item) {
            $result[$item->id] = $prefix . $item->name;
            $result            += static::flatTree($item->id, $depth + 1);
        }

        return $result;
    }

    /**
     * فاز ۰۷ — شناسه‌ی خودش + همه‌ی زیردسته‌های تو‌در‌تو — برای فیلتر محصولات
     * صفحه‌ی بروز دسته‌بندی (محصولات دسته‌های فرزند هم باید نمایش داده شوند)
     *
     * @return array<int, int>
     */
    public static function selfAndDescendantIds(int $categoryId): array
    {
        $ids = [$categoryId];

        foreach (static::where('parent_id', $categoryId)->pluck('id') as $childId) {
            $ids = array_merge($ids, static::selfAndDescendantIds($childId));
        }

        return $ids;
    }
}
