<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Category extends Model
{
    use HasFactory, SoftDeletes, HasSlug, \App\Models\Concerns\HasGlobalPermalink;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'parent_id',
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

    // -------------------------------------------------------------------------
    // Sluggable
    // -------------------------------------------------------------------------

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(200)
            ->doNotGenerateSlugsOnUpdate();
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * دسته‌بندی والد
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * دسته‌بندی‌های فرزند مستقیم
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')
                    ->orderBy('order_column');
    }

    /**
     * تمام نسل‌های بعدی به صورت بازگشتی (eager-load ایمن)
     */
    public function allChildren(): HasMany
    {
        return $this->children()->with('allChildren');
    }

    /**
     * مطالب این دسته‌بندی
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * فقط دسته‌بندی‌های فعال
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * فقط دسته‌بندی‌های ریشه (بدون والد)
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')
                     ->orderBy('order_column');
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    /**
     * مسیر کامل دسته‌بندی از ریشه تا خودش: "والد > فرزند > نوه"
     */
    public function getFullPathAttribute(): string
    {
        $path     = collect([$this->name]);
        $category = $this;

        // از خودم به سمت بالا حرکت می‌کنم تا به ریشه برسم
        while ($category->parent_id !== null) {
            $category = $category->parent;

            if ($category === null) {
                break;
            }

            $path->prepend($category->name);
        }

        return $path->implode(' > ');
    }

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /**
     * آرایه‌ای از ID تمام زیرمجموعه‌ها (فرزند، نوه، ...) را برمی‌گرداند
     */
    public function getAllChildrenIds(): array
    {
        /** @var Collection $children */
        $children = $this->children()->with('allChildren')->get();

        return $this->collectChildrenIds($children);
    }

    /**
     * به صورت بازگشتی ID زیرمجموعه‌ها را جمع‌آوری می‌کند
     *
     * @param  Collection<int, Category>  $children
     */
    private function collectChildrenIds(Collection $children): array
    {
        $ids = [];

        foreach ($children as $child) {
            $ids[] = $child->id;

            if ($child->allChildren->isNotEmpty()) {
                $ids = array_merge($ids, $this->collectChildrenIds($child->allChildren));
            }
        }

        return $ids;
    }

    /**
     * دسته‌بندی فقط وقتی پیشوندش خالی است (/{slug}) با برگه/نوشته فضای نامک مشترک دارد
     *
     * @return bool
     */
    public function usesGlobalPermalink(): bool
    {
        return \App\Support\Permalinks::postCategoryBase() === '';
    }
}
