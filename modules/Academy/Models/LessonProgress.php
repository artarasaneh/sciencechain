<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * پیشرفت یک کاربر در یک جلسه.
 *
 * @property int $id
 * @property int $user_id
 * @property int $lesson_id
 * @property int $course_id
 * @property int $position_seconds
 * @property \Illuminate\Support\Carbon|null $completed_at
 */
class LessonProgress extends Model
{
    /** @var string */
    protected $table = 'course_lesson_progress';

    /** @var list<string> */
    protected $fillable = ['user_id', 'lesson_id', 'course_id', 'position_seconds', 'completed_at'];

    /** @var array<string, string> */
    protected $casts = [
        'user_id'          => 'integer',
        'lesson_id'        => 'integer',
        'course_id'        => 'integer',
        'position_seconds' => 'integer',
        'completed_at'     => 'datetime',
    ];

    /**
     * جلسه.
     *
     * @return BelongsTo<CourseLesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(CourseLesson::class, 'lesson_id');
    }
}
