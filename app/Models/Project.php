<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * پروژه (نمونه‌کار) — نمایش در «/projects» قالب بوت‌استرپ.
 */
class Project extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'featured_image', 'status', 'published_at', 'sort_order', 'user_id', 'project_category_id'];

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

    /** دسته‌بندی پروژه (تصمیم کاربر ۲۰۲۶-۱۰-۲۰: هر پروژه فقط یک دسته‌بندی). */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    /**
     * برچسب‌های پروژه (تصمیم کاربر ۲۰۲۶-۱۰-۲۰: چندتایی، مثل Post::tags()).
     *
     * بدون `withTimestamps()` — عیناً `Post::tags()`: جدول پیوت `project_tag` ستون زمانی ندارد
     * (مثل `post_tag`)، و این سمت رابطه همان سمتی است که `sync()` واقعاً از آن صدا زده می‌شود.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProjectTag::class, 'project_tag');
    }
}
