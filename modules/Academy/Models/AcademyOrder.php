<?php

namespace Modules\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademyOrder extends Model
{
    public const STATUSES = ['pending', 'review', 'paid', 'legacy'];

    protected $fillable = ['reference', 'course_id', 'user_id', 'amount', 'currency', 'status', 'receipt', 'reviewed_by', 'paid_at'];

    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime'];

    /** دوره‌ی این سفارش. */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** حساب خریدار سفارش. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** شناسهٔ عمومی سفارش برای مسیرهای خرید. */
    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
