<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LoyaltyTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'type', 'points',
        'reference_type', 'reference_id',
        'note', 'expires_at',
    ];

    protected $casts = [
        'points'     => 'integer',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo('reference');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'earn'   => 'کسب امتیاز',
            'redeem' => 'استفاده از امتیاز',
            'expire' => 'انقضای امتیاز',
            default  => $this->type,
        };
    }
}
