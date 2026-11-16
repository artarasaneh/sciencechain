<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasGlobalPermalink;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Page extends Model
{
    use HasFactory, SoftDeletes, HasSlug, HasGlobalPermalink;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'config',
        'content',
        'featured_image',
        'template',
        'status',
        'is_commentable',
        'meta_title',
        'meta_description',
        'order_column',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'config'         => 'array',
            'order_column'   => 'integer',
            'is_commentable' => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Sluggable
    // -------------------------------------------------------------------------

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(200)
            ->doNotGenerateSlugsOnUpdate();
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('order_index');
    }

    /**
     * دیدگاه‌های این برگه — ۲۰۲۶-۱۱-۱۶.
     *
     * ستون افزایشی `comments.page_id` (نه چندریختی) — دلیلش در خودِ migration
     * `2026_11_16_000001_add_page_id_to_comments_table` نوشته شده.
     *
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * فقط صفحات منتشرشده
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
