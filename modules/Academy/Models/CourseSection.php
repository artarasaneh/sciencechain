<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * فصل یک دوره.
 *
 * @property int $id
 * @property int $course_id
 * @property string $title
 * @property int $sort
 * @property bool $is_published
 * @property int|null $legacy_id
 */
class CourseSection extends Model
{
    /** @var list<string> */
    protected $fillable = ['course_id', 'title', 'body', 'sort', 'is_published', 'legacy_id'];

    /** @var array<string, string> */
    protected $casts = [
        'course_id'    => 'integer',
        'sort'         => 'integer',
        'is_published' => 'boolean',
        'legacy_id'    => 'integer',
    ];

    /**
     * دوره‌ی این فصل.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * جلسه‌های فصل به ترتیب.
     *
     * @return HasMany<CourseLesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class, 'section_id')->orderBy('sort')->orderBy('id');
    }
}
