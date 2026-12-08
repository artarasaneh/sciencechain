<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * دسته‌ی دوره.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property bool $is_active
 * @property int|null $legacy_id
 */
class CourseCategory extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image',
        'meta_title', 'meta_description', 'order_column', 'is_active', 'legacy_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'parent_id'    => 'integer',
        'order_column' => 'integer',
        'is_active'    => 'boolean',
        'legacy_id'    => 'integer',
    ];

    /**
     * دسته‌ی والد.
     *
     * @return BelongsTo<CourseCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * زیردسته‌ها به ترتیب نمایش.
     *
     * @return HasMany<CourseCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order_column');
    }

    /**
     * دوره‌های این دسته.
     *
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'category_id');
    }

    /**
     * فقط دسته‌های فعال.
     *
     * @param  Builder<CourseCategory>  $query
     * @return Builder<CourseCategory>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
