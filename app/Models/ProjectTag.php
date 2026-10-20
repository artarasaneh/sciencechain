<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/** برچسب «پروژه‌ها» — taxonomy مستقل خودِ پروژه‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۲۰)، عیناً شکل `Tag` وبلاگ. */
class ProjectTag extends Model
{
    use HasFactory, HasSlug;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(200)
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * پروژه‌هایی که این برچسب را دارند.
     *
     * نام جدول پیوت صریح («project_tag») چون قرارداد خودکار Eloquent برای
     * Project↔ProjectTag چیز دیگری («project_project_tag») می‌سازد.
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_tag')->withTimestamps();
    }
}
