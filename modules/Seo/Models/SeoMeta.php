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
        'og_title', 'og_description', 'og_image', 'score'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['robots_noindex' => 'boolean', 'robots_nofollow' => 'boolean', 'score' => 'integer'];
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

        return self::where('seoable_type', $model->getMorphClass())->where('seoable_id', $model->getKey())->first();
    }
}
