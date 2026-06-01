<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoyaltyPoint extends Model
{
    protected $fillable = ['user_id', 'points', 'total_earned', 'total_redeemed'];

    protected $casts = [
        'points'          => 'integer',
        'total_earned'    => 'integer',
        'total_redeemed'  => 'integer',
    ];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return HasMany<LoyaltyTransaction> */
    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class, 'user_id', 'user_id')->orderByDesc('id');
    }

    /** معادل ریالی امتیاز (هر ۱۰ امتیاز = ۱۰۰۰ تومان) */
    public function pointsValue(): int
    {
        return (int) ($this->points / 10) * 1000;
    }
}
