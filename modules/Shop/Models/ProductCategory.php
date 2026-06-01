<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image',
        'icon', 'meta_title', 'meta_description', 'order_column', 'is_active',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'order_column' => 'integer',
    ];

    /** @return BelongsTo<ProductCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    /** @return HasMany<ProductCategory> */
    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id')->orderBy('order_column');
    }

    /** زیرمجموعه‌های تو‌در‌تو — بازگشتی */
    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    /** @return BelongsToMany<Product> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product', 'product_category_id', 'product_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order_column');
    }

    /**
     * ساخت درخت سلسله‌مراتبی دسته‌بندی‌ها
     *
     * @return Collection<int, ProductCategory>
     */
    public static function tree(): Collection
    {
        return static::with('childrenRecursive')->roots()->ordered()->get();
    }

    /**
     * لیست مسطح برای dropdown — با پیشوند نمایش سطح
     *
     * @return array<int, string>
     */
    public static function flatTree(int $parentId = null, int $depth = 0): array
    {
        $items      = static::where('parent_id', $parentId)->ordered()->get();
        $result     = [];
        $prefix     = str_repeat('— ', $depth);

        foreach ($items as $item) {
            $result[$item->id] = $prefix . $item->name;
            $result            += static::flatTree($item->id, $depth + 1);
        }

        return $result;
    }

    /** URL تصویر یا placeholder */
    public function getImageUrlAttribute(): string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&size=128&background=e5e7eb&color=6b7280';
    }
}
