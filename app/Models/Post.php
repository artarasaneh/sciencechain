<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\HasGlobalPermalink;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Support\Facades\Cache;

class Post extends Model
{
    use HasFactory, SoftDeletes, HasSlug, HasGlobalPermalink;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'status',
        'is_featured',
        'is_commentable',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'view_count',
        'published_at',
        'scheduled_at',
        'builder_data',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured'    => 'boolean',
            'is_commentable' => 'boolean',
            'published_at'   => 'datetime',
            'scheduled_at'   => 'datetime',
            'view_count'     => 'integer',
            'builder_data'   => 'array',
        ];
    }

    // -------------------------------------------------------------------------
    // Sluggable
    // -------------------------------------------------------------------------

    /**
     * تنظیمات ساخت اسلاگ از عنوان مطلب
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(200)
            ->doNotGenerateSlugsOnUpdate();
    }

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    /**
     * قبل از ذخیره، اگر status=published و published_at خالی بود، زمان انتشار را now() می‌گذارد
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Post $post) {
            if ($post->status === 'published' && empty($post->published_at)) {
                $post->published_at = now();
            }
        });

        // 🐛🔴 باگ واقعی (پیدا‌شده ۲۰۲۶-۱۱-۱۴ ضمن تست کش صفحه، رفع‌شده در همین‌جا):
        // EloquentPostRepository::findBySlug() نتیجه را یک ساعت زیر «posts.slug.{slug}»
        // کش می‌کند، ولی این کش **فقط** در متدهای create/update/delete همان ریپازیتوری
        // پاک می‌شد. یعنی هر ذخیره‌ای که از ریپازیتوری نگذرد (ذخیره‌ی مستقیم مدل، ذخیره
        // از آرت‌منتور، تغییر گروهی وضعیت، هر سرویس دیگر) تا یک ساعت نسخه‌ی قدیمی نوشته
        // را به بازدیدکننده‌ی سایت نشان می‌داد. با Playwright/تست بازتولید شد: ویرایش
        // عنوان ⇒ صفحه‌ی نوشته همان عنوان قبلی را نشان می‌داد.
        // رخداد مدل تنها جایی است که «هر» مسیر ذخیره از آن می‌گذرد، پس باطل‌سازی این‌جا
        // می‌نشیند نه در ریپازیتوری. slug قبلی هم پاک می‌شود تا تغییر نامک، کلید کهنه جا نگذارد.
        $forgetSlug = function (Post $post) {
            foreach (array_unique(array_filter([$post->slug, $post->getOriginal('slug')])) as $slug) {
                Cache::forget("posts.slug.{$slug}");
            }
        };
        static::saved($forgetSlug);
        static::deleted($forgetSlug);
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * نویسنده مطلب
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * دسته‌بندی مطلب
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * تگ‌های مطلب به همراه زمان‌بندی pivot
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * دیدگاه‌های مطلب
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * فقط مطالب منتشرشده
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
                     ->where('published_at', '<=', now());
    }

    /**
     * فقط مطالب پیش‌نویس
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * فقط مطالب ویژه
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * فقط مطالب زمان‌بندی‌شده که هنوز منتشر نشده‌اند
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
                     ->whereNotNull('scheduled_at')
                     ->where('scheduled_at', '>', now());
    }

    /**
     * فیلتر بر اساس دسته‌بندی
     */
    public function scopeByCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * جستجو در عنوان و محتوای مطلب
     */
    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('title', 'LIKE', "%{$keyword}%")
              ->orWhere('content', 'LIKE', "%{$keyword}%");
        });
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    /**
     * زمان تقریبی خواندن مطلب بر اساس میانگین ۲۰۰ کلمه در دقیقه
     */
    public function getReadingTimeAttribute(): string
    {
        // میانگین سرعت خواندن فارسی: ۲۰۰ کلمه در دقیقه
        $wordsPerMinute = 200;
        $wordCount      = str_word_count(strip_tags($this->content ?? ''));

        // برای متون فارسی از تعداد کلمات بر اساس فاصله استفاده می‌کنیم
        if ($wordCount === 0) {
            $wordCount = count(preg_split('/\s+/u', trim(strip_tags($this->content ?? '')), -1, PREG_SPLIT_NO_EMPTY));
        }

        $minutes = (int) ceil($wordCount / $wordsPerMinute);

        if ($minutes <= 1) {
            return 'کمتر از یک دقیقه';
        }

        return "{$minutes} دقیقه";
    }

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /**
     * شمارنده بازدید را یک واحد افزایش می‌دهد بدون لمس timestamps
     */
    public function incrementViewCount(): void
    {
        $this->timestamps = false;
        $this->increment('view_count');
        $this->timestamps = true;
    }
}
