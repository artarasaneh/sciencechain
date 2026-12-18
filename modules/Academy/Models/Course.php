<?php

namespace Modules\Academy\Models;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * دوره‌ی آموزشی.
 *
 * محصول قدیمی فقط برای پیگیری سوابق فروش نگه داشته می‌شود.
 *
 * @property int $id
 * @property int|null $category_id
 * @property int|null $instructor_id
 * @property int|null $product_id
 * @property string $title
 * @property string $slug
 * @property bool $is_free
 * @property int|null $access_days
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $published_at
 * @property int|null $legacy_id
 */
class Course extends Model
{
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED  = 'archived';

    /** @var list<string> */
    protected $fillable = [
        'category_id', 'instructor_id', 'product_id', 'title', 'slug', 'excerpt', 'body', 'meta_title', 'meta_description',
        'cover', 'featured_image', 'intro_video', 'level', 'duration_minutes', 'is_free', 'access_days',
        'price', 'compare_price', 'status', 'published_at', 'is_featured', 'legacy_id',
    ];

    public function coverImage(): ?string
    {
        return $this->cover ?: $this->featured_image;
    }

    public function cardImage(): ?string
    {
        return $this->featured_image ?: $this->cover;
    }

    /** @var array<string, string> */
    protected $casts = [
        'category_id'      => 'integer',
        'instructor_id'    => 'integer',
        'product_id'       => 'integer',
        'price'            => 'integer',
        'compare_price'    => 'integer',
        'intro_video'      => 'array',
        'duration_minutes' => 'integer',
        'is_free'          => 'boolean',
        'access_days'      => 'integer',
        'published_at'     => 'datetime',
        'is_featured'      => 'boolean',
        'legacy_id'        => 'integer',
    ];

    /**
     * دسته‌ی دوره.
     *
     * @return BelongsTo<CourseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    /**
     * مدرس: یک «عضو تیم» هسته.
     *
     * @return BelongsTo<TeamMember, $this>
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'instructor_id');
    }

    /**
     * فصل‌ها به ترتیب.
     *
     * @return HasMany<CourseSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * همه‌ی جلسه‌ها به ترتیب.
     *
     * @return HasMany<CourseLesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * ثبت‌نام‌ها.
     *
     * @return HasMany<CourseEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CourseComment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AcademyOrder::class);
    }

    /**
     * محصول مجازی فروشگاه. فقط وقتی فایل‌های ماژول فروشگاه هست صدا زده شود.
     *
     * @return BelongsTo<\Modules\Shop\Models\Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(\Modules\Shop\Models\Product::class, 'product_id');
    }

    /**
     * فقط دوره‌های منتشرشده‌ای که زمان انتشارشان رسیده است.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * آیا دوره الان منتشرشده است؟
     *
     * @return bool
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    /** درصد تخفیف قیمت آکادمی. */
    public function getDiscountPercentAttribute(): int
    {
        return $this->compare_price > $this->price && $this->price > 0
            ? (int) round(100 * ($this->compare_price - $this->price) / $this->compare_price)
            : 0;
    }

    /**
     * آیا دوره از راه فروشگاه خریدنی است؟ (پولی و دارای محصول)
     *
     * @return bool
     */
    public function isPurchasable(): bool
    {
        return ! $this->is_free && $this->price > 0;
    }
}
