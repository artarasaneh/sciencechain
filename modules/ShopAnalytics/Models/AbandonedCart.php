<?php

namespace Modules\ShopAnalytics\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbandonedCart extends Model
{
    protected $fillable = [
        'cart_id', 'user_id', 'email', 'items_count', 'total_value',
        'abandoned_at', 'reminder_sent_at', 'recovered_at',
    ];

    protected $casts = [
        'abandoned_at'     => 'datetime',
        'reminder_sent_at' => 'datetime',
        'recovered_at'     => 'datetime',
    ];

    /** @param Builder<self> $query */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('reminder_sent_at')->whereNull('recovered_at');
    }

    /** @param Builder<self> $query */
    public function scopeRecovered(Builder $query): Builder
    {
        return $query->whereNotNull('recovered_at');
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
