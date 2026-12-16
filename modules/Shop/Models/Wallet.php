<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = ['user_id', 'balance', 'total_earned', 'total_spent', 'currency'];

    protected $casts = [
        'balance'       => 'integer',
        'total_earned'  => 'integer',
        'total_spent'   => 'integer',
    ];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return HasMany<WalletTransaction> */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->orderByDesc('id');
    }

    public function getFormattedBalanceAttribute(): string
    {
        return \App\Support\Price::number($this->balance) . ' تومان';
    }
}
