<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * دسته‌بندی «پروژه‌ها» — taxonomy مستقل خودِ پروژه‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۲۰)، عمداً تخت/بدون
 * زیردسته (برخلاف `Category` وبلاگ که سلسله‌مراتبی است).
 */
class ProjectCategory extends Model
{
    use HasFactory, HasSlug;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'meta_title',
        'meta_description',
        'order_column',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'order_column' => 'integer',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(200)
            ->doNotGenerateSlugsOnUpdate();
    }

    /** پروژه‌های این دسته‌بندی. */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'project_category_id');
    }

    /** فقط دسته‌بندی‌های فعال. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
