<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * پروژه (نمونه‌کار) — نمایش در «/projects» قالب بوت‌استرپ.
 */
class Project extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'featured_image', 'status', 'published_at', 'sort_order', 'user_id'];

    /**
     * @return array<string,string>
     */
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /**
     * فقط پروژه‌های منتشرشده.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * نویسنده‌ی پروژه.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
