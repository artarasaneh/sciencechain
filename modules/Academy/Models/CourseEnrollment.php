<?php

namespace Modules\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * ثبت‌نام یک کاربر در یک دوره (یک ردیف برای هر کاربر و دوره).
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property string $source
 * @property int|null $order_id
 * @property int $amount_paid
 * @property Carbon|null $started_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 * @property string|null $revoke_reason
 * @property Carbon|null $completed_at
 * @property int|null $last_lesson_id
 * @property int $progress_percent
 * @property int|null $legacy_sale_id
 */
class CourseEnrollment extends Model
{
    public const SOURCE_PURCHASE  = 'purchase';
    public const SOURCE_FREE      = 'free';
    public const SOURCE_MANUAL    = 'manual';
    public const SOURCE_MIGRATION = 'migration';

    /** @var list<string> */
    protected $fillable = [
        'user_id', 'course_id', 'source', 'order_id', 'academy_order_id', 'amount_paid', 'started_at', 'expires_at',
        'revoked_at', 'revoke_reason', 'completed_at', 'last_lesson_id', 'progress_percent',
        'legacy_sale_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'user_id'          => 'integer',
        'course_id'        => 'integer',
        'academy_order_id' => 'integer',
        'order_id'         => 'integer',
        'amount_paid'      => 'integer',
        'started_at'       => 'datetime',
        'expires_at'       => 'datetime',
        'revoked_at'       => 'datetime',
        'completed_at'     => 'datetime',
        'last_lesson_id'   => 'integer',
        'progress_percent' => 'integer',
        'legacy_sale_id'   => 'integer',
    ];

    /**
     * کاربر.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * دوره.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * آیا این ثبت‌نام الان دسترسی می‌دهد؟ (لغو نشده و منقضی نشده)
     *
     * @param  Carbon|null  $now
     * @return bool
     */
    public function isActive(?Carbon $now = null): bool
    {
        $now ??= now();

        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->gt($now));
    }

    /**
     * فقط ثبت‌نام‌هایی که الان دسترسی می‌دهند.
     *
     * @param  Builder<CourseEnrollment>  $query
     * @return Builder<CourseEnrollment>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
