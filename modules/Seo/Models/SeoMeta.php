<?php

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * داده‌ی سئوی اضافه‌ی یک نوشته/برگه (ماژول سئو).
 *
 * @property string|null $focus_keyword
 * @property string|null $canonical
 * @property bool $robots_noindex
 * @property bool $robots_nofollow
 * @property string|null $og_title
 * @property string|null $og_description
 * @property string|null $og_image
 * @property int|null $score
 */
class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    /**
     * @var list<string>
     */
    protected $fillable = ['seoable_type', 'seoable_id', 'focus_keyword', 'canonical', 'robots_noindex', 'robots_nofollow',
        'og_title', 'og_description', 'og_image', 'score', 'schema_type', 'faq', 'faq_title', 'faq_heading'];

    /**
     * نوع‌های schema.org قابل انتخاب در تب «اسکیما» (فاز ۴d) — کلید خالی = پیش‌فرض هسته.
     *
     * @var array<string, array<string, string>>
     */
    public const SCHEMA_TYPES = [
        'post' => ['' => 'نوشته‌ی وبلاگ (BlogPosting)', 'Article' => 'مقاله (Article)', 'NewsArticle' => 'خبر (NewsArticle)'],
        'page' => ['' => 'صفحه (WebPage)', 'AboutPage' => 'درباره ما (AboutPage)', 'ContactPage' => 'تماس با ما (ContactPage)', 'CollectionPage' => 'فهرست (CollectionPage)'],
    ];

    /** حداکثر تعداد سؤال FAQ. */
    public const FAQ_MAX = 20;

    /**
     * سطح تیتر هر سؤال در بلوک «سؤالات متداول» (۲۰۲۶-۱۱-۱۳) — اولی = پیش‌فرض.
     *
     * @var list<string>
     */
    public const FAQ_HEADINGS = ['h3', 'h4', 'h5', 'h6'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['robots_noindex' => 'boolean', 'robots_nofollow' => 'boolean', 'score' => 'integer', 'faq' => 'array'];
    }

    /**
     * حافظه‌ی درخواست for() با هر ذخیره/حذف پاک شود.
     */
    protected static function booted(): void
    {
        $forget = fn (self $m) => request()->attributes->remove('seo_meta_memo:' . $m->seoable_type . ':' . $m->seoable_id);
        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * مدل صاحب (Post یا Page).
     *
     * @return MorphTo
     */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * رکورد سئوی یک مدل (یا null).
     *
     * @param  Model  $model
     * @return self|null
     */
    public static function for(Model $model): ?self
    {
        if (! $model->exists) {
            return null;
        }
        // یک کوئری در هر درخواست برای هر مدل (og:image، apply، نوع اسکیما و FAQ همه همین را می‌خوانند)؛ در request attributes تا
        // بین درخواست‌ها نشت نکند، و با ذخیره/حذف همین درخواست پاک می‌شود (booted)
        $key = 'seo_meta_memo:' . $model->getMorphClass() . ':' . $model->getKey();
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $attrs->set($key, self::where('seoable_type', $model->getMorphClass())->where('seoable_id', $model->getKey())->first());
        }

        return $attrs->get($key);
    }
}
