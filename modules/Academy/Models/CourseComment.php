<?php

namespace Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourseComment extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'pending' => 'در انتظار بررسی',
        'approved' => 'تأییدشده',
        'rejected' => 'ردشده',
    ];

    protected $table = 'academy_course_comments';

    protected $fillable = ['course_id', 'user_id', 'author_name', 'body', 'status'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
