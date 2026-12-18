<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * جلسه‌ی یک دوره.
 *
 * `media` فقط آدرس ذخیره‌شده است؛ آدرسی که به مرورگر داده می‌شود را
 * `Modules\Academy\Support\LessonMediaUrl` لحظه‌ی نمایش می‌سازد (با امضای موقت، اگر روشن باشد).
 *
 * @property int $id
 * @property int $course_id
 * @property int|null $section_id
 * @property string $title
 * @property string $type
 * @property array<string, mixed>|null $media
 * @property bool $is_preview
 * @property int $sort
 * @property string $status
 * @property int|null $legacy_id
 */
class CourseLesson extends Model
{
    public const TYPE_VIDEO = 'video';
    public const TYPE_TEXT  = 'text';
    public const TYPE_FILE  = 'file';

    public const STATUS_PUBLISHED = 'published';
    public const STATUS_DRAFT     = 'draft';

    /** @var list<string> */
    protected $fillable = [
        'course_id', 'section_id', 'title', 'type', 'body', 'body_is_html', 'media', 'attachments',
        'is_preview', 'sort', 'status', 'legacy_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'course_id'   => 'integer',
        'section_id'  => 'integer',
        'media'       => 'array',
        'body_is_html' => 'boolean',
        'attachments' => 'array',
        'is_preview'  => 'boolean',
        'sort'        => 'integer',
        'legacy_id'   => 'integer',
    ];

    /**
     * دوره‌ی این جلسه.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * فصل این جلسه.
     *
     * @return BelongsTo<CourseSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    /**
     * فقط جلسه‌های منتشرشده.
     *
     * @param  Builder<CourseLesson>  $query
     * @return Builder<CourseLesson>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * آدرس ذخیره‌شده‌ی فایل جلسه (خام، بدون امضا)، یا null اگر جلسه فایل ندارد.
     *
     * لینک‌های خالی یا «#» (در داده‌ی قدیمی دیده شده) فایل حساب نمی‌شوند.
     *
     * @return string|null
     */
    public function storedMediaUrl(): ?string
    {
        $url = trim((string) ($this->media['url'] ?? ''));

        return ($url === '' || $url === '#') ? null : $url;
    }
}
