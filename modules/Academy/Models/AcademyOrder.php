<?php

namespace Modules\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademyOrder extends Model
{
    public const STATUSES = ['pending', 'review', 'paid', 'legacy'];

    protected $fillable = ['reference', 'course_id', 'user_id', 'amount', 'currency', 'status', 'receipt', 'reviewed_by', 'paid_at',
        'bale_attempt', 'bale_payload', 'bale_charge_id', 'bale_tracking'];

    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime', 'bale_attempt' => 'array'];

    public function scopePaid(Builder $query): Builder
    {
        return $query->where(fn (Builder $orders) => $orders
            ->where('status', 'paid')
            ->orWhere(fn (Builder $legacy) => $legacy->where('status', 'legacy')->where('legacy_status', 'like', '%/paid')));
    }

    public function scopeRevenueInRials(Builder $query): Builder
    {
        return $query->selectRaw("COALESCE(SUM(CASE WHEN currency = 'IRT' THEN amount * 10 ELSE amount END), 0) AS revenue_rials");
    }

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

    public function awaitingBale(): bool
    {
        return $this->status === 'pending' && isset($this->bale_attempt['authorization']);
    }

    public function legacyStatusLabel(): ?string
    {
        $status = trim((string) $this->legacy_status);
        if ($status === '') {
            return null;
        }

        [$order, $payment] = array_pad(explode('/', strtolower($status), 2), 2, '');
        $orders = __('academy::orders.legacy_order');
        $payments = __('academy::orders.legacy_payment');

        return ($orders[trim($order)] ?? $orders['unknown']).'، '.($payments[trim($payment)] ?? $payments['unknown']);
    }

    /** شناسهٔ عمومی سفارش برای مسیرهای خرید. */
    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
